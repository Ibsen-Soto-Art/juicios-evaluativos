<?php
/**
 * Usuario.php — Modelo de datos para la tabla `usuario`
 * Cuentas de acceso al panel: login, perfiles y restablecimiento de clave.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Usuario
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    /**
     * Verifica credenciales. Devuelve el usuario (sin passwordHash) si son válidas, o null.
     */
    public function autenticar(string $email, string $clave): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, f.`nombres`, f.`apellidos`
             FROM `usuario` u
             LEFT JOIN `funcionario` f ON f.`documentoFuncionario` = u.`documentoFuncionario`
             WHERE u.`email` = :email AND u.`activo` = 1'
        );
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $usuario = $stmt->fetch();

        if (!$usuario || !password_verify($clave, $usuario['passwordHash'])) {
            return null;
        }

        $this->pdo->prepare('UPDATE `usuario` SET `ultimoAcceso` = NOW() WHERE `idUsuario` = :id')
            ->execute([':id' => $usuario['idUsuario']]);

        unset($usuario['passwordHash']);
        return $usuario;
    }

    /**
     * Lista los usuarios del panel con datos combinados del funcionario asociado (para la vista de perfiles).
     */
    public function listar(array $filtros = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['busqueda'])) {
            $like           = '%' . $filtros['busqueda'] . '%';
            $where[]        = '(u.`email` LIKE :bq1 OR f.`nombres` LIKE :bq2 OR f.`apellidos` LIKE :bq3)';
            $params[':bq1'] = $like;
            $params[':bq2'] = $like;
            $params[':bq3'] = $like;
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT
                    u.`idUsuario`, u.`email`, u.`rol`, u.`activo`, u.`ultimoAcceso`, u.`creadoEn`,
                    u.`documentoFuncionario`,
                    f.`nombres`, f.`apellidos`, f.`cargo`
                FROM `usuario` u
                LEFT JOIN `funcionario` f ON f.`documentoFuncionario` = u.`documentoFuncionario`
                WHERE {$condicion}
                ORDER BY f.`apellidos`, f.`nombres`, u.`email`";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $idUsuario): array|false
    {
        $sql = "SELECT
                    u.`idUsuario`, u.`email`, u.`rol`, u.`activo`, u.`ultimoAcceso`, u.`creadoEn`,
                    u.`documentoFuncionario`,
                    f.`nombres`, f.`apellidos`, f.`cargo`, f.`email` AS emailFuncionario
                FROM `usuario` u
                LEFT JOIN `funcionario` f ON f.`documentoFuncionario` = u.`documentoFuncionario`
                WHERE u.`idUsuario` = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function obtenerPorEmail(string $email): array|false
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `usuario` WHERE `email` = :email');
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function crear(array $datos): bool
    {
        $sql = "INSERT INTO `usuario`
                    (`documentoFuncionario`, `email`, `passwordHash`, `rol`, `activo`)
                VALUES
                    (:documento, :email, :hash, :rol, 1)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $datos['documentoFuncionario'] !== '' ? $datos['documentoFuncionario'] : null);
        $stmt->bindValue(':email',     $datos['email']);
        $stmt->bindValue(':hash',      password_hash($datos['clave'], PASSWORD_DEFAULT));
        $stmt->bindValue(':rol',       $datos['rol']);

        return $stmt->execute();
    }

    /**
     * Actualiza los datos de perfil editables (no la contraseña).
     */
    public function actualizarPerfil(int $idUsuario, string $email, string $rol): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `usuario` SET `email` = :email, `rol` = :rol WHERE `idUsuario` = :id'
        );
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':rol',   $rol);
        $stmt->bindValue(':id',    $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function cambiarEstado(int $idUsuario, bool $activo): bool
    {
        $stmt = $this->pdo->prepare('UPDATE `usuario` SET `activo` = :activo WHERE `idUsuario` = :id');
        $stmt->bindValue(':activo', $activo ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function actualizarClave(int $idUsuario, string $claveNueva): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE `usuario`
             SET `passwordHash` = :hash, `resetToken` = NULL, `resetExpira` = NULL
             WHERE `idUsuario` = :id'
        );
        $stmt->bindValue(':hash', password_hash($claveNueva, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function verificarClaveActual(int $idUsuario, string $clave): bool
    {
        $stmt = $this->pdo->prepare('SELECT `passwordHash` FROM `usuario` WHERE `idUsuario` = :id');
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        $hash = $stmt->fetchColumn();

        return $hash !== false && password_verify($clave, $hash);
    }

    /**
     * Genera un token de restablecimiento válido por 1 hora y lo guarda.
     * Devuelve el token en texto plano (para construir el enlace) o null si el email no existe.
     */
    public function generarTokenReset(string $email): ?string
    {
        $usuario = $this->obtenerPorEmail($email);
        if (!$usuario || (int)$usuario['activo'] !== 1) {
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $stmt = $this->pdo->prepare(
            'UPDATE `usuario`
             SET `resetToken` = :token, `resetExpira` = DATE_ADD(NOW(), INTERVAL 1 HOUR)
             WHERE `idUsuario` = :id'
        );
        $stmt->bindValue(':token', hash('sha256', $token));
        $stmt->bindValue(':id', $usuario['idUsuario'], PDO::PARAM_INT);
        $stmt->execute();

        return $token;
    }

    /**
     * Valida un token de restablecimiento (no vencido) y devuelve el idUsuario, o null si es inválido.
     */
    public function validarTokenReset(string $token): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idUsuario` FROM `usuario`
             WHERE `resetToken` = :token AND `resetExpira` > NOW() AND `activo` = 1"
        );
        $stmt->bindValue(':token', hash('sha256', $token));
        $stmt->execute();
        $id = $stmt->fetchColumn();

        return $id !== false ? (int)$id : null;
    }

    /**
     * Devuelve los funcionarios que todavía no tienen cuenta de acceso (para el selector al crear un usuario).
     */
    public function funcionariosSinCuenta(): array
    {
        return $this->pdo->query(
            "SELECT f.`documentoFuncionario`, CONCAT(f.`apellidos`, ', ', f.`nombres`) AS nombreCompleto, f.`email`
             FROM `funcionario` f
             LEFT JOIN `usuario` u ON u.`documentoFuncionario` = f.`documentoFuncionario`
             WHERE u.`idUsuario` IS NULL
             ORDER BY f.`apellidos`, f.`nombres`"
        )->fetchAll();
    }
}
