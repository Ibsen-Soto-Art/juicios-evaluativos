<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

class ProgramaFormacion
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    public static function nivelesValidos(): array
    {
        return ['Técnico', 'Tecnólogo', 'Especialización Tecnológica', 'Operario', 'Auxiliar'];
    }

    public function listar(string $busqueda = '', string $nivel = ''): array
    {
        $sql = "SELECT p.idPrograma, p.codigoPrograma, p.nombrePrograma, p.nivel,
                       COUNT(DISTINCT f.numeroFicha)   AS totalFichas,
                       COUNT(DISTINCT c.idCompetencia) AS totalCompetencias
                FROM programaFormacion p
                LEFT JOIN ficha       f ON f.idPrograma = p.idPrograma
                LEFT JOIN competencia c ON c.idPrograma = p.idPrograma
                WHERE 1=1";
        $params = [];

        if ($busqueda !== '') {
            $like            = '%' . $busqueda . '%';
            $sql            .= " AND (p.nombrePrograma LIKE :bq1 OR p.codigoPrograma LIKE :bq2)";
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }
        if ($nivel !== '') {
            $sql .= " AND p.nivel = :nivel";
            $params[':nivel'] = $nivel;
        }

        $sql .= " GROUP BY p.idPrograma ORDER BY p.nombrePrograma ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM programaFormacion WHERE idPrograma = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila !== false ? $fila : null;
    }

    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO programaFormacion (codigoPrograma, nombrePrograma, nivel)
             VALUES (:codigo, :nombre, :nivel)"
        );
        $stmt->execute([
            ':codigo' => trim($datos['codigo']),
            ':nombre' => trim($datos['nombre']),
            ':nivel'  => $datos['nivel'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE programaFormacion
             SET codigoPrograma = :codigo, nombrePrograma = :nombre, nivel = :nivel
             WHERE idPrograma = :id"
        );
        $stmt->execute([
            ':codigo' => trim($datos['codigo']),
            ':nombre' => trim($datos['nombre']),
            ':nivel'  => $datos['nivel'],
            ':id'     => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM ficha       WHERE idPrograma = :id1) AS fichas,
                (SELECT COUNT(*) FROM competencia WHERE idPrograma = :id2) AS competencias"
        );
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        $refs = $stmt->fetch();

        if ((int)$refs['fichas'] > 0) {
            throw new RuntimeException(
                "No se puede eliminar: el programa tiene {$refs['fichas']} ficha(s) asociada(s)."
            );
        }
        if ((int)$refs['competencias'] > 0) {
            throw new RuntimeException(
                "No se puede eliminar: el programa tiene {$refs['competencias']} competencia(s) asociada(s)."
            );
        }

        $stmt = $this->pdo->prepare("DELETE FROM programaFormacion WHERE idPrograma = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @return array{eliminados:int, errores:int} */
    public function eliminarLote(array $ids): array
    {
        $eliminados = 0;
        $errores    = 0;
        foreach ($ids as $id) {
            try {
                if ($this->eliminar((int)$id)) {
                    $eliminados++;
                } else {
                    $errores++;
                }
            } catch (Exception) {
                $errores++;
            }
        }
        return compact('eliminados', 'errores');
    }

    /** @return array{insertados:int,duplicados:int,errores:array<int,string>} */
    public function importarLote(array $filas): array
    {
        $insertados = 0;
        $duplicados = 0;
        $errores    = [];
        $nivelesOk  = self::nivelesValidos();

        foreach ($filas as $i => $fila) {
            $fila   = array_map('trim', array_map('strval', $fila));
            $linea  = $i + 2;
            $codigo = $fila['codigoPrograma'] ?? '';
            $nombre = $fila['nombrePrograma'] ?? '';
            $nivel  = $fila['nivel']          ?? '';

            if ($codigo === '') { $errores[$linea] = 'codigoPrograma vacío.'; continue; }
            if ($nombre === '') { $errores[$linea] = 'nombrePrograma vacío.'; continue; }
            if (!in_array($nivel, $nivelesOk, true)) {
                $errores[$linea] = "Nivel inválido: \"$nivel\". Válidos: " . implode(', ', $nivelesOk);
                continue;
            }
            if ($this->existeNombre($nombre)) { $duplicados++; continue; }

            try {
                $this->crear(['codigo' => $codigo, 'nombre' => $nombre, 'nivel' => $nivel]);
                $insertados++;
            } catch (Exception $e) {
                $errores[$linea] = $e->getMessage();
            }
        }
        return compact('insertados', 'duplicados', 'errores');
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $sql    = "SELECT COUNT(*) FROM programaFormacion WHERE nombrePrograma = :nombre";
        $params = [':nombre' => trim($nombre)];

        if ($excluirId !== null) {
            $sql .= " AND idPrograma <> :excluirId";
            $params[':excluirId'] = $excluirId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
