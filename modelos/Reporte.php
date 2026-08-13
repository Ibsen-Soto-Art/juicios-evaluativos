<?php
/**
 * Reporte.php — Consultas analíticas para el módulo de reportes
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Reporte
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    /** Total de aprendices inscritos en una ficha. */
    public function totalAprendicesPorFicha(string $numeroFicha): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `detalleFormacion` WHERE `numeroFicha` = :ficha'
        );
        $stmt->bindValue(':ficha', $numeroFicha);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /** Conteo de aprendices agrupados por estado. */
    public function aprendicesPorEstado(): array
    {
        return $this->pdo->query(
            "SELECT ea.`nombreEstado`, COUNT(a.`documentoAprendiz`) AS total
             FROM `estadoAprendiz` ea
             LEFT JOIN `aprendiz` a ON a.`idEstadoAprendiz` = ea.`idEstadoAprendiz`
             GROUP BY ea.`idEstadoAprendiz`, ea.`nombreEstado`
             ORDER BY total DESC"
        )->fetchAll();
    }

    /** Conteo de juicios agrupados por estado. */
    public function juiciosPorEstado(): array
    {
        return $this->pdo->query(
            "SELECT `estadoJuicio`, COUNT(*) AS total
             FROM `juicioEvaluacion`
             GROUP BY `estadoJuicio`
             ORDER BY total DESC"
        )->fetchAll();
    }

    /**
     * Porcentaje de avance de un aprendiz:
     * resultados Aprobados / total de juicios × 100.
     */
    public function avancePorAprendiz(string $documentoAprendiz): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                 COUNT(*)                                                           AS total,
                 SUM(CASE WHEN `estadoJuicio`='Aprobado'    THEN 1 ELSE 0 END)    AS aprobados,
                 SUM(CASE WHEN `estadoJuicio`='No Aprobado' THEN 1 ELSE 0 END)    AS noAprobados,
                 SUM(CASE WHEN `estadoJuicio`='Por evaluar' THEN 1 ELSE 0 END)    AS porEvaluar
             FROM `juicioEvaluacion`
             WHERE `documentoAprendiz` = :doc"
        );
        $stmt->bindValue(':doc', $documentoAprendiz);
        $stmt->execute();
        $fila      = $stmt->fetch();
        $total     = (int)($fila['total']     ?? 0);
        $aprobados = (int)($fila['aprobados'] ?? 0);

        return [
            'total'       => $total,
            'aprobados'   => $aprobados,
            'noAprobados' => (int)($fila['noAprobados'] ?? 0),
            'porEvaluar'  => (int)($fila['porEvaluar']  ?? 0),
            'porcentaje'  => $total > 0 ? round(($aprobados / $total) * 100, 1) : 0.0,
        ];
    }

    /** Tasa de aprobación por competencia (ordenada de mayor a menor). */
    public function aprobacionPorCompetencia(): array
    {
        return $this->pdo->query(
            "SELECT
                 c.`idCompetencia`,
                 c.`codigoCompetencia`,
                 c.`nombreCompetencia`,
                 pf.`nombrePrograma`,
                 COUNT(j.`idJuicioEvaluacion`)                                         AS totalJuicios,
                 SUM(CASE WHEN j.`estadoJuicio`='Aprobado'    THEN 1 ELSE 0 END)       AS aprobados,
                 SUM(CASE WHEN j.`estadoJuicio`='No Aprobado' THEN 1 ELSE 0 END)       AS noAprobados,
                 SUM(CASE WHEN j.`estadoJuicio`='Por evaluar' THEN 1 ELSE 0 END)       AS porEvaluar,
                 ROUND(
                     SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                     / NULLIF(COUNT(j.`idJuicioEvaluacion`), 0) * 100, 1
                 ) AS porcentaje
             FROM `competencia` c
             INNER JOIN `programaFormacion`    pf ON pf.`idPrograma`          = c.`idPrograma`
             INNER JOIN `resultadoAprendizaje` ra ON ra.`idCompetencia`       = c.`idCompetencia`
             INNER JOIN `juicioEvaluacion`     j  ON j.`idResultadoAprendizaje` = ra.`idResultadoAprendizaje`
             GROUP BY c.`idCompetencia`, c.`codigoCompetencia`, c.`nombreCompetencia`, pf.`nombrePrograma`
             ORDER BY porcentaje DESC, totalJuicios DESC"
        )->fetchAll();
    }

    /** Juicios con estado 'Por evaluar' ordenados por fecha ascendente. */
    public function juiciosPendientes(): array
    {
        return $this->pdo->query(
            "SELECT
                 j.`idJuicioEvaluacion`,
                 j.`fechaHoraJuicio`,
                 CONCAT(a.`nombres`, ' ', a.`apellidos`) AS nombreAprendiz,
                 a.`documentoAprendiz`,
                 ra.`codigoResultado`,
                 ra.`nombreResultadoAprendizaje`,
                 c.`nombreCompetencia`,
                 CONCAT(f.`nombres`, ' ', f.`apellidos`) AS nombreFuncionario
             FROM `juicioEvaluacion` j
             INNER JOIN `aprendiz`            a  ON a.`documentoAprendiz`       = j.`documentoAprendiz`
             INNER JOIN `funcionario`          f  ON f.`documentoFuncionario`    = j.`documentoFuncionario`
             INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
             INNER JOIN `competencia`          c  ON c.`idCompetencia`           = ra.`idCompetencia`
             WHERE j.`estadoJuicio` = 'Por evaluar'
             ORDER BY j.`fechaHoraJuicio` ASC
             LIMIT 100"
        )->fetchAll();
    }

    /**
     * Avance por aprendiz con filtros opcionales.
     * Usado en el reporte tabular con exportación CSV.
     */
    public function tablaAvancePorAprendiz(array $filtros = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['ficha'])) {
            $where[]          = 'df.`numeroFicha` = :ficha';
            $params[':ficha'] = $filtros['ficha'];
        }

        if (!empty($filtros['estado'])) {
            $where[]           = 'a.`idEstadoAprendiz` = :estado';
            $params[':estado'] = (int)$filtros['estado'];
        }

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(a.`nombres` LIKE :bq1 OR a.`apellidos` LIKE :bq2 OR a.`documentoAprendiz` LIKE :bq3)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
            $params[':bq3']  = $like;
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT
                    a.`documentoAprendiz`,
                    CONCAT(a.`nombres`, ' ', a.`apellidos`) AS nombreAprendiz,
                    ea.`nombreEstado`                        AS estado,
                    GROUP_CONCAT(DISTINCT df.`numeroFicha` ORDER BY df.`numeroFicha` SEPARATOR ', ') AS fichas,
                    COUNT(j.`idJuicioEvaluacion`)                                       AS totalJuicios,
                    SUM(CASE WHEN j.`estadoJuicio`='Aprobado'    THEN 1 ELSE 0 END)    AS aprobados,
                    SUM(CASE WHEN j.`estadoJuicio`='No Aprobado' THEN 1 ELSE 0 END)    AS noAprobados,
                    SUM(CASE WHEN j.`estadoJuicio`='Por evaluar' THEN 1 ELSE 0 END)    AS porEvaluar,
                    ROUND(
                        SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                        / NULLIF(COUNT(j.`idJuicioEvaluacion`), 0) * 100, 1
                    ) AS porcentaje
                FROM `aprendiz` a
                INNER JOIN `estadoAprendiz`   ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
                LEFT  JOIN `detalleFormacion` df ON df.`documentoAprendiz` = a.`documentoAprendiz`
                LEFT  JOIN `juicioEvaluacion` j  ON j.`documentoAprendiz`  = a.`documentoAprendiz`
                WHERE {$condicion}
                GROUP BY a.`documentoAprendiz`, a.`nombres`, a.`apellidos`, ea.`nombreEstado`
                ORDER BY porcentaje DESC, a.`apellidos`";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** KPIs globales para el dashboard de reportes. */
    public function kpisGlobales(): array
    {
        $row = $this->pdo->query(
            "SELECT
                 (SELECT COUNT(*) FROM `aprendiz`)            AS totalAprendices,
                 (SELECT COUNT(*) FROM `ficha`)               AS totalFichas,
                 (SELECT COUNT(*) FROM `juicioEvaluacion`)    AS totalJuicios,
                 (SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `estadoJuicio`='Aprobado')    AS juiciosAprobados,
                 (SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `estadoJuicio`='Por evaluar') AS juiciosPorEvaluar,
                 (SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `estadoJuicio`='No Aprobado') AS juiciosNoAprobados,
                 (SELECT COUNT(*) FROM `competencia`)         AS totalCompetencias,
                 (SELECT COUNT(*) FROM `funcionario`)         AS totalFuncionarios"
        )->fetch();

        $total = (int)($row['totalJuicios'] ?? 0);
        $aprobados = (int)($row['juiciosAprobados'] ?? 0);
        $row['avancePromedio'] = $total > 0 ? round(($aprobados / $total) * 100, 1) : 0.0;

        return $row;
    }

    /** Fichas para selector de filtros. */
    public function fichasParaSelector(): array
    {
        return $this->pdo->query(
            "SELECT f.`numeroFicha`,
                    CONCAT(f.`numeroFicha`, ' — ', pf.`nombrePrograma`) AS etiqueta
             FROM `ficha` f
             INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
             ORDER BY f.`numeroFicha` DESC"
        )->fetchAll();
    }

    /** Estados de aprendiz para selector. */
    public function estadosAprendiz(): array
    {
        return $this->pdo->query(
            'SELECT `idEstadoAprendiz`, `nombreEstado` FROM `estadoAprendiz` ORDER BY `nombreEstado`'
        )->fetchAll();
    }
}
