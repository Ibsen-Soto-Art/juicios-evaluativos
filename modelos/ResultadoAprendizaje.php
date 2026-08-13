<?php
/**
 * ResultadoAprendizaje.php — Modelo para la tabla `resultadoAprendizaje`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class ResultadoAprendizaje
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
            $where[]         = '(ra.`nombreResultadoAprendizaje` LIKE :bq1 OR ra.`codigoResultado` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['competencia'])) {
            $where[]                = 'ra.`idCompetencia` = :competencia';
            $params[':competencia'] = (int)$filtros['competencia'];
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'c.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT
                    ra.`idResultadoAprendizaje`,
                    ra.`codigoResultado`,
                    ra.`nombreResultadoAprendizaje`,
                    ra.`idCompetencia`,
                    c.`codigoCompetencia`,
                    c.`nombreCompetencia`,
                    pf.`nombrePrograma`,
                    pf.`nivel`
                FROM `resultadoAprendizaje` ra
                INNER JOIN `competencia`      c  ON c.`idCompetencia` = ra.`idCompetencia`
                INNER JOIN `programaFormacion` pf ON pf.`idPrograma`  = c.`idPrograma`
                WHERE {$condicion}
                ORDER BY c.`codigoCompetencia`, ra.`codigoResultado`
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
            $where[]         = '(ra.`nombreResultadoAprendizaje` LIKE :bq1 OR ra.`codigoResultado` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['competencia'])) {
            $where[]                = 'ra.`idCompetencia` = :competencia';
            $params[':competencia'] = (int)$filtros['competencia'];
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'c.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT COUNT(*)
                FROM `resultadoAprendizaje` ra
                INNER JOIN `competencia` c ON c.`idCompetencia` = ra.`idCompetencia`
                WHERE {$condicion}";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    public function obtenerPorId(int $id): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT ra.*,
                    c.`codigoCompetencia`,
                    c.`nombreCompetencia`,
                    c.`idPrograma`,
                    pf.`nombrePrograma`
             FROM `resultadoAprendizaje` ra
             INNER JOIN `competencia`      c  ON c.`idCompetencia` = ra.`idCompetencia`
             INNER JOIN `programaFormacion` pf ON pf.`idPrograma`  = c.`idPrograma`
             WHERE ra.`idResultadoAprendizaje` = :id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function crear(array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `resultadoAprendizaje`
                 (`codigoResultado`, `nombreResultadoAprendizaje`, `idCompetencia`)
             VALUES (:codigo, :nombre, :competencia)"
        );
        $stmt->bindValue(':codigo',      $datos['codigoResultado']);
        $stmt->bindValue(':nombre',      $datos['nombreResultadoAprendizaje']);
        $stmt->bindValue(':competencia', (int)$datos['idCompetencia'], PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `resultadoAprendizaje`
             SET `codigoResultado`             = :codigo,
                 `nombreResultadoAprendizaje`  = :nombre,
                 `idCompetencia`               = :competencia
             WHERE `idResultadoAprendizaje` = :id"
        );
        $stmt->bindValue(':codigo',      $datos['codigoResultado']);
        $stmt->bindValue(':nombre',      $datos['nombreResultadoAprendizaje']);
        $stmt->bindValue(':competencia', (int)$datos['idCompetencia'], PDO::PARAM_INT);
        $stmt->bindValue(':id',          $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function eliminar(int $id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `idResultadoAprendizaje` = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $totalJuicios = (int)$stmt->fetchColumn();

        if ($totalJuicios > 0) {
            return [
                'ok'      => false,
                'mensaje' => "No se puede eliminar: tiene {$totalJuicios} juicio(s) evaluativo(s) asociado(s).",
            ];
        }

        $stmt = $this->pdo->prepare(
            'DELETE FROM `resultadoAprendizaje` WHERE `idResultadoAprendizaje` = :id'
        );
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

    /** @return array{insertados:int,duplicados:int,errores:array<int,string>} */
    public function importarLote(array $filas): array
    {
        // Mapa codigoCompetencia → idCompetencia
        $mapaComp = [];
        $rows = $this->pdo->query('SELECT `idCompetencia`, `codigoCompetencia` FROM `competencia`')->fetchAll();
        foreach ($rows as $r) {
            $mapaComp[trim($r['codigoCompetencia'])] = (int)$r['idCompetencia'];
        }

        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $linea      = $i + 2;
            $codigo     = trim($fila['codigoResultado']            ?? '');
            $nombre     = trim($fila['nombreResultadoAprendizaje'] ?? '');
            $codComp    = trim($fila['codigoCompetencia']          ?? '');

            if ($codigo  === '') { $errores[$linea] = 'codigoResultado vacío.'; continue; }
            if ($nombre  === '') { $errores[$linea] = 'nombreResultadoAprendizaje vacío.'; continue; }
            if (!isset($mapaComp[$codComp])) {
                $errores[$linea] = "Competencia no encontrada: «{$codComp}»."; continue;
            }
            $idComp = $mapaComp[$codComp];

            $chk = $this->pdo->prepare(
                'SELECT COUNT(*) FROM `resultadoAprendizaje` WHERE `codigoResultado`=:c AND `idCompetencia`=:comp'
            );
            $chk->execute([':c' => $codigo, ':comp' => $idComp]);
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            try {
                $this->crear([
                    'codigoResultado'            => $codigo,
                    'nombreResultadoAprendizaje' => $nombre,
                    'idCompetencia'              => $idComp,
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$linea] = $e->getMessage();
            }
        }
        return compact('insertados', 'duplicados', 'errores');
    }

    /**
     * Lista resultados filtrados por competencia para selectores dinámicos (AJAX-ready).
     */
    public function listarPorCompetencia(int $idCompetencia): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idResultadoAprendizaje`,
                    CONCAT(`codigoResultado`, ' — ', `nombreResultadoAprendizaje`) AS etiqueta
             FROM `resultadoAprendizaje`
             WHERE `idCompetencia` = :competencia
             ORDER BY `codigoResultado`"
        );
        $stmt->bindValue(':competencia', $idCompetencia, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** Lista compacta de todas las competencias para selector de filtro. */
    public function competencias(): array
    {
        return $this->pdo
            ->query(
                "SELECT c.`idCompetencia`,
                        CONCAT(c.`codigoCompetencia`, ' — ', c.`nombreCompetencia`) AS etiqueta
                 FROM `competencia` c
                 ORDER BY c.`codigoCompetencia`"
            )
            ->fetchAll();
    }

    /** Programas para selector de filtro. */
    public function programas(): array
    {
        return $this->pdo
            ->query('SELECT `idPrograma`, `nombrePrograma` FROM `programaFormacion` ORDER BY `nombrePrograma`')
            ->fetchAll();
    }
}
