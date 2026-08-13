<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Importador inteligente de reportes de juicios evaluativos exportados desde Sofía Plus.
 * Lee el archivo .xls/.xlsx, resuelve todas las entidades (creándolas si no existen)
 * y registra los juicios en una única transacción atómica.
 */
class ImportadorSofiaPlus
{
    private PDO $db;

    /** @var array<string,mixed> */
    private array $resumen = [
        'metadatos'            => [],
        'aprendicesNuevos'     => 0,
        'aprendicesActualizados' => 0,
        'fichaCreada'          => false,
        'programaCreado'       => false,
        'regionalCreada'       => false,
        'competenciasNuevas'   => 0,
        'resultadosNuevos'     => 0,
        'funcionariosNuevos'   => 0,
        'juiciosCreados'       => 0,
        'juiciosActualizados'  => 0,
        'errores'              => [],
    ];

    // Cachés en memoria para evitar SELECT repetidos por fila
    /** @var array<string,int> */
    private array $cacheCompetencias = [];
    /** @var array<string,int> */
    private array $cacheResultados   = [];
    /** @var array<string,string> */
    private array $cacheFuncionarios  = [];
    /** @var array<string,string> */
    private array $cacheAprendices    = [];

    // Catálogos cargados al inicio
    /** @var array<string,int>  sigla→id */
    private array $tiposDocumento = [];
    /** @var array<string,int>  nombreEstado lower→id */
    private array $estadosAprendiz = [];
    /** @var array<string,int>  nombreSubEstado lower→id */
    private array $subEstados      = [];

    private const DOC_PLACEHOLDER = '0';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PUNTO DE ENTRADA PÚBLICO
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Procesa el archivo Excel completo dentro de una transacción.
     *
     * @throws \Exception en error fatal (rollback automático)
     * @return array Resumen de la importación
     */
    public function importar(string $rutaArchivo): array
    {
        $libro = IOFactory::load($rutaArchivo);
        $hoja  = $libro->getActiveSheet();
        $datos = $hoja->toArray(null, true, false, false);
        $datos = array_values($datos); // garantizar índices 0-based

        // Localizar fila de encabezados dinámicamente
        $filaEnc  = $this->encontrarFilaEncabezados($datos);
        $filaData = $filaEnc + 1;  // datos empiezan justo después

        $this->db->beginTransaction();
        try {
            $this->cargarCatalogos();
            $this->asegurarFuncionarioPlaceholder();

            // Metadatos están en las filas anteriores al encabezado
            $meta = $this->parsearMetadatos($datos, $filaEnc);
            $this->resumen['metadatos'] = $meta;

            $idRegional = $this->resolverRegional($meta['regional']);
            $idPrograma = $this->resolverPrograma($meta['programa']);
            $this->resolverFicha($meta['ficha'], $idPrograma, $idRegional);

            $totalFilas = count($datos);
            for ($i = $filaData; $i < $totalFilas; $i++) {
                $fila = array_values((array)$datos[$i]);
                if (empty(array_filter($fila, fn($v) => trim((string)$v) !== ''))) {
                    continue;
                }
                $this->procesarFila($fila, $meta['ficha']['numeroFicha'], $idRegional, $idPrograma, $i + 1);
            }

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $this->resumen;
    }

    /**
     * Busca la fila que contiene los encabezados buscando palabras clave distintivas.
     * Lanza excepción si no encuentra ninguna fila que encaje.
     */
    private function encontrarFilaEncabezados(array $datos): int
    {
        $normalizar = static fn(string $s): string => strtr(strtolower($s), [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u',
            'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','ñ'=>'n','Ñ'=>'n',
        ]);

        foreach ($datos as $idx => $fila) {
            $fila = array_values((array)$fila);
            // La fila de encabezados debe tener al menos 8 columnas
            if (count($fila) < 8) continue;

            $texto = $normalizar(implode(' ', array_map('strval', $fila)));

            // Buscar palabras clave que solo aparecen en la fila de encabezados
            if (str_contains($texto, 'competencia')
                && str_contains($texto, 'resultado')
                && str_contains($texto, 'juicio')
                && str_contains($texto, 'funcionario')
            ) {
                return $idx;
            }
        }

        throw new \Exception(
            'Este archivo no parece ser un reporte de juicios evaluativos de Sofía Plus. ' .
            'No se encontró la fila de encabezados con las columnas esperadas (Competencia, Resultado, Juicio, Funcionario).'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // VALIDACIÓN Y PARSEO
    // ─────────────────────────────────────────────────────────────────────────


    /**
     * Lee las filas de metadatos que van antes de $filaEnc.
     * Busca los valores por palabra clave en la columna A (índice 0),
     * leyendo el valor de la columna C (índice 2) o B (índice 1) como fallback.
     */
    private function parsearMetadatos(array $datos, int $filaEnc): array
    {
        $normalizar = static fn(string $s): string => strtr(strtolower($s), [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u',
            'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','ñ'=>'n','Ñ'=>'n',
        ]);

        $get = static function (array $fila, int $col): string {
            $fila = array_values($fila);
            return trim((string)($fila[$col] ?? ''));
        };

        // Construir mapa keyword → valor (col C, fallback col B)
        $meta = [];
        for ($i = 0; $i < $filaEnc; $i++) {
            $fila  = array_values((array)$datos[$i]);
            $llave = $normalizar($get($fila, 0));
            $valor = $get($fila, 2) !== '' ? $get($fila, 2) : $get($fila, 1);
            if ($llave !== '') {
                $meta[$llave] = $valor;
                // También guardar la fila entera para acceso por posición
                $meta["_row$i"] = $fila;
            }
        }

        // Extraer valores buscando keywords
        $buscar = static function (array $meta, string $keyword) use ($normalizar): string {
            foreach ($meta as $k => $v) {
                if (!str_starts_with($k, '_') && str_contains($normalizar($k), $keyword)) {
                    return (string)$v;
                }
            }
            return '';
        };

        $numeroFicha  = (string)(int)$buscar($meta, 'ficha');
        $codigoProgr  = $buscar($meta, 'cogigo') ?: $buscar($meta, 'codigo') ?: $buscar($meta, 'codi');
        $version      = $buscar($meta, 'version');
        $denominacion = trim($buscar($meta, 'denominacion') ?: $buscar($meta, 'denominaci'));
        $estadoFicha  = $buscar($meta, 'estado');
        $fechaInicio  = $buscar($meta, 'inicio');
        $fechaFin     = $buscar($meta, 'fin');
        $modalidad    = $buscar($meta, 'modalidad');
        $regional     = $buscar($meta, 'regional');

        return [
            'fechaReporte' => $buscar($meta, 'fecha'),
            'ficha' => [
                'numeroFicha' => $numeroFicha ?: '0',
                'estadoFicha' => $this->mapearEstadoFicha($estadoFicha),
                'fechaInicio' => $this->fechaExcel($fechaInicio ?: null),
                'fechaFin'    => $this->fechaExcel($fechaFin    ?: null),
                'modalidad'   => $this->mapearModalidad($modalidad),
                'jornada'     => 'Mañana',
                'etapa'       => 'Lectiva',
            ],
            'programa' => [
                'codigo'       => $codigoProgr,
                'version'      => $version,
                'denominacion' => $denominacion,
                'nivel'        => $this->inferirNivel($denominacion),
            ],
            'regional' => $regional,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS DE MAPEO
    // ─────────────────────────────────────────────────────────────────────────

    private function fechaExcel(mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return date('Y-m-d');
        }
        if (is_numeric($valor)) {
            return ExcelDate::excelToDateTimeObject((float)$valor)->format('Y-m-d');
        }
        $str = trim((string)$valor);
        $dt  = \DateTime::createFromFormat('d/m/Y', $str)
             ?: \DateTime::createFromFormat('Y-m-d', $str);
        return $dt ? $dt->format('Y-m-d') : date('Y-m-d');
    }

    private function mapearEstadoFicha(string $texto): string
    {
        $u = strtoupper(trim($texto));
        return match(true) {
            str_contains($u, 'EJECUCION') || str_contains($u, 'ACTIV') => 'Activa',
            str_contains($u, 'TERMINAD') || str_contains($u, 'FINALIZ') => 'Finalizada',
            str_contains($u, 'CANCEL')                                  => 'Cancelada',
            default                                                      => 'Activa',
        };
    }

    private function mapearModalidad(string $texto): string
    {
        $u = strtoupper(trim($texto));
        return match(true) {
            str_contains($u, 'VIRTUAL')                     => 'Virtual',
            str_contains($u, 'DISTANCIA')                   => 'Distancia',
            str_contains($u, 'PRESENCIAL') || $u === ''     => 'Presencial',
            default                                          => 'Presencial',
        };
    }

    private function inferirNivel(string $denominacion): string
    {
        $u = strtoupper($denominacion);
        if (str_contains($u, 'TECNÓLOGO') || str_contains($u, 'TECNOLOGO')) return 'Tecnólogo';
        if (str_contains($u, 'ESPECIALIZACI'))                               return 'Especialización Tecnológica';
        if (str_contains($u, 'AUXILIAR'))                                    return 'Auxiliar';
        if (str_contains($u, 'OPERARIO'))                                    return 'Operario';
        return 'Técnico';
    }

    /** Mapea estado del Excel al [idEstado, idSubEstado|null] resuelto dinámicamente. */
    private function mapearEstadoAprendiz(string $estadoExcel): array
    {
        $u = strtoupper(trim($estadoExcel));

        // Mapeo de keywords a nombres canónicos en la BD
        $candidatoEstado    = 'En formación';
        $candidatoSubEstado = null;

        if (str_contains($u, 'FORMACION') || str_contains($u, 'FORMACIÓN')) {
            $candidatoEstado = 'En formación';
        } elseif (str_contains($u, 'RETIRO VOLUNTARIO')) {
            $candidatoEstado    = 'Retirado';
            $candidatoSubEstado = 'Retiro voluntario';
        } elseif (str_contains($u, 'MAL COMPORTAMIENTO')) {
            $candidatoEstado    = 'Retirado';
            $candidatoSubEstado = 'Cancelado Por Mal Comportamiento';
        } elseif (str_contains($u, 'INASISTENCIA')) {
            $candidatoEstado    = 'Retirado';
            $candidatoSubEstado = 'Cancelado por inasistencia';
        } elseif (str_contains($u, 'RETIR') || str_contains($u, 'CANCEL')) {
            $candidatoEstado = 'Retirado';
        } elseif (str_contains($u, 'TRASLAD')) {
            $candidatoEstado = 'Trasladado';
        } elseif (str_contains($u, 'EGRESAD') || str_contains($u, 'EGRESO')) {
            $candidatoEstado = 'Egresado';
        }

        $idEstado    = $this->estadosAprendiz[strtolower($candidatoEstado)] ?? array_values($this->estadosAprendiz)[0];
        $idSubEstado = null;
        if ($candidatoSubEstado !== null) {
            $idSubEstado = $this->subEstados[strtolower($candidatoSubEstado)] ?? null;
        }

        return ['idEstado' => $idEstado, 'idSubEstado' => $idSubEstado];
    }

    /** Mapea estado del juicio Excel al ENUM de la tabla. */
    private function mapearEstadoJuicio(string $estadoExcel): string
    {
        $u = strtoupper(trim($estadoExcel));
        return match(true) {
            str_contains($u, 'APROBADO')   => 'Aprobado',
            str_contains($u, 'NO APROBADO')=> 'No Aprobado',
            default                         => 'Por evaluar',
        };
    }

    /**
     * Parsea "CC 26632272 - DOLLY ROCIO PARRA ESCOBAR" o detecta vacío.
     * @return array{tipoDoc:string,documento:string,nombres:string,apellidos:string}|null
     */
    private function parsearFuncionario(string $texto): ?array
    {
        $texto = trim($texto);
        if ($texto === '' || preg_match('/^\s*-\s*$/', $texto)) {
            return null;
        }
        // Formato: "CC 26632272 - DOLLY ROCIO PARRA ESCOBAR"
        if (preg_match('/^(CC|TI|CE|PA)\s+(\d+)\s*-\s*(.+)$/i', $texto, $m)) {
            $partes    = preg_split('/\s+/', trim($m[3]));
            $totalPal  = count($partes);
            if ($totalPal >= 4) {
                $apellidos = implode(' ', array_slice($partes, -2));
                $nombres   = implode(' ', array_slice($partes, 0, -2));
            } elseif ($totalPal === 3) {
                $apellidos = implode(' ', array_slice($partes, -2));
                $nombres   = $partes[0];
            } else {
                $apellidos = $partes[$totalPal - 1] ?? '';
                $nombres   = $partes[0] ?? '';
            }
            return [
                'tipoDoc'   => strtoupper($m[1]),
                'documento' => $m[2],
                'nombres'   => trim($nombres),
                'apellidos' => trim($apellidos),
            ];
        }
        return null;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CARGA DE CATÁLOGOS
    // ─────────────────────────────────────────────────────────────────────────

    private function cargarCatalogos(): void
    {
        foreach ($this->db->query('SELECT idTipoDocumento, sigla FROM tipoDocumento')->fetchAll() as $r) {
            $this->tiposDocumento[strtoupper(trim($r['sigla']))] = (int)$r['idTipoDocumento'];
        }
        foreach ($this->db->query('SELECT idEstadoAprendiz, nombreEstado FROM estadoAprendiz')->fetchAll() as $r) {
            $this->estadosAprendiz[strtolower(trim($r['nombreEstado']))] = (int)$r['idEstadoAprendiz'];
        }
        foreach ($this->db->query('SELECT idSubEstado, nombreSubEstado FROM subEstado')->fetchAll() as $r) {
            $this->subEstados[strtolower(trim($r['nombreSubEstado']))] = (int)$r['idSubEstado'];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RESOLVEDORES DE ENTIDADES
    // ─────────────────────────────────────────────────────────────────────────

    /** Garantiza que el funcionario placeholder "0" exista. */
    private function asegurarFuncionarioPlaceholder(): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM funcionario WHERE documentoFuncionario = ?');
        $stmt->execute([self::DOC_PLACEHOLDER]);
        if ((int)$stmt->fetchColumn() === 0) {
            // Obtener idTipoDocumento para CC
            $idTipoCC = $this->tiposDocumento['CC'] ?? 1;
            $this->db->prepare(
                'INSERT INTO funcionario (documentoFuncionario, idTipoDocumento, nombres, apellidos, email, cargo)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([self::DOC_PLACEHOLDER, $idTipoCC, 'Sin asignar', '(Por evaluar)', 'sistema@sena.edu.co', 'Sistema']);
        }
    }

    /**
     * Extrae nombre y departamento de "18 - REGIONAL CAQUETÁ".
     * Busca o crea la regional.
     */
    private function resolverRegional(string $textoRegional): int
    {
        // "18 - REGIONAL CAQUETÁ" → nombreRegional="REGIONAL CAQUETÁ", departamento="CAQUETÁ"
        $nombre = preg_replace('/^\d+\s*-\s*/', '', $textoRegional);
        $nombre = trim($nombre);
        if ($nombre === '') $nombre = $textoRegional;

        // Departamento: última palabra del nombre
        $partes      = explode(' ', $nombre);
        $departamento = end($partes) ?: $nombre;

        $stmt = $this->db->prepare('SELECT idRegional FROM regional WHERE LOWER(nombreRegional) = LOWER(?) LIMIT 1');
        $stmt->execute([$nombre]);
        $fila = $stmt->fetch();
        if ($fila) {
            return (int)$fila['idRegional'];
        }

        // Crear
        $this->db->prepare('INSERT INTO regional (nombreRegional, departamento) VALUES (?, ?)')->execute([$nombre, $departamento]);
        $this->resumen['regionalCreada'] = true;
        return (int)$this->db->lastInsertId();
    }

    /**
     * Busca o crea el programa por código.
     */
    private function resolverPrograma(array $programa): int
    {
        $stmt = $this->db->prepare('SELECT idPrograma FROM programaFormacion WHERE codigoPrograma = ? LIMIT 1');
        $stmt->execute([$programa['codigo']]);
        $fila = $stmt->fetch();
        if ($fila) {
            return (int)$fila['idPrograma'];
        }

        $this->db->prepare(
            'INSERT INTO programaFormacion (codigoPrograma, nombrePrograma, nivel) VALUES (?, ?, ?)'
        )->execute([$programa['codigo'], $programa['denominacion'], $programa['nivel']]);
        $this->resumen['programaCreado'] = true;
        return (int)$this->db->lastInsertId();
    }

    /**
     * Busca o crea la ficha.
     */
    private function resolverFicha(array $ficha, int $idPrograma, int $idRegional): void
    {
        $stmt = $this->db->prepare('SELECT numeroFicha FROM ficha WHERE numeroFicha = ? LIMIT 1');
        $stmt->execute([$ficha['numeroFicha']]);
        if ($stmt->fetch()) {
            return; // Ya existe, no actualizamos
        }

        $this->db->prepare(
            'INSERT INTO ficha (numeroFicha, estadoFicha, etapa, jornada, modalidad, fechaInicio, fechaFin, idPrograma, idRegional)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $ficha['numeroFicha'],
            $ficha['estadoFicha'],
            $ficha['etapa'],
            $ficha['jornada'],
            $ficha['modalidad'],
            $ficha['fechaInicio'],
            $ficha['fechaFin'],
            $idPrograma,
            $idRegional,
        ]);
        $this->resumen['fichaCreada'] = true;
    }

    /**
     * Resuelve o crea el aprendiz. Retorna documentoAprendiz.
     * Crea también detalleFormacion si es nuevo.
     */
    private function resolverAprendiz(array $datos, string $numeroFicha, int $idRegional): string
    {
        $doc = $datos['documento'];

        if (isset($this->cacheAprendices[$doc])) {
            $this->asegurarMatricula($doc, $numeroFicha);
            return $doc;
        }

        $stmt = $this->db->prepare('SELECT documentoAprendiz FROM aprendiz WHERE documentoAprendiz = ? LIMIT 1');
        $stmt->execute([$doc]);
        if ($stmt->fetch()) {
            $this->cacheAprendices[$doc] = $doc;
            $this->asegurarMatricula($doc, $numeroFicha);
            return $doc;
        }

        // Crear aprendiz
        $sigla      = strtoupper($datos['tipoDoc']);
        $idTipoDoc  = $this->tiposDocumento[$sigla] ?? ($this->tiposDocumento['CC'] ?? 1);
        $estadoInfo = $this->mapearEstadoAprendiz($datos['estadoExcel']);

        // Email sintético si no hay
        $email = $datos['email'] ?? '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower(preg_replace('/\s+/', '.', trim($datos['nombres'])))
                   . '.' . strtolower(preg_replace('/\s+/', '.', trim($datos['apellidos'])))
                   . '@aprendiz.sena.edu.co';
            // Truncar si es muy largo
            if (strlen($email) > 150) $email = substr($email, 0, 150);
        }

        $this->db->prepare(
            'INSERT INTO aprendiz (documentoAprendiz, idTipoDocumento, nombres, apellidos, email, idEstadoAprendiz, idRegional)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$doc, $idTipoDoc, $datos['nombres'], $datos['apellidos'], $email, $estadoInfo['idEstado'], $idRegional]);

        // detalleFormacion
        $this->db->prepare(
            'INSERT INTO detalleFormacion (documentoAprendiz, numeroFicha, fechaIngreso) VALUES (?, ?, ?)'
        )->execute([$doc, $numeroFicha, date('Y-m-d')]);

        $this->cacheAprendices[$doc] = $doc;
        $this->resumen['aprendicesNuevos']++;
        return $doc;
    }

    /** Crea detalleFormacion para el aprendiz+ficha si aún no existe. */
    private function asegurarMatricula(string $docAprendiz, string $numeroFicha): void
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM detalleFormacion WHERE documentoAprendiz = ? AND numeroFicha = ?'
        );
        $stmt->execute([$docAprendiz, $numeroFicha]);
        if ((int)$stmt->fetchColumn() === 0) {
            $this->db->prepare(
                'INSERT INTO detalleFormacion (documentoAprendiz, numeroFicha, fechaIngreso) VALUES (?, ?, ?)'
            )->execute([$docAprendiz, $numeroFicha, date('Y-m-d')]);
        }
    }

    /**
     * Resuelve competencia por código dentro del programa.
     * "36180 - Enrique Low..." → código="36180", nombre="Enrique Low..."
     */
    private function resolverCompetencia(string $textoCompetencia, int $idPrograma): int
    {
        $clave = $textoCompetencia . '|' . $idPrograma;
        if (isset($this->cacheCompetencias[$clave])) {
            return $this->cacheCompetencias[$clave];
        }

        // Parsear "CÓDIGO - NOMBRE"
        [$codigo, $nombre] = $this->parsearCodigoNombre($textoCompetencia);

        $stmt = $this->db->prepare(
            'SELECT idCompetencia FROM competencia WHERE codigoCompetencia = ? AND idPrograma = ? LIMIT 1'
        );
        $stmt->execute([$codigo, $idPrograma]);
        $fila = $stmt->fetch();

        if ($fila) {
            $id = (int)$fila['idCompetencia'];
        } else {
            $this->db->prepare(
                'INSERT INTO competencia (codigoCompetencia, nombreCompetencia, idPrograma) VALUES (?, ?, ?)'
            )->execute([$codigo, $nombre, $idPrograma]);
            $id = (int)$this->db->lastInsertId();
            $this->resumen['competenciasNuevas']++;
        }

        $this->cacheCompetencias[$clave] = $id;
        return $id;
    }

    /**
     * Resuelve resultado por código dentro de la competencia.
     */
    private function resolverResultado(string $textoResultado, int $idCompetencia): int
    {
        $clave = $textoResultado . '|' . $idCompetencia;
        if (isset($this->cacheResultados[$clave])) {
            return $this->cacheResultados[$clave];
        }

        [$codigo, $nombre] = $this->parsearCodigoNombre($textoResultado);

        $stmt = $this->db->prepare(
            'SELECT idResultadoAprendizaje FROM resultadoAprendizaje WHERE codigoResultado = ? AND idCompetencia = ? LIMIT 1'
        );
        $stmt->execute([$codigo, $idCompetencia]);
        $fila = $stmt->fetch();

        if ($fila) {
            $id = (int)$fila['idResultadoAprendizaje'];
        } else {
            $this->db->prepare(
                'INSERT INTO resultadoAprendizaje (codigoResultado, nombreResultadoAprendizaje, idCompetencia) VALUES (?, ?, ?)'
            )->execute([$codigo, $nombre, $idCompetencia]);
            $id = (int)$this->db->lastInsertId();
            $this->resumen['resultadosNuevos']++;
        }

        $this->cacheResultados[$clave] = $id;
        return $id;
    }

    /**
     * Resuelve o crea el funcionario. Retorna documentoFuncionario o el placeholder.
     */
    private function resolverFuncionario(?array $datosFuncionario): string
    {
        if ($datosFuncionario === null) {
            return self::DOC_PLACEHOLDER;
        }

        $doc = $datosFuncionario['documento'];

        if (isset($this->cacheFuncionarios[$doc])) {
            return $doc;
        }

        $stmt = $this->db->prepare('SELECT documentoFuncionario FROM funcionario WHERE documentoFuncionario = ? LIMIT 1');
        $stmt->execute([$doc]);
        if ($stmt->fetch()) {
            $this->cacheFuncionarios[$doc] = $doc;
            return $doc;
        }

        // Crear
        $sigla     = strtoupper($datosFuncionario['tipoDoc']);
        $idTipoDoc = $this->tiposDocumento[$sigla] ?? ($this->tiposDocumento['CC'] ?? 1);

        $this->db->prepare(
            'INSERT INTO funcionario (documentoFuncionario, idTipoDocumento, nombres, apellidos, email, cargo) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $doc,
            $idTipoDoc,
            $datosFuncionario['nombres'],
            $datosFuncionario['apellidos'],
            $doc . '@funcionario.sena.edu.co',
            'Instructor',
        ]);

        $this->cacheFuncionarios[$doc] = $doc;
        $this->resumen['funcionariosNuevos']++;
        return $doc;
    }

    /**
     * UPSERT del juicio. Crea o actualiza según uk_juicio_aprendiz_resultado.
     */
    private function registrarJuicio(
        string $docAprendiz,
        int    $idResultado,
        string $docFuncionario,
        string $estadoJuicio
    ): void {
        $sql = 'INSERT INTO juicioEvaluacion
                    (documentoAprendiz, idResultadoAprendizaje, documentoFuncionario, estadoJuicio, fechaHoraJuicio)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                    documentoFuncionario = VALUES(documentoFuncionario),
                    estadoJuicio         = VALUES(estadoJuicio),
                    fechaHoraJuicio      = NOW()';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$docAprendiz, $idResultado, $docFuncionario, $estadoJuicio]);

        // rowCount: 1 = INSERT, 2 = UPDATE (MySQL cuenta como 2 cuando hay cambio)
        if ($stmt->rowCount() === 1) {
            $this->resumen['juiciosCreados']++;
        } else {
            $this->resumen['juiciosActualizados']++;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROCESAMIENTO POR FILA
    // ─────────────────────────────────────────────────────────────────────────

    private function procesarFila(array $fila, string $numeroFicha, int $idRegional, int $idPrograma, int $numFilaExcel): void
    {
        try {
            $fila = array_values($fila);

            $tipoDoc    = trim((string)($fila[0] ?? ''));
            $documento  = trim((string)($fila[1] ?? ''));
            $nombres    = trim((string)($fila[2] ?? ''));
            $apellidos  = trim((string)($fila[3] ?? ''));
            $estadoApr  = trim((string)($fila[4] ?? ''));
            $compTxt    = trim((string)($fila[5] ?? ''));
            $resultTxt  = trim((string)($fila[6] ?? ''));
            $juicioTxt  = trim((string)($fila[7] ?? ''));
            $funcTxt    = trim((string)($fila[8] ?? ''));

            if ($documento === '') return;

            // Resuelve aprendiz
            $docAprendiz = $this->resolverAprendiz([
                'tipoDoc'     => $tipoDoc,
                'documento'   => $documento,
                'nombres'     => $nombres,
                'apellidos'   => $apellidos,
                'estadoExcel' => $estadoApr,
            ], $numeroFicha, $idRegional);

            // Resuelve competencia y resultado
            $idCompetencia = $this->resolverCompetencia($compTxt, $idPrograma);
            $idResultado   = $this->resolverResultado($resultTxt, $idCompetencia);

            // Resuelve funcionario
            $datosFun      = $this->parsearFuncionario($funcTxt);
            $docFuncionario= $this->resolverFuncionario($datosFun);

            // Estado del juicio
            $estadoJuicio  = $this->mapearEstadoJuicio($juicioTxt);

            $this->registrarJuicio($docAprendiz, $idResultado, $docFuncionario, $estadoJuicio);

        } catch (\Exception $e) {
            $this->resumen['errores'][] = [
                'fila'    => $numFilaExcel,
                'mensaje' => $e->getMessage(),
            ];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // UTILIDADES
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Divide "CÓDIGO - NOMBRE LARGO" en [código, nombre].
     * Acepta separador " - " o solo toma todo como nombre si no hay guion.
     */
    private function parsearCodigoNombre(string $texto): array
    {
        $texto = trim($texto);
        $pos   = strpos($texto, ' - ');
        if ($pos !== false) {
            $codigo = trim(substr($texto, 0, $pos));
            $nombre = trim(substr($texto, $pos + 3));
        } else {
            // Tomar primera palabra como código
            $partes = explode(' ', $texto, 2);
            $codigo = $partes[0];
            $nombre = $partes[1] ?? $texto;
        }
        // Truncar código a 30 chars (tamaño de la columna)
        $codigo = substr($codigo, 0, 30);
        $nombre = substr($nombre, 0, 255);
        return [$codigo, $nombre ?: $codigo];
    }

}

