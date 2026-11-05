<?php

namespace App\Libraries;

use ZipArchive;
use SimpleXMLElement;
use App\Models\TrabajadorModel;

/**
 * Motor de Digitalización, Clasificación, Validación y Conciliación de Planillas Agrícolas
 *
 * Implementa la arquitectura inteligente de 5 etapas:
 * 1. Recepción y Adaptación (XLSX, CSV, TSV, TXT, PDF, JPG, PNG, WEBP).
 * 2. Detección y Clasificación del Tipo de Documento (Cosecha, Asistencia, Liquidación, Matriz, Desconocido).
 * 3. Validación de Reglas de Negocio con Semaforización (Válidos, Advertencias, Errores Bloqueantes).
 * 4. Preparación de Bandeja de Revisión con Asistencia Humana (HITL).
 * 5. Conciliación de Totales y Trazabilidad Transaccional.
 *
 * @package App\Libraries
 */
class PlanillaParser
{
    /**
     * Procesa un archivo subido, clasifica su tipo, valida reglas de negocio y concilia totales.
     *
     * @param string $filePath Ruta absoluta temporal o destino del archivo.
     * @param string $extension Extensión del archivo en minúsculas.
     * @param array $trabajadoresActivos Catálogo de cosechadores activos para correspondencia.
     * @param array $contexto Contexto operativo opcional ['fundo_id', 'chofer_id', 'fecha', 'fundosDisponibles'].
     * @return array Estructura completa de clasificación, validación y conciliación.
     */
    public static function parse(
        string $filePath,
        string $extension,
        array $trabajadoresActivos = [],
        array $contexto = []
    ): array {
        $extension = strtolower(trim($extension));

        switch ($extension) {
            case 'xlsx':
                return self::parseXlsx($filePath, $trabajadoresActivos, $contexto);

            case 'csv':
            case 'tsv':
            case 'txt':
                return self::parseCsv($filePath, $trabajadoresActivos, $contexto);

            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'webp':
            case 'pdf':
                return self::parseImageOrPdf($filePath, $extension, $trabajadoresActivos, $contexto);

            default:
                throw new \InvalidArgumentException("Formato no soportado (.{$extension}). Use Excel (.xlsx), CSV (.csv) o Imagen (.jpg, .png, .webp, .pdf).");
        }
    }

    /**
     * Parsea un archivo Excel .xlsx nativamente mediante ZipArchive y SimpleXML.
     * Soporta libros multi-hoja, detección de pestaña activa (activeTab) y
     * extracción cruzada de RUTs desde hojas secundarias.
     */
    public static function parseXlsx(string $filePath, array $trabajadoresActivos, array $contexto = []): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx) como archivo OpenXML válido.');
        }

        // 1. Cargar strings compartidos (sharedStrings.xml)
        $sharedStrings = [];
        $xmlStrings = $zip->getFromName('xl/sharedStrings.xml');
        libxml_use_internal_errors(true);

        if ($xmlStrings !== false) {
            $xmlStringsClean = preg_replace('/xmlns="[^"]*"/', '', (string)$xmlStrings);
            $sxml = simplexml_load_string($xmlStringsClean, 'SimpleXMLElement', LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($sxml) {
                foreach ($sxml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $tConcatenado = '';
                        foreach ($si->r as $r) {
                            $tConcatenado .= (string)$r->t;
                        }
                        $sharedStrings[] = $tConcatenado;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Resolver pestañas del libro (workbook.xml) y sus relaciones (workbook.xml.rels)
        $activeSheetTarget = 'worksheets/sheet1.xml';
        $sheetsInfo = [];
        $activeTabIdx = 0;

        $wbXmlRaw = $zip->getFromName('xl/workbook.xml');
        if ($wbXmlRaw !== false) {
            $wbClean = preg_replace('/xmlns="[^"]*"/', '', (string)$wbXmlRaw);
            $wbSxml = simplexml_load_string($wbClean, 'SimpleXMLElement', LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($wbSxml) {
                if (isset($wbSxml->bookViews->workbookView['activeTab'])) {
                    $activeTabIdx = (int)$wbSxml->bookViews->workbookView['activeTab'];
                }
                if (isset($wbSxml->sheets->sheet)) {
                    foreach ($wbSxml->sheets->sheet as $sh) {
                        $attrs = $sh->attributes('r', true);
                        $rId = (string)($attrs['id'] ?? $sh['id'] ?? '');
                        $sheetsInfo[] = [
                            'name'    => (string)$sh['name'],
                            'sheetId' => (int)$sh['sheetId'],
                            'rId'     => $rId
                        ];
                    }
                }
            }
        }

        $relsMap = [];
        $wbRelsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbRelsRaw !== false) {
            $relsClean = preg_replace('/xmlns="[^"]*"/', '', (string)$wbRelsRaw);
            $relsSxml = simplexml_load_string($relsClean, 'SimpleXMLElement', LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($relsSxml && isset($relsSxml->Relationship)) {
                foreach ($relsSxml->Relationship as $r) {
                    $relsMap[(string)$r['Id']] = (string)$r['Target'];
                }
            }
        }

        // 3. Extracción de RUTs conocidos desde todas las hojas del libro (ej: Hoja2 de datos)
        $rutsFromWorkbook = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/.*\.xml$#i', $entryName)) {
                $auxXml = $zip->getFromIndex($i);
                if ($auxXml !== false) {
                    $auxClean = preg_replace('/xmlns="[^"]*"/', '', (string)$auxXml);
                    $auxSxml = simplexml_load_string($auxClean, 'SimpleXMLElement', LIBXML_NOERROR | LIBXML_NOWARNING);
                    if ($auxSxml && isset($auxSxml->sheetData)) {
                        foreach ($auxSxml->sheetData->row as $arow) {
                            $rowVals = [];
                            foreach ($arow->c as $ac) {
                                $t = (string)($ac['t'] ?? '');
                                $v = (string)($ac->v ?? '');
                                if ($t === 's' && isset($sharedStrings[(int)$v])) {
                                    $v = $sharedStrings[(int)$v];
                                }
                                $rowVals[] = trim($v);
                            }
                            $foundRut = null;
                            $foundNombre = null;
                            foreach ($rowVals as $val) {
                                $cVal = str_replace(',', '.', $val);
                                if (preg_match('/^[0-9]{1,2}[\.,]?[0-9]{3}[\.,]?[0-9]{3}[\-][0-9kK]$/', $val)
                                    || preg_match('/^[0-9]{7,8}[\-][0-9kK]$/', $val)) {
                                    $foundRut = $cVal;
                                } elseif (strlen($val) >= 4 && !is_numeric(str_replace([',', '$', '.'], '', $val))
                                    && !preg_match('/^(total|amarradores|estructuras|grupo|fecha|semana|del|al)/i', $val)) {
                                    $foundNombre = trim($val);
                                }
                            }
                            if ($foundRut && $foundNombre) {
                                $rutsFromWorkbook[self::normalizarTexto($foundNombre)] = $foundRut;
                            }
                        }
                    }
                }
            }
        }
        $contexto['rutsFromWorkbook'] = $rutsFromWorkbook;

        // 4. Si el usuario solicita "__TODAS__" expresamente o el libro tiene múltiples hojas y no se especificó una:
        $solicitada = isset($contexto['hoja_seleccionada']) ? trim((string)$contexto['hoja_seleccionada']) : '';
        $deseaConsolidarTodas = ($solicitada === '__TODAS__' || strcasecmp($solicitada, 'todas') === 0 || (empty($solicitada) && count($sheetsInfo) > 1));

        if ($deseaConsolidarTodas && count($sheetsInfo) > 1) {
            $resConsolidado = self::consolidarTodasLasHojas(
                $zip,
                $sheetsInfo,
                $relsMap,
                $sharedStrings,
                $trabajadoresActivos,
                $contexto
            );
            $zip->close();
            return $resConsolidado;
        }

        // 5. Cargar hoja individual solicitada o activa
        $selectedSheetName = '';
        if (!empty($solicitada) && $solicitada !== '__TODAS__') {
            foreach ($sheetsInfo as $sh) {
                if (strcasecmp(trim($sh['name']), $solicitada) === 0 || (string)$sh['sheetId'] === $solicitada) {
                    $pickRId = $sh['rId'];
                    if (isset($relsMap[$pickRId])) {
                        $activeSheetTarget = $relsMap[$pickRId];
                        $selectedSheetName = $sh['name'];
                        break;
                    }
                }
            }
        }

        // Si no se especificó hoja, buscar prioritariamente una hoja con nombre de faena/cosecha/pesaje
        if (empty($selectedSheetName) && !empty($sheetsInfo)) {
            foreach ($sheetsInfo as $sh) {
                if (preg_match('/(cosecha|pesaje|faena|kilo|recepcion|diari)/i', $sh['name'])) {
                    $pickRId = $sh['rId'];
                    if (isset($relsMap[$pickRId])) {
                        $activeSheetTarget = $relsMap[$pickRId];
                        $selectedSheetName = $sh['name'];
                        break;
                    }
                }
            }
        }

        if (empty($selectedSheetName) && !empty($sheetsInfo) && isset($sheetsInfo[$activeTabIdx])) {
            $pickRId = $sheetsInfo[$activeTabIdx]['rId'];
            if (isset($relsMap[$pickRId])) {
                $activeSheetTarget = $relsMap[$pickRId];
                $selectedSheetName = $sheetsInfo[$activeTabIdx]['name'];
            }
        }

        if (empty($selectedSheetName) && !empty($sheetsInfo)) {
            $selectedSheetName = $sheetsInfo[0]['name'] ?? 'Hoja 1';
        }

        $opcionesHojas = [];
        if (count($sheetsInfo) > 1) {
            $opcionesHojas[] = [
                'id'     => '__TODAS__',
                'nombre' => '⭐ Todas las hojas (Consolidado general · ' . count($sheetsInfo) . ' hojas)'
            ];
            foreach ($sheetsInfo as $sh) {
                $opcionesHojas[] = [
                    'id'     => $sh['name'],
                    'nombre' => 'Hoja: ' . $sh['name']
                ];
            }
        } else {
            $opcionesHojas = array_map(fn($s) => ['id' => $s['name'], 'nombre' => 'Hoja: ' . $s['name']], $sheetsInfo);
        }

        $contexto['hojas_disponibles'] = $opcionesHojas;
        $contexto['hoja_activa'] = $selectedSheetName;

        $activeSheetPath = 'xl/' . ltrim($activeSheetTarget, '/');
        $sheetXml = $zip->getFromName($activeSheetPath);

        // Fallback si la ruta resuelta no existiera
        if ($sheetXml === false) {
            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/.*\.xml$#i', $entryName)) {
                        $sheetXml = $zip->getFromIndex($i);
                        $activeSheetPath = $entryName;
                        break;
                    }
                }
            }
        }

        $contexto['nombreHojaActiva'] = $selectedSheetName;
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('El archivo Excel no contiene ninguna hoja de trabajo válida.');
        }

        $rawRows = self::rawRowsFromSheetXml((string)$sheetXml, $sharedStrings);
        return self::extractRecordsFromMatrix($rawRows, $trabajadoresActivos, 'excel', $contexto);
    }

    /**
     * Parsea un archivo CSV / TSV delimitado con autodetección de separador.
     */
    public static function parseCsv(string $filePath, array $trabajadoresActivos, array $contexto = []): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException('No se pudo leer el archivo CSV.');
        }

        // Detectar separador leyendo las primeras 5 líneas
        $sample = '';
        for ($i = 0; $i < 5 && !feof($handle); $i++) {
            $sample .= fgets($handle);
        }
        rewind($handle);

        $delimiters = [',', ';', "\t", '|'];
        $bestDelimiter = ';';
        $maxCount = 0;
        foreach ($delimiters as $delim) {
            $count = substr_count($sample, $delim);
            if ($count > $maxCount) {
                $maxCount = $count;
                $bestDelimiter = $delim;
            }
        }

        $rawRows = [];
        while (($data = fgetcsv($handle, 2048, $bestDelimiter)) !== false) {
            // Eliminar BOM si existe en la primera celda
            if (!empty($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            // Mapear con claves A, B, C...
            $mapped = [];
            $colLetter = 'A';
            foreach ($data as $cell) {
                $mapped[$colLetter] = trim((string)$cell);
                $colLetter++;
            }
            if (array_filter($mapped, fn($v) => $v !== '')) {
                $rawRows[] = $mapped;
            }
        }
        fclose($handle);

        return self::extractRecordsFromMatrix($rawRows, $trabajadoresActivos, 'csv', $contexto);
    }

    /**
     * Modo Asistido / Scan para fotografías de terreno o PDF (ADR-005: Human-in-the-Loop).
     *
     * Cumplimiento estricto de REGLA-02 (Cero Mocks): NUNCA inventa kilos.
     * Los kilos inician en 0.0 y el estado es de advertencia hasta que el operador
     * digita los valores reales observando la fotografía de respaldo en pantalla dividida.
     */
    public static function parseImageOrPdf(
        string $filePath,
        string $ext,
        array $trabajadoresActivos,
        array $contexto = []
    ): array {
        $filas = [];
        $totalKilos = 0.0;
        $validos = 0;
        $advertencias = 0;
        $errores = 0;

        // Si se proporcionan cosechadores activos, preparar planilla preliminar asistida con 0 kilos
        foreach ($trabajadoresActivos as $index => $t) {
            $kilosSugeridos = 0.0;
            $dudoso = true;
            $motivo = 'Pendiente de digitación manual: observe la imagen adjunta para ingresar los kilos reales.';
            $estado = 'advertencia';
            $advertencias++;

            $filas[] = [
                'trabajador_id'      => (int)$t['id_trabajador'],
                'rut'                => $t['rut'],
                'nombre'             => $t['nombre_completo'],
                'kilos'              => $kilosSugeridos,
                'dudoso'             => $dudoso,
                'motivo_duda'        => $motivo,
                'estado_validacion'  => $estado,
                'tipo_incidencia'    => 'requiere_digitacion_visual',
                'bloqueante'         => false,
                'incluir'            => false
            ];
        }

        $resumen = [
            'total_detectados'      => count($filas),
            'validos'               => 0,
            'con_advertencias'      => $advertencias,
            'con_errores'           => 0,
            'total_kilos_documento' => 0.0,
            'total_kilos_validos'   => 0.0,
            'total_kilos_excluidos' => 0.0
        ];

        $columnasDetectadas = [
            [
                'columna'       => '1',
                'encabezado'    => 'N° / Orden',
                'campo_mapeado' => 'numero',
                'campo_nombre'  => 'N° Correlativo',
                'ejemplo'       => '1',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => '2',
                'encabezado'    => 'R.U.T. Cosechador',
                'campo_mapeado' => 'rut',
                'campo_nombre'  => 'RUT Cosechador',
                'ejemplo'       => $filas[0]['rut'] ?? '',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => '3',
                'encabezado'    => 'Nombre Cosechador',
                'campo_mapeado' => 'nombre',
                'campo_nombre'  => 'Nombre Cosechador',
                'ejemplo'       => $filas[0]['nombre'] ?? '',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => '4',
                'encabezado'    => 'Kilos Pesados (kg)',
                'campo_mapeado' => 'kilos',
                'campo_nombre'  => 'Kilos Báscula (Entrada Manual Requerida)',
                'ejemplo'       => '0.0 kg (Digitar valor real)',
                'estado'        => 'requiere_digitacion_visual'
            ],
            [
                'columna'       => '5',
                'encabezado'    => 'Incidencias / Manuscrito',
                'campo_mapeado' => 'observaciones',
                'campo_nombre'  => 'Observación Báscula',
                'ejemplo'       => 'Revisión manual asistida',
                'estado'        => 'requiere_digitacion_visual'
            ]
        ];

        return [
            'tipo'                   => ($ext === 'pdf') ? 'pdf' : 'imagen',
            'tipo_documento'         => 'registro_cosecha',
            'nombre_tipo_documento'  => 'Fotografía de Báscula / Escaneo Terreno (ADR-005)',
            'confianza_clasificacion'=> 'asistida',
            'fundo_detectado'        => null,
            'fecha_detectada'        => null,
            'discrepancias_contexto' => [],
            'filas'                  => $filas,
            'total_kilos'            => 0.0,
            'resumen_validacion'     => $resumen,
            'columnas_detectadas'    => $columnasDetectadas,
            'hojas_disponibles'      => $contexto['hojas_disponibles'] ?? [],
            'hoja_activa'            => $contexto['hoja_activa'] ?? '',
            'mensajes'               => ['Modo de verificación visual asistida (ADR-005): La imagen original se presenta como respaldo. Ingrese los kilos reales de cada cosechador antes de confirmar.']
        ];
    }
    /**
     * Parsea valores numéricos decimales respetando tanto formato chileno (1.250,5)
     * como estándar anglosajón (1,250.5) sin pérdida de precisión ni truncamiento.
     */
    public static function parseDecimalNumber($val): float
    {
        if (is_numeric($val)) {
            return (float)$val;
        }
        $str = trim((string)$val);
        $str = str_replace(['$', ' ', "\xc2\xa0", 'kg', 'Kg', 'KG', 'kgr'], '', $str);
        if ($str === '') {
            return 0.0;
        }

        // Si contiene tanto punto como coma (ej: 1.250,50 o 1,250.50)
        if (str_contains($str, '.') && str_contains($str, ',')) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                // Formato chileno: punto miles, coma decimal
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                // Formato anglosajón: coma miles, punto decimal
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, ',')) {
            // Solo coma decimal (ej: 45,5)
            $str = str_replace(',', '.', $str);
        }
        return is_numeric($str) ? (float)$str : 0.0;
    }

    /**
     * Convierte un valor de celda que representa una fecha en formato YYYY-MM-DD.
     * Soporta números de serie de Excel (e.g. 46308 = 2026-10-13), DD/MM/YYYY, YYYY-MM-DD y DD-mes.
     */
    public static function excelSerialToDate($val): ?string
    {
        if (is_numeric($val)) {
            $num = (float)$val;
            if ($num >= 40000 && $num <= 55000) {
                $days = (int)$num;
                $ts = ($days - 25569) * 86400;
                return gmdate('Y-m-d', $ts);
            }
        }
        if (is_string($val)) {
            $val = trim($val);
            if (preg_match('/^([0-9]{4})[\-\/](0[1-9]|1[0-2])[\-\/](0[1-9]|[12][0-9]|3[01])$/', $val, $m)) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
            if (preg_match('/^(0[1-9]|[12][0-9]|3[01])[\-\/](0[1-9]|1[0-2])[\-\/]([0-9]{4})$/', $val, $m)) {
                return "{$m[3]}-{$m[2]}-{$m[1]}";
            }
            if (preg_match('/^([0-9]{1,2})[\-\/]([a-zA-Z]{3,4})$/i', $val, $m)) {
                $meses = ['ene'=>1,'feb'=>2,'mar'=>3,'abr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'ago'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dic'=>12];
                $mesStr = strtolower(substr($m[2], 0, 3));
                if (isset($meses[$mesStr])) {
                    $year = date('Y');
                    return sprintf('%04d-%02d-%02d', $year, $meses[$mesStr], (int)$m[1]);
                }
            }
        }
        return null;
    }

    /**
     * Clasifica el tipo de documento analizando encabezados y contenido textual.
     */
    public static function clasificarTipoDocumento(array $rawRows): array
    {
        // 1. Detección de matriz de cuadrilla por fechas en encabezado (>= 2 columnas con fechas reales)
        foreach (array_slice($rawRows, 0, 8) as $row) {
            $fechasEnFila = 0;
            $tieneColumnaTrabajador = false;
            foreach ($row as $cell) {
                $normCell = self::normalizarTexto((string)$cell);
                if (str_contains($normCell, 'trabajador') || str_contains($normCell, 'cosechador') || str_contains($normCell, 'operario') || $normCell === 'nombre') {
                    $tieneColumnaTrabajador = true;
                }
                if (self::excelSerialToDate($cell) !== null) {
                    $fechasEnFila++;
                }
            }
            // Solo es fila encabezado de matriz si la misma fila contiene la columna 'Trabajador/Operario' y >= 2 fechas
            if ($fechasEnFila >= 2 && $tieneColumnaTrabajador) {
                return [
                    'tipo' => 'matriz_asistencia_cuadrilla',
                    'nombre' => 'Matriz de Asistencia y Jornales de Cuadrilla',
                    'confianza' => 'alta'
                ];
            }
        }

        $allText = '';
        $sampleRows = array_slice($rawRows, 0, 10);
        foreach ($sampleRows as $row) {
            foreach ($row as $cell) {
                $allText .= ' ' . self::normalizarTexto((string)$cell);
            }
        }

        // Ponderación de palabras clave
        $scoreCosecha = 0;
        $scoreAsistencia = 0;
        $scoreLiquidacion = 0;
        $scoreMatriz = 0;

        // Cosecha
        foreach (['kilo', 'kilos', 'kg', 'pesaje', 'peso', 'cosecha', 'rendimiento', 'bandeja', 'tara'] as $kw) {
            if (str_contains($allText, $kw)) { $scoreCosecha += 2; }
        }

        // Asistencia
        foreach (['asistencia', 'presente', 'jornada', 'falta', 'licencia', 'dia trabajado', 'turno', 'asistio'] as $kw) {
            if (str_contains($allText, $kw)) { $scoreAsistencia += 2; }
        }

        // Liquidación
        foreach (['liquidacion', 'anticipo', 'sueldo', 'haber', 'descuento', 'imponible', 'total a pagar', 'liquido'] as $kw) {
            if (str_contains($allText, $kw)) { $scoreLiquidacion += 2; }
        }

        // Matriz (múltiples columnas numéricas de días 1..31)
        if (preg_match('/\b(1|01)\b.*\b(2|02)\b.*\b(3|03)\b.*\b(4|04)\b/', $allText)) {
            $scoreMatriz += 5;
        }

        if ($scoreCosecha >= 2 && $scoreCosecha >= $scoreAsistencia && $scoreCosecha >= $scoreLiquidacion) {
            return [
                'tipo' => 'registro_cosecha',
                'nombre' => 'Registro Diario de Cosecha (Kilos / Báscula)',
                'confianza' => 'alta'
            ];
        }

        if ($scoreAsistencia > $scoreCosecha && $scoreAsistencia >= $scoreLiquidacion) {
            return [
                'tipo' => 'asistencia_personal',
                'nombre' => 'Planilla de Asistencia o Jornadas de Personal',
                'confianza' => 'media'
            ];
        }

        if ($scoreLiquidacion > $scoreCosecha) {
            return [
                'tipo' => 'liquidacion_agricola',
                'nombre' => 'Consolidado o Liquidación Agrícola',
                'confianza' => 'media'
            ];
        }

        if ($scoreMatriz >= 4) {
            return [
                'tipo' => 'matriz_mensual',
                'nombre' => 'Matriz Mensual Multidía',
                'confianza' => 'media'
            ];
        }

        // Fallback por defecto si hay columnas estructuradas de pesaje
        return [
            'tipo' => 'registro_cosecha',
            'nombre' => 'Registro de Cosecha Detectado',
            'confianza' => 'baja'
        ];
    }

    /**
     * Detecta si la planilla menciona explícitamente algún predio o fundo en su contenido.
     */
    public static function detectarFundoEnDocumento(array $rawRows, array $fundosDisponibles): ?array
    {
        if (empty($fundosDisponibles)) { return null; }

        $sampleText = '';
        foreach (array_slice($rawRows, 0, 12) as $row) {
            foreach ($row as $cell) {
                $sampleText .= ' ' . self::normalizarTexto((string)$cell);
            }
        }

        foreach ($fundosDisponibles as $f) {
            $nombreNorm = self::normalizarTexto($f['nombre_fundo'] ?? '');
            $partes = explode(' ', $nombreNorm);
            $palabrasClave = array_filter($partes, fn($p) => !in_array($p, ['fundo', 'de', 'el', 'la', 'los', 'las']));

            foreach ($palabrasClave as $kw) {
                if (strlen($kw) >= 4 && str_contains($sampleText, $kw)) {
                    return $f;
                }
            }

            // Chequeo de ubicación
            if (!empty($f['ubicacion'])) {
                $ubicNorm = self::normalizarTexto($f['ubicacion']);
                if (strlen($ubicNorm) >= 4 && str_contains($sampleText, $ubicNorm)) {
                    return $f;
                }
            }
        }

        return null;
    }

    /**
     * Detecta si la planilla contiene fechas escritas en sus celdas o encabezados.
     */
    public static function detectarFechaEnDocumento(array $rawRows): ?string
    {
        foreach (array_slice($rawRows, 0, 8) as $row) {
            foreach ($row as $cell) {
                $val = trim((string)$cell);
                // Patrón YYYY-MM-DD
                if (preg_match('/\b(202[0-9])-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])\b/', $val, $m)) {
                    return $m[0];
                }
                // Patrón DD/MM/YYYY o DD-MM-YYYY
                if (preg_match('/\b(0[1-9]|[12][0-9]|3[01])[\/\-](0[1-9]|1[0-2])[\/\-](202[0-9])\b/', $val, $m)) {
                    return "{$m[3]}-{$m[2]}-{$m[1]}";
                }
            }
        }
        return null;
    }

    /**
     * Analiza las filas crudas de una planilla estructurada (Excel/CSV),
     * detecta encabezados de columnas (RUT, Nombre, Kilos), valida reglas de negocio
     * y genera el reporte consolidado de prevalidación.
     */
    private static function extractRecordsFromMatrix(
        array $rawRows,
        array $trabajadoresActivos,
        string $tipo,
        array $contexto = []
    ): array {
        if (empty($rawRows)) {
            return [
                'tipo'                   => $tipo,
                'tipo_documento'         => 'documento_desconocido',
                'nombre_tipo_documento'  => 'Documento Vacío',
                'confianza_clasificacion'=> 'nula',
                'fundo_detectado'        => null,
                'fecha_detectada'        => null,
                'discrepancias_contexto' => [],
                'filas'                  => [],
                'total_kilos'            => 0.0,
                'resumen_validacion'     => [
                    'total_detectados'      => 0,
                    'validos'               => 0,
                    'con_advertencias'      => 0,
                    'con_errores'           => 0,
                    'total_kilos_documento' => 0.0,
                    'total_kilos_validos'   => 0.0,
                    'total_kilos_excluidos' => 0.0
                ],
                'columnas_detectadas'    => [],
                'mensajes'               => ['El archivo no contiene filas con datos aprovechables.']
            ];
        }

        // 1. Clasificación del Tipo de Documento
        $clasificacion = self::clasificarTipoDocumento($rawRows);
        $tipoDoc = $clasificacion['tipo'];
        $nombreTipoDoc = $clasificacion['nombre'];

        // Si es una matriz de asistencia / jornales de cuadrilla multidía, procesar con motor especializado
        if ($tipoDoc === 'matriz_asistencia_cuadrilla') {
            return self::extractRecordsFromCuadrillaMatrix($rawRows, $trabajadoresActivos, $tipo, $contexto, $clasificacion);
        }

        // 2. Detección de Fundo y Fecha en el documento
        $fundosDisponibles = $contexto['fundosDisponibles'] ?? [];
        $fundoDetectado = self::detectarFundoEnDocumento($rawRows, $fundosDisponibles);
        $fechaDetectada = self::detectarFechaEnDocumento($rawRows);

        // Discrepancias entre contexto seleccionado y contenido real
        $discrepancias = [];
        $fundoSeleccionadoId = (int)($contexto['fundo_id'] ?? 0);
        if ($fundoDetectado && $fundoSeleccionadoId > 0 && (int)$fundoDetectado['id_fundo'] !== $fundoSeleccionadoId) {
            $nombreSeleccionado = '';
            foreach ($fundosDisponibles as $fd) {
                if ((int)$fd['id_fundo'] === $fundoSeleccionadoId) {
                    $nombreSeleccionado = $fd['nombre_fundo'];
                    break;
                }
            }
            $discrepancias[] = [
                'campo'        => 'fundo',
                'tipo'         => 'discrepancia_fundo',
                'mensaje'      => "Discrepancia detectada: La planilla menciona '{$fundoDetectado['nombre_fundo']}', pero el contexto seleccionado en pantalla es '{$nombreSeleccionado}'.",
                'fundo_detectado_id'     => $fundoDetectado['id_fundo'],
                'fundo_detectado_nombre' => $fundoDetectado['nombre_fundo']
            ];
        }

        $fechaSeleccionada = (string)($contexto['fecha'] ?? '');
        if ($fechaDetectada && !empty($fechaSeleccionada) && $fechaDetectada !== $fechaSeleccionada) {
            $discrepancias[] = [
                'campo'           => 'fecha',
                'tipo'            => 'discrepancia_fecha',
                'mensaje'         => "Discrepancia de fecha: El documento indica {$fechaDetectada}, pero se seleccionó {$fechaSeleccionada}.",
                'fecha_detectada' => $fechaDetectada
            ];
        }

        // 3. Indexar catálogo de cosechadores por RUT limpio y por nombre
        $trabajadoresPorRut = [];
        $trabajadoresPorNombre = [];
        foreach ($trabajadoresActivos as $t) {
            $rutLimpio = preg_replace('/[^0-9kK]/', '', strtoupper($t['rut']));
            $trabajadoresPorRut[$rutLimpio] = $t;
            $nomNorm = self::normalizarTexto($t['nombre_completo']);
            $trabajadoresPorNombre[$nomNorm] = $t;
        }

        // 4. Identificar fila de encabezado
        $headerRowIdx = null;
        $colRut = null;
        $colNombre = null;
        $colKilos = null;
        $colFecha = null;

        foreach ($rawRows as $idx => $row) {
            $rowColRut = null;
            $rowColNombre = null;
            $rowColKilos = null;
            $rowColFecha = null;

            foreach ($row as $col => $val) {
                $valNorm = self::normalizarTexto($val);
                if ($rowColFecha === null && preg_match('/\b(fecha|dia|date)\b/i', $valNorm)) {
                    $rowColFecha = $col;
                }
                // Evitar falsos positivos con fruta, bruto o estructura
                if (preg_match('/\b(rut|r\.u\.t|run|r\.u\.n|dni)\b/i', $valNorm) || (str_contains($valNorm, 'rut') && !str_contains($valNorm, 'fruta') && !str_contains($valNorm, 'bruto') && !str_contains($valNorm, 'estructura'))) {
                    $rowColRut = $col;
                }
                if (str_contains($valNorm, 'nombre') || str_contains($valNorm, 'cosechador') || str_contains($valNorm, 'trabajador') || str_contains($valNorm, 'operario') || str_contains($valNorm, 'personal') || str_contains($valNorm, 'colaborador') || str_contains($valNorm, 'empleado')) {
                    $rowColNombre = $col;
                }
                // Detección estricta de columna de kilos
                if (preg_match('/\b(total kilos|kilos totales|total kg|kg totales)\b/i', $valNorm)) {
                    $rowColKilos = $col;
                } elseif ($rowColKilos === null && preg_match('/\b(kilo|kilos|kg|kgr)\b/i', $valNorm) && !str_contains($valNorm, 'tarifa')) {
                    $rowColKilos = $col;
                } elseif ($rowColKilos === null && (str_contains($valNorm, 'peso') || (str_contains($valNorm, 'total') && !str_contains($valNorm, 'liquid') && !str_contains($valNorm, 'subtotal') && !str_contains($valNorm, 'pagar')))) {
                    $rowColKilos = $col;
                }
            }

            // Un encabezado tabular válido contiene columnas en celdas diferenciadas
            if ($rowColKilos !== null && ($rowColRut !== null || $rowColNombre !== null)) {
                if ($rowColKilos !== $rowColRut && $rowColKilos !== $rowColNombre) {
                    $headerRowIdx = $idx;
                    $colRut = $rowColRut;
                    $colNombre = $rowColNombre;
                    $colKilos = $rowColKilos;
                    $colFecha = $rowColFecha;
                    break;
                }
            }
        }

        if ($headerRowIdx === null) {
            $headerRowIdx = -1;
            $colRut = 'A';
            $colNombre = 'B';
            $colKilos = 'C';
        }

        // Si el usuario especificó un mapeo de columnas manual, sobreescribir la autodetección
        if (!empty($contexto['mapeo_columnas'])) {
            if (!empty($contexto['mapeo_columnas']['rut'])) { $colRut = (string)$contexto['mapeo_columnas']['rut']; }
            if (!empty($contexto['mapeo_columnas']['nombre'])) { $colNombre = (string)$contexto['mapeo_columnas']['nombre']; }
            if (!empty($contexto['mapeo_columnas']['kilos'])) { $colKilos = (string)$contexto['mapeo_columnas']['kilos']; }
            if (!empty($contexto['mapeo_columnas']['fecha'])) { $colFecha = (string)$contexto['mapeo_columnas']['fecha']; }
        }

        // 4.1 Extraer estructura de columnas detectadas para aprobación inicial de usuario
        $columnasDetectadas = [];
        if ($headerRowIdx !== null && $headerRowIdx >= 0 && isset($rawRows[$headerRowIdx])) {
            foreach ($rawRows[$headerRowIdx] as $colKey => $hVal) {
                $hText = trim((string)$hVal);
                if ($hText === '') { continue; }
                $valNorm = self::normalizarTexto($hText);

                $campoMapeado = 'ignorar';
                $campoNombre  = 'Informativa / Ignorar';
                if ($colKey === $colRut || preg_match('/\b(rut|r\.u\.t|run|r\.u\.n|dni)\b/i', $valNorm) || (str_contains($valNorm, 'rut') && !str_contains($valNorm, 'fruta') && !str_contains($valNorm, 'bruto') && !str_contains($valNorm, 'estructura'))) {
                    $campoMapeado = 'rut';
                    $campoNombre  = 'R.U.T. Cosechador';
                } elseif ($colKey === $colNombre || str_contains($valNorm, 'nombre') || str_contains($valNorm, 'cosechador') || str_contains($valNorm, 'trabajador') || str_contains($valNorm, 'operario') || str_contains($valNorm, 'personal') || str_contains($valNorm, 'colaborador') || str_contains($valNorm, 'empleado')) {
                    $campoMapeado = 'nombre';
                    $campoNombre  = 'Nombre Cosechador';
                } elseif (preg_match('/\b(kilo|kilos|kg|kgr)\b/i', $valNorm) || ($colKey === $colKilos && !str_contains($valNorm, 'liquid') && !str_contains($valNorm, 'subtotal') && !str_contains($valNorm, 'pagar'))) {
                    $campoMapeado = 'kilos';
                    $campoNombre  = 'Kilos Pesados (kg)';
                } elseif (str_contains($valNorm, 'cuadrilla') || str_contains($valNorm, 'chofer') || str_contains($valNorm, 'furgon') || str_contains($valNorm, 'jefe')) {
                    $campoMapeado = 'cuadrilla';
                    $campoNombre  = 'Cuadrilla / Chofer';
                } elseif (str_contains($valNorm, 'liquid') || str_contains($valNorm, 'subtotal') || str_contains($valNorm, 'total a pagar') || str_contains($valNorm, 'sueldo')) {
                    $campoMapeado = 'total_bruto';
                    $campoNombre  = 'Total Liquidación ($)';
                } elseif (str_contains($valNorm, 'jornal') || str_contains($valNorm, 'dias') || str_contains($valNorm, 'asistencia')) {
                    $campoMapeado = 'jornada_dia';
                    $campoNombre  = 'Jornadas / Días';
                } elseif (str_contains($valNorm, 'tarifa')) {
                    $campoMapeado = 'tarifa';
                    $campoNombre  = 'Tarifa ($)';
                } elseif (str_contains($valNorm, 'modalidad') || str_contains($valNorm, 'trato')) {
                    $campoMapeado = 'modalidad';
                    $campoNombre  = 'Modalidad Pago';
                } elseif (str_contains($valNorm, 'cuartel') || str_contains($valNorm, 'melga')) {
                    $campoMapeado = 'cuartel';
                    $campoNombre  = 'Cuartel / Melga';
                } elseif (str_contains($valNorm, 'observ')) {
                    $campoMapeado = 'observaciones';
                    $campoNombre  = 'Observaciones Báscula';
                } elseif ($colKey === 'A' || str_contains($valNorm, 'n°') || str_contains($valNorm, 'num') || str_contains($valNorm, 'id')) {
                    $campoMapeado = 'numero';
                    $campoNombre  = 'N° Correlativo';
                }

                // Obtener valor de ejemplo no vacío
                $ejemplo = '';
                for ($r = $headerRowIdx + 1; $r < min($headerRowIdx + 6, count($rawRows)); $r++) {
                    $valSample = trim((string)($rawRows[$r][$colKey] ?? ''));
                    if ($valSample !== '' && $valSample !== '0' && $valSample !== '0.00') {
                        $ejemplo = $valSample;
                        break;
                    }
                }

                $columnasDetectadas[] = [
                    'columna'       => (string)$colKey,
                    'encabezado'    => $hText,
                    'campo_mapeado' => $campoMapeado,
                    'campo_nombre'  => $campoNombre,
                    'ejemplo'       => $ejemplo,
                    'estado'        => ($campoMapeado !== 'ignorar') ? 'aprobado_auto' : 'ignorado'
                ];
            }
        }

        if (empty($columnasDetectadas)) {
            $columnasDetectadas = [
                ['columna' => 'A', 'encabezado' => 'Columna A', 'campo_mapeado' => 'rut', 'campo_nombre' => 'R.U.T. Cosechador', 'ejemplo' => '', 'estado' => 'aprobado_auto'],
                ['columna' => 'B', 'encabezado' => 'Columna B', 'campo_mapeado' => 'nombre', 'campo_nombre' => 'Nombre Cosechador', 'ejemplo' => '', 'estado' => 'aprobado_auto'],
                ['columna' => 'C', 'encabezado' => 'Columna C', 'campo_mapeado' => 'kilos', 'campo_nombre' => 'Kilos Pesados (kg)', 'ejemplo' => '', 'estado' => 'aprobado_auto']
            ];
        }

        // 5. Consultar duplicados en base de datos si hay contexto de fecha y predio
        $duplicadosExistentes = [];
        $fundoParaChequeo = $fundoDetectado['id_fundo'] ?? $fundoSeleccionadoId;
        $fechaParaChequeo = $fechaDetectada ?: $fechaSeleccionada;

        if ($fundoParaChequeo > 0 && !empty($fechaParaChequeo)) {
            try {
                $db = \Config\Database::connect();
                $regs = $db->table('cosecha_registros')
                    ->select('trabajador_id, kilos, liquido_dia')
                    ->where('fecha', $fechaParaChequeo)
                    ->where('fundo_id', $fundoParaChequeo)
                    ->get()
                    ->getResultArray();

                foreach ($regs as $r) {
                    $duplicadosExistentes[(int)$r['trabajador_id']] = (float)$r['kilos'];
                }
            } catch (\Throwable $e) {
                // Silencioso si no hay conexión en entorno de prueba
            }
        }

        // 6. Extracción y Validación por Fila
        $filas = [];
        $totalKilos = 0.0;
        $validos = 0;
        $advertencias = 0;
        $errores = 0;
        $totalKilosValidos = 0.0;
        $totalKilosExcluidos = 0.0;

        foreach ($rawRows as $idx => $row) {
            if ($idx <= $headerRowIdx) {
                continue;
            }

            $rawRut = trim($row[$colRut] ?? '');
            $rawNombre = trim($row[$colNombre] ?? '');
            $rawKilos = trim($row[$colKilos] ?? '');
            $rawFecha = ($colFecha && isset($row[$colFecha])) ? trim((string)$row[$colFecha]) : '';

            $filaFecha = (!empty($rawFecha)) ? self::excelSerialToDate($rawFecha) : null;
            if (!$filaFecha) {
                $filaFecha = $fechaDetectada ?: ($contexto['fecha'] ?? date('Y-m-d'));
            }

            // Limpieza de nombre y descarte de subtítulos / encabezados
            $nomClean = preg_replace('/^[0-9]+[\.\-\s]+/', '', $rawNombre);
            $nomClean = trim(preg_replace('/\s+\b(chofer|jefe|encargado|mayordomo|tractorista|supervisor|capataz)\b/i', '', $nomClean));
            $rutNorm = self::normalizarTexto($rawRut);
            $nombreNorm = self::normalizarTexto($nomClean);

            if (preg_match('/^(total|totales|subtotal|sub-total|resumen|suma|amarradores|estructuras|sector|cuadrilla|supervisor|choferes|observaciones|notas?)\b/i', $nombreNorm) ||
                preg_match('/^(total|totales|subtotal|sub-total|resumen|suma)\b/i', $rutNorm) ||
                str_ends_with(trim($rawNombre), ':') ||
                preg_match('/\b(total kilos|total kg|total cosecha|total faena|gran total)\b/i', $rutNorm . ' ' . $nombreNorm) ||
                preg_match('/(jefe de cuadrilla|firma y rut|recepcion terreno|vobo|v\.b\.|administracion vid|recuadro)/i', $rutNorm . ' ' . $nombreNorm) ||
                preg_match('/^[_ \-\.\s]{3,}$/', $rawRut) ||
                preg_match('/^[_ \-\.\s]{3,}$/', $rawNombre)) {
                continue;
            }

            // Chequeo a nivel de fila completa para detectar bloques de firma o subrayados horizontales
            $rowTextoCompleto = '';
            foreach ($row as $cVal) {
                $rowTextoCompleto .= ' ' . trim((string)$cVal);
            }
            $rowTextoNorm = self::normalizarTexto($rowTextoCompleto);
            if (preg_match('/(jefe de cuadrilla|firma y rut|recepcion terreno|administracion)/i', $rowTextoNorm) ||
                (preg_match('/^[_ \-\.\s]+$/', $rowTextoCompleto) && strlen(trim($rowTextoCompleto)) >= 4)) {
                continue;
            }

            // Si la fila no tiene RUT ni Nombre, y la columna de kilos está vacía o en 0, es una fila vacía de plantilla
            $kilosExplicit = self::parseDecimalNumber($rawKilos);
            if ($rawRut === '' && $rawNombre === '' && ($rawKilos === '' || $kilosExplicit <= 0)) {
                continue;
            }

            // Fallback de búsqueda de valor numérico (excluyendo columna 'A' correlativa, RUT y Nombre)
            if ($rawKilos === '' || $kilosExplicit <= 0) {
                foreach ($row as $k => $v) {
                    if ($k === 'A' || $k === $colRut || $k === $colNombre) {
                        continue;
                    }
                    $vClean = self::parseDecimalNumber($v);
                    if ($vClean > 0) {
                        $rawKilos = (string)$vClean;
                        $kilosExplicit = $vClean;
                        break;
                    }
                }
            }

            $kilosVal = $kilosExplicit;
            if ($kilosVal <= 0 && $rawRut === '' && $rawNombre === '') {
                continue; // Fila vacía
            }

            // Variables de validación de negocio
            $cosechadorEncontrado = null;
            $motivoDuda = null;
            $dudoso = false;
            $estadoValidacion = 'valido';
            $tipoIncidencia = 'ninguna';
            $bloqueante = false;

            // Detección de persona real vs marcador ficticio (Desconocido / Fantasma / NN)
            $esNombreFicticio = empty($rawNombre) || preg_match('/^(desconocido|fantasma|sin nombre|nn|n\/n|s\/n|nadie|pendiente)$/i', trim($rawNombre));
            $esNombreReal = !$esNombreFicticio && strlen(trim($rawNombre)) >= 3;

            // 6.1 Validación del RUT
            $rutLimpio = preg_replace('/[^0-9kK]/', '', strtoupper($rawRut));
            if (!empty($rutLimpio)) {
                if (isset($trabajadoresPorRut[$rutLimpio])) {
                    $cosechadorEncontrado = $trabajadoresPorRut[$rutLimpio];
                } else {
                    // Validar si al menos el dígito verificador es matemáticamente válido
                    $esRutValido = TrabajadorModel::validarRutChileno($rawRut);
                    if ($esRutValido && $esNombreReal) {
                        $motivoDuda = "Nuevo cosechador no registrado ({$rawRut}) · Listo para alta en maestro";
                        $tipoIncidencia = 'nuevo_registro';
                        $dudoso = true;
                        $estadoValidacion = 'advertencia';
                        $bloqueante = false;
                    } elseif (!$esRutValido && $esNombreReal) {
                        $motivoDuda = "Nuevo cosechador ({$rawNombre}) · RUT {$rawRut} requiere validación de dígito verificador";
                        $tipoIncidencia = 'rut_dudoso';
                        $dudoso = true;
                        $estadoValidacion = 'advertencia';
                        $bloqueante = false;
                    } elseif (!$esRutValido) {
                        $motivoDuda = "RUT no válido según Módulo 11 ({$rawRut})";
                        $tipoIncidencia = 'rut_invalido';
                        $dudoso = true;
                        $estadoValidacion = 'error';
                        $bloqueante = true;
                    } else {
                        // RUT no registrado y nombre desconocido/ficticio
                        $motivoDuda = "RUT no registrado en el maestro de cosechadores ({$rawRut})";
                        $tipoIncidencia = 'rut_no_registrado';
                        $dudoso = true;
                        $estadoValidacion = 'error';
                        $bloqueante = true;
                    }
                }
            }

            // 6.2 Búsqueda por Nombre si no se encontró por RUT
            if (!$cosechadorEncontrado && !empty($rawNombre) && !$bloqueante) {
                $nomBuscado = self::normalizarTexto($rawNombre);
                foreach ($trabajadoresPorNombre as $nomGuardado => $tObj) {
                    if (str_contains($nomBuscado, $nomGuardado) || str_contains($nomGuardado, $nomBuscado)) {
                        $cosechadorEncontrado = $tObj;
                        $estadoValidacion = 'valido';
                        $dudoso = false;
                        $motivoDuda = null;
                        break;
                    }
                }
            }

            // Si aún no se encuentra trabajador en catálogo pero tenemos datos válidos
            if (!$cosechadorEncontrado) {
                if (!empty($rawNombre) && strlen($rawNombre) >= 2) {
                    $cosechadorEncontrado = [
                        'id_trabajador'   => 0,
                        'rut'             => $rawRut ?: 'Pendiente Registro',
                        'nombre_completo' => $rawNombre
                    ];
                    if (!$motivoDuda) {
                        $motivoDuda = "Nuevo cosechador detectado ({$rawNombre}) · Listo para registrar en maestro";
                        $tipoIncidencia = 'nuevo_registro';
                        $estadoValidacion = 'advertencia';
                        $bloqueante = false;
                        $dudoso = true;
                    }
                } else {
                    $dudoso = true;
                    $estadoValidacion = 'error';
                    $bloqueante = true;
                    if (!$motivoDuda) {
                        $motivoDuda = 'Cosechador sin identificación válida en el archivo';
                        $tipoIncidencia = 'sin_identificacion';
                    }
                    $cosechadorEncontrado = [
                        'id_trabajador' => 0,
                        'rut' => $rawRut ?: 'S/RUT',
                        'nombre_completo' => $rawNombre ?: 'Sin Nombre'
                    ];
                }
            }

            // 6.3 Validación de Kilos
            if ($kilosVal < 0) {
                $dudoso = true;
                $estadoValidacion = 'error';
                $bloqueante = true;
                $tipoIncidencia = 'kilos_negativos';
                $motivoDuda = ($motivoDuda ? $motivoDuda . ' · ' : '') . 'Kilos negativos no permitidos (' . $kilosVal . ' kg)';
            } elseif ($kilosVal > 250.0) { // Umbral de advertencia habitual (> 250 kg)
                $dudoso = true;
                if ($estadoValidacion !== 'error') {
                    $estadoValidacion = 'advertencia';
                    $tipoIncidencia = 'kilos_fuera_rango';
                }
                $motivoDuda = ($motivoDuda ? $motivoDuda . ' · ' : '') . "Pesaje inusual ({$kilosVal} kg - verificar báscula)";
            } elseif ($kilosVal < 5.0 && $kilosVal > 0) {
                $dudoso = true;
                if ($estadoValidacion !== 'error') {
                    $estadoValidacion = 'advertencia';
                    $tipoIncidencia = 'kilos_muy_bajos';
                }
                $motivoDuda = ($motivoDuda ? $motivoDuda . ' · ' : '') . "Pesaje inusualmente bajo ({$kilosVal} kg)";
            }

            // 6.4 Detección de Duplicados en BD
            $trabId = (int)$cosechadorEncontrado['id_trabajador'];
            if ($trabId > 0 && isset($duplicadosExistentes[$trabId])) {
                $kilosPrevios = $duplicadosExistentes[$trabId];
                if ($estadoValidacion !== 'error') {
                    $estadoValidacion = 'advertencia';
                    $tipoIncidencia = 'posible_duplicado';
                }
                $dudoso = true;
                $motivoDuda = ($motivoDuda ? $motivoDuda . ' · ' : '') . "Posible duplicado: Ya existe pesaje previo de {$kilosPrevios} kg para este trabajador en la fecha";
            }

            // Contabilizar estado de la fila
            $incluirPorDefecto = !$bloqueante;

            if ($estadoValidacion === 'error') {
                $errores++;
                $totalKilosExcluidos += $kilosVal;
            } elseif ($estadoValidacion === 'advertencia') {
                $advertencias++;
                $totalKilosValidos += $kilosVal;
            } else {
                $validos++;
                $totalKilosValidos += $kilosVal;
            }

            $filas[] = [
                'numero_fila'        => $idx + 1,
                'trabajador_id'      => (int)$cosechadorEncontrado['id_trabajador'],
                'fecha'              => $filaFecha,
                'rut'                => $cosechadorEncontrado['rut'],
                'nombre'             => $cosechadorEncontrado['nombre_completo'],
                'rut_original'       => $rawRut,
                'nombre_original'    => $rawNombre,
                'kilos'              => $kilosVal,
                'dudoso'             => $dudoso,
                'motivo_duda'        => $motivoDuda,
                'estado_validacion'  => $estadoValidacion,
                'tipo_incidencia'    => $tipoIncidencia,
                'bloqueante'         => $bloqueante,
                'incluir'            => $incluirPorDefecto
            ];

            $totalKilos += $kilosVal;
        }

        $resumen = [
            'total_detectados'      => count($filas),
            'validos'               => $validos,
            'con_advertencias'      => $advertencias,
            'con_errores'           => $errores,
            'total_kilos_documento' => $totalKilos,
            'total_kilos_validos'   => $totalKilosValidos,
            'total_kilos_excluidos' => $totalKilosExcluidos
        ];

        return [
            'tipo'                   => $tipo,
            'tipo_documento'         => $tipoDoc,
            'nombre_tipo_documento'  => $nombreTipoDoc,
            'confianza_clasificacion'=> $clasificacion['confianza'],
            'fundo_detectado'        => $fundoDetectado,
            'fecha_detectada'        => $fechaDetectada,
            'discrepancias_contexto' => $discrepancias,
            'filas'                  => $filas,
            'total_kilos'            => $totalKilos,
            'resumen_validacion'     => $resumen,
            'columnas_detectadas'    => $columnasDetectadas,
            'hojas_disponibles'      => $contexto['hojas_disponibles'] ?? [],
            'hoja_activa'            => $contexto['hoja_activa'] ?? '',
            'mensajes'               => array_map(fn($d) => $d['mensaje'], $discrepancias)
        ];
    }

    /**
     * Extrae y consolida registros de una matriz multidía de cuadrilla / faena (ej: GRUPO FRANCO MORAGA).
     */
    private static function extractRecordsFromCuadrillaMatrix(
        array $rawRows,
        array $trabajadoresActivos,
        string $tipo,
        array $contexto,
        array $clasificacion
    ): array {
        // 1. Detectar fila de encabezado con columnas de fechas
        $headerRowIdx = null;
        $dateCols = [];
        foreach (array_slice($rawRows, 0, 8) as $idx => $row) {
            $dCols = [];
            foreach ($row as $col => $val) {
                $d = self::excelSerialToDate($val);
                if ($d !== null) {
                    $dCols[$col] = $d;
                }
            }
            if (count($dCols) >= 2) {
                $headerRowIdx = $idx;
                $dateCols = $dCols;
                break;
            }
        }

        if ($headerRowIdx === null) {
            $headerRowIdx = 0;
        }

        // 2. Extraer metadatos de cuadrilla y rango de fechas desde las filas superiores
        $cuadrillaDetectada = 'Cuadrilla General';
        $rangoTexto = '';
        for ($i = 0; $i < $headerRowIdx; $i++) {
            foreach ($rawRows[$i] as $cellVal) {
                $cTrim = trim((string)$cellVal);
                if (preg_match('/^(grupo|cuadrilla)\s+(.+)$/i', $cTrim)) {
                    $cuadrillaDetectada = $cTrim;
                } elseif (preg_match('/del\s+[0-9]+.*\b(al|-)\b/i', $cTrim)) {
                    $rangoTexto = $cTrim;
                }
            }
        }

        // 3. Indexar trabajadores activos del sistema y RUTs de otras hojas
        $rutsFromWb = $contexto['rutsFromWorkbook'] ?? [];
        $trabajadoresPorNombre = [];
        $trabajadoresPorRut = [];
        foreach ($trabajadoresActivos as $t) {
            $nomNorm = self::normalizarTexto($t['nombre_completo']);
            $trabajadoresPorNombre[$nomNorm] = $t;
            $rutClean = preg_replace('/[^0-9kK]/', '', strtoupper($t['rut']));
            $trabajadoresPorRut[$rutClean] = $t;
        }

        // 4. Identificar columna de nombre y columna de RUT si existe
        $colNombre = 'B';
        $colRut = null;
        if (isset($rawRows[$headerRowIdx])) {
            foreach ($rawRows[$headerRowIdx] as $col => $val) {
                $norm = self::normalizarTexto($val);
                if (str_contains($norm, 'trabajador') || str_contains($norm, 'nombre') || str_contains($norm, 'cosechador')) {
                    $colNombre = $col;
                } elseif (preg_match('/\b(rut|r\.u\.t|run)\b/i', $norm)) {
                    $colRut = $col;
                }
            }
        }
        // 5. Procesar filas de datos
        $filas = [];
        $transporteInfo = null;
        $totalBruto = 0.0;
        $validos = 0;
        $advertencias = 0;
        $errores = 0;
        $todasLasFechas = array_values($dateCols);
        $minFecha = !empty($todasLasFechas) ? min($todasLasFechas) : date('Y-m-d');
        $maxFecha = !empty($todasLasFechas) ? max($todasLasFechas) : date('Y-m-d');

        for ($i = $headerRowIdx + 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $nombreRaw = trim($row[$colNombre] ?? '');
            if (empty($nombreRaw)) {
                continue;
            }

            // Fila de TRANSPORTE / FURGÓN de cuadrilla
            if (preg_match('/^(transporte|furgon|traslado)/i', $nombreRaw)) {
                $tTotal = 0.0;
                $tDias = 0;
                $tTarifa = 0.0;
                $detalleDiasTransp = [];
                foreach ($dateCols as $col => $fec) {
                    $valNum = (float)str_replace([',', '$', '.'], '', $row[$col] ?? '0');
                    if ($valNum > 0) {
                        $tDias++;
                        $tTarifa = $valNum;
                        $tTotal += $valNum;
                        $detalleDiasTransp[] = ['fecha' => $fec, 'valor' => $valNum, 'dias' => 1.0];
                    }
                }
                $transporteInfo = [
                    'nombre'        => $nombreRaw,
                    'tarifa_dia'    => $tTarifa,
                    'dias'          => $tDias,
                    'total'         => $tTotal,
                    'detalle_dias'  => $detalleDiasTransp
                ];
                continue;
            }

            // Limpieza de nombre y descarte de subtítulos / encabezados internos
            $nombreLimpio = preg_replace('/^[0-9]+[\.\-\s]+/', '', $nombreRaw);
            $nombreLimpio = trim(preg_replace('/\s+\b(chofer|jefe|encargado|mayordomo|tractorista|supervisor|capataz)\b/i', '', $nombreLimpio));

            if (preg_match('/^(total|totales|subtotal|amarradores|estructuras|sector|cuadrilla|supervisor|choferes|resumen|observaciones|notas?)\b/i', $nombreLimpio) 
                || str_ends_with(trim($nombreRaw), ':') 
                || preg_match('/^[_ \-\.\s]{3,}$/', $nombreRaw)) {
                continue;
            }

            // Fila de trabajador
            $diasTrabajados = 0.0;
            $tarifaDia = 0.0;
            $brutoTrabajador = 0.0;
            $detalleDias = [];

            foreach ($dateCols as $col => $fec) {
                $celdaVal = trim($row[$col] ?? '');
                $valNum = (float)str_replace([',', '$', '.'], '', $celdaVal);
                if ($valNum > 0) {
                    $diasTrabajados += 1.0;
                    $tarifaDia = $valNum;
                    $brutoTrabajador += $valNum;
                    $detalleDias[] = [
                        'fecha' => $fec,
                        'valor' => $valNum,
                        'dias'  => 1.0
                    ];
                }
            }

            if ($diasTrabajados <= 0 && $brutoTrabajador <= 0) {
                continue;
            }

            // Extraer RUT de la fila si existe
            $rutFilaRaw = ($colRut && isset($row[$colRut])) ? trim((string)$row[$colRut]) : '';
            if (!empty($rutFilaRaw)) {
                $rutFilaRaw = str_replace(',', '.', $rutFilaRaw);
            }

            // Correlacionar cosechador en catálogo o en hojas del libro
            $nombreNorm = self::normalizarTexto($nombreLimpio);
            $cosechadorEncontrado = null;

            // Búsqueda por RUT en la fila
            if (!empty($rutFilaRaw)) {
                $rutClean = preg_replace('/[^0-9kK]/', '', strtoupper($rutFilaRaw));
                if (isset($trabajadoresPorRut[$rutClean])) {
                    $cosechadorEncontrado = $trabajadoresPorRut[$rutClean];
                }
            }

            // Búsqueda en catálogo del sistema por nombre o similitud
            if (!$cosechadorEncontrado) {
                foreach ($trabajadoresPorNombre as $nomCat => $tObj) {
                    if ($nomCat === $nombreNorm || str_contains($nombreNorm, $nomCat) || str_contains($nomCat, $nombreNorm)
                        || levenshtein($nombreNorm, $nomCat) <= 1) {
                        $cosechadorEncontrado = $tObj;
                        break;
                    }
                }
            }

            // Si no está en BD, buscar si tenemos su RUT de la fila o de otra hoja del libro
            $rutResuelto = null;
            if ($cosechadorEncontrado) {
                $rutResuelto = $cosechadorEncontrado['rut'];
            } elseif (!empty($rutFilaRaw) && (\App\Models\TrabajadorModel::validarRutChileno($rutFilaRaw) || strlen($rutFilaRaw) >= 8)) {
                $rutResuelto = $rutFilaRaw;
            } elseif (isset($rutsFromWb[$nombreNorm])) {
                $rutResuelto = $rutsFromWb[$nombreNorm];
            } else {
                foreach ($rutsFromWb as $wbNom => $wbRut) {
                    if (str_contains($nombreNorm, $wbNom) || str_contains($wbNom, $nombreNorm) || levenshtein($nombreNorm, $wbNom) <= 1) {
                        $rutResuelto = $wbRut;
                        break;
                    }
                }
            }

            // Si aún no se encontró en el maestro, auto-resolver o crear en base de datos
            if (!$cosechadorEncontrado) {
                try {
                    $choferId = (int)($contexto['chofer_id'] ?? 0);
                    $nuevoId = \App\Models\TrabajadorModel::resolverOCrearTrabajador($nombreLimpio, $rutResuelto, $choferId ?: null, 'Por día');
                    if ($nuevoId > 0) {
                        $tModel = new \App\Models\TrabajadorModel();
                        $cosechadorEncontrado = $tModel->find($nuevoId);
                        if ($cosechadorEncontrado) {
                            $trabajadoresPorNombre[$nombreNorm] = $cosechadorEncontrado;
                            $rutResuelto = $cosechadorEncontrado['rut'];
                        }
                    }
                } catch (\Throwable $e) {
                    // Fallback silencioso en caso de contingencia
                }
            }

            $fechaFila = !empty($detalleDias) ? $detalleDias[0]['fecha'] : $minFecha;

            $filas[] = [
                'numero_fila'        => count($filas) + 1,
                'trabajador_id'      => $cosechadorEncontrado['id_trabajador'] ?? 0,
                'fecha'              => $fechaFila,
                'nombre'             => $cosechadorEncontrado['nombre_completo'] ?? $nombreLimpio,
                'nombre_original'    => $nombreRaw,
                'rut'                => $rutResuelto ?? 'Pendiente Registro',
                'rut_original'       => $rutResuelto ?? '',
                'modalidad'          => 'Por día',
                'dias_trabajados'    => $diasTrabajados,
                'tarifa_aplicada'    => $tarifaDia,
                'pago_bruto'         => $brutoTrabajador,
                'kilos'              => 0.0,
                'descuento_furgon'   => 0.0,
                'liquido_dia'        => $brutoTrabajador,
                'detalle_dias'       => $detalleDias,
                'dudoso'             => false,
                'motivo_duda'        => null,
                'estado_validacion'  => 'valido',
                'tipo_incidencia'    => 'ninguna',
                'bloqueante'         => false,
                'incluir'            => true
            ];

            $totalBruto += $brutoTrabajador;
            $validos++;
        }

        $granTotal = $totalBruto + ($transporteInfo['total'] ?? 0);

        $resumen = [
            'total_detectados'      => count($filas),
            'validos'               => $validos,
            'con_advertencias'      => $advertencias,
            'con_errores'           => $errores,
            'total_kilos_documento' => 0.0,
            'total_kilos_validos'   => 0.0,
            'total_kilos_excluidos' => 0.0,
            'total_dias_validos'    => array_sum(array_column($filas, 'dias_trabajados')),
            'total_bruto_validos'   => $totalBruto,
            'total_transporte'      => $transporteInfo['total'] ?? 0.0,
            'gran_total_documento'  => $granTotal
        ];

        $columnasDetectadas = [];
        $columnasDetectadas[] = [
            'columna'       => 'A',
            'encabezado'    => 'N°',
            'campo_mapeado' => 'numero',
            'campo_nombre'  => 'N° de Cosechador',
            'ejemplo'       => '1',
            'estado'        => 'aprobado_auto'
        ];
        $columnasDetectadas[] = [
            'columna'       => (string)$colNombre,
            'encabezado'    => (string)($rawRows[$headerRowIdx][$colNombre] ?? 'TRABAJADOR'),
            'campo_mapeado' => 'nombre',
            'campo_nombre'  => 'Nombre del Cosechador',
            'ejemplo'       => $filas[0]['nombre'] ?? '',
            'estado'        => 'aprobado_auto'
        ];
        foreach ($dateCols as $cCol => $cFecha) {
            $ejTarifa = !empty($filas[0]['tarifa_aplicada']) ? ('$' . number_format($filas[0]['tarifa_aplicada'], 0, ',', '.')) : '';
            $columnasDetectadas[] = [
                'columna'       => (string)$cCol,
                'encabezado'    => (string)($rawRows[$headerRowIdx][$cCol] ?? $cFecha),
                'campo_mapeado' => 'jornada_dia',
                'campo_nombre'  => 'Jornada (' . date('d-m', strtotime($cFecha)) . ')',
                'ejemplo'       => $ejTarifa,
                'estado'        => 'aprobado_auto'
            ];
        }
        $columnasDetectadas[] = [
            'columna'       => 'TOTAL',
            'encabezado'    => 'TOTAL',
            'campo_mapeado' => 'total_bruto',
            'campo_nombre'  => 'Total Liquidación ($)',
            'ejemplo'       => !empty($filas[0]['pago_bruto']) ? ('$' . number_format($filas[0]['pago_bruto'], 0, ',', '.')) : '',
            'estado'        => 'aprobado_auto'
        ];

        return [
            'tipo'                   => $tipo,
            'tipo_documento'         => 'matriz_asistencia_cuadrilla',
            'nombre_tipo_documento'  => 'Matriz de Asistencia y Jornales de Cuadrilla',
            'confianza_clasificacion'=> 'alta',
            'cuadrilla_detectada'    => $cuadrillaDetectada,
            'rango_fechas'           => ['desde' => $minFecha, 'hasta' => $maxFecha, 'texto' => $rangoTexto],
            'transporte_cuadrilla'   => $transporteInfo,
            'fundo_detectado'        => null,
            'fecha_detectada'        => $minFecha,
            'discrepancias_contexto' => [],
            'filas'                  => $filas,
            'total_kilos'            => 0.0,
            'total_bruto'            => $totalBruto,
            'resumen_validacion'     => $resumen,
            'columnas_detectadas'    => $columnasDetectadas,
            'hojas_disponibles'      => $contexto['hojas_disponibles'] ?? [],
            'hoja_activa'            => $contexto['hoja_activa'] ?? '',
            'mensajes'               => [
                "Planilla de cuadrilla '{$cuadrillaDetectada}' detectada exitosamente.",
                "Rango de faena: {$minFecha} al {$maxFecha} (" . count($dateCols) . " días de operación).",
                "Total cosechadores: $" . number_format($totalBruto, 0, ',', '.') . ($transporteInfo ? " | Transporte Furgón: $" . number_format($transporteInfo['total'], 0, ',', '.') : "")
            ]
        ];
    }

    /**
     * Normaliza un texto para comparaciones robustas (sin tildes, minúsculas, sin espacios dobles).
     */
    public static function normalizarTexto(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n'
        ]);
        return preg_replace('/\s+/', ' ', $texto);
    }

    /**
     * Extrae la matriz bidimensional de celdas de una hoja XML OpenXML.
     */
    private static function rawRowsFromSheetXml(string $sheetXml, array $sharedStrings): array
    {
        $sheetXmlClean = preg_replace('/xmlns="[^"]*"/', '', $sheetXml);
        $sxmlSheet = simplexml_load_string($sheetXmlClean, 'SimpleXMLElement', LIBXML_NOERROR | LIBXML_NOWARNING);
        if (!$sxmlSheet || !isset($sxmlSheet->sheetData)) {
            return [];
        }

        $rawRows = [];
        foreach ($sxmlSheet->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $cell) {
                $ref  = (string)$cell['r'];
                $col  = preg_replace('/[0-9]/', '', $ref);
                $type = (string)($cell['t'] ?? '');
                $val  = (string)($cell->v ?? '');

                if ($type === 's' && isset($sharedStrings[(int)$val])) {
                    $rowCells[$col] = trim($sharedStrings[(int)$val]);
                } else {
                    $rowCells[$col] = trim($val);
                }
            }

            if (!empty($rowCells)) {
                $rawRows[] = $rowCells;
            }
        }

        return $rawRows;
    }

    /**
     * Consolida todas las hojas de un libro Excel en una sola vista unificada de faena.
     */
    private static function consolidarTodasLasHojas(
        ZipArchive $zip,
        array $sheetsInfo,
        array $relsMap,
        array $sharedStrings,
        array $trabajadoresActivos,
        array $contexto
    ): array {
        $resultadosHojas = [];
        $resumenPorHoja = [];

        foreach ($sheetsInfo as $sh) {
            $shName = $sh['name'];
            $target = $relsMap[$sh['rId']] ?? null;
            if (!$target) {
                continue;
            }

            $sheetXml = $zip->getFromName('xl/' . ltrim($target, '/'));
            if ($sheetXml === false) {
                continue;
            }

            $rawRows = self::rawRowsFromSheetXml((string)$sheetXml, $sharedStrings);
            if (count($rawRows) < 2) {
                continue;
            }

            $sheetCtx = $contexto;
            $sheetCtx['nombreHojaActiva'] = $shName;

            try {
                $parsed = self::extractRecordsFromMatrix($rawRows, $trabajadoresActivos, 'excel', $sheetCtx);
                if (!empty($parsed['filas'])) {
                    $resultadosHojas[$shName] = $parsed;
                    $montoHoja = ($parsed['total_bruto'] ?? 0) + ($parsed['transporte_cuadrilla']['total'] ?? 0);
                    $resumenPorHoja[$shName] = [
                        'filas' => count($parsed['filas']),
                        'total' => $montoHoja,
                        'tipo'  => $parsed['tipo_documento']
                    ];
                }
            } catch (\Throwable $e) {
                log_message('warning', "Omitiendo hoja '{$shName}' en consolidación: " . $e->getMessage());
            }
        }

        if (empty($resultadosHojas)) {
            throw new \RuntimeException('Ninguna de las hojas del libro Excel contiene registros o tablas de faena procesables.');
        }

        $esMatriz = false;
        foreach ($resultadosHojas as $r) {
            if ($r['tipo_documento'] === 'matriz_asistencia_cuadrilla') {
                $esMatriz = true;
                break;
            }
        }

        $hojasDisponiblesOpciones = [];
        $hojasDisponiblesOpciones[] = [
            'id'     => '__TODAS__',
            'nombre' => '⭐ Todas las hojas (Consolidado general · ' . count($sheetsInfo) . ' hojas)'
        ];
        foreach ($sheetsInfo as $sh) {
            $info = $resumenPorHoja[$sh['name']] ?? null;
            $det = $info ? (' ($' . number_format($info['total'], 0, ',', '.') . ')') : '';
            $hojasDisponiblesOpciones[] = [
                'id'     => $sh['name'],
                'nombre' => 'Hoja: ' . $sh['name'] . $det
            ];
        }

        if ($esMatriz) {
            return self::consolidarMatricesCuadrilla(
                $resultadosHojas,
                $hojasDisponiblesOpciones,
                $contexto
            );
        }

        return self::consolidarRegistrosKilos(
            $resultadosHojas,
            $hojasDisponiblesOpciones,
            $contexto
        );
    }

    /**
     * Consolida múltiples matrices de asistencia de cuadrilla (múltiples hojas / períodos).
     */
    private static function consolidarMatricesCuadrilla(
        array $resultadosHojas,
        array $hojasDisponiblesOpciones,
        array $contexto
    ): array {
        $cosechadores = [];
        $transporteConsolidado = [
            'nombre'       => 'TRANSPORTE CUADRILLA (Consolidado)',
            'tarifa_dia'   => 0.0,
            'dias'         => 0,
            'total'        => 0.0,
            'detalle_dias' => []
        ];
        $todasLasFechas = [];
        $cuadrillasNombres = [];

        foreach ($resultadosHojas as $sheetName => $res) {
            if (!empty($res['cuadrilla_detectada'])) {
                $cuadrillasNombres[$res['cuadrilla_detectada']] = true;
            }

            // Consolidar rubro de Transporte si la hoja lo contiene
            if (!empty($res['transporte_cuadrilla'])) {
                $t = $res['transporte_cuadrilla'];
                if ($transporteConsolidado['tarifa_dia'] <= 0 && !empty($t['tarifa_dia'])) {
                    $transporteConsolidado['tarifa_dia'] = (float)$t['tarifa_dia'];
                }
                foreach ($t['detalle_dias'] as $tdd) {
                    $fec = $tdd['fecha'];
                    $already = false;
                    foreach ($transporteConsolidado['detalle_dias'] as $exTdd) {
                        if ($exTdd['fecha'] === $fec) {
                            $already = true;
                            break;
                        }
                    }
                    if (!$already) {
                        $transporteConsolidado['detalle_dias'][] = $tdd;
                        $transporteConsolidado['dias'] += 1;
                        $transporteConsolidado['total'] += (float)$tdd['valor'];
                    }
                }
            }

            // Consolidar filas de trabajadores por nombre normalizado y coincidencia fonética / Levenshtein
            foreach ($res['filas'] as $f) {
                $nombreNorm = self::normalizarTexto($f['nombre']);
                if (empty($nombreNorm)) {
                    continue;
                }

                // Consolidar por nombre normalizado o por RUT exacto si está disponible
                $norm = $nombreNorm;
                if (!isset($cosechadores[$norm]) && !empty($f['rut']) && $f['rut'] !== 'Pendiente Registro') {
                    foreach ($cosechadores as $exKey => $exObj) {
                        if (!empty($exObj['rut']) && $exObj['rut'] === $f['rut']) {
                            $norm = $exKey;
                            break;
                        }
                    }
                }

                if (!isset($cosechadores[$norm])) {
                    $cosechadores[$norm] = [
                        'numero_fila'       => count($cosechadores) + 1,
                        'trabajador_id'     => $f['trabajador_id'] ?? 0,
                        'fecha'             => $f['fecha'] ?? date('Y-m-d'),
                        'nombre'            => $f['nombre'],
                        'nombre_original'   => $f['nombre_original'] ?? $f['nombre'],
                        'rut'               => $f['rut'] ?? 'Pendiente Registro',
                        'rut_original'      => $f['rut_original'] ?? '',
                        'modalidad'         => 'Por día',
                        'dias_trabajados'   => 0.0,
                        'tarifa_aplicada'   => $f['tarifa_aplicada'] ?? 25000.0,
                        'pago_bruto'        => 0.0,
                        'kilos'             => 0.0,
                        'descuento_furgon'  => 0.0,
                        'liquido_dia'       => 0.0,
                        'detalle_dias'      => [],
                        'dudoso'            => false,
                        'motivo_duda'       => null,
                        'estado_validacion' => 'valido',
                        'tipo_incidencia'   => 'ninguna',
                        'bloqueante'        => false,
                        'incluir'           => true
                    ];
                }

                // Conservar el mejor RUT conocido
                if ((empty($cosechadores[$norm]['rut']) || $cosechadores[$norm]['rut'] === 'Pendiente Registro')
                    && !empty($f['rut']) && $f['rut'] !== 'Pendiente Registro') {
                    $cosechadores[$norm]['rut'] = $f['rut'];
                    $cosechadores[$norm]['rut_original'] = $f['rut'];
                }

                if ($cosechadores[$norm]['trabajador_id'] <= 0) {
                    if (($f['trabajador_id'] ?? 0) > 0) {
                        $cosechadores[$norm]['trabajador_id'] = $f['trabajador_id'];
                    } else {
                        try {
                            $choferId = (int)($contexto['chofer_id'] ?? 0);
                            $nuevoId = \App\Models\TrabajadorModel::resolverOCrearTrabajador($cosechadores[$norm]['nombre'], $cosechadores[$norm]['rut'] ?? null, $choferId ?: null, 'Por día');
                            if ($nuevoId > 0) {
                                $cosechadores[$norm]['trabajador_id'] = $nuevoId;
                            }
                        } catch (\Throwable $e) {}
                    }
                }

                // Consolidar fechas y jornales individuales
                if (!empty($f['detalle_dias'])) {
                    foreach ($f['detalle_dias'] as $dd) {
                        $fec = $dd['fecha'];
                        $todasLasFechas[$fec] = true;
                        $existsIdx = null;
                        foreach ($cosechadores[$norm]['detalle_dias'] as $exIdx => $exDd) {
                            if ($exDd['fecha'] === $fec) {
                                $existsIdx = $exIdx;
                                break;
                            }
                        }
                        if ($existsIdx !== null) {
                            // Si existe faena en la misma fecha (ej: distintas labores o fundos en hojas separadas), se acumula
                            $prevDias  = (float)$cosechadores[$norm]['detalle_dias'][$existsIdx]['dias'];
                            $prevVal   = (float)$cosechadores[$norm]['detalle_dias'][$existsIdx]['valor'];
                            $prevMonto = $prevDias * $prevVal;

                            $addDias   = (float)$dd['dias'];
                            $addVal    = (float)$dd['valor'];
                            $addMonto  = $addDias * $addVal;

                            $totalDias  = $prevDias + $addDias;
                            $totalMonto = $prevMonto + $addMonto;

                            $cosechadores[$norm]['detalle_dias'][$existsIdx]['dias']  = $totalDias;
                            $cosechadores[$norm]['detalle_dias'][$existsIdx]['valor'] = $totalDias > 0 ? ($totalMonto / $totalDias) : $addVal;

                            $cosechadores[$norm]['dias_trabajados'] += $addDias;
                            $cosechadores[$norm]['pago_bruto']     += $addMonto;
                        } else {
                            $cosechadores[$norm]['detalle_dias'][] = $dd;
                            $cosechadores[$norm]['dias_trabajados'] += (float)$dd['dias'];
                            $cosechadores[$norm]['pago_bruto']     += (float)$dd['valor'] * (float)$dd['dias'];
                        }
                    }
                }

                $cosechadores[$norm]['liquido_dia'] = $cosechadores[$norm]['pago_bruto'];
                if ($cosechadores[$norm]['dias_trabajados'] > 0) {
                    $cosechadores[$norm]['tarifa_aplicada'] = round($cosechadores[$norm]['pago_bruto'] / $cosechadores[$norm]['dias_trabajados']);
                }
                if (!empty($cosechadores[$norm]['detalle_dias'])) {
                    $cosechadores[$norm]['fecha'] = $cosechadores[$norm]['detalle_dias'][0]['fecha'];
                }
            }
        }

        // Ordenar detalle_dias cronológicamente
        foreach ($cosechadores as &$cw) {
            usort($cw['detalle_dias'], fn($a, $b) => strcmp($a['fecha'], $b['fecha']));
        }
        unset($cw);

        uasort($cosechadores, fn($a, $b) => strcmp($a['nombre'], $b['nombre']));
        $filasFinales = array_values($cosechadores);
        foreach ($filasFinales as $idx => &$ff) {
            $ff['numero_fila'] = $idx + 1;
        }
        unset($ff);

        ksort($todasLasFechas);
        $minFecha = !empty($todasLasFechas) ? array_key_first($todasLasFechas) : date('Y-m-d');
        $maxFecha = !empty($todasLasFechas) ? array_key_last($todasLasFechas) : date('Y-m-d');

        $totalBruto = array_sum(array_column($filasFinales, 'pago_bruto'));
        $totalDias = array_sum(array_column($filasFinales, 'dias_trabajados'));
        $transporteFinal = ($transporteConsolidado['total'] > 0) ? $transporteConsolidado : null;
        $granTotal = $totalBruto + ($transporteFinal ? $transporteFinal['total'] : 0.0);

        $cuadrillaTexto = !empty($cuadrillasNombres) 
            ? implode(' / ', array_keys($cuadrillasNombres)) 
            : 'Cuadrilla General (Consolidada Multi-Hoja)';

        $columnasDetectadas = [
            [
                'columna'       => 'N°',
                'encabezado'    => 'N°',
                'campo_mapeado' => 'numero',
                'campo_nombre'  => 'N° Correlativo',
                'ejemplo'       => '1',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => 'TRABAJADOR',
                'encabezado'    => 'TRABAJADOR / RUT',
                'campo_mapeado' => 'nombre',
                'campo_nombre'  => 'Cosechador y R.U.T.',
                'ejemplo'       => $filasFinales[0]['nombre'] ?? '',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => 'JORNADAS',
                'encabezado'    => 'JORNADAS TRABAJADAS (' . count($todasLasFechas) . ' FECHAS)',
                'campo_mapeado' => 'jornada_dia',
                'campo_nombre'  => 'Jornadas y Fechas Faena',
                'ejemplo'       => !empty($filasFinales[0]['dias_trabajados']) ? ($filasFinales[0]['dias_trabajados'] . ' días') : '',
                'estado'        => 'aprobado_auto'
            ],
            [
                'columna'       => 'TOTAL',
                'encabezado'    => 'TOTAL BRUTO ($)',
                'campo_mapeado' => 'total_bruto',
                'campo_nombre'  => 'Total Liquidación ($)',
                'ejemplo'       => !empty($filasFinales[0]['pago_bruto']) ? ('$' . number_format($filasFinales[0]['pago_bruto'], 0, ',', '.')) : '',
                'estado'        => 'aprobado_auto'
            ]
        ];

        $valCount = 0;
        $advCount = 0;
        $errCount = 0;
        foreach ($filasFinales as $ff) {
            $st = $ff['estado_validacion'] ?? 'valido';
            if ($st === 'error') { $errCount++; } elseif ($st === 'advertencia') { $advCount++; } else { $valCount++; }
        }

        $resumen = [
            'total_detectados'      => count($filasFinales),
            'validos'               => $valCount,
            'con_advertencias'      => $advCount,
            'con_errores'           => $errCount,
            'total_kilos_documento' => 0.0,
            'total_kilos_validos'   => 0.0,
            'total_kilos_excluidos' => 0.0,
            'total_dias_validos'    => $totalDias,
            'total_bruto_validos'   => $totalBruto,
            'total_transporte'      => $transporteFinal ? $transporteFinal['total'] : 0.0,
            'gran_total_documento'  => $granTotal
        ];

        return [
            'tipo'                   => 'excel',
            'tipo_documento'         => 'matriz_asistencia_cuadrilla',
            'nombre_tipo_documento'  => 'Matriz de Asistencia Consolidada (' . count($resultadosHojas) . ' Hojas)',
            'confianza_clasificacion'=> 'alta',
            'cuadrilla_detectada'    => $cuadrillaTexto,
            'rango_fechas'           => ['desde' => $minFecha, 'hasta' => $maxFecha, 'texto' => "Del {$minFecha} al {$maxFecha}"],
            'transporte_cuadrilla'   => $transporteFinal,
            'fundo_detectado'        => null,
            'fecha_detectada'        => $minFecha,
            'discrepancias_contexto' => [],
            'filas'                  => $filasFinales,
            'total_kilos'            => 0.0,
            'total_bruto'            => $totalBruto,
            'resumen_validacion'     => $resumen,
            'columnas_detectadas'    => $columnasDetectadas,
            'hojas_disponibles'      => $hojasDisponiblesOpciones,
            'hoja_activa'            => '__TODAS__',
            'mensajes'               => [
                "Libro Excel de " . count($resultadosHojas) . " hojas consolidado exitosamente.",
                "Período completo: {$minFecha} al {$maxFecha} (" . count($todasLasFechas) . " fechas operativas).",
                "Total cosechadores: $" . number_format($totalBruto, 0, ',', '.') . ($transporteFinal ? " | Transporte Furgón: $" . number_format($transporteFinal['total'], 0, ',', '.') : "")
            ]
        ];
    }

    /**
     * Consolida hojas de pesajes por kilos estándar.
     */
    private static function consolidarRegistrosKilos(
        array $resultadosHojas,
        array $hojasDisponiblesOpciones,
        array $contexto
    ): array {
        $filasTodas = [];
        $totalKilos = 0.0;
        $validos = 0;
        $advertencias = 0;
        $errores = 0;

        foreach ($resultadosHojas as $res) {
            foreach ($res['filas'] as $f) {
                $f['numero_fila'] = count($filasTodas) + 1;
                $filasTodas[] = $f;
                $totalKilos += (float)($f['kilos'] ?? 0);
                if ($f['estado_validacion'] === 'valido') { $validos++; } elseif ($f['estado_validacion'] === 'advertencia') { $advertencias++; } else { $errores++; }
            }
        }

        $resumen = [
            'total_detectados'      => count($filasTodas),
            'validos'               => $validos,
            'con_advertencias'      => $advertencias,
            'con_errores'           => $errores,
            'total_kilos_documento' => $totalKilos,
            'total_kilos_validos'   => $totalKilos,
            'total_kilos_excluidos' => 0.0
        ];

        return [
            'tipo'                   => 'excel',
            'tipo_documento'         => 'registro_cosecha',
            'nombre_tipo_documento'  => 'Planilla Consolidada Multi-Hoja (' . count($resultadosHojas) . ' Hojas)',
            'confianza_clasificacion'=> 'alta',
            'fundo_detectado'        => null,
            'fecha_detectada'        => date('Y-m-d'),
            'discrepancias_contexto' => [],
            'filas'                  => $filasTodas,
            'total_kilos'            => $totalKilos,
            'resumen_validacion'     => $resumen,
            'columnas_detectadas'    => [],
            'hojas_disponibles'      => $hojasDisponiblesOpciones,
            'hoja_activa'            => '__TODAS__',
            'mensajes'               => [
                "Consolidado de " . count($resultadosHojas) . " hojas completado (" . count($filasTodas) . " pesajes, " . number_format($totalKilos, 1, ',', '.') . " kg)."
            ]
        ];
    }
}
