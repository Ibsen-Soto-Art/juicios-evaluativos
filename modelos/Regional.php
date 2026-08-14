<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/conexion.php';

class Regional
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    public function listar(string $busqueda = ''): array
    {
        $sql = "SELECT r.`idRegional`, r.`nombreRegional`, r.`departamento`,
                       COUNT(DISTINCT a.`documentoAprendiz`) AS totalAprendices,
                       COUNT(DISTINCT f.`numeroFicha`)       AS totalFichas
                FROM `regional` r
                LEFT JOIN `aprendiz` a ON a.`idRegional` = r.`idRegional`
                LEFT JOIN `ficha`    f ON f.`idRegional` = r.`idRegional`
                WHERE 1=1";
        $params = [];

        if ($busqueda !== '') {
            $like            = '%' . $busqueda . '%';
            $sql            .= " AND (r.`nombreRegional` LIKE :bq1 OR r.`departamento` LIKE :bq2)";
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        $sql .= " GROUP BY r.`idRegional` ORDER BY r.`nombreRegional` ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `regional` WHERE `idRegional` = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila !== false ? $fila : null;
    }

    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `regional` (`nombreRegional`, `departamento`)
             VALUES (:nombre, :departamento)"
        );
        $stmt->execute([
            ':nombre'       => trim($datos['nombreRegional']),
            ':departamento' => trim($datos['departamento']),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `regional`
             SET `nombreRegional` = :nombre, `departamento` = :departamento
             WHERE `idRegional` = :id"
        );
        $stmt->execute([
            ':nombre'       => trim($datos['nombreRegional']),
            ':departamento' => trim($datos['departamento']),
            ':id'           => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function eliminar(int $id): bool
    {
        // Bloquear si tiene aprendices o fichas asociadas
        $stmt = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM `aprendiz` WHERE `idRegional` = :id1) AS aprendices,
                (SELECT COUNT(*) FROM `ficha`    WHERE `idRegional` = :id2) AS fichas"
        );
        $stmt->execute([':id1' => $id, ':id2' => $id]);
        $refs = $stmt->fetch();

        if ((int)$refs['aprendices'] > 0) {
            throw new RuntimeException(
                "No se puede eliminar: la regional tiene {$refs['aprendices']} aprendiz(ces) asociado(s)."
            );
        }
        if ((int)$refs['fichas'] > 0) {
            throw new RuntimeException(
                "No se puede eliminar: la regional tiene {$refs['fichas']} ficha(s) asociada(s)."
            );
        }

        $stmt = $this->pdo->prepare("DELETE FROM `regional` WHERE `idRegional` = :id");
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

    /**
     * @param  array<array{nombreRegional:string,departamento:string}> $filas
     * @return array{insertados:int,duplicados:int,errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $fila  = array_map('trim', $fila);
            $fila  = array_map('strval', $fila);
            $linea = $i + 2; // fila real en el CSV (encabezado = 1)

            $nombre = $fila['nombreRegional'] ?? '';
            $depto  = $fila['departamento']   ?? '';

            if ($nombre === '') {
                $errores[$linea] = 'El campo nombreRegional está vacío.';
                continue;
            }
            if ($depto === '') {
                $errores[$linea] = 'El campo departamento está vacío.';
                continue;
            }
            if ($this->existeNombre($nombre)) {
                $duplicados++;
                continue;
            }

            try {
                $this->crear(['nombreRegional' => $nombre, 'departamento' => $depto]);
                $insertados++;
            } catch (Exception $e) {
                $errores[$linea] = $e->getMessage();
            }
        }

        return compact('insertados', 'duplicados', 'errores');
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $sql    = "SELECT COUNT(*) FROM `regional` WHERE `nombreRegional` = :nombre";
        $params = [':nombre' => trim($nombre)];

        if ($excluirId !== null) {
            $sql .= " AND `idRegional` <> :excluirId";
            $params[':excluirId'] = $excluirId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }
}
