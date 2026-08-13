<?php
/**
 * ImportadorProyectoFormativo.php
 * Parsea un PDF en formato GFPI-F-016 (Proyecto Formativo SENA) y
 * extrae Programa, Competencias y Resultados de Aprendizaje.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Smalot\PdfParser\Parser;

class ImportadorProyectoFormativo
{
    private PDO $pdo;

    // Resultados del parseo
    public array $programa    = [];
    public array $competencias = [];   // codigoCompetencia => nombreCompetencia
    public array $resultados   = [];   // [ codigoResultado, nombreResultado, codigoCompetencia ]
    public array $erroresParseo = [];

    public function __construct()
    {
        $this->pdo = Conexion::obtener();
    }

    // ── Parseo del PDF ────────────────────────────────────────────────────

    public function parsearPDF(string $rutaArchivo): bool
    {
        try {
            $parser   = new Parser();
            $pdf      = $parser->parseFile($rutaArchivo);
            $textoCompleto = '';
            foreach ($pdf->getPages() as $pagina) {
                $textoCompleto .= $pagina->getText() . "\n";
            }
        } catch (\Throwable $e) {
            $this->erroresParseo[] = 'No se pudo leer el PDF: ' . $e->getMessage();
            return false;
        }

        if (!str_contains($textoCompleto, 'PROYECTO FORMATIVO') && !str_contains($textoCompleto, 'GFPI')) {
            $this->erroresParseo[] = 'El archivo no parece ser un Proyecto Formativo SENA (GFPI-F-016).';
            return false;
        }

        $this->extraerPrograma($textoCompleto);
        $this->extraerCompetenciasYResultados($textoCompleto);

        if (empty($this->programa)) {
            $this->erroresParseo[] = 'No se encontró información del programa en el documento.';
            return false;
        }
        if (empty($this->competencias)) {
            $this->erroresParseo[] = 'No se encontraron competencias en la sección 3 del documento.';
            return false;
        }

        return true;
    }

    // ── Extracción de datos básicos del programa ──────────────────────────

    private function extraerPrograma(string $texto): void
    {
        // Código del programa SOFIA
        // Patrón 1: número justo antes de "Código del Programa SOFIA" (formato PDF tabla)
        // Ej: "2480542\t228118Código del Programa SOFIA:"
        if (preg_match('/(\d{5,10})[Cc]ódigo\s+del\s+[Pp]rograma/u', $texto, $m)) {
            $this->programa['codigoPrograma'] = trim($m[1]);
        }
        // Patrón 2: después de la etiqueta
        elseif (preg_match('/[Cc]ódigo\s+del\s+[Pp]rograma\s+SOFIA[^0-9]{0,10}(\d{5,10})/u', $texto, $m)) {
            $this->programa['codigoPrograma'] = trim($m[1]);
        }
        // Patrón 3: código proyecto SOFIA (2480542) seguido de código programa (228118)
        elseif (preg_match('/\d{7}\s*[\t ]+(\d{6})/u', $texto, $m)) {
            $this->programa['codigoPrograma'] = trim($m[1]);
        }
        // Fallback: primer número de 6 dígitos que empiece por 22 (códigos programa SENA)
        elseif (preg_match('/\b(22\d{4})\b/', $texto, $m)) {
            $this->programa['codigoPrograma'] = trim($m[1]);
        }

        // Nombre del programa: buscar patrones conocidos de títulos de programa SENA
        $patronesNombre = [
            // Línea que empieza con "ANALISIS" o "ANÁLISIS" y contiene "SOFTWARE"
            '/(ANAL[IÍ]SIS\s+Y\s+DESARROLLO\s+DE\s+SOFTWARE[^.\n]{0,60})/iu',
            // Patrón genérico: después del marcador "Programa de Formación al que da respuesta"
            '/que\s+da\s+respuesta[^\n]*\n\s*([A-ZÁÉÍÓÚÑ][A-ZÁÉÍÓÚÑA-Za-záéíóú\s\.]{8,100}?)(?:\n|1\.\d)/u',
            // Buscar en sección 1.4
            '/1\.4[^\n]+\n\s*([A-ZÁÉÍÓÚÑ][A-ZÁÉÍÓÚÑ\s\.]{8,100}?)(?:\n)/u',
        ];
        foreach ($patronesNombre as $pat) {
            if (preg_match($pat, $texto, $m)) {
                $nombre = trim(preg_replace('/\s+/', ' ', $m[1]));
                if (strlen($nombre) > 8) {
                    $this->programa['nombrePrograma'] = rtrim($nombre, '.');
                    break;
                }
            }
        }
        if (empty($this->programa['nombrePrograma'])) {
            $this->programa['nombrePrograma'] = 'PROGRAMA IMPORTADO';
        }

        // Nivel (inferido del tipo de formación — ADSO es Tecnólogo)
        $this->programa['nivel'] = 'Tecnólogo';
        if (preg_match('/técnico\s+en/iu', $texto)) {
            $this->programa['nivel'] = 'Técnico';
        }

        // Centro y regional
        if (preg_match('/[Cc]entro\s+de\s+[Ff]ormaci[oó]n[:\s]+([A-ZÁÉÍÓÚÑ][A-Z\sÁÉÍÓÚÑa-záéíóú]+?)(?:\n|1\.2)/u', $texto, $m)) {
            $this->programa['centroFormacion'] = trim($m[1]);
        }
        if (preg_match('/REGIONAL[:\s]+([A-ZÁÉÍÓÚÑ\s]+?)(?:\n|1\.3)/u', $texto, $m)) {
            $this->programa['regional'] = trim($m[1]);
        }

        // Código Proyecto SOFIA (extra info)
        if (preg_match('/[Cc]ódigo\s+[Pp]royecto\s+SOFIA[:\s]+(\d{4,10})/u', $texto, $m)) {
            $this->programa['codigoProyecto'] = trim($m[1]);
        }

        // Nombre del proyecto
        if (preg_match('/[Nn]ombre\s+del\s+proyecto[:\s]+([A-ZÁÉÍÓÚÑ][^\n]{10,150})/u', $texto, $m)) {
            $this->programa['nombreProyecto'] = trim($m[1]);
        }
    }

    // ── Extracción de competencias y resultados de la tabla sección 3 ─────

    private function extraerCompetenciasYResultados(string $texto): void
    {
        // Resultado: código 6 dígitos - versión 2 dígitos + nombre
        // Ejemplo: "593343 - 01 IDENTIFICAR LA DINÁMICA ORGANIZACIONAL..."
        $patronResultado   = '/\b(\d{6})\s*[-–]\s*(\d{2})\s+([A-ZÁÉÍÓÚÑ][^\n]{5,200})/u';

        // Competencia: código 9 dígitos - nombre
        // Ejemplo: "240201530 - Resultado de Aprendizaje de la Inducción"
        $patronCompetencia = '/\b(\d{9,10})\s*[-–]\s*([A-ZÁÉÍÓÚÑA-Za-z][^\n]{5,250})/u';

        // Extraer todas las competencias únicas
        preg_match_all($patronCompetencia, $texto, $matchesComp, PREG_OFFSET_CAPTURE);
        foreach ($matchesComp[1] as $i => $codeMatch) {
            $codigo = trim($codeMatch[0]);
            $nombre = trim(preg_replace('/\s+/', ' ', $matchesComp[2][$i][0]));
            // Limpiar posibles artefactos al final
            $nombre = preg_replace('/\s+(GFPI|Página|\d{2}\/\d{2}\/\d{4}).*$/u', '', $nombre);
            $nombre = trim($nombre);
            if ($codigo && strlen($nombre) > 5 && !isset($this->competencias[$codigo])) {
                $this->competencias[$codigo] = $nombre;
            }
        }

        // Extraer todos los resultados y asociarlos a la competencia más cercana
        preg_match_all($patronResultado, $texto, $matchesRes, PREG_OFFSET_CAPTURE);

        foreach ($matchesRes[1] as $i => $codeMatch) {
            $offset       = $codeMatch[1];
            $codigoRes    = trim($codeMatch[0]);
            $versionRes   = trim($matchesRes[2][$i][0]);
            $nombreRes    = trim(preg_replace('/\s+/', ' ', $matchesRes[3][$i][0]));
            $nombreRes    = preg_replace('/\s+(GFPI|Página|\d{2}\/\d{2}\/\d{4}).*$/u', '', $nombreRes);
            $nombreRes    = trim($nombreRes);
            $codigoCompleto = $codigoRes . '-' . $versionRes;

            // Buscar la competencia más cercana DESPUÉS del resultado en el texto
            $compCercana  = '';
            $distMin      = PHP_INT_MAX;
            foreach ($matchesComp[1] as $j => $compCodeMatch) {
                $distancia = $matchesComp[1][$j][1] - $offset;
                if ($distancia > 0 && $distancia < $distMin && $distancia < 3000) {
                    $distMin     = $distancia;
                    $compCercana = trim($matchesComp[1][$j][0]);
                }
            }

            if ($codigoRes && strlen($nombreRes) > 5) {
                $this->resultados[] = [
                    'codigoResultado'          => $codigoCompleto,
                    'nombreResultadoAprendizaje' => $nombreRes,
                    'codigoCompetencia'        => $compCercana,
                ];
            }
        }

        // Deduplicar resultados por código
        $vistos = [];
        $this->resultados = array_values(array_filter($this->resultados, function ($r) use (&$vistos) {
            if (isset($vistos[$r['codigoResultado']])) return false;
            $vistos[$r['codigoResultado']] = true;
            return true;
        }));
    }

    // ── Importación a la BD ───────────────────────────────────────────────

    /**
     * @return array{programa:array, competencias:array, resultados:array, errores:array}
     */
    public function importar(): array
    {
        $stats = [
            'programa'     => ['accion' => '', 'id' => 0],
            'competencias' => ['insertadas' => 0, 'existentes' => 0, 'errores' => []],
            'resultados'   => ['insertados' => 0, 'existentes' => 0, 'errores' => []],
        ];

        $this->pdo->beginTransaction();
        try {
            // ── 1. Programa ──────────────────────────────────────────────
            $idPrograma = $this->upsertPrograma($stats);

            // ── 2. Competencias ──────────────────────────────────────────
            $mapaCompIdPorCodigo = [];
            foreach ($this->competencias as $codigo => $nombre) {
                try {
                    [$id, $nueva] = $this->upsertCompetencia((string)$codigo, $nombre, $idPrograma);
                    $mapaCompIdPorCodigo[(string)$codigo] = $id;
                    $nueva ? $stats['competencias']['insertadas']++ : $stats['competencias']['existentes']++;
                } catch (\Throwable $e) {
                    $stats['competencias']['errores'][] = "Competencia {$codigo}: " . $e->getMessage();
                }
            }

            // ── 3. Resultados de Aprendizaje ─────────────────────────────
            foreach ($this->resultados as $r) {
                $idComp = $mapaCompIdPorCodigo[$r['codigoCompetencia']] ?? null;
                if (!$idComp) {
                    // Usar la primera competencia del programa como fallback
                    $idComp = !empty($mapaCompIdPorCodigo) ? reset($mapaCompIdPorCodigo) : null;
                }
                if (!$idComp) {
                    $stats['resultados']['errores'][] = "Sin competencia para resultado {$r['codigoResultado']}.";
                    continue;
                }
                try {
                    [$id, $nuevo] = $this->upsertResultado($r['codigoResultado'], $r['nombreResultadoAprendizaje'], $idComp);
                    $nuevo ? $stats['resultados']['insertados']++ : $stats['resultados']['existentes']++;
                } catch (\Throwable $e) {
                    $stats['resultados']['errores'][] = "Resultado {$r['codigoResultado']}: " . $e->getMessage();
                }
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $stats;
    }

    // ── Helpers BD ────────────────────────────────────────────────────────

    private function upsertPrograma(array &$stats): int
    {
        $codigo = $this->programa['codigoPrograma'] ?? '000000';
        $nombre = $this->programa['nombrePrograma'] ?? 'PROGRAMA';
        $nivel  = $this->programa['nivel']          ?? 'Tecnólogo';

        $stmt = $this->pdo->prepare('SELECT `idPrograma` FROM `programaFormacion` WHERE `codigoPrograma` = :c');
        $stmt->execute([':c' => $codigo]);
        $id = $stmt->fetchColumn();

        if ($id) {
            $stats['programa'] = ['accion' => 'existente', 'id' => (int)$id];
            return (int)$id;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO `programaFormacion` (`codigoPrograma`,`nombrePrograma`,`nivel`) VALUES (:c,:n,:niv)'
        );
        $stmt->execute([':c' => $codigo, ':n' => $nombre, ':niv' => $nivel]);
        $id = (int)$this->pdo->lastInsertId();
        $stats['programa'] = ['accion' => 'creado', 'id' => $id];
        return $id;
    }

    /** @return array{int,bool} [id, esNuevo] */
    private function upsertCompetencia(string $codigo, string $nombre, int $idPrograma): array
    {
        $stmt = $this->pdo->prepare('SELECT `idCompetencia` FROM `competencia` WHERE `codigoCompetencia` = :c');
        $stmt->execute([':c' => $codigo]);
        $id = $stmt->fetchColumn();
        if ($id) return [(int)$id, false];

        $stmt = $this->pdo->prepare(
            'INSERT INTO `competencia` (`codigoCompetencia`,`nombreCompetencia`,`idPrograma`) VALUES (:c,:n,:p)'
        );
        $stmt->execute([':c' => $codigo, ':n' => mb_substr($nombre, 0, 255), ':p' => $idPrograma]);
        return [(int)$this->pdo->lastInsertId(), true];
    }

    /** @return array{int,bool} [id, esNuevo] */
    private function upsertResultado(string $codigo, string $nombre, int $idCompetencia): array
    {
        $stmt = $this->pdo->prepare('SELECT `idResultadoAprendizaje` FROM `resultadoAprendizaje` WHERE `codigoResultado` = :c');
        $stmt->execute([':c' => $codigo]);
        $id = $stmt->fetchColumn();
        if ($id) return [(int)$id, false];

        $stmt = $this->pdo->prepare(
            'INSERT INTO `resultadoAprendizaje` (`codigoResultado`,`nombreResultadoAprendizaje`,`idCompetencia`) VALUES (:c,:n,:comp)'
        );
        $stmt->execute([':c' => $codigo, ':n' => mb_substr($nombre, 0, 255), ':comp' => $idCompetencia]);
        return [(int)$this->pdo->lastInsertId(), true];
    }
}
