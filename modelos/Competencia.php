<?php
/**
 * Competencia.php — Modelo de datos para la tabla `competencia`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Competencia
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    public function listar(array $filtros = [], int $pagina = 1, int $porPagina = 20): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(c.`nombreCompetencia` LIKE :bq1 OR c.`codigoCompetencia` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'c.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT
                    c.`idCompetencia`,
                    c.`codigoCompetencia`,
                    c.`nombreCompetencia`,
                    c.`idPrograma`,
                    pf.`nombrePrograma`,
                    pf.`nivel`,
                    COUNT(ra.`idResultadoAprendizaje`) AS totalResultados
                FROM `competencia` c
                INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = c.`idPrograma`
                LEFT  JOIN `resultadoAprendizaje` ra ON ra.`idCompetencia` = c.`idCompetencia`
                WHERE {$condicion}
                GROUP BY c.`idCompetencia`, c.`codigoCompetencia`, c.`nombreCompetencia`,
                         c.`idPrograma`, pf.`nombrePrograma`, pf.`nivel`
                ORDER BY pf.`nombrePrograma`, c.`codigoCompetencia`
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

    public function contarTotal(array $filtros = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(c.`nombreCompetencia` LIKE :bq1 OR c.`codigoCompetencia` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'c.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `competencia` c WHERE ' . implode(' AND ', $where)
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    public function obtenerPorId(int $id): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, pf.`nombrePrograma`, pf.`nivel`
             FROM `competencia` c
             INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = c.`idPrograma`
             WHERE c.`idCompetencia` = :id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function crear(array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `competencia` (`codigoCompetencia`, `nombreCompetencia`, `idPrograma`)
             VALUES (:codigo, :nombre, :programa)"
        );
        $stmt->bindValue(':codigo',   $datos['codigoCompetencia']);
        $stmt->bindValue(':nombre',   $datos['nombreCompetencia']);
        $stmt->bindValue(':programa', (int)$datos['idPrograma'], PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `competencia`
             SET `codigoCompetencia` = :codigo,
                 `nombreCompetencia` = :nombre,
                 `idPrograma`        = :programa
             WHERE `idCompetencia` = :id"
        );
        $stmt->bindValue(':codigo',   $datos['codigoCompetencia']);
        $stmt->bindValue(':nombre',   $datos['nombreCompetencia']);
        $stmt->bindValue(':programa', (int)$datos['idPrograma'], PDO::PARAM_INT);
        $stmt->bindValue(':id',       $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function eliminar(int $id): array
    {
        // Verificar resultados de aprendizaje asociados
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `resultadoAprendizaje` WHERE `idCompetencia` = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $totalRA = (int)$stmt->fetchColumn();

        if ($totalRA > 0) {
            return [
                'ok'      => false,
                'mensaje' => "No se puede eliminar: la competencia tiene {$totalRA} resultado(s) de aprendizaje asociado(s).",
            ];
        }

        $stmt = $this->pdo->prepare('DELETE FROM `competencia` WHERE `idCompetencia` = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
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
                $res = $this->eliminar((int)$id);
                $res['ok'] ? $eliminados++ : $errores++;
            } catch (Exception) {
                $errores++;
            }
        }
        return compact('eliminados', 'errores');
    }

    /**
     * Importación masiva desde CSV.
     * Columnas esperadas: codigoCompetencia, nombreCompetencia, codigoPrograma
     *
     * @param  array[] $filas
     * @return array{insertados:int, duplicados:int, errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        // Mapa codigoPrograma → idPrograma
        $mapaPrograma = [];
        $rows = $this->pdo->query('SELECT `idPrograma`, `codigoPrograma` FROM `programaFormacion`')->fetchAll();
        foreach ($rows as $r) {
            $mapaPrograma[trim($r['codigoPrograma'])] = (int)$r['idPrograma'];
        }

        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $numFila = $i + 2;

            $codigo      = trim($fila['codigoCompetencia']  ?? '');
            $nombre      = trim($fila['nombreCompetencia']  ?? '');
            $codPrograma = trim($fila['codigoPrograma']     ?? '');

            if ($codigo  === '') { $errores[$numFila] = 'El código de competencia está vacío.';     continue; }
            if ($nombre  === '') { $errores[$numFila] = 'El nombre de competencia está vacío.';    continue; }
            if ($codPrograma === '' || !isset($mapaPrograma[$codPrograma])) {
                $errores[$numFila] = "Código de programa no encontrado: «{$codPrograma}»."; continue;
            }

            // Verificar duplicado por código dentro del mismo programa
            $chk = $this->pdo->prepare(
                'SELECT COUNT(*) FROM `competencia` WHERE `codigoCompetencia` = :c AND `idPrograma` = :p'
            );
            $chk->bindValue(':c', $codigo);
            $chk->bindValue(':p', $mapaPrograma[$codPrograma], \PDO::PARAM_INT);
            $chk->execute();
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            try {
                $this->crear([
                    'codigoCompetencia' => $codigo,
                    'nombreCompetencia' => $nombre,
                    'idPrograma'        => $mapaPrograma[$codPrograma],
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$numFila] = 'Error al insertar: ' . $e->getMessage();
            }
        }

        return compact('insertados', 'duplicados', 'errores');
    }

    /** Programas de formación para selectores. */
    public function programas(): array
    {
        return $this->pdo
            ->query('SELECT `idPrograma`, `nombrePrograma`, `nivel` FROM `programaFormacion` ORDER BY `nombrePrograma`')
            ->fetchAll();
    }

    /** Lista compacta para selectores en otros módulos. */
    public function listarParaSelector(): array
    {
        return $this->pdo
            ->query(
                "SELECT c.`idCompetencia`,
                        CONCAT(c.`codigoCompetencia`, ' — ', c.`nombreCompetencia`) AS etiqueta,
                        c.`idPrograma`
                 FROM `competencia` c
                 ORDER BY c.`codigoCompetencia`"
            )
            ->fetchAll();
    }
}
