<?php

namespace App\Libraries;

use ZipArchive;

/**
 * Motor de Generación y Estandarización de Archivos Excel (.xlsx)
 * Sistema ERP Cosecha & Gestión
 *
 * Emite archivos OpenXML (.xlsx) nativos y válidos sin dependencias externas pesadas,
 * aplicando la paleta corporativa oficial,
 * formatos numéricos de moneda chilena y kilos, fórmulas vivas de suma
 * y configuración de impresión horizontal (Landscape A4/Carta) lista para terreno.
 *
 * @package App\Libraries
 */
class ExcelExportEngine
{
    /**
     * Paleta oficial de colores hex (ARGB para OpenXML)
     */
    private const COLOR_PRIMARY = 'FF13490B';      // Verde Vid #13490b
    private const COLOR_PRIMARY_LIGHT = 'FFE8F3E6';// Verde claro #e8f3e6
    private const COLOR_BERRY = 'FF550E3A';        // Berry/Vino #550e3a
    private const COLOR_GRAY_BG = 'FFF4F7F4';      // Fondo suave cebra
    private const COLOR_BORDER = 'FFD4E0D2';       // Borde tenue

    /**
     * Construye un archivo OpenXML (.xlsx) en memoria y retorna su contenido binario.
     *
     * @param string $sheetName Nombre de la pestaña.
     * @param array $headers Array asociativo o lista de columnas ['nombre' => string, 'width' => int, 'align' => string].
     * @param array $rows Matriz de filas de datos.
     * @param array $meta Metadatos de cabecera institucional (título, subtítulo, info).
     * @param array $totales Fila de totales o null.
     * @param array $firmas Lista de recuadros de firma al pie ['titulo' => string, 'subtitulo' => string].
     * @return string Contenido binario del archivo .xlsx.
     */
    public static function createSpreadsheet(
        string $sheetName,
        array $headers,
        array $rows,
        array $meta = [],
        ?array $totales = null,
        array $firmas = [],
        string $orientation = 'landscape',
        int $paperSize = 5
    ): string {
        $tempFile = tempnam(sys_get_temp_dir(), 'vb_xlsx_');
        $zip = new ZipArchive();

        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo inicializar el contenedor ZIP para la planilla Excel.');
        }

        // Recolectar strings compartidos para la tabla sharedStrings.xml
        $sharedStringsMap = [];
        $sharedStringsList = [];

        $getStringIndex = function(string $str) use (&$sharedStringsMap, &$sharedStringsList): int {
            if (isset($sharedStringsMap[$str])) {
                return $sharedStringsMap[$str];
            }
            $idx = count($sharedStringsList);
            $sharedStringsMap[$str] = $idx;
            $sharedStringsList[] = $str;
            return $idx;
        };

        // 1. Metadatos superiores (Razón social, RUT, título de documento)
        $metaRows = [];
        $empresaTitulo = $meta['empresa'] ?? (function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA');
        $rutGiro = $meta['rut_giro'] ?? ((function_exists('brand_rut') ? 'R.U.T.: ' . brand_rut() : 'R.U.T.: 76.000.000-0') . ' · Giro: ' . (function_exists('brand_activity') ? brand_activity() : 'Servicios Agrícolas y Cosecha Especializada'));
        $docTitulo = $meta['titulo_documento'] ?? 'DOCUMENTO OFICIAL DE COSECHA Y LIQUIDACIÓN';
        $subtitulo = $meta['subtitulo'] ?? ('Fecha de emisión: ' . date('d/m/Y H:i'));

        $metaRows[] = ['type' => 'empresa', 'text' => $empresaTitulo];
        $metaRows[] = ['type' => 'rut', 'text' => $rutGiro];
        $metaRows[] = ['type' => 'titulo', 'text' => $docTitulo];
        $metaRows[] = ['type' => 'subtitulo', 'text' => $subtitulo];

        if (!empty($meta['info_cuadro'])) {
            $metaRows[] = ['type' => 'info_cuadro', 'data' => $meta['info_cuadro']];
        }

        // 2. Construir sheetData XML
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $sheetXml .= '  <sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' . "\n";

        // Configuración de anchos de columnas
        $sheetXml .= '  <cols>' . "\n";
        $colIdx = 1;
        foreach ($headers as $h) {
            $w = $h['width'] ?? 15;
            $sheetXml .= '    <col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>' . "\n";
            $colIdx++;
        }
        $sheetXml .= '  </cols>' . "\n";

        $sheetXml .= '  <sheetData>' . "\n";

        $currentRowNum = 1;

        // Fila 1: Título Empresa
        $sheetXml .= '    <row r="' . $currentRowNum . '" ht="24" customHeight="1">' . "\n";
        $sheetXml .= '      <c r="A' . $currentRowNum . '" s="1" t="s"><v>' . $getStringIndex($empresaTitulo) . '</v></c>' . "\n";
        $sheetXml .= '    </row>' . "\n";
        $currentRowNum++;

        // Fila 2: RUT / Giro
        $sheetXml .= '    <row r="' . $currentRowNum . '" ht="18" customHeight="1">' . "\n";
        $sheetXml .= '      <c r="A' . $currentRowNum . '" s="2" t="s"><v>' . $getStringIndex($rutGiro) . '</v></c>' . "\n";
        $sheetXml .= '    </row>' . "\n";
        $currentRowNum++;

        // Fila 3: Título Documento
        $sheetXml .= '    <row r="' . $currentRowNum . '" ht="22" customHeight="1">' . "\n";
        $sheetXml .= '      <c r="A' . $currentRowNum . '" s="3" t="s"><v>' . $getStringIndex($docTitulo) . '</v></c>' . "\n";
        $sheetXml .= '    </row>' . "\n";
        $currentRowNum++;

        // Fila 4: Subtítulo
        $sheetXml .= '    <row r="' . $currentRowNum . '" ht="18" customHeight="1">' . "\n";
        $sheetXml .= '      <c r="A' . $currentRowNum . '" s="2" t="s"><v>' . $getStringIndex($subtitulo) . '</v></c>' . "\n";
        $sheetXml .= '    </row>' . "\n";
        $currentRowNum++;

        // Cuadro de parámetros si existe
        if (!empty($meta['info_cuadro'])) {
            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="6"><c r="A' . $currentRowNum . '"/></row>' . "\n";
            $currentRowNum++;

            foreach ($meta['info_cuadro'] as $paramLinea) {
                $sheetXml .= '    <row r="' . $currentRowNum . '" ht="18">' . "\n";
                $sheetXml .= '      <c r="A' . $currentRowNum . '" s="4" t="s"><v>' . $getStringIndex($paramLinea) . '</v></c>' . "\n";
                $sheetXml .= '    </row>' . "\n";
                $currentRowNum++;
            }
        }

        // Espacio antes de la tabla
        $sheetXml .= '    <row r="' . $currentRowNum . '" ht="8"><c r="A' . $currentRowNum . '"/></row>' . "\n";
        $currentRowNum++;

        // Fila de Encabezados de Tabla
        $headerRowNumber = $currentRowNum;
        $sheetXml .= '    <row r="' . $headerRowNumber . '" ht="26" customHeight="1">' . "\n";
        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheetXml .= '      <c r="' . $colLetter . $headerRowNumber . '" s="5" t="s"><v>' . $getStringIndex($h['nombre']) . '</v></c>' . "\n";
            $colLetter++;
        }
        $sheetXml .= '    </row>' . "\n";
        $currentRowNum++;

        // Filas de Datos
        $startDataRow = $currentRowNum;
        foreach ($rows as $rowIndex => $rowData) {
            $isEven = ($rowIndex % 2 === 0);
            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="20" customHeight="1">' . "\n";
            $colLetter = 'A';

            foreach ($headers as $hKey => $hDef) {
                $val = $rowData[$hKey] ?? '';
                $cellRef = $colLetter . $currentRowNum;
                $align = $hDef['align'] ?? 'left';
                $format = $hDef['format'] ?? 'text';

                if ($format === 'money') {
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . ($isEven ? '6' : '7') . '"><v>' . (float)$val . '</v></c>' . "\n";
                } elseif ($format === 'kilos') {
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . ($isEven ? '8' : '9') . '"><v>' . (float)$val . '</v></c>' . "\n";
                } elseif ($format === 'number') {
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . ($isEven ? '10' : '11') . '"><v>' . (float)$val . '</v></c>' . "\n";
                } elseif ($format === 'formula') {
                    $formulaStr = $val['formula'] ?? '';
                    $calcVal = $val['val'] ?? 0;
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . ($isEven ? '6' : '7') . '"><f>' . $formulaStr . '</f><v>' . (float)$calcVal . '</v></c>' . "\n";
                } else {
                    $styleId = ($align === 'center') ? ($isEven ? '12' : '13') : ($isEven ? '14' : '15');
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . $styleId . '" t="s"><v>' . $getStringIndex((string)$val) . '</v></c>' . "\n";
                }

                $colLetter++;
            }
            $sheetXml .= '    </row>' . "\n";
            $currentRowNum++;
        }
        $endDataRow = max($startDataRow, $currentRowNum - 1);

        // Fila de Totales con Fórmulas Vivas si aplica
        if (!empty($totales)) {
            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="24" customHeight="1">' . "\n";
            $colLetter = 'A';
            foreach ($headers as $hKey => $hDef) {
                $cellRef = $colLetter . $currentRowNum;
                $totDef = $totales[$hKey] ?? null;

                if ($totDef === null) {
                    $sheetXml .= '      <c r="' . $cellRef . '" s="16"/>' . "\n";
                } elseif (is_string($totDef) && !str_starts_with($totDef, '=')) {
                    $sheetXml .= '      <c r="' . $cellRef . '" s="16" t="s"><v>' . $getStringIndex($totDef) . '</v></c>' . "\n";
                } elseif (is_array($totDef) && isset($totDef['formula'])) {
                    $f = $totDef['formula'];
                    $v = $totDef['val'] ?? 0;
                    $style = ($totDef['format'] ?? '') === 'kilos' ? '17' : '18';
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . $style . '"><f>' . $f . '</f><v>' . $v . '</v></c>' . "\n";
                } elseif (is_numeric($totDef)) {
                    $style = ($hDef['format'] ?? '') === 'kilos' ? '17' : '18';
                    $sheetXml .= '      <c r="' . $cellRef . '" s="' . $style . '"><v>' . (float)$totDef . '</v></c>' . "\n";
                }
                $colLetter++;
            }
            $sheetXml .= '    </row>' . "\n";
            $currentRowNum++;
        }

        // Espacio para firmas
        if (!empty($firmas)) {
            $currentRowNum += 2;
            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="10"><c r="A' . $currentRowNum . '"/></row>' . "\n";
            $currentRowNum += 2;

            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="20">' . "\n";
            $colIndex = 1;
            foreach ($firmas as $f) {
                $colChar = self::getColLetter($colIndex);
                $sheetXml .= '      <c r="' . $colChar . $currentRowNum . '" s="19" t="s"><v>' . $getStringIndex('_________________________________') . '</v></c>' . "\n";
                $colIndex += 3;
            }
            $sheetXml .= '    </row>' . "\n";
            $currentRowNum++;

            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="18">' . "\n";
            $colIndex = 1;
            foreach ($firmas as $f) {
                $colChar = self::getColLetter($colIndex);
                $sheetXml .= '      <c r="' . $colChar . $currentRowNum . '" s="20" t="s"><v>' . $getStringIndex($f['titulo']) . '</v></c>' . "\n";
                $colIndex += 3;
            }
            $sheetXml .= '    </row>' . "\n";
            $currentRowNum++;

            $sheetXml .= '    <row r="' . $currentRowNum . '" ht="16">' . "\n";
            $colIndex = 1;
            foreach ($firmas as $f) {
                $colChar = self::getColLetter($colIndex);
                $sheetXml .= '      <c r="' . $colChar . $currentRowNum . '" s="21" t="s"><v>' . $getStringIndex($f['subtitulo']) . '</v></c>' . "\n";
                $colIndex += 3;
            }
            $sheetXml .= '    </row>' . "\n";
        }

        $sheetXml .= '  </sheetData>' . "\n";

        // Page Setup para Impresión en Tamaño Oficio (Legal / Folio 8.5 x 14 in)
        $sheetXml .= '  <pageMargins left="0.25" right="0.25" top="0.5" bottom="0.4" header="0.3" footer="0.3"/>' . "\n";
        $sheetXml .= '  <pageSetup paperSize="' . $paperSize . '" orientation="' . $orientation . '" fitToWidth="1" fitToHeight="0"/>' . "\n";
        $sheetXml .= '  <headerFooter>' . "\n";
        $sheetXml .= '    <oddHeader>&amp;L&amp;B' . htmlspecialchars($empresaTitulo) . '&amp;R&amp;I' . htmlspecialchars($docTitulo) . '</oddHeader>' . "\n";
        $sheetXml .= '    <oddFooter>&amp;LGenerado por ' . htmlspecialchars(function_exists('brand_name') ? brand_name() : 'ERP Cosecha & Gestión') . '&amp;RPágina &amp;P de &amp;N</oddFooter>' . "\n";
        $sheetXml .= '  </headerFooter>' . "\n";

        $sheetXml .= '</worksheet>';

        // 3. sharedStrings.xml
        $sstXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sstXml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($sharedStringsList) . '" uniqueCount="' . count($sharedStringsList) . '">' . "\n";
        foreach ($sharedStringsList as $str) {
            $sstXml .= '  <si><t>' . htmlspecialchars($str, ENT_XML1, 'UTF-8') . '</t></si>' . "\n";
        }
        $sstXml .= '</sst>';

        // 4. styles.xml
        $stylesXml = self::buildStylesXml();

        // 5. workbook.xml y estructuras de relación OpenXML
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="' . htmlspecialchars($sheetName, ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/sharedStrings.xml', $sstXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        return $binary;
    }

    /**
     * Construye la hoja de estilos XML con colores y fuentes institucionales
     */
    private static function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="3">
    <numFmt numFmtId="164" formatCode="&quot;$&quot;\ #,##0"/>
    <numFmt numFmtId="165" formatCode="#,##0.00\ &quot;kg&quot;"/>
    <numFmt numFmtId="166" formatCode="0"/>
  </numFmts>
  <fonts count="6">
    <!-- 0: Calibri 10 Regular -->
    <font><name val="Calibri"/><sz val="10"/></font>
    <!-- 1: Calibri 14 Bold Verde -->
    <font><b/><name val="Calibri"/><sz val="14"/><color rgb="' . self::COLOR_PRIMARY . '"/></font>
    <!-- 2: Calibri 9 Italic Muted -->
    <font><i/><name val="Calibri"/><sz val="9"/><color rgb="FF5E6B5D"/></font>
    <!-- 3: Calibri 12 Bold Berry -->
    <font><b/><name val="Calibri"/><sz val="12"/><color rgb="' . self::COLOR_BERRY . '"/></font>
    <!-- 4: Calibri 10 Bold Blanco (Header) -->
    <font><b/><name val="Calibri"/><sz val="10"/><color rgb="FFFFFFFF"/></font>
    <!-- 5: Calibri 10 Bold Verde (Totales) -->
    <font><b/><name val="Calibri"/><sz val="10"/><color rgb="' . self::COLOR_PRIMARY . '"/></font>
  </fonts>
  <fills count="5">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <!-- 2: Verde Primario Header -->
    <fill><patternFill patternType="solid"><fgColor rgb="' . self::COLOR_PRIMARY . '"/></patternFill></fill>
    <!-- 3: Verde Claro Resumen -->
    <fill><patternFill patternType="solid"><fgColor rgb="' . self::COLOR_PRIMARY_LIGHT . '"/></patternFill></fill>
    <!-- 4: Cebra Alternada Suave -->
    <fill><patternFill patternType="solid"><fgColor rgb="' . self::COLOR_GRAY_BG . '"/></patternFill></fill>
  </fills>
  <borders count="3">
    <!-- 0: Sin bordes -->
    <border><left/><right/><top/><bottom/></border>
    <!-- 1: Borde suave completo celda -->
    <border>
      <left style="thin"><color rgb="' . self::COLOR_BORDER . '"/></left>
      <right style="thin"><color rgb="' . self::COLOR_BORDER . '"/></right>
      <top style="thin"><color rgb="' . self::COLOR_BORDER . '"/></top>
      <bottom style="thin"><color rgb="' . self::COLOR_BORDER . '"/></bottom>
    </border>
    <!-- 2: Borde doble inferior para totales -->
    <border>
      <top style="thin"><color rgb="' . self::COLOR_PRIMARY . '"/></top>
      <bottom style="double"><color rgb="' . self::COLOR_PRIMARY . '"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="22">
    <!-- 0: Default -->
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <!-- 1: Empresa Titulo -->
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <!-- 2: RUT / Muted -->
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <!-- 3: Titulo Documento -->
    <xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <!-- 4: Info Cuadro -->
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>
    <!-- 5: Header Tabla (Verde oscuro, texto blanco) -->
    <xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center" wrapText="1"/>
    </xf>
    <!-- 6: Data Moneda Impar -->
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 7: Data Moneda Par (Cebra) -->
    <xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 8: Data Kilos Impar -->
    <xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 9: Data Kilos Par (Cebra) -->
    <xf numFmtId="165" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 10: Data Numero Impar -->
    <xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <!-- 11: Data Numero Par -->
    <xf numFmtId="166" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <!-- 12: Texto Centro Impar -->
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <!-- 13: Texto Centro Par -->
    <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <!-- 14: Texto Izquierda Impar -->
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment horizontal="left" vertical="center"/>
    </xf>
    <!-- 15: Texto Izquierda Par -->
    <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="left" vertical="center"/>
    </xf>
    <!-- 16: Totales Etiqueta (Verde Claro) -->
    <xf numFmtId="0" fontId="5" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="left" vertical="center"/>
    </xf>
    <!-- 17: Totales Kilos (Verde Claro) -->
    <xf numFmtId="165" fontId="5" fillId="3" borderId="2" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 18: Totales Moneda (Verde Claro) -->
    <xf numFmtId="164" fontId="5" fillId="3" borderId="2" xfId="0" applyFont="1" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="right" vertical="center"/>
    </xf>
    <!-- 19: Firma Linea -->
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1">
      <alignment horizontal="center" vertical="bottom"/>
    </xf>
    <!-- 20: Firma Titulo -->
    <xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">
      <alignment horizontal="center" vertical="top"/>
    </xf>
    <!-- 21: Firma Subtitulo -->
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">
      <alignment horizontal="center" vertical="top"/>
    </xf>
  </cellXfs>
</styleSheet>';
    }

    /**
     * Genera la Plantilla Oficial de Captura de Cosecha para Fundos (.xlsx).
     *
     * Permite que los fundos y pesadores de báscula completen los pesajes de terreno
     * en un formato estandarizado que se auto-clasifica y procesa al 100% en /cosecha/scan.
     */
    public static function generarPlantillaCapturaFundo(int $fundoId = 0, string $fecha = ''): array
    {
        $db = \Config\Database::connect();
        $fecha = !empty($fecha) ? $fecha : date('Y-m-d');

        $fundoNombre = '';
        if ($fundoId > 0) {
            $fundoRow = $db->table('fundos')->where('id_fundo', $fundoId)->get()->getRowArray();
            if ($fundoRow) {
                $fundoNombre = $fundoRow['nombre_fundo'];
            }
        }

        $templatePath = APPPATH . 'Templates/Plantilla_Oficial_Cosecha_Fundos_y_Bascula.xlsx';
        $filename = 'Plantilla_Oficial_Cosecha_Fundos_y_Bascula.xlsx';

        // Si existe la plantilla oficial personalizada de escritorio, entregarla con nombre reseteado
        if (file_exists($templatePath)) {
            if (!empty($fundoNombre)) {
                $tmpFile = tempnam(sys_get_temp_dir(), 'vb_tmpl_');
                if (copy($templatePath, $tmpFile)) {
                    $zip = new ZipArchive();
                    if ($zip->open($tmpFile) === true) {
                        $sst = $zip->getFromName('xl/sharedStrings.xml');
                        if ($sst !== false) {
                            $sst = str_replace(
                                'PREDIO AGRÍCOLA:__________________',
                                'PREDIO AGRÍCOLA: ' . htmlspecialchars($fundoNombre, ENT_XML1, 'UTF-8'),
                                $sst
                            );
                            if (!empty($fecha)) {
                                $sst = str_replace(
                                    'FECHA OPERATIVA: 2026-___-__',
                                    'FECHA OPERATIVA: ' . htmlspecialchars($fecha, ENT_XML1, 'UTF-8'),
                                    $sst
                                );
                            }
                            $zip->addFromString('xl/sharedStrings.xml', $sst);
                        }
                        $zip->close();
                        $content = file_get_contents($tmpFile);
                        @unlink($tmpFile);
                        if (!empty($content)) {
                            return [
                                'filename' => $filename,
                                'content'  => $content
                            ];
                        }
                    }
                }
            }

            return [
                'filename' => $filename,
                'content'  => (string)file_get_contents($templatePath)
            ];
        }

        $headers = [
            'num'           => ['nombre' => 'N°', 'width' => 6, 'align' => 'center', 'format' => 'number'],
            'rut'           => ['nombre' => 'R.U.T. Cosechador', 'width' => 16, 'align' => 'center', 'format' => 'text'],
            'nombre'        => ['nombre' => 'Nombre Cosechador', 'width' => 34, 'align' => 'left', 'format' => 'text'],
            'cuadrilla'     => ['nombre' => 'Cuadrilla / Chofer', 'width' => 24, 'align' => 'left', 'format' => 'text'],
            'kilos'         => ['nombre' => 'Kilos Cosechados (kg)', 'width' => 22, 'align' => 'right', 'format' => 'kilos'],
            'cuartel'       => ['nombre' => 'Cuartel / Melga', 'width' => 18, 'align' => 'center', 'format' => 'text'],
            'observaciones' => ['nombre' => 'Observaciones Báscula', 'width' => 26, 'align' => 'left', 'format' => 'text']
        ];

        // Plantilla oficial vacía para fundos y báscula: sin cosechadores precargados.
        // Contiene 40 filas formateadas formalmente y listas para completar en terreno o báscula.
        $rows = [];
        for ($i = 1; $i <= 40; $i++) {
            $rows[] = [
                'num'           => $i,
                'rut'           => '',
                'nombre'        => '',
                'cuadrilla'     => '',
                'kilos'         => 0.00,
                'cuartel'       => '',
                'observaciones' => ''
            ];
        }

        $startRow = 8;
        $endRow = $startRow + count($rows) - 1;

        $totales = [
            'num'   => 'TOTAL KILOS BÁSCULA',
            'kilos' => ['formula' => "SUM(E{$startRow}:E{$endRow})", 'val' => 0.00, 'format' => 'kilos']
        ];

        $meta = [
            'empresa'          => function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA',
            'rut_giro'         => (function_exists('brand_rut') ? 'R.U.T.: ' . brand_rut() : 'R.U.T.: 76.000.000-0') . ' · Giro: ' . (function_exists('brand_activity') ? brand_activity() : 'Servicios Agrícolas y Cosecha Especializada'),
            'titulo_documento' => 'PLANILLA OFICIAL DE BÁSCULA Y RECEPCIÓN DE COSECHA',
            'subtitulo'        => 'Fundo: ' . $fundoNombre . '  |  Fecha Faena: ' . $fecha,
            'info_cuadro'      => [
                'FUNDO AGRÍCOLA: ' . $fundoNombre . '   |   FECHA OPERATIVA: ' . $fecha . '   |   BÁSCULA N°: ______',
                'PLANTILLA ESTÁNDAR VACÍA: Ingrese los cosechadores y kilos pesados en la columna E. Guarde este archivo y cárguelo en /cosecha/scan para auto-clasificación, aprobación de columnas y carga directa a la base de datos.'
            ]
        ];

        $firmas = [
            ['titulo' => 'Encargado de Báscula / Fundo Mandante', 'subtitulo' => 'Firma y Aprobación de Pesaje'],
            ['titulo' => 'Jefe de Cuadrilla / Chofer', 'subtitulo' => 'Firma y RUT'],
            ['titulo' => 'Administración ' . (function_exists('brand_company') ? brand_company() : 'Agrícola'), 'subtitulo' => 'V°B° Recepción Terreno']
        ];

        $fundoSlug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fundoNombre);
        $filename = "Plantilla_Cosecha_{$fundoSlug}_{$fecha}.xlsx";

        // Generación en formato vertical Oficio (portrait, paperSize 5)
        $content = self::createSpreadsheet('Planilla Cosecha', $headers, $rows, $meta, $totales, $firmas, 'portrait', 5);

        return [
            'filename' => $filename,
            'content'  => $content
        ];
    }

    /**
     * Genera la Planilla Oficial Personalizada para un Chofer / Jefe de Cuadrilla (.xlsx)
     * con los 12-15 cosechadores de su furgón, deducciones y columna para firma física en terreno.
     */
    public static function generarPlanillaChofer(
        int $choferId, 
        string $tipoPeriodo, 
        string $fechaRef, 
        ?string $customDesde = null, 
        ?string $customHasta = null
    ): array
    {
        $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef, $customDesde, $customHasta);
        $desde = $rango['desde'];
        $hasta = $rango['hasta'];

        $db = \Config\Database::connect();

        $chofer = $db->table('choferes_jefes')->where('id_chofer', $choferId)->get()->getRowArray();
        if (!$chofer) {
            throw new \InvalidArgumentException('Chofer no encontrado en el sistema.');
        }

        $furgon = $db->table('furgones')->where('chofer_habitual_id', $choferId)->get()->getRowArray();
        $furgonPatente = $furgon['patente'] ?? 'Sin Furgón Asignado';

        $queryCosecha = $db->query("
            SELECT 
                t.id_trabajador,
                t.rut as trabajador_rut,
                t.nombre_completo as trabajador_nombre,
                t.modalidad_habitual,
                c.nombre_cuadrilla,
                COUNT(cr.id_registro) as total_faenas,
                SUM(cr.dias_trabajados) as total_dias,
                SUM(cr.kilos) as total_kilos,
                SUM(cr.pago_bruto) as subtotal_bruto,
                SUM(cr.descuento_furgon) as subtotal_furgon
            FROM trabajadores t
            LEFT JOIN cosecha_registros cr ON cr.trabajador_id = t.id_trabajador 
                 AND cr.is_active = TRUE
                 AND cr.fecha BETWEEN ? AND ?
            LEFT JOIN cuadrillas c ON c.id_cuadrilla = t.cuadrilla_habitual_id
            WHERE t.chofer_habitual_id = ? AND t.is_active = TRUE
            GROUP BY t.id_trabajador, t.rut, t.nombre_completo, t.modalidad_habitual, c.nombre_cuadrilla
            ORDER BY t.nombre_completo ASC
        ", [$desde, $hasta, $choferId])->getResultArray();

        $queryAdelantos = $db->query("
            SELECT trabajador_id, SUM(monto) as total_adelantos
            FROM adelantos
            WHERE fecha BETWEEN ? AND ?
            GROUP BY trabajador_id
        ", [$desde, $hasta])->getResultArray();

        $adelantosMap = [];
        foreach ($queryAdelantos as $ad) {
            $adelantosMap[$ad['trabajador_id']] = (float)$ad['total_adelantos'];
        }

        $headers = [
            'num'       => ['nombre' => 'N°', 'width' => 6, 'align' => 'center', 'format' => 'number'],
            'rut'       => ['nombre' => 'R.U.T.', 'width' => 15, 'align' => 'center', 'format' => 'text'],
            'nombre'    => ['nombre' => 'Cosechador', 'width' => 30, 'align' => 'left', 'format' => 'text'],
            'modalidad' => ['nombre' => 'Modalidad', 'width' => 12, 'align' => 'center', 'format' => 'text'],
            'dias'      => ['nombre' => 'Días', 'width' => 8, 'align' => 'center', 'format' => 'number'],
            'kilos'     => ['nombre' => 'Kilos (kg)', 'width' => 14, 'align' => 'right', 'format' => 'kilos'],
            'bruto'     => ['nombre' => 'Pago Bruto ($)', 'width' => 15, 'align' => 'right', 'format' => 'money'],
            'furgon'    => ['nombre' => 'Desc. Furgón ($)', 'width' => 15, 'align' => 'right', 'format' => 'money'],
            'adelantos' => ['nombre' => 'Anticipos ($)', 'width' => 14, 'align' => 'right', 'format' => 'money'],
            'liquido'   => ['nombre' => 'Líquido a Pagar ($)', 'width' => 17, 'align' => 'right', 'format' => 'money'],
            'firma'     => ['nombre' => 'Firma de Conformidad Cosechador', 'width' => 28, 'align' => 'center', 'format' => 'text']
        ];

        $rows = [];
        $contador = 1;
        $totalesAcum = ['dias' => 0, 'kilos' => 0, 'bruto' => 0, 'furgon' => 0, 'adelantos' => 0, 'liquido' => 0];

        foreach ($queryCosecha as $row) {
            $id = $row['id_trabajador'];
            $dias = (float)($row['total_dias'] ?? 0);
            $kilos = (float)($row['total_kilos'] ?? 0);
            $bruto = (float)($row['subtotal_bruto'] ?? 0);
            $furgonMonto = (float)($row['subtotal_furgon'] ?? 0);
            $adelanto = $adelantosMap[$id] ?? 0.0;
            $liquidoFinal = $bruto - $furgonMonto - $adelanto;

            $totalesAcum['dias']      += $dias;
            $totalesAcum['kilos']     += $kilos;
            $totalesAcum['bruto']     += $bruto;
            $totalesAcum['furgon']    += $furgonMonto;
            $totalesAcum['adelantos'] += $adelanto;
            $totalesAcum['liquido']   += $liquidoFinal;

            $rows[] = [
                'num'       => $contador++,
                'rut'       => $row['trabajador_rut'],
                'nombre'    => $row['trabajador_nombre'],
                'modalidad' => $row['modalidad_habitual'],
                'dias'      => $dias,
                'kilos'     => $kilos,
                'bruto'     => $bruto,
                'furgon'    => $furgonMonto,
                'adelantos' => $adelanto,
                'liquido'   => $liquidoFinal,
                'firma'     => ''
            ];
        }

        $startRow = 8;
        $endRow = max($startRow, $startRow + count($rows) - 1);

        $totales = [
            'num'       => 'TOTALES CUADRILLA',
            'dias'      => $totalesAcum['dias'],
            'kilos'     => ['formula' => "SUM(F{$startRow}:F{$endRow})", 'val' => $totalesAcum['kilos'], 'format' => 'kilos'],
            'bruto'     => ['formula' => "SUM(G{$startRow}:G{$endRow})", 'val' => $totalesAcum['bruto'], 'format' => 'money'],
            'furgon'    => ['formula' => "SUM(H{$startRow}:H{$endRow})", 'val' => $totalesAcum['furgon'], 'format' => 'money'],
            'adelantos' => ['formula' => "SUM(I{$startRow}:I{$endRow})", 'val' => $totalesAcum['adelantos'], 'format' => 'money'],
            'liquido'   => ['formula' => "SUM(J{$startRow}:J{$endRow})", 'val' => $totalesAcum['liquido'], 'format' => 'money'],
            'firma'     => ''
        ];

        $choferNombreClean = $chofer['nombre_completo'];
        $meta = [
            'empresa'          => function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA',
            'rut_giro'         => (function_exists('brand_rut') ? 'R.U.T.: ' . brand_rut() : 'R.U.T.: 76.000.000-0') . ' · Giro: ' . (function_exists('brand_activity') ? brand_activity() : 'Servicios Agrícolas y Cosecha Especializada'),
            'titulo_documento' => 'NÓMINA DE PAGO DE CUADRILLA Y CONTROL DE TRANSPORTE',
            'subtitulo'        => "Período: {$tipoPeriodo} ({$desde} al {$hasta})",
            'info_cuadro'      => [
                "CHOFER / JEFE: {$choferNombreClean} (RUT: {$chofer['rut']})   |   FURGÓN PATENTE: {$furgonPatente}",
                "INTEGRANTES: " . count($rows) . " cosechadores   |   TOTAL RECAUDACIÓN FURGÓN A PAGAR AL CHOFER: $" . number_format($totalesAcum['furgon'], 0, ',', '.')
            ]
        ];

        $firmas = [
            ['titulo' => "Chofer / Jefe de Cuadrilla: {$choferNombreClean}", 'subtitulo' => 'Conformidad de entrega y pago en terreno'],
            ['titulo' => 'Administración y Finanzas ' . (function_exists('brand_company') ? brand_company() : 'Agrícola'), 'subtitulo' => 'V°B° Tesorería Central']
        ];

        $choferSlug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $choferNombreClean);
        $filename = "Planilla_Chofer_{$choferSlug}_{$tipoPeriodo}_{$desde}_{$hasta}.xlsx";

        $content = self::createSpreadsheet('Planilla Chofer', $headers, $rows, $meta, $totales, $firmas);

        return [
            'filename' => $filename,
            'content'  => $content
        ];
    }

    /**
     * Genera la Planilla Oficial de Respaldo de Cosecha y Facturación para Fundos (.xlsx)
     * Resumen de kilos por fecha y furgón con tarifas pactadas, protegiendo la privacidad de los cosechadores.
     */
    public static function generarPlanillaFundo(
        int $fundoId, 
        string $tipoPeriodo, 
        string $fechaRef, 
        ?string $customDesde = null, 
        ?string $customHasta = null
    ): array
    {
        $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef, $customDesde, $customHasta);
        $desde = $rango['desde'];
        $hasta = $rango['hasta'];

        $db = \Config\Database::connect();

        $fundo = $db->table('fundos')->where('id_fundo', $fundoId)->get()->getRowArray();
        if (!$fundo) {
            throw new \InvalidArgumentException('Fundo no encontrado en el sistema.');
        }

        $tarifaKiloBase = (float)($fundo['tarifa_kilo_base'] ?? 600);
        $tarifaDiaBase = (float)($fundo['tarifa_dia_base'] ?? 28000);

        // Agrupar faenas por fecha y chofer/cuadrilla en el fundo
        $queryFaenas = $db->query("
            SELECT 
                cr.fecha,
                c.nombre_cuadrilla,
                ch.nombre_completo as chofer_nombre,
                fur.patente as furgon_patente,
                COUNT(DISTINCT cr.trabajador_id) as total_cosechadores,
                SUM(cr.kilos) as total_kilos,
                SUM(cr.dias_trabajados) as total_jornadas,
                SUM(cr.pago_bruto) as subtotal_bruto
            FROM cosecha_registros cr
            JOIN trabajadores t ON t.id_trabajador = cr.trabajador_id
            LEFT JOIN cuadrillas c ON c.id_cuadrilla = t.cuadrilla_habitual_id
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = t.chofer_habitual_id
            LEFT JOIN furgones fur ON fur.chofer_habitual_id = ch.id_chofer
            WHERE cr.is_active = TRUE AND cr.fundo_id = ? AND cr.fecha BETWEEN ? AND ?
            GROUP BY cr.fecha, c.nombre_cuadrilla, ch.nombre_completo, fur.patente
            ORDER BY cr.fecha ASC, c.nombre_cuadrilla ASC
        ", [$fundoId, $desde, $hasta])->getResultArray();

        $headers = [
            'num'          => ['nombre' => 'N°', 'width' => 6, 'align' => 'center', 'format' => 'number'],
            'fecha'        => ['nombre' => 'Fecha Faena', 'width' => 14, 'align' => 'center', 'format' => 'text'],
            'cuadrilla'    => ['nombre' => 'Cuadrilla / Furgón', 'width' => 24, 'align' => 'left', 'format' => 'text'],
            'chofer'       => ['nombre' => 'Chofer Responsable', 'width' => 26, 'align' => 'left', 'format' => 'text'],
            'personal'     => ['nombre' => 'Cosechadores', 'width' => 14, 'align' => 'center', 'format' => 'number'],
            'kilos'        => ['nombre' => 'Kilos Báscula (kg)', 'width' => 20, 'align' => 'right', 'format' => 'kilos'],
            'tarifa'       => ['nombre' => 'Tarifa Pactada ($/kg)', 'width' => 18, 'align' => 'right', 'format' => 'money'],
            'total_cobro'  => ['nombre' => 'Total Servicio Cosecha ($)', 'width' => 24, 'align' => 'right', 'format' => 'money']
        ];

        $rows = [];
        $contador = 1;
        $totalKilos = 0;
        $totalCobro = 0;

        foreach ($queryFaenas as $qf) {
            $kilos = (float)$qf['total_kilos'];
            $cobro = $kilos * $tarifaKiloBase;
            $totalKilos += $kilos;
            $totalCobro += $cobro;

            $rows[] = [
                'num'         => $contador++,
                'fecha'       => $qf['fecha'],
                'cuadrilla'   => ($qf['nombre_cuadrilla'] ?? 'Cuadrilla') . ' (' . ($qf['furgon_patente'] ?? 'N/A') . ')',
                'chofer'      => $qf['chofer_nombre'] ?? 'Sin chofer',
                'personal'    => (int)$qf['total_cosechadores'],
                'kilos'       => $kilos,
                'tarifa'      => $tarifaKiloBase,
                'total_cobro' => $cobro
            ];
        }

        $startRow = 8;
        $endRow = max($startRow, $startRow + count($rows) - 1);

        $totales = [
            'num'         => 'TOTALES GENERALES',
            'kilos'       => ['formula' => "SUM(F{$startRow}:F{$endRow})", 'val' => $totalKilos, 'format' => 'kilos'],
            'total_cobro' => ['formula' => "SUM(H{$startRow}:H{$endRow})", 'val' => $totalCobro, 'format' => 'money']
        ];

        $meta = [
            'empresa'          => function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA',
            'rut_giro'         => (function_exists('brand_rut') ? 'R.U.T.: ' . brand_rut() : 'R.U.T.: 76.000.000-0') . ' · Giro: ' . (function_exists('brand_activity') ? brand_activity() : 'Servicios Agrícolas y Cosecha Especializada'),
            'titulo_documento' => 'INFORME DE RENDIMIENTO DE BÁSCULA Y ESTADO DE PAGO',
            'subtitulo'        => "Fundo: {$fundo['nombre_fundo']}  |  Período: {$tipoPeriodo} ({$desde} al {$hasta})",
            'info_cuadro'      => [
                "CLIENTE / FUNDO: {$fundo['nombre_fundo']}   |   TARIFA BASE CONTRATADA: $" . number_format($tarifaKiloBase, 0, ',', '.') . " / kg",
                "ADMINISTRADOR DE CAMPO: " . ($fundo['administrador_contacto'] ?? 'No especificado') . "   |   UBICACIÓN: " . ($fundo['ubicacion'] ?? 'Maule')
            ]
        ];

        $firmas = [
            ['titulo' => 'Administrador de Fundo / Mandante', 'subtitulo' => 'Aprobación de Kilos y Báscula'],
            ['titulo' => 'Gerencia de Operaciones ' . (function_exists('brand_company') ? brand_company() : 'Agrícola'), 'subtitulo' => 'Emisión Oficial y Respaldo']
        ];

        $fundoSlug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fundo['nombre_fundo']);
        $filename = "Informe_Fundo_{$fundoSlug}_{$tipoPeriodo}_{$desde}_{$hasta}.xlsx";

        $content = self::createSpreadsheet('Estado de Pago Fundo', $headers, $rows, $meta, $totales, $firmas);

        return [
            'filename' => $filename,
            'content'  => $content
        ];
    }

    /**
     * Genera la Nómina Maestra Consolidada de Liquidaciones en Formato Oficial (.xlsx)
     */
    public static function generarConsolidadoLiquidacion(
        string $tipoPeriodo, 
        string $fechaRef, 
        ?string $customDesde = null, 
        ?string $customHasta = null
    ): array
    {
        $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef, $customDesde, $customHasta);
        $desde = $rango['desde'];
        $hasta = $rango['hasta'];

        $db = \Config\Database::connect();

        $queryCosecha = $db->query("
            SELECT 
                t.id_trabajador,
                t.rut as trabajador_rut,
                t.nombre_completo as trabajador_nombre,
                t.modalidad_habitual,
                COALESCE(STRING_AGG(DISTINCT cr.modalidad, ', '), t.modalidad_habitual) as modalidad_periodo,
                c.nombre_cuadrilla,
                fur.patente as furgon_patente,
                ch.nombre_completo as chofer_nombre,
                COUNT(cr.id_registro) as total_faenas,
                SUM(cr.dias_trabajados) as total_dias,
                SUM(cr.kilos) as total_kilos,
                SUM(cr.pago_bruto) as subtotal_bruto,
                SUM(cr.descuento_furgon) as subtotal_furgon
            FROM trabajadores t
            LEFT JOIN cosecha_registros cr ON cr.trabajador_id = t.id_trabajador 
                 AND cr.is_active = TRUE
                 AND cr.fecha BETWEEN ? AND ?
            LEFT JOIN cuadrillas c ON c.id_cuadrilla = t.cuadrilla_habitual_id
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = t.chofer_habitual_id
            LEFT JOIN furgones fur ON fur.chofer_habitual_id = ch.id_chofer
            WHERE t.is_active = TRUE
            GROUP BY t.id_trabajador, t.rut, t.nombre_completo, t.modalidad_habitual, c.nombre_cuadrilla, fur.patente, ch.nombre_completo
            ORDER BY c.nombre_cuadrilla ASC, t.nombre_completo ASC
        ", [$desde, $hasta])->getResultArray();

        $queryAdelantos = $db->query("
            SELECT trabajador_id, SUM(monto) as total_adelantos
            FROM adelantos
            WHERE fecha BETWEEN ? AND ?
            GROUP BY trabajador_id
        ", [$desde, $hasta])->getResultArray();

        $adelantosMap = [];
        foreach ($queryAdelantos as $ad) {
            $adelantosMap[$ad['trabajador_id']] = (float)$ad['total_adelantos'];
        }

        $headers = [
            'num'       => ['nombre' => 'N°', 'width' => 6, 'align' => 'center', 'format' => 'number'],
            'rut'       => ['nombre' => 'R.U.T.', 'width' => 15, 'align' => 'center', 'format' => 'text'],
            'nombre'    => ['nombre' => 'Cosechador', 'width' => 30, 'align' => 'left', 'format' => 'text'],
            'modalidad' => ['nombre' => 'Modalidad', 'width' => 14, 'align' => 'center', 'format' => 'text'],
            'cuadrilla' => ['nombre' => 'Cuadrilla', 'width' => 18, 'align' => 'center', 'format' => 'text'],
            'chofer'    => ['nombre' => 'Chofer / Furgón', 'width' => 24, 'align' => 'left', 'format' => 'text'],
            'dias'      => ['nombre' => 'Días', 'width' => 8, 'align' => 'center', 'format' => 'number'],
            'kilos'     => ['nombre' => 'Kilos (kg)', 'width' => 14, 'align' => 'right', 'format' => 'kilos'],
            'bruto'     => ['nombre' => 'Pago Bruto ($)', 'width' => 16, 'align' => 'right', 'format' => 'money'],
            'furgon'    => ['nombre' => 'Desc. Furgón ($)', 'width' => 15, 'align' => 'right', 'format' => 'money'],
            'adelantos' => ['nombre' => 'Anticipos ($)', 'width' => 14, 'align' => 'right', 'format' => 'money'],
            'liquido'   => ['nombre' => 'Líquido a Pagar ($)', 'width' => 18, 'align' => 'right', 'format' => 'money']
        ];

        $rows = [];
        $contador = 1;
        $totalesAcum = ['dias' => 0, 'kilos' => 0, 'bruto' => 0, 'furgon' => 0, 'adelantos' => 0, 'liquido' => 0];

        foreach ($queryCosecha as $row) {
            $id = $row['id_trabajador'];
            $dias = (float)($row['total_dias'] ?? 0);
            $kilos = (float)($row['total_kilos'] ?? 0);
            $bruto = (float)($row['subtotal_bruto'] ?? 0);
            $furgonMonto = (float)($row['subtotal_furgon'] ?? 0);
            $adelanto = $adelantosMap[$id] ?? 0.0;
            $liquidoFinal = $bruto - $furgonMonto - $adelanto;

            $totalesAcum['dias']      += $dias;
            $totalesAcum['kilos']     += $kilos;
            $totalesAcum['bruto']     += $bruto;
            $totalesAcum['furgon']    += $furgonMonto;
            $totalesAcum['adelantos'] += $adelanto;
            $totalesAcum['liquido']   += $liquidoFinal;

            $rows[] = [
                'num'       => $contador++,
                'rut'       => $row['trabajador_rut'],
                'nombre'    => $row['trabajador_nombre'],
                'modalidad' => $row['modalidad_periodo'] ?? $row['modalidad_habitual'] ?? 'Por kilo',
                'cuadrilla' => $row['nombre_cuadrilla'] ?? 'Sin asignar',
                'chofer'    => ($row['chofer_nombre'] ?? 'Sin chofer') . ' (' . ($row['furgon_patente'] ?? 'N/A') . ')',
                'dias'      => $dias,
                'kilos'     => $kilos,
                'bruto'     => $bruto,
                'furgon'    => $furgonMonto,
                'adelantos' => $adelanto,
                'liquido'   => $liquidoFinal
            ];
        }

        $startRow = 8;
        $endRow = max($startRow, $startRow + count($rows) - 1);

        $totales = [
            'num'       => 'TOTALES NÓMINA GENERAL',
            'dias'      => $totalesAcum['dias'],
            'kilos'     => ['formula' => "SUM(H{$startRow}:H{$endRow})", 'val' => $totalesAcum['kilos'], 'format' => 'kilos'],
            'bruto'     => ['formula' => "SUM(I{$startRow}:I{$endRow})", 'val' => $totalesAcum['bruto'], 'format' => 'money'],
            'furgon'    => ['formula' => "SUM(J{$startRow}:J{$endRow})", 'val' => $totalesAcum['furgon'], 'format' => 'money'],
            'adelantos' => ['formula' => "SUM(K{$startRow}:K{$endRow})", 'val' => $totalesAcum['adelantos'], 'format' => 'money'],
            'liquido'   => ['formula' => "SUM(L{$startRow}:L{$endRow})", 'val' => $totalesAcum['liquido'], 'format' => 'money']
        ];

        $meta = [
            'empresa'          => function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA',
            'rut_giro'         => (function_exists('brand_rut') ? 'R.U.T.: ' . brand_rut() : 'R.U.T.: 76.000.000-0') . ' · Giro: ' . (function_exists('brand_activity') ? brand_activity() : 'Servicios Agrícolas y Cosecha Especializada'),
            'titulo_documento' => 'CONSOLIDADO MAESTRO DE LIQUIDACIONES Y PAGO DE COSECHA',
            'subtitulo'        => "Período: {$tipoPeriodo} ({$desde} al {$hasta})",
            'info_cuadro'      => [
                "CONSOLIDACIÓN MULTIPERÍODO: {$tipoPeriodo}   |   RANGO: {$desde} al {$hasta}",
                "TOTAL COSECHADORES REGISTRADOS: " . count($rows) . " personas   |   TOTAL LÍQUIDO A PAGAR: $" . number_format($totalesAcum['liquido'], 0, ',', '.')
            ]
        ];

        $firmas = [
            ['titulo' => 'Gerencia General / Representante Legal', 'subtitulo' => 'Aprobación Oficial de Pago'],
            ['titulo' => 'Jefe de Operaciones Agrícolas', 'subtitulo' => 'Certificación de Labores y Pesajes'],
            ['titulo' => 'Auditoría y Control Interno', 'subtitulo' => 'Revisión y Cuadratura de Caja']
        ];

        $filename = "Consolidado_Liquidacion_{$tipoPeriodo}_{$desde}_{$hasta}.xlsx";

        $content = self::createSpreadsheet('Liquidación General', $headers, $rows, $meta, $totales, $firmas);

        return [
            'filename' => $filename,
            'content'  => $content
        ];
    }

    /**
     * Convierte número de columna 1..N a letra A..Z, AA..ZZ
     */
    private static function getColLetter(int $colIndex): string
    {
        $letter = '';
        while ($colIndex > 0) {
            $mod = ($colIndex - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $colIndex = intval(($colIndex - $mod) / 26);
        }
        return $letter;
    }
}
