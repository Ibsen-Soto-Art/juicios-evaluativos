<?php
/**
 * Funcionario.php — Modelo de datos para la tabla `funcionario`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Funcionario
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    /**
     * Lista todos los funcionarios con join a tipo de documento.
     */
    public function listar(array $filtros = [], int $pagina = 1, int $porPagina = 20): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(f.`nombres` LIKE :bq1 OR f.`apellidos` LIKE :bq2 OR f.`documentoFuncionario` LIKE :bq3 OR f.`email` LIKE :bq4 OR f.`cargo` LIKE :bq5)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
            $params[':bq3']  = $like;
            $params[':bq4']  = $like;
            $params[':bq5']  = $like;
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT
                    f.`documentoFuncionario`,
                    f.`nombres`,
                    f.`apellidos`,
                    f.`email`,
                    f.`cargo`,
                    f.`idTipoDocumento`,
                    td.`sigla`  AS tipoDocumento,
                    td.`nombre` AS nombreTipoDocumento
                FROM `funcionario` f
                INNER JOIN `tipoDocumento` td ON td.`idTipoDocumento` = f.`idTipoDocumento`
                WHERE {$condicion}
                ORDER BY f.`apellidos`, f.`nombres`
                LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,    PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Cuenta el total con los mismos filtros (para paginación).
     */
    public function contarTotal(array $filtros = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(f.`nombres` LIKE :bq1 OR f.`apellidos` LIKE :bq2 OR f.`documentoFuncionario` LIKE :bq3 OR f.`email` LIKE :bq4 OR f.`cargo` LIKE :bq5)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
            $params[':bq3']  = $like;
            $params[':bq4']  = $like;
            $params[':bq5']  = $like;
        }

        $condicion = implode(' AND ', $where);

        $sql  = "SELECT COUNT(*) FROM `funcionario` f WHERE {$condicion}";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    /**
     * Devuelve un funcionario por su documento.
     */
    public function obtenerPorId(string $documento): array|false
    {
        $sql = "SELECT
                    f.*,
                    td.`sigla`  AS tipoDocumento,
                    td.`nombre` AS nombreTipoDocumento
                FROM `funcionario` f
                INNER JOIN `tipoDocumento` td ON td.`idTipoDocumento` = f.`idTipoDocumento`
                WHERE f.`documentoFuncionario` = :documento";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Inserta un nuevo funcionario.
     */
    public function crear(array $datos): bool
    {
        $sql = "INSERT INTO `funcionario`
                    (`documentoFuncionario`, `idTipoDocumento`, `nombres`, `apellidos`, `email`, `cargo`)
                VALUES
                    (:documento, :tipoDoc, :nombres, :apellidos, :email, :cargo)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $datos['documentoFuncionario']);
        $stmt->bindValue(':tipoDoc',   (int)$datos['idTipoDocumento'], PDO::PARAM_INT);
        $stmt->bindValue(':nombres',   $datos['nombres']);
        $stmt->bindValue(':apellidos', $datos['apellidos']);
        $stmt->bindValue(':email',     $datos['email']);
        $stmt->bindValue(':cargo',     $datos['cargo'] ?? null);

        return $stmt->execute();
    }

    /**
     * Actualiza los datos de un funcionario.
     */
    public function actualizar(string $documento, array $datos): bool
    {
        $sql = "UPDATE `funcionario`
                SET `idTipoDocumento` = :tipoDoc,
                    `nombres`         = :nombres,
                    `apellidos`       = :apellidos,
                    `email`           = :email,
                    `cargo`           = :cargo
                WHERE `documentoFuncionario` = :documento";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':tipoDoc',   (int)$datos['idTipoDocumento'], PDO::PARAM_INT);
        $stmt->bindValue(':nombres',   $datos['nombres']);
        $stmt->bindValue(':apellidos', $datos['apellidos']);
        $stmt->bindValue(':email',     $datos['email']);
        $stmt->bindValue(':cargo',     $datos['cargo'] ?? null);
        $stmt->bindValue(':documento', $documento);

        return $stmt->execute();
    }

    /**
     * Elimina un funcionario. Verifica que no tenga juicios asociados antes de borrar.
     */
    public function eliminar(string $documento): array
    {
        // Verificar dependencias
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `documentoFuncionario` = :doc'
        );
        $stmt->bindValue(':doc', $documento);
        $stmt->execute();
        $totalJuicios = (int)$stmt->fetchColumn();

        if ($totalJuicios > 0) {
            return [
                'ok'      => false,
                'mensaje' => "No se puede eliminar: este funcionario tiene {$totalJuicios} juicio(s) evaluativo(s) registrado(s).",
            ];
        }

        $stmt = $this->pdo->prepare(
            'DELETE FROM `funcionario` WHERE `documentoFuncionario` = :doc'
        );
        $stmt->bindValue(':doc', $documento);
        $stmt->execute();

        return ['ok' => true, 'mensaje' => ''];
    }

    /** @return array{eliminados:int, errores:int} */
    public function eliminarLote(array $ids): array
    {
        $eliminados = 0;
        $errores    = 0;
        foreach ($ids as $id) {
            try {
                $res = $this->eliminar((string)$id);
                $res['ok'] ? $eliminados++ : $errores++;
            } catch (Exception) {
                $errores++;
            }
        }
        return compact('eliminados', 'errores');
    }

    /**
     * Importación masiva desde CSV.
     * Columnas esperadas: tipoDocumento (sigla), documentoFuncionario, nombres, apellidos, email, cargo
     *
     * @param  array[] $filas  Cada elemento es un array asociativo con las claves del encabezado CSV.
     * @return array{insertados:int, duplicados:int, errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        // Cargar mapa sigla → idTipoDocumento
        $mapaDoc = [];
        $rows = $this->pdo->query('SELECT `idTipoDocumento`, `sigla` FROM `tipoDocumento`')->fetchAll();
        foreach ($rows as $r) {
            $mapaDoc[strtoupper(trim($r['sigla']))] = (int)$r['idTipoDocumento'];
        }

        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $numFila = $i + 2; // fila 1 = encabezado

            $sigla     = strtoupper(trim($fila['tipoDocumento'] ?? ''));
            $documento = trim($fila['documentoFuncionario'] ?? '');
            $nombres   = trim($fila['nombres']   ?? '');
            $apellidos = trim($fila['apellidos'] ?? '');
            $email     = trim($fila['email']     ?? '');
            $cargo     = trim($fila['cargo']     ?? '');

            // Validaciones básicas
            if ($documento === '') { $errores[$numFila] = 'El número de documento está vacío.'; continue; }
            if (!preg_match('/^\d{5,15}$/', $documento)) { $errores[$numFila] = "Documento inválido: «{$documento}»."; continue; }
            if ($nombres   === '') { $errores[$numFila] = 'El campo nombres está vacío.';   continue; }
            if ($apellidos === '') { $errores[$numFila] = 'El campo apellidos está vacío.'; continue; }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errores[$numFila] = "Correo inválido: «{$email}»."; continue;
            }
            if ($sigla === '' || !isset($mapaDoc[$sigla])) {
                $errores[$numFila] = "Tipo de documento desconocido: «{$sigla}»."; continue;
            }

            // Verificar duplicado por documento
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM `funcionario` WHERE `documentoFuncionario` = :d');
            $chk->bindValue(':d', $documento);
            $chk->execute();
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            try {
                $this->crear([
                    'documentoFuncionario' => $documento,
                    'idTipoDocumento'      => $mapaDoc[$sigla],
                    'nombres'              => $nombres,
                    'apellidos'            => $apellidos,
                    'email'                => $email,
                    'cargo'                => $cargo !== '' ? $cargo : null,
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$numFila] = 'Error al insertar: ' . $e->getMessage();
            }
        }

        return compact('insertados', 'duplicados', 'errores');
    }

    /**
     * Devuelve todos los tipos de documento para selectores.
     */
    public function tiposDocumento(): array
    {
        return $this->pdo
            ->query('SELECT `idTipoDocumento`, `nombre`, `sigla` FROM `tipoDocumento` ORDER BY `nombre`')
            ->fetchAll();
    }

    /**
     * Lista todos los funcionarios en formato compacto para selectores.
     */
    public function listarParaSelector(): array
    {
        return $this->pdo
            ->query(
                "SELECT `documentoFuncionario`,
                        CONCAT(`apellidos`, ', ', `nombres`) AS nombreCompleto,
                        `cargo`
                 FROM `funcionario`
                 ORDER BY `apellidos`, `nombres`"
            )
            ->fetchAll();
    }
}
