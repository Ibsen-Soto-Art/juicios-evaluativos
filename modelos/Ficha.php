<?php
/**
 * Ficha.php — Modelo de datos para la tabla `ficha`
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';

class Ficha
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
            $where[]         = '(f.`numeroFicha` LIKE :bq1 OR pf.`nombrePrograma` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['estado'])) {
            $where[]           = 'f.`estadoFicha` = :estado';
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'f.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $condicion = implode(' AND ', $where);
        $offset    = ($pagina - 1) * $porPagina;

        $sql = "SELECT
                    f.`numeroFicha`,
                    f.`estadoFicha`,
                    f.`etapa`,
                    f.`jornada`,
                    f.`modalidad`,
                    f.`fechaInicio`,
                    f.`fechaFin`,
                    f.`idPrograma`,
                    pf.`nombrePrograma`,
                    pf.`nivel`,
                    r.`nombreRegional`,
                    COUNT(df.`documentoAprendiz`) AS totalAprendices
                FROM `ficha` f
                INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
                LEFT  JOIN `regional`          r  ON r.`idRegional`  = f.`idRegional`
                LEFT  JOIN `detalleFormacion`  df  ON df.`numeroFicha` = f.`numeroFicha`
                WHERE {$condicion}
                GROUP BY f.`numeroFicha`, f.`estadoFicha`, f.`etapa`, f.`jornada`,
                         f.`modalidad`, f.`fechaInicio`, f.`fechaFin`, f.`idPrograma`,
                         pf.`nombrePrograma`, pf.`nivel`, r.`nombreRegional`
                ORDER BY f.`numeroFicha` DESC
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
            $where[]         = '(f.`numeroFicha` LIKE :bq1 OR pf.`nombrePrograma` LIKE :bq2)';
            $params[':bq1']  = $like;
            $params[':bq2']  = $like;
        }

        if (!empty($filtros['estado'])) {
            $where[]           = 'f.`estadoFicha` = :estado';
            $params[':estado'] = $filtros['estado'];
        }

        if (!empty($filtros['programa'])) {
            $where[]             = 'f.`idPrograma` = :programa';
            $params[':programa'] = (int)$filtros['programa'];
        }

        $condicion = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT f.`numeroFicha`)
                FROM `ficha` f
                INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
                WHERE {$condicion}";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    public function obtenerPorId(string $numeroFicha): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.*,
                    pf.`nombrePrograma`, pf.`nivel`,
                    r.`nombreRegional`
             FROM `ficha` f
             INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
             LEFT  JOIN `regional`          r  ON r.`idRegional`  = f.`idRegional`
             WHERE f.`numeroFicha` = :ficha"
        );
        $stmt->bindValue(':ficha', $numeroFicha);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Devuelve los aprendices inscritos en una ficha con su estado y avance.
     */
    public function obtenerAprendices(string $numeroFicha): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                 a.`documentoAprendiz`,
                 a.`nombres`,
                 a.`apellidos`,
                 a.`email`,
                 ea.`nombreEstado` AS estado,
                 df.`fechaIngreso`,
                 df.`fechaSalida`,
                 COUNT(j.`idJuicioEvaluacion`)                                        AS totalJuicios,
                 SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)         AS aprobados,
                 ROUND(
                     SUM(CASE WHEN j.`estadoJuicio`='Aprobado' THEN 1 ELSE 0 END)
                     / NULLIF(COUNT(j.`idJuicioEvaluacion`),0) * 100, 1
                 ) AS porcentaje
             FROM `detalleFormacion` df
             INNER JOIN `aprendiz`      a  ON a.`documentoAprendiz`  = df.`documentoAprendiz`
             INNER JOIN `estadoAprendiz` ea ON ea.`idEstadoAprendiz` = a.`idEstadoAprendiz`
             LEFT  JOIN `juicioEvaluacion` j ON j.`documentoAprendiz` = a.`documentoAprendiz`
             WHERE df.`numeroFicha` = :ficha
             GROUP BY a.`documentoAprendiz`, a.`nombres`, a.`apellidos`, a.`email`,
                      ea.`nombreEstado`, df.`fechaIngreso`, df.`fechaSalida`
             ORDER BY a.`apellidos`, a.`nombres`"
        );
        $stmt->bindValue(':ficha', $numeroFicha);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function crear(array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO `ficha`
                 (`numeroFicha`, `estadoFicha`, `etapa`, `jornada`, `modalidad`,
                  `fechaInicio`, `fechaFin`, `idPrograma`, `idRegional`)
             VALUES
                 (:ficha, :estado, :etapa, :jornada, :modalidad,
                  :fechaInicio, :fechaFin, :programa, :regional)"
        );
        $stmt->bindValue(':ficha',      $datos['numeroFicha']);
        $stmt->bindValue(':estado',     $datos['estadoFicha']);
        $stmt->bindValue(':etapa',      $datos['etapa']      ?? null);
        $stmt->bindValue(':jornada',    $datos['jornada']    ?? null);
        $stmt->bindValue(':modalidad',  $datos['modalidad']  ?? null);
        $stmt->bindValue(':fechaInicio',$datos['fechaInicio'] !== '' ? $datos['fechaInicio'] : null);
        $stmt->bindValue(':fechaFin',   !empty($datos['fechaFin']) ? $datos['fechaFin'] : null);
        $stmt->bindValue(':programa',   (int)$datos['idPrograma'], PDO::PARAM_INT);
        $stmt->bindValue(':regional',   !empty($datos['idRegional']) ? (int)$datos['idRegional'] : null, PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function actualizar(string $numeroFicha, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE `ficha`
             SET `estadoFicha` = :estado,
                 `etapa`       = :etapa,
                 `jornada`     = :jornada,
                 `modalidad`   = :modalidad,
                 `fechaInicio` = :fechaInicio,
                 `fechaFin`    = :fechaFin,
                 `idPrograma`  = :programa,
                 `idRegional`  = :regional
             WHERE `numeroFicha` = :ficha"
        );
        $stmt->bindValue(':estado',     $datos['estadoFicha']);
        $stmt->bindValue(':etapa',      $datos['etapa']      ?? null);
        $stmt->bindValue(':jornada',    $datos['jornada']    ?? null);
        $stmt->bindValue(':modalidad',  $datos['modalidad']  ?? null);
        $stmt->bindValue(':fechaInicio',$datos['fechaInicio'] !== '' ? $datos['fechaInicio'] : null);
        $stmt->bindValue(':fechaFin',   !empty($datos['fechaFin']) ? $datos['fechaFin'] : null);
        $stmt->bindValue(':programa',   (int)$datos['idPrograma'], PDO::PARAM_INT);
        $stmt->bindValue(':regional',   !empty($datos['idRegional']) ? (int)$datos['idRegional'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':ficha',      $numeroFicha);

        return $stmt->execute();
    }

    public function eliminar(string $numeroFicha): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM `detalleFormacion` WHERE `numeroFicha` = :ficha'
        );
        $stmt->bindValue(':ficha', $numeroFicha);
        $stmt->execute();
        $totalAprendices = (int)$stmt->fetchColumn();

        if ($totalAprendices > 0) {
            return [
                'ok'      => false,
                'mensaje' => "No se puede eliminar: la ficha tiene {$totalAprendices} aprendiz(ces) inscritos.",
            ];
        }

        $stmt = $this->pdo->prepare('DELETE FROM `ficha` WHERE `numeroFicha` = :ficha');
        $stmt->bindValue(':ficha', $numeroFicha);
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

    /** Valores ENUM disponibles para selectores (deben coincidir con la BD). */
    public function estadosFicha(): array
    {
        return ['Activa', 'Cancelada', 'Finalizada'];
    }

    public function etapas(): array
    {
        return ['Lectiva', 'Productiva'];
    }

    public function jornadas(): array
    {
        return ['Mañana', 'Tarde', 'Noche', 'Mixta'];
    }

    public function modalidades(): array
    {
        return ['Presencial', 'Virtual', 'Distancia'];
    }

    public function programas(): array
    {
        return $this->pdo
            ->query('SELECT `idPrograma`, `nombrePrograma`, `nivel` FROM `programaFormacion` ORDER BY `nombrePrograma`')
            ->fetchAll();
    }

    public function regionales(): array
    {
        return $this->pdo
            ->query('SELECT `idRegional`, `nombreRegional`, `departamento` FROM `regional` ORDER BY `nombreRegional`')
            ->fetchAll();
    }

    /**
     * Importación masiva desde CSV.
     * Columnas obligatorias: numeroFicha, codigoPrograma, estadoFicha
     * Columnas opcionales : etapa, jornada, modalidad, fechaInicio (YYYY-MM-DD), fechaFin (YYYY-MM-DD), nombreRegional
     *
     * @param  array[] $filas
     * @return array{insertados:int, duplicados:int, errores:array<int,string>}
     */
    public function importarLote(array $filas): array
    {
        // Mapa codigoPrograma → idPrograma
        $mapaPrograma = [];
        $rows = $this->pdo->query('SELECT `idPrograma`, `codigoPrograma`, `nombrePrograma` FROM `programaFormacion`')->fetchAll();
        foreach ($rows as $r) {
            $mapaPrograma[trim($r['codigoPrograma'])] = (int)$r['idPrograma'];
        }

        // Mapa nombreRegional → idRegional
        $mapaRegional = [];
        $rows = $this->pdo->query('SELECT `idRegional`, `nombreRegional` FROM `regional`')->fetchAll();
        foreach ($rows as $r) {
            $mapaRegional[strtolower(trim($r['nombreRegional']))] = (int)$r['idRegional'];
        }

        $estadosOk  = array_map('strtolower', $this->estadosFicha());
        $etapasOk   = array_map('strtolower', $this->etapas());
        $jornadasOk = array_map('strtolower', $this->jornadas());
        $modOk      = array_map('strtolower', $this->modalidades());

        $insertados = 0;
        $duplicados = 0;
        $errores    = [];

        foreach ($filas as $i => $fila) {
            $numFila = $i + 2;

            $numeroFicha   = trim($fila['numeroFicha']    ?? '');
            $codPrograma   = trim($fila['codigoPrograma'] ?? '');
            $estadoRaw     = trim($fila['estadoFicha']    ?? '');
            $etapaRaw      = trim($fila['etapa']          ?? '');
            $jornadaRaw    = trim($fila['jornada']        ?? '');
            $modalidadRaw  = trim($fila['modalidad']      ?? '');
            $fechaInicio   = trim($fila['fechaInicio']    ?? '');
            $fechaFin      = trim($fila['fechaFin']       ?? '');
            $nombreReg     = trim($fila['nombreRegional'] ?? '');

            if ($numeroFicha === '') { $errores[$numFila] = 'El número de ficha está vacío.'; continue; }
            if (!preg_match('/^\d{4,10}$/', $numeroFicha)) { $errores[$numFila] = "Número de ficha inválido: «{$numeroFicha}»."; continue; }
            if ($codPrograma === '' || !isset($mapaPrograma[$codPrograma])) {
                $errores[$numFila] = "Código de programa no encontrado: «{$codPrograma}»."; continue;
            }
            if ($estadoRaw === '' || !in_array(strtolower($estadoRaw), $estadosOk, true)) {
                $errores[$numFila] = "Estado inválido: «{$estadoRaw}». Usar: " . implode(', ', $this->estadosFicha()); continue;
            }
            if ($fechaInicio !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
                $errores[$numFila] = "Formato de fechaInicio inválido: «{$fechaInicio}». Usar YYYY-MM-DD."; continue;
            }
            if ($fechaFin !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
                $errores[$numFila] = "Formato de fechaFin inválido: «{$fechaFin}». Usar YYYY-MM-DD."; continue;
            }

            // Verificar duplicado
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM `ficha` WHERE `numeroFicha` = :f');
            $chk->bindValue(':f', $numeroFicha);
            $chk->execute();
            if ((int)$chk->fetchColumn() > 0) { $duplicados++; continue; }

            // Resolver regional (opcional)
            $idRegional = null;
            if ($nombreReg !== '') {
                $idRegional = $mapaRegional[strtolower($nombreReg)] ?? null;
                if ($idRegional === null) {
                    $errores[$numFila] = "Regional no encontrada: «{$nombreReg}»."; continue;
                }
            }

            // Normalizar campos enum opcionales
            $etapa     = $etapaRaw    !== '' && in_array(strtolower($etapaRaw),    $etapasOk,   true) ? $etapaRaw    : null;
            $jornada   = $jornadaRaw  !== '' && in_array(strtolower($jornadaRaw),  $jornadasOk, true) ? $jornadaRaw  : null;
            $modalidad = $modalidadRaw !== '' && in_array(strtolower($modalidadRaw), $modOk,     true) ? $modalidadRaw : null;

            try {
                $this->crear([
                    'numeroFicha'  => $numeroFicha,
                    'estadoFicha'  => $estadoRaw,
                    'idPrograma'   => $mapaPrograma[$codPrograma],
                    'etapa'        => $etapa,
                    'jornada'      => $jornada,
                    'modalidad'    => $modalidad,
                    'fechaInicio'  => $fechaInicio !== '' ? $fechaInicio : '',
                    'fechaFin'     => $fechaFin,
                    'idRegional'   => $idRegional,
                ]);
                $insertados++;
            } catch (\Exception $e) {
                $errores[$numFila] = 'Error al insertar: ' . $e->getMessage();
            }
        }

        return compact('insertados', 'duplicados', 'errores');
    }

    /**
     * Lista todas las fichas con estadoFicha = 'Activa' para selectores en formularios.
     */
    public function listarActivas(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT f.`numeroFicha`, f.`jornada`, f.`modalidad`, f.`fechaInicio`, f.`fechaFin`,
                    f.`estadoFicha`, p.`nombrePrograma`, p.`nivel`
             FROM `ficha` f
             INNER JOIN `programaFormacion` p ON p.`idPrograma` = f.`idPrograma`
             WHERE f.`estadoFicha` NOT IN ('Cancelada', 'Finalizada')
             ORDER BY f.`numeroFicha` DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Lista compacta para selectores en otros módulos. */
    public function listarParaSelector(): array
    {
        return $this->pdo
            ->query(
                "SELECT f.`numeroFicha`,
                        CONCAT(f.`numeroFicha`, ' — ', pf.`nombrePrograma`) AS etiqueta,
                        f.`estadoFicha`
                 FROM `ficha` f
                 INNER JOIN `programaFormacion` pf ON pf.`idPrograma` = f.`idPrograma`
                 ORDER BY f.`numeroFicha` DESC"
            )
            ->fetchAll();
    }
}
