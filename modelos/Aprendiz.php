<?php
/**
 * Aprendiz.php — Modelo de datos para la tabla `aprendiz`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Aprendiz
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    /**
     * Lista todos los aprendices con joins a catálogos.
     * Soporta filtros opcionales y paginación.
     *
     * @param array $filtros  ['estado' => int, 'ficha' => int|string, 'busqueda' => string]
     * @param int   $pagina   Número de página (desde 1)
     * @param int   $porPagina Registros por página
     */
    public function listar(array $filtros = [], int $pagina = 1, int $porPagina = 20): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['estado'])) {
            $where[]             = 'a.`idEstadoAprendiz` = :estado';
            $params[':estado']   = (int)$filtros['estado'];
        }

        if (!empty($filtros['ficha'])) {
            // df_fil es el join de filtro; puede ser cualquier matrícula, no solo la activa
            $where[]           = 'df_fil.`numeroFicha` = :ficha';
            $params[':ficha']  = $filtros['ficha'];
        }

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(a.`nombres` LIKE :bq1 OR a.`apellidos` LIKE :bq2 OR a.`documentoAprendiz` LIKE :bq3 OR a.`email` LIKE :bq4)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
            $params[':bq3']  = $like;
            $params[':bq4']  = $like;
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT DISTINCT
                    a.`documentoAprendiz`,
                    a.`nombres`,
                    a.`apellidos`,
                    a.`email`,
                    a.`telefono`,
                    td.`sigla`             AS tipoDocumento,
                    ea.`nombreEstado`      AS estado,
                    ea.`idEstadoAprendiz`,
                    r.`nombreRegional`     AS regional,
                    df_act.`numeroFicha`   AS fichaActiva,
                    pf.`nombrePrograma`    AS programaActual
                FROM `aprendiz` a
                INNER JOIN `tipoDocumento`    td      ON td.`idTipoDocumento`    = a.`idTipoDocumento`
                INNER JOIN `estadoAprendiz`   ea      ON ea.`idEstadoAprendiz`   = a.`idEstadoAprendiz`
                LEFT  JOIN `regional`         r       ON r.`idRegional`          = a.`idRegional`
                LEFT  JOIN `detalleFormacion` df_fil  ON df_fil.`documentoAprendiz` = a.`documentoAprendiz`
                LEFT  JOIN `detalleFormacion` df_act  ON df_act.`documentoAprendiz` = a.`documentoAprendiz`
                                                     AND df_act.`fechaSalida` IS NULL
                LEFT  JOIN `ficha`            f_act   ON f_act.`numeroFicha`     = df_act.`numeroFicha`
                LEFT  JOIN `programaFormacion` pf     ON pf.`idPrograma`         = f_act.`idPrograma`
                WHERE {$condicion}
                ORDER BY a.`apellidos`, a.`nombres`
                LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,    PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Cuenta el total de registros con los mismos filtros (para paginación).
     */
    public function contarTotal(array $filtros = []): int
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['estado'])) {
            $where[]           = 'a.`idEstadoAprendiz` = :estado';
            $params[':estado'] = (int)$filtros['estado'];
        }

        if (!empty($filtros['ficha'])) {
            $where[]          = 'df.`numeroFicha` = :ficha';
            $params[':ficha'] = $filtros['ficha'];
        }

        if (!empty($filtros['busqueda'])) {
            $like            = '%' . $filtros['busqueda'] . '%';
            $where[]         = '(a.`nombres` LIKE :bq1 OR a.`apellidos` LIKE :bq2 OR a.`documentoAprendiz` LIKE :bq3 OR a.`email` LIKE :bq4)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
            $params[':bq3']  = $like;
            $params[':bq4']  = $like;
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT a.`documentoAprendiz`)
                FROM `aprendiz` a
                LEFT JOIN `detalleFormacion` df ON df.`documentoAprendiz` = a.`documentoAprendiz`
                WHERE {$condicion}";


        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    /**
     * Devuelve un aprendiz completo con sus catálogos.
     */
    public function obtenerPorId(string $documento): array|false
    {
        $sql = "SELECT
                    a.*,
                    td.`nombre`          AS nombreTipoDocumento,
                    td.`sigla`           AS siglaTipoDocumento,
                    ea.`nombreEstado`    AS estado,
                    r.`nombreRegional`   AS regional
                FROM `aprendiz` a
                INNER JOIN `tipoDocumento`  td ON td.`idTipoDocumento`  = a.`idTipoDocumento`
                INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
                LEFT  JOIN `regional`       r  ON r.`idRegional`        = a.`idRegional`
                WHERE a.`documentoAprendiz` = :documento";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Devuelve las fichas asociadas a un aprendiz.
     */
    public function obtenerFichas(string $documento): array
    {
        $sql = "SELECT
                    f.`numeroFicha`,
                    f.`estadoFicha`,
                    f.`etapa`,
                    f.`jornada`,
                    f.`modalidad`,
                    f.`fechaInicio`,
                    f.`fechaFin`,
                    pf.`nombrePrograma`,
                    pf.`nivel`,
                    r.`nombreRegional`,
                    df.`fechaIngreso`,
                    df.`fechaSalida`
                FROM `detalleFormacion` df
                INNER JOIN `ficha`            f  ON f.`numeroFicha`  = df.`numeroFicha`
                INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
                LEFT  JOIN `regional`          r  ON r.`idRegional`  = f.`idRegional`
                WHERE df.`documentoAprendiz` = :documento
                ORDER BY df.`fechaIngreso` DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Devuelve los juicios de un aprendiz con detalle de competencia y resultado.
     */
    public function obtenerJuicios(string $documento): array
    {
        $sql = "SELECT
                    j.`idJuicioEvaluacion`,
                    j.`estadoJuicio`,
                    j.`fechaHoraJuicio`,
                    j.`observacion`,
                    ra.`codigoResultado`,
                    ra.`nombreResultadoAprendizaje`,
                    c.`codigoCompetencia`,
                    c.`nombreCompetencia`,
                    CONCAT(f.`nombres`, ' ', f.`apellidos`) AS nombreFuncionario
                FROM `juicioEvaluacion` j
                INNER JOIN `resultadoAprendizaje` ra ON ra.`idResultadoAprendizaje` = j.`idResultadoAprendizaje`
                INNER JOIN `competencia`           c  ON c.`idCompetencia`          = ra.`idCompetencia`
                INNER JOIN `funcionario`           f  ON f.`documentoFuncionario`   = j.`documentoFuncionario`
                WHERE j.`documentoAprendiz` = :documento
                ORDER BY c.`nombreCompetencia`, ra.`nombreResultadoAprendizaje`";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Calcula el porcentaje de avance académico de un aprendiz.
     * Avance = resultados Aprobados / total de resultados asignados × 100.
     */
    public function calcularAvance(string $documento): array
    {
        $sql = "SELECT
                    COUNT(*)                                                      AS total,
                    SUM(CASE WHEN j.`estadoJuicio` = 'Aprobado' THEN 1 ELSE 0 END) AS aprobados,
                    SUM(CASE WHEN j.`estadoJuicio` = 'No Aprobado' THEN 1 ELSE 0 END) AS noAprobados,
                    SUM(CASE WHEN j.`estadoJuicio` = 'Por evaluar' THEN 1 ELSE 0 END) AS porEvaluar
                FROM `juicioEvaluacion` j
                WHERE j.`documentoAprendiz` = :documento";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();

        $fila = $stmt->fetch();

        $total     = (int)($fila['total']      ?? 0);
        $aprobados = (int)($fila['aprobados']  ?? 0);

        return [
            'total'       => $total,
            'aprobados'   => $aprobados,
            'noAprobados' => (int)($fila['noAprobados'] ?? 0),
            'porEvaluar'  => (int)($fila['porEvaluar']  ?? 0),
            'porcentaje'  => $total > 0 ? round(($aprobados / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * Retorna la ficha activa del aprendiz (fechaSalida IS NULL), con datos del programa.
     */
    public function obtenerFichaActual(string $documento): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT df.`numeroFicha`, df.`fechaIngreso`,
                    f.`estadoFicha`, f.`etapa`, f.`jornada`, f.`modalidad`,
                    f.`fechaInicio`, f.`fechaFin`,
                    p.`nombrePrograma`, p.`nivel`
             FROM `detalleFormacion` df
             INNER JOIN `ficha`             f ON f.`numeroFicha` = df.`numeroFicha`
             INNER JOIN `programaFormacion` p ON p.`idPrograma`  = f.`idPrograma`
             WHERE df.`documentoAprendiz` = :documento
               AND df.`fechaSalida` IS NULL
             LIMIT 1"
        );
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila !== false ? $fila : null;
    }

    /**
     * Retorna todas las matrículas del aprendiz ordenadas por fechaIngreso DESC.
     */
    public function obtenerHistorialFichas(string $documento): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT df.`numeroFicha`, df.`fechaIngreso`, df.`fechaSalida`,
                    f.`estadoFicha`, f.`etapa`, f.`jornada`, f.`modalidad`,
                    f.`fechaInicio`, f.`fechaFin`,
                    p.`nombrePrograma`, p.`nivel`
             FROM `detalleFormacion` df
             INNER JOIN `ficha`             f ON f.`numeroFicha` = df.`numeroFicha`
             INNER JOIN `programaFormacion` p ON p.`idPrograma`  = f.`idPrograma`
             WHERE df.`documentoAprendiz` = :documento
             ORDER BY df.`fechaIngreso` DESC"
        );
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Crea un aprendiz y lo matricula en una ficha dentro de una transacción atómica.
     * $datos debe incluir 'numeroFicha'.
     */
    public function crear(array $datos): bool
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "INSERT INTO `aprendiz`
                     (`documentoAprendiz`, `idTipoDocumento`, `nombres`, `apellidos`,
                      `email`, `telefono`, `idEstadoAprendiz`, `idRegional`)
                 VALUES
                     (:documento, :tipoDocumento, :nombres, :apellidos,
                      :email, :telefono, :estado, :regional)"
            );
            $stmt->bindValue(':documento',     $datos['documentoAprendiz']);
            $stmt->bindValue(':tipoDocumento', (int)$datos['idTipoDocumento'], PDO::PARAM_INT);
            $stmt->bindValue(':nombres',       $datos['nombres']);
            $stmt->bindValue(':apellidos',     $datos['apellidos']);
            $stmt->bindValue(':email',         $datos['email']);
            $stmt->bindValue(':telefono',      $datos['telefono'] ?? null);
            $stmt->bindValue(':estado',        (int)$datos['idEstadoAprendiz'], PDO::PARAM_INT);
            $stmt->bindValue(':regional',      !empty($datos['idRegional']) ? (int)$datos['idRegional'] : null,
                             PDO::PARAM_INT);
            $stmt->execute();

            $stmt2 = $this->pdo->prepare(
                "INSERT INTO `detalleFormacion`
                     (`documentoAprendiz`, `numeroFicha`, `fechaIngreso`)
                 VALUES (:documento, :ficha, CURDATE())"
            );
            $stmt2->bindValue(':documento', $datos['documentoAprendiz']);
            $stmt2->bindValue(':ficha',     $datos['numeroFicha']);
            $stmt2->execute();

            // Registrar subestado inicial si se proporcionó
            if (!empty($datos['idSubEstado'])) {
                $stmt3 = $this->pdo->prepare(
                    "INSERT INTO `detalleSubEstado`
                         (`documentoAprendiz`, `idSubEstado`, `fechaInicio`)
                     VALUES (:documento, :subEstado, NOW())"
                );
                $stmt3->bindValue(':documento', $datos['documentoAprendiz']);
                $stmt3->bindValue(':subEstado', (int)$datos['idSubEstado'], PDO::PARAM_INT);
                $stmt3->execute();
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e; // La vista captura y muestra mensaje legible
        }
    }

    /**
     * Actualiza un aprendiz. Si se cambia la ficha, cierra la matrícula actual
     * e inserta una nueva dentro de la misma transacción.
     */
    public function actualizar(string $documento, array $datos): bool
    {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "UPDATE `aprendiz`
                 SET `idTipoDocumento`  = :tipoDocumento,
                     `nombres`          = :nombres,
                     `apellidos`        = :apellidos,
                     `email`            = :email,
                     `telefono`         = :telefono,
                     `idEstadoAprendiz` = :estado,
                     `idRegional`       = :regional
                 WHERE `documentoAprendiz` = :documento"
            );
            $stmt->bindValue(':tipoDocumento', (int)$datos['idTipoDocumento'], PDO::PARAM_INT);
            $stmt->bindValue(':nombres',       $datos['nombres']);
            $stmt->bindValue(':apellidos',     $datos['apellidos']);
            $stmt->bindValue(':email',         $datos['email']);
            $stmt->bindValue(':telefono',      $datos['telefono'] ?? null);
            $stmt->bindValue(':estado',        (int)$datos['idEstadoAprendiz'], PDO::PARAM_INT);
            $stmt->bindValue(':regional',      !empty($datos['idRegional']) ? (int)$datos['idRegional'] : null,
                             PDO::PARAM_INT);
            $stmt->bindValue(':documento',     $documento);
            $stmt->execute();

            // Cambio de ficha: cerrar matrícula actual y abrir una nueva
            $nuevaFicha = $datos['numeroFicha'] ?? '';
            if ($nuevaFicha !== '') {
                $fichaActual = $this->obtenerFichaActual($documento);
                $fichaAnterior = $fichaActual['numeroFicha'] ?? '';

                if ($fichaAnterior !== $nuevaFicha) {
                    // Cerrar matrícula activa anterior (si existe)
                    if ($fichaAnterior !== '') {
                        $stmtCierra = $this->pdo->prepare(
                            "UPDATE `detalleFormacion`
                             SET `fechaSalida` = CURDATE()
                             WHERE `documentoAprendiz` = :documento
                               AND `fechaSalida` IS NULL"
                        );
                        $stmtCierra->bindValue(':documento', $documento);
                        $stmtCierra->execute();
                    }

                    // Insertar nueva matrícula
                    $stmtNueva = $this->pdo->prepare(
                        "INSERT INTO `detalleFormacion`
                             (`documentoAprendiz`, `numeroFicha`, `fechaIngreso`)
                         VALUES (:documento, :ficha, CURDATE())"
                    );
                    $stmtNueva->bindValue(':documento', $documento);
                    $stmtNueva->bindValue(':ficha',     $nuevaFicha);
                    $stmtNueva->execute();
                }
            }

            // Cambio de subestado: cerrar el actual y abrir uno nuevo
            $nuevoSubEstado = (int)($datos['idSubEstado'] ?? 0);
            if ($nuevoSubEstado > 0) {
                $subActual   = $this->obtenerSubestadoActual($documento);
                $subAnterior = (int)($subActual['idSubEstado'] ?? 0);

                if ($subAnterior !== $nuevoSubEstado) {
                    // Cerrar subestado activo anterior
                    if ($subAnterior > 0) {
                        $stmtCierraS = $this->pdo->prepare(
                            "UPDATE `detalleSubEstado`
                             SET `fechaFin` = NOW()
                             WHERE `documentoAprendiz` = :documento
                               AND `fechaFin` IS NULL"
                        );
                        $stmtCierraS->bindValue(':documento', $documento);
                        $stmtCierraS->execute();
                    }

                    // Verificar si el nuevo subestado es de tipo traslado
                    $stmtNomSub = $this->pdo->prepare(
                        "SELECT `nombreSubEstado` FROM `subEstado` WHERE `idSubEstado` = :id LIMIT 1"
                    );
                    $stmtNomSub->execute([':id' => $nuevoSubEstado]);
                    $nomSub = strtolower((string)($stmtNomSub->fetchColumn() ?: ''));
                    $esTraslado = str_contains($nomSub, 'raslado');

                    // Obtener regional actual del aprendiz (origen) antes del UPDATE
                    $regionalOrigen  = null;
                    $regionalDestino = null;
                    if ($esTraslado) {
                        $stmtRegAct = $this->pdo->prepare(
                            "SELECT `idRegional` FROM `aprendiz` WHERE `documentoAprendiz` = :doc LIMIT 1"
                        );
                        $stmtRegAct->execute([':doc' => $documento]);
                        $regionalOrigen  = $stmtRegAct->fetchColumn() ?: null;
                        $regionalDestino = !empty($datos['idRegional']) ? (int)$datos['idRegional'] : null;
                    }

                    // Insertar nuevo subestado con historial de regional si aplica
                    $stmtNuevoS = $this->pdo->prepare(
                        "INSERT INTO `detalleSubEstado`
                             (`documentoAprendiz`, `idSubEstado`, `fechaInicio`,
                              `idRegionalOrigen`, `idRegionalDestino`)
                         VALUES (:documento, :subEstado, NOW(), :regOrigen, :regDestino)"
                    );
                    $stmtNuevoS->bindValue(':documento',   $documento);
                    $stmtNuevoS->bindValue(':subEstado',   $nuevoSubEstado, PDO::PARAM_INT);
                    $stmtNuevoS->bindValue(':regOrigen',   $regionalOrigen,  PDO::PARAM_INT);
                    $stmtNuevoS->bindValue(':regDestino',  $regionalDestino, PDO::PARAM_INT);
                    $stmtNuevoS->execute();
                }
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Elimina un aprendiz y sus registros dependientes en cascada.
     * Orden: juicios → detalleSubEstado → detalleFormacion → aprendiz.
     */
    public function eliminar(string $documento): bool
    {
        try {
            $this->pdo->beginTransaction();

            foreach ([
                'DELETE FROM `juicioEvaluacion`  WHERE `documentoAprendiz` = :doc',
                'DELETE FROM `detalleSubEstado`  WHERE `documentoAprendiz` = :doc',
                'DELETE FROM `detalleFormacion`  WHERE `documentoAprendiz` = :doc',
                'DELETE FROM `aprendiz`          WHERE `documentoAprendiz` = :doc',
            ] as $consulta) {
                $stmt = $this->pdo->prepare($consulta);
                $stmt->bindValue(':doc', $documento);
                $stmt->execute();
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('[Aprendiz::eliminar] ' . $e->getMessage());
            return false;
        }
    }

    /** Devuelve los subestados que pertenecen a un estado de aprendiz. */
    public function subestadosPorEstado(int $idEstado): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idSubEstado`, `nombreSubEstado`
             FROM `subEstado`
             WHERE `idEstadoAprendiz` = :idEstado
             ORDER BY `nombreSubEstado`"
        );
        $stmt->bindValue(':idEstado', $idEstado, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Devuelve el subestado activo actual del aprendiz (fechaFin IS NULL). */
    public function obtenerSubestadoActual(string $documento): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ds.`idSubEstado`, s.`nombreSubEstado`, s.`idEstadoAprendiz`
             FROM `detalleSubEstado` ds
             INNER JOIN `subEstado` s ON s.`idSubEstado` = ds.`idSubEstado`
             WHERE ds.`documentoAprendiz` = :documento
               AND ds.`fechaFin` IS NULL
             ORDER BY ds.`fechaInicio` DESC
             LIMIT 1"
        );
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();
        $fila = $stmt->fetch();
        return $fila !== false ? $fila : null;
    }

    /** Devuelve el historial completo de traslados del aprendiz con regionales. */
    public function obtenerHistorialTraslados(string $documento): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT ds.`idDetalleSubEstado`,
                    ds.`fechaInicio`, ds.`fechaFin`, ds.`observacion`,
                    s.`nombreSubEstado`,
                    ro.`nombreRegional`  AS regionalOrigen,
                    ro.`departamento`    AS deptoOrigen,
                    rd.`nombreRegional`  AS regionalDestino,
                    rd.`departamento`    AS deptoDestino
             FROM `detalleSubEstado` ds
             INNER JOIN `subEstado` s  ON s.`idSubEstado`  = ds.`idSubEstado`
             LEFT  JOIN `regional`  ro ON ro.`idRegional`  = ds.`idRegionalOrigen`
             LEFT  JOIN `regional`  rd ON rd.`idRegional`  = ds.`idRegionalDestino`
             WHERE ds.`documentoAprendiz` = :documento
               AND (s.`nombreSubEstado` LIKE '%raslado%')
             ORDER BY ds.`fechaInicio` DESC"
        );
        $stmt->bindValue(':documento', $documento);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Devuelve todos los tipos de documento para selectores. */
    public function tiposDocumento(): array
    {
        return $this->pdo
            ->query('SELECT `idTipoDocumento`, `nombre`, `sigla` FROM `tipoDocumento` ORDER BY `nombre`')
            ->fetchAll();
    }

    /** Devuelve todos los estados de aprendiz para selectores (filtros, listados). */
    public function estadosAprendiz(): array
    {
        return $this->pdo
            ->query('SELECT `idEstadoAprendiz`, `nombreEstado` FROM `estadoAprendiz` ORDER BY `nombreEstado`')
            ->fetchAll();
    }

    /**
     * Devuelve los estados disponibles para los formularios de crear/editar aprendiz,
     * EXCLUYENDO "Trasladado" porque ese estado se gestiona vía subestado dedicado.
     */
    public function estadosParaFormulario(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idEstadoAprendiz`, `nombreEstado`
             FROM `estadoAprendiz`
             WHERE `nombreEstado` <> 'Trasladado'
             ORDER BY `nombreEstado`"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Devuelve el ID del estado "Trasladado" para validación server-side.
     * Retorna 0 si no existe.
     */
    public function idEstadoTrasladado(): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idEstadoAprendiz` FROM `estadoAprendiz`
             WHERE `nombreEstado` = 'Trasladado' LIMIT 1"
        );
        $stmt->execute();
        return (int)($stmt->fetchColumn() ?: 0);
    }

    /** Devuelve todas las regionales para selectores. */
    public function regionales(): array
    {
        return $this->pdo
            ->query('SELECT `idRegional`, `nombreRegional`, `departamento` FROM `regional` ORDER BY `nombreRegional`')
            ->fetchAll();
    }

    /**
     * Registra un traslado de aprendiz.
     * - Cierra el subestado activo actual (si existe).
     * - Inserta un nuevo detalleSubEstado con idRegionalOrigen y idRegionalDestino.
     * - Actualiza la regional del aprendiz a la de destino.
     * El aprendiz MANTIENE su estado "En formación".
     *
     * @throws RuntimeException  Si el idSubEstado indicado no corresponde a un subestado de traslado.
     * @throws PDOException      Si falla alguna operación de base de datos.
     */
    public function trasladar(
        string  $documento,
        int     $idSubEstado,
        int     $idRegionalDestino,
        string  $observacion = ''
    ): bool {
        // Verificar que el subestado sea de tipo traslado
        $stmtSub = $this->pdo->prepare(
            "SELECT `nombreSubEstado` FROM `subEstado` WHERE `idSubEstado` = :id LIMIT 1"
        );
        $stmtSub->execute([':id' => $idSubEstado]);
        $nomSub = strtolower((string)($stmtSub->fetchColumn() ?: ''));

        if (!str_contains($nomSub, 'raslado')) {
            throw new RuntimeException('El subestado indicado no corresponde a un traslado.');
        }

        try {
            $this->pdo->beginTransaction();

            // Capturar regional de origen ANTES de modificar
            $stmtOrigen = $this->pdo->prepare(
                "SELECT `idRegional` FROM `aprendiz` WHERE `documentoAprendiz` = :doc LIMIT 1"
            );
            $stmtOrigen->execute([':doc' => $documento]);
            $idRegionalOrigen = $stmtOrigen->fetchColumn() ?: null;

            // Cerrar subestado activo anterior
            $stmtCierra = $this->pdo->prepare(
                "UPDATE `detalleSubEstado`
                 SET `fechaFin` = NOW()
                 WHERE `documentoAprendiz` = :doc AND `fechaFin` IS NULL"
            );
            $stmtCierra->bindValue(':doc', $documento);
            $stmtCierra->execute();

            // Registrar el nuevo subestado de traslado con historial de regionales
            $stmtInsert = $this->pdo->prepare(
                "INSERT INTO `detalleSubEstado`
                     (`documentoAprendiz`, `idSubEstado`, `fechaInicio`,
                      `observacion`, `idRegionalOrigen`, `idRegionalDestino`)
                 VALUES (:doc, :sub, NOW(), :obs, :origen, :destino)"
            );
            $stmtInsert->bindValue(':doc',     $documento);
            $stmtInsert->bindValue(':sub',     $idSubEstado,       PDO::PARAM_INT);
            $stmtInsert->bindValue(':obs',     $observacion !== '' ? $observacion : null);
            $stmtInsert->bindValue(':origen',  $idRegionalOrigen,  PDO::PARAM_INT);
            $stmtInsert->bindValue(':destino', $idRegionalDestino, PDO::PARAM_INT);
            $stmtInsert->execute();

            // Actualizar la regional del aprendiz a la de destino
            $stmtUpdate = $this->pdo->prepare(
                "UPDATE `aprendiz`
                 SET `idRegional` = :regional
                 WHERE `documentoAprendiz` = :doc"
            );
            $stmtUpdate->bindValue(':regional', $idRegionalDestino, PDO::PARAM_INT);
            $stmtUpdate->bindValue(':doc',      $documento);
            $stmtUpdate->execute();

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Importación masiva desde CSV.
     * Columnas obligatorias: tipoDocumento (sigla), documentoAprendiz, nombres, apellidos, email, estadoAprendiz (nombre), numeroFicha
     * Columnas opcionales : telefono, nombreRegional
     *
     * @param  array[] $filas
     * @return array{insertados:int, duplicados:int, errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        // Mapas de catálogos
        $mapaDoc = [];
        foreach ($this->pdo->query('SELECT `idTipoDocumento`, `sigla` FROM `tipoDocumento`')->fetchAll() as $r) {
            $mapaDoc[strtoupper(trim($r['sigla']))] = (int)$r['idTipoDocumento'];
        }

        $mapaEstado = [];
        foreach ($this->pdo->query('SELECT `idEstadoAprendiz`, `nombreEstado` FROM `estadoAprendiz`')->fetchAll() as $r) {
            $mapaEstado[strtolower(trim($r['nombreEstado']))] = (int)$r['idEstadoAprendiz'];
        }

        $mapaRegional = [];
        foreach ($this->pdo->query('SELECT `idRegional`, `nombreRegional` FROM `regional`')->fetchAll() as $r) {
            $mapaRegional[strtolower(trim($r['nombreRegional']))] = (int)$r['idRegional'];
        }

        // Fichas existentes
        $fichasExistentes = [];
        foreach ($this->pdo->query('SELECT `numeroFicha` FROM `ficha`')->fetchAll(\PDO::FETCH_COLUMN) as $nf) {
            $fichasExistentes[$nf] = true;
        }

        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $numFila  = $i + 2;

            $sigla     = strtoupper(trim($fila['tipoDocumento']    ?? ''));
            $documento = trim($fila['documentoAprendiz']           ?? '');
            $nombres   = trim($fila['nombres']                     ?? '');
            $apellidos = trim($fila['apellidos']                   ?? '');
            $email     = trim($fila['email']                       ?? '');
            $estadoRaw = strtolower(trim($fila['estadoAprendiz']   ?? ''));
            $ficha     = trim($fila['numeroFicha']                 ?? '');
            $telefono  = trim($fila['telefono']                    ?? '');
            $regionRaw = strtolower(trim($fila['nombreRegional']   ?? ''));

            // Validaciones
            if ($documento === '') { $errores[$numFila] = 'El documento está vacío.'; continue; }
            if (!preg_match('/^\d{5,15}$/', $documento)) { $errores[$numFila] = "Documento inválido: «{$documento}»."; continue; }
            if ($nombres   === '') { $errores[$numFila] = 'El campo nombres está vacío.';   continue; }
            if ($apellidos === '') { $errores[$numFila] = 'El campo apellidos está vacío.'; continue; }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errores[$numFila] = "Correo inválido: «{$email}»."; continue;
            }
            if ($sigla === '' || !isset($mapaDoc[$sigla])) {
                $errores[$numFila] = "Tipo de documento desconocido: «{$sigla}»."; continue;
            }
            if ($estadoRaw === '' || !isset($mapaEstado[$estadoRaw])) {
                $errores[$numFila] = "Estado de aprendiz desconocido: «{$fila['estadoAprendiz']}\»."; continue;
            }
            if ($ficha === '' || !isset($fichasExistentes[$ficha])) {
                $errores[$numFila] = "Ficha no encontrada: «{$ficha}»."; continue;
            }

            // Regional (opcional)
            $idRegional = null;
            if ($regionRaw !== '') {
                $idRegional = $mapaRegional[$regionRaw] ?? null;
                if ($idRegional === null) {
                    $errores[$numFila] = "Regional no encontrada: «{$fila['nombreRegional']}»."; continue;
                }
            }

            // Verificar duplicado
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM `aprendiz` WHERE `documentoAprendiz` = :d');
            $chk->bindValue(':d', $documento);
            $chk->execute();
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            try {
                $this->crear([
                    'documentoAprendiz'  => $documento,
                    'idTipoDocumento'    => $mapaDoc[$sigla],
                    'nombres'            => $nombres,
                    'apellidos'          => $apellidos,
                    'email'              => $email,
                    'telefono'           => $telefono !== '' ? $telefono : null,
                    'idEstadoAprendiz'   => $mapaEstado[$estadoRaw],
                    'idRegional'         => $idRegional,
                    'numeroFicha'        => $ficha,
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$numFila] = 'Error al insertar: ' . $e->getMessage();
            }
        }

        return compact('insertados', 'duplicados', 'errores');
    }

    /**
     * Elimina varios aprendices. Si alguno falla (FK u otro error), se cuenta como error.
     * @param  string[] $ids  Documentos de aprendiz
     * @return array{eliminados:int, errores:int}
     */
    public function eliminarLote(array $ids): array
    {
        $eliminados = 0;
        $errores    = 0;
        foreach ($ids as $id) {
            try {
                if ($this->eliminar((string)$id)) {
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

    /** Devuelve solo los subestados de tipo traslado (nombre contiene 'raslado'). */
    public function subestadosTraslado(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `idSubEstado`, `nombreSubEstado`
             FROM `subEstado`
             WHERE `nombreSubEstado` LIKE '%raslado%'
             ORDER BY `nombreSubEstado`"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
