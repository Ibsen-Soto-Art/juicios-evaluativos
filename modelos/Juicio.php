<?php
/**
 * Juicio.php — Modelo de datos para la tabla `juicioEvaluacion`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Juicio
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
        $joins  = '';

        if (!empty($filtros['estado'])) {
            $where[]           = 'j.`estadoJuicio` = :estado';
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['aprendiz'])) {
            $like = '%' . $filtros['aprendiz'] . '%';
            $where[]               = '(a.`nombres` LIKE :apr1 OR a.`apellidos` LIKE :apr2 OR a.`documentoAprendiz` LIKE :apr3)';
            $params[':apr1']       = $like;
            $params[':apr2']       = $like;
            $params[':apr3']       = $like;
        }

        if (!empty($filtros['competencia'])) {
            $where[]                = 'c.`idCompetencia` = :competencia';
            $params[':competencia'] = (int)$filtros['competencia'];
        }

        if (!empty($filtros['funcionario'])) {
            $where[]                = 'j.`documentoFuncionario` = :funcionario';
            $params[':funcionario'] = $filtros['funcionario'];
        }

        if (!empty($filtros['ficha'])) {
            // INNER JOIN solo cuando el filtro está activo para evitar filas nulas
            $joins              .= ' INNER JOIN `detalleFormacion` df
                                        ON df.`documentoAprendiz` = j.`documentoAprendiz`
                                       AND df.`numeroFicha` = :ficha';
            $params[':ficha']    = $filtros['ficha'];
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT
                    j.`idJuicioEvaluacion`,
                    j.`estadoJuicio`,
                    j.`fechaHoraJuicio`,
                    j.`observacion`,
                    j.`documentoAprendiz`,
                    j.`documentoFuncionario`,
                    CONCAT(a.`nombres`, ' ', a.`apellidos`)  AS nombreAprendiz,
                    CONCAT(f.`nombres`, ' ', f.`apellidos`)  AS nombreFuncionario,
                    ra.`idResultadoAprendizaje`,
                    ra.`codigoResultado`,
                    ra.`nombreResultadoAprendizaje`,
                    c.`idCompetencia`,
                    c.`codigoCompetencia`,
                    c.`nombreCompetencia`
                FROM `juicioEvaluacion` j
                INNER JOIN `aprendiz`            a  ON a.`documentoAprendiz`       = j.`documentoAprendiz`
                INNER JOIN `funcionario`          f  ON f.`documentoFuncionario`    = j.`documentoFuncionario`
                INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
                INNER JOIN `competencia`          c  ON c.`idCompetencia`           = ra.`idCompetencia`
                {$joins}
                WHERE {$condicion}
                GROUP BY j.`idJuicioEvaluacion`
                ORDER BY j.`fechaHoraJuicio` DESC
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
        $joins  = '';

        if (!empty($filtros['estado'])) {
            $where[]           = 'j.`estadoJuicio` = :estado';
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['aprendiz'])) {
            $like            = '%' . $filtros['aprendiz'] . '%';
            $where[]         = '(a.`nombres` LIKE :apr1 OR a.`apellidos` LIKE :apr2 OR a.`documentoAprendiz` LIKE :apr3)';
            $params[':apr1'] = $like;
            $params[':apr2'] = $like;
            $params[':apr3'] = $like;
        }

        if (!empty($filtros['competencia'])) {
            $where[]                = 'c.`idCompetencia` = :competencia';
            $params[':competencia'] = (int)$filtros['competencia'];
        }

        if (!empty($filtros['funcionario'])) {
            $where[]                = 'j.`documentoFuncionario` = :funcionario';
            $params[':funcionario'] = $filtros['funcionario'];
        }

        if (!empty($filtros['ficha'])) {
            $joins            .= ' INNER JOIN `detalleFormacion` df
                                       ON df.`documentoAprendiz` = j.`documentoAprendiz`
                                      AND df.`numeroFicha` = :ficha';
            $params[':ficha'] = $filtros['ficha'];
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT j.`idJuicioEvaluacion`)
                FROM `juicioEvaluacion` j
                INNER JOIN `aprendiz`            a  ON a.`documentoAprendiz`       = j.`documentoAprendiz`
                INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
                INNER JOIN `competencia`          c  ON c.`idCompetencia`           = ra.`idCompetencia`
                {$joins}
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
            "SELECT
                 j.*,
                 CONCAT(a.`nombres`, ' ', a.`apellidos`)  AS nombreAprendiz,
                 CONCAT(f.`nombres`, ' ', f.`apellidos`)  AS nombreFuncionario,
                 ra.`codigoResultado`,
                 ra.`nombreResultadoAprendizaje`,
                 c.`idCompetencia`,
                 c.`codigoCompetencia`,
                 c.`nombreCompetencia`
             FROM `juicioEvaluacion` j
             INNER JOIN `aprendiz`            a  ON a.`documentoAprendiz`       = j.`documentoAprendiz`
             INNER JOIN `funcionario`          f  ON f.`documentoFuncionario`    = j.`documentoFuncionario`
             INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
             INNER JOIN `competencia`          c  ON c.`idCompetencia`           = ra.`idCompetencia`
             WHERE j.`idJuicioEvaluacion` = :id"
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    public function crear(array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `juicioEvaluacion`
                 (`documentoAprendiz`, `idResultadoAprendizaje`, `documentoFuncionario`,
                  `estadoJuicio`, `fechaHoraJuicio`, `observacion`)
             VALUES
                 (:aprendiz, :resultado, :funcionario, :estado, :fecha, :observacion)"
        );
        $stmt->bindValue(':aprendiz',    $datos['documentoAprendiz']);
        $stmt->bindValue(':resultado',   (int)$datos['idResultadoAprendizaje'], PDO::PARAM_INT);
        $stmt->bindValue(':funcionario', $datos['documentoFuncionario']);
        $stmt->bindValue(':estado',      $datos['estadoJuicio']);
        $stmt->bindValue(':fecha',       $datos['fechaHoraJuicio'] ?: date('Y-m-d H:i:s'));
        $stmt->bindValue(':observacion', $datos['observacion'] ?? null);

        return $stmt->execute();
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `juicioEvaluacion`
             SET `documentoAprendiz`      = :aprendiz,
                 `idResultadoAprendizaje` = :resultado,
                 `documentoFuncionario`   = :funcionario,
                 `estadoJuicio`           = :estado,
                 `fechaHoraJuicio`        = :fecha,
                 `observacion`            = :observacion
             WHERE `idJuicioEvaluacion` = :id"
        );
        $stmt->bindValue(':aprendiz',    $datos['documentoAprendiz']);
        $stmt->bindValue(':resultado',   (int)$datos['idResultadoAprendizaje'], PDO::PARAM_INT);
        $stmt->bindValue(':funcionario', $datos['documentoFuncionario']);
        $stmt->bindValue(':estado',      $datos['estadoJuicio']);
        $stmt->bindValue(':fecha',       $datos['fechaHoraJuicio'] ?: date('Y-m-d H:i:s'));
        $stmt->bindValue(':observacion', $datos['observacion'] ?? null);
        $stmt->bindValue(':id',          $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM `juicioEvaluacion` WHERE `idJuicioEvaluacion` = :id'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        return $stmt->execute();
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
     * Importación masiva desde CSV.
     * Columnas: documentoAprendiz, codigoResultado, documentoFuncionario, estadoJuicio, fechaHoraJuicio, observacion
     *
     * @return array{insertados:int,duplicados:int,errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        // Mapa codigoResultado → idResultadoAprendizaje
        $mapaResultado = [];
        $rows = $this->pdo->query('SELECT `idResultadoAprendizaje`, `codigoResultado` FROM `resultadoAprendizaje`')->fetchAll();
        foreach ($rows as $r) {
            $mapaResultado[trim($r['codigoResultado'])] = (int)$r['idResultadoAprendizaje'];
        }

        // Aprendices existentes
        $aprendicesOk = [];
        foreach ($this->pdo->query('SELECT `documentoAprendiz` FROM `aprendiz`')->fetchAll(\PDO::FETCH_COLUMN) as $d) {
            $aprendicesOk[$d] = true;
        }

        // Funcionarios existentes
        $funcionariosOk = [];
        foreach ($this->pdo->query('SELECT `documentoFuncionario` FROM `funcionario`')->fetchAll(\PDO::FETCH_COLUMN) as $d) {
            $funcionariosOk[$d] = true;
        }

        $estadosValidos = ['Aprobado', 'Por evaluar', 'No Aprobado'];
        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $linea      = $i + 2;
            $docApr     = trim($fila['documentoAprendiz']    ?? '');
            $codRes     = trim($fila['codigoResultado']      ?? '');
            $docFun     = trim($fila['documentoFuncionario'] ?? '');
            $estado     = trim($fila['estadoJuicio']         ?? '');
            $fecha      = trim($fila['fechaHoraJuicio']      ?? '');
            $observacion= trim($fila['observacion']          ?? '');

            if ($docApr === '') { $errores[$linea] = 'documentoAprendiz vacío.'; continue; }
            if (!isset($aprendicesOk[$docApr])) { $errores[$linea] = "Aprendiz no encontrado: «{$docApr}»."; continue; }
            if ($codRes === '' || !isset($mapaResultado[$codRes])) { $errores[$linea] = "Código de resultado no encontrado: «{$codRes}»."; continue; }
            if ($docFun === '') { $errores[$linea] = 'documentoFuncionario vacío.'; continue; }
            if (!isset($funcionariosOk[$docFun])) { $errores[$linea] = "Funcionario no encontrado: «{$docFun}»."; continue; }
            if (!in_array($estado, $estadosValidos, true)) { $errores[$linea] = "Estado inválido: «{$estado}». Válidos: " . implode(', ', $estadosValidos); continue; }

            // Fecha: aceptar Y-m-d o Y-m-d H:i:s; default = ahora
            $fechaFinal = date('Y-m-d H:i:s');
            if ($fecha !== '') {
                $dt = DateTime::createFromFormat('Y-m-d H:i:s', $fecha)
                    ?: DateTime::createFromFormat('Y-m-d', $fecha);
                if ($dt) {
                    $fechaFinal = $dt->format('Y-m-d H:i:s');
                } else {
                    $errores[$linea] = "Formato de fecha inválido: «{$fecha}». Use YYYY-MM-DD."; continue;
                }
            }

            // Duplicado: mismo aprendiz + mismo resultado
            $chk = $this->pdo->prepare(
                'SELECT COUNT(*) FROM `juicioEvaluacion` WHERE `documentoAprendiz`=:a AND `idResultadoAprendizaje`=:r'
            );
            $chk->execute([':a' => $docApr, ':r' => $mapaResultado[$codRes]]);
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            try {
                $this->crear([
                    'documentoAprendiz'      => $docApr,
                    'idResultadoAprendizaje' => $mapaResultado[$codRes],
                    'documentoFuncionario'   => $docFun,
                    'estadoJuicio'           => $estado,
                    'fechaHoraJuicio'        => $fechaFinal,
                    'observacion'            => $observacion !== '' ? $observacion : null,
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$linea] = $e->getMessage();
            }
        }
        return compact('insertados', 'duplicados', 'errores');
    }

    /** Estados válidos del juicio para selectores. */
    public function estados(): array
    {
        return ['Aprobado', 'Por evaluar', 'No Aprobado'];
    }

    /**
     * Aprendices para selector, con búsqueda opcional.
     * Devuelve documento + nombre completo.
     */
    public function aprendicesParaSelector(string $busqueda = ''): array
    {
        if ($busqueda !== '') {
            $stmt = $this->pdo->prepare(
                "SELECT `documentoAprendiz`,
                        CONCAT(`apellidos`, ', ', `nombres`) AS nombreCompleto
                 FROM `aprendiz`
                 WHERE `nombres` LIKE :b1 OR `apellidos` LIKE :b2 OR `documentoAprendiz` LIKE :b3
                 ORDER BY `apellidos`, `nombres`
                 LIMIT 100"
            );
            $like = '%' . $busqueda . '%';
            $stmt->bindValue(':b1', $like);
            $stmt->bindValue(':b2', $like);
            $stmt->bindValue(':b3', $like);
            $stmt->execute();
        } else {
            $stmt = $this->pdo->query(
                "SELECT `documentoAprendiz`,
                        CONCAT(`apellidos`, ', ', `nombres`) AS nombreCompleto
                 FROM `aprendiz`
                 ORDER BY `apellidos`, `nombres`"
            );
        }

        return $stmt->fetchAll();
    }

    /**
     * Competencias disponibles para el selector en cascada del formulario.
     */
    public function competenciasParaSelector(): array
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

    /**
     * Resultados de aprendizaje filtrados por competencia (para carga dinámica).
     */
    public function resultadosPorCompetencia(int $idCompetencia): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idResultadoAprendizaje`,
                    CONCAT(`codigoResultado`, ' — ', `nombreResultadoAprendizaje`) AS etiqueta
             FROM `resultadoAprendizaje`
             WHERE `idCompetencia` = :id
             ORDER BY `codigoResultado`"
        );
        $stmt->bindValue(':id', $idCompetencia, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Funcionarios para selector.
     */
    public function funcionariosParaSelector(): array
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
