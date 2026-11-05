<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use App\Libraries\PlanillaParser;
use ZipArchive;

/**
 * Suite de Pruebas Intensivas para el Módulo de Escaneo y Parseo de Planillas
 */
final class PlanillaParserTest extends CIUnitTestCase
{
    private array $trabajadoresPrueba;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trabajadoresPrueba = [
            [
                'id_trabajador' => 1,
                'rut' => '19.369.672-4',
                'nombre_completo' => 'Juan Muñoz Pérez',
                'chofer_habitual_id' => 1
            ],
            [
                'id_trabajador' => 2,
                'rut' => '15.636.805-9',
                'nombre_completo' => 'María Soto Vega',
                'chofer_habitual_id' => 1
            ],
            [
                'id_trabajador' => 7,
                'rut' => '15.683.075-5',
                'nombre_completo' => 'Pedro Sepúlveda Ortiz',
                'chofer_habitual_id' => 2
            ]
        ];
    }

    /**
     * Prueba intensiva de parseo de CSV con delimitador punto y coma y coincidencia por RUT.
     */
    public function testParseCsvConPuntoYComa(): void
    {
        $csvContent = "RUT;Nombre;Kilos\n" .
                      "19.369.672-4;Juan Muñoz Pérez;118.5\n" .
                      "15.636.805-9;María Soto;95.0\n" .
                      "15.683.075-5;Pedro Sepúlveda;102.0\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($tempFile, $csvContent);

        $result = PlanillaParser::parse($tempFile, 'csv', $this->trabajadoresPrueba);
        unlink($tempFile);

        $this->assertSame('csv', $result['tipo']);
        $this->assertCount(3, $result['filas']);
        $this->assertEquals(315.5, $result['total_kilos']);

        // Verificar mapeo del primer trabajador
        $this->assertSame(1, $result['filas'][0]['trabajador_id']);
        $this->assertSame('19.369.672-4', $result['filas'][0]['rut']);
        $this->assertEquals(118.5, $result['filas'][0]['kilos']);
        $this->assertFalse($result['filas'][0]['dudoso']);
    }

    /**
     * Prueba intensiva de parseo de CSV con delimitador coma y comillas.
     */
    public function testParseCsvConComas(): void
    {
        $csvContent = "rut,nombre_trabajador,kilos_totales\n" .
                      "193696724,\"Muñoz Pérez, Juan\",130.0\n" .
                      "156830755,\"Sepúlveda Ortiz, Pedro\",112.5\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_comma_');
        file_put_contents($tempFile, $csvContent);

        $result = PlanillaParser::parse($tempFile, 'csv', $this->trabajadoresPrueba);
        unlink($tempFile);

        $this->assertCount(2, $result['filas']);
        $this->assertEquals(242.5, $result['total_kilos']);
        $this->assertSame(1, $result['filas'][0]['trabajador_id']);
        $this->assertSame(7, $result['filas'][1]['trabajador_id']);
    }

    /**
     * Prueba intensiva de detección de filas dudosas (pesaje fuera de rango o trabajador desconocido).
     */
    public function testDeteccionFilasDudosas(): void
    {
        $csvContent = "RUT;Nombre;Kilos\n" .
                      "19.369.672-4;Juan Muñoz;350.0\n" . // > 250 kg (dudoso)
                      "99.999.999-9;Desconocido;80.0\n";  // Cosechador no registrado

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_dudoso_');
        file_put_contents($tempFile, $csvContent);

        $result = PlanillaParser::parse($tempFile, 'csv', $this->trabajadoresPrueba);
        unlink($tempFile);

        $this->assertCount(2, $result['filas']);
        $this->assertTrue($result['filas'][0]['dudoso'], 'Kilos excesivos deben marcarse como dudosos');
        $this->assertTrue($result['filas'][1]['dudoso'], 'Trabajador no reconocido debe marcarse como dudoso');
    }

    /**
     * Prueba intensiva de creación y parseo de un archivo Excel .xlsx real OpenXML nativo.
     */
    public function testParseXlsxNativo(): void
    {
        $tempXlsx = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';

        // Generar estructura OpenXML mínima
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tempXlsx, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        // Shared strings
        $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="6" uniqueCount="6">' .
            '<si><t>RUT</t></si>' .
            '<si><t>Nombre</t></si>' .
            '<si><t>Kilos</t></si>' .
            '<si><t>19.369.672-4</t></si>' .
            '<si><t>Juan Muñoz Pérez</t></si>' .
            '<si><t>15.683.075-5</t></si>' .
            '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);

        // Sheet 1
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheetData>' .
            '<row r="1">' .
            '<c r="A1" t="s"><v>0</v></c>' .
            '<c r="B1" t="s"><v>1</v></c>' .
            '<c r="C1" t="s"><v>2</v></c>' .
            '</row>' .
            '<row r="2">' .
            '<c r="A2" t="s"><v>3</v></c>' .
            '<c r="B2" t="s"><v>4</v></c>' .
            '<c r="C2"><v>125.5</v></c>' .
            '</row>' .
            '<row r="3">' .
            '<c r="A3" t="s"><v>5</v></c>' .
            '<c r="B3"><v></v></c>' .
            '<c r="C3"><v>98.0</v></c>' .
            '</row>' .
            '</sheetData>' .
            '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        // Parsear con PlanillaParser
        $result = PlanillaParser::parse($tempXlsx, 'xlsx', $this->trabajadoresPrueba);
        unlink($tempXlsx);

        $this->assertSame('excel', $result['tipo']);
        $this->assertCount(2, $result['filas']);
        $this->assertEquals(223.5, $result['total_kilos']);
        $this->assertSame(1, $result['filas'][0]['trabajador_id']);
        $this->assertSame(7, $result['filas'][1]['trabajador_id']);
    }

    /**
     * Prueba de compatibilidad con modo fotografía / scan asistido.
     */
    public function testParseImageModoAsistido(): void
    {
        $dummyImage = tempnam(sys_get_temp_dir(), 'img_test_') . '.jpg';
        file_put_contents($dummyImage, 'dummy_binary_data');

        $result = PlanillaParser::parse($dummyImage, 'jpg', $this->trabajadoresPrueba);
        unlink($dummyImage);

        $this->assertSame('imagen', $result['tipo']);
        $this->assertCount(3, $result['filas']);
        $this->assertEquals(0.0, $result['total_kilos'], 'REGLA-02: Total de kilos debe iniciar en 0.0 para fotos');
        $this->assertSame('asistida', $result['confianza_clasificacion']);
    }

    /**
     * Prueba de rechazo seguro de extensiones ejecutables o maliciosas.
     */
    public function testRechazoExtensionMaliciosa(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PlanillaParser::parse('malicious.php', 'php', $this->trabajadoresPrueba);
    }

    /**
     * Prueba oficial de detección y extracción de planilla matriz de cuadrilla / contratista en hoja individual
     */
    public function testDeteccionMatrizCuadrillaFrancoExcel(): void
    {
        $filePath = file_exists(WRITEPATH . 'test_franco.xlsx') ? WRITEPATH . 'test_franco.xlsx' : '/var/www/html/writable/test_franco.xlsx';
        if (!file_exists($filePath)) {
            $this->markTestSkipped('Archivo test_franco.xlsx no presente.');
        }

        $result = PlanillaParser::parse($filePath, 'xlsx', $this->trabajadoresPrueba, ['hoja_seleccionada' => 'octubre 3']);

        $this->assertSame('matriz_asistencia_cuadrilla', $result['tipo_documento']);
        $this->assertSame('GRUPO FRANCO MORAGA', $result['cuadrilla_detectada']);
        $this->assertCount(9, $result['filas']);
        $this->assertEquals(1575000, $result['resumen_validacion']['total_bruto_validos']);
        $this->assertEquals(640000, $result['resumen_validacion']['total_transporte']);
        $this->assertEquals(2215000, $result['resumen_validacion']['gran_total_documento']);

        // Verificar primer trabajador (Franco Moraga, con RUT cruzado de Hoja2)
        $this->assertSame('FRANCO MORAGA', $result['filas'][0]['nombre']);
        $this->assertSame('20.273.969-5', $result['filas'][0]['rut']);
        $this->assertEquals(8, $result['filas'][0]['dias_trabajados']);
        $this->assertEquals(25000, $result['filas'][0]['tarifa_aplicada']);
        $this->assertEquals(200000, $result['filas'][0]['pago_bruto']);
        $this->assertCount(8, $result['filas'][0]['detalle_dias']);

        // Verificar trabajador con 1 solo día (Miguel Díaz, día 13-oct)
        $miguel = $result['filas'][5];
        $this->assertStringContainsString('miguel dia', \App\Libraries\PlanillaParser::normalizarTexto($miguel['nombre']));
        $this->assertEquals(1, $miguel['dias_trabajados']);
        $this->assertEquals(25000, $miguel['pago_bruto']);
        $this->assertCount(1, $miguel['detalle_dias']);
        $this->assertSame('2026-10-13', $miguel['detalle_dias'][0]['fecha']);

        // Verificar transporte
        $this->assertNotNull($result['transporte_cuadrilla']);
        $this->assertSame('TRANSPORTE', $result['transporte_cuadrilla']['nombre']);
        $this->assertEquals(80000, $result['transporte_cuadrilla']['tarifa_dia']);
        $this->assertEquals(640000, $result['transporte_cuadrilla']['total']);
    }

    /**
     * Prueba de consolidación multi-hoja completa de todas las faenas y fechas (FRANCO Septiembre 2026.xlsx)
     */
    public function testConsolidacionMultiHojaFrancoExcel(): void
    {
        $filePath = file_exists(WRITEPATH . 'test_franco.xlsx') ? WRITEPATH . 'test_franco.xlsx' : '/var/www/html/writable/test_franco.xlsx';
        if (!file_exists($filePath)) {
            $this->markTestSkipped('Archivo test_franco.xlsx no presente.');
        }

        $result = PlanillaParser::parse($filePath, 'xlsx', $this->trabajadoresPrueba, ['hoja_seleccionada' => '__TODAS__']);

        $this->assertSame('matriz_asistencia_cuadrilla', $result['tipo_documento']);
        $this->assertCount(19, $result['filas']);
        $this->assertEquals(7530000, $result['resumen_validacion']['total_bruto_validos']);
        $this->assertEquals(640000, $result['resumen_validacion']['total_transporte']);
        $this->assertEquals(8170000, $result['resumen_validacion']['gran_total_documento']);
        $this->assertSame('__TODAS__', $result['hoja_activa']);
        $this->assertGreaterThanOrEqual(7, count($result['hojas_disponibles']));
    }

    /**
     * Prueba de extracción de columnas detectadas para aprobación inicial
     * en formatos estructurados (CSV/Excel) y escaneo visual (Imagen/PDF).
     */
    public function testDeteccionYMetadatosColumnasParaAprobacionInicial(): void
    {
        // 1. Probar CSV
        $csvContent = "N°;RUT Cosechador;Nombre Completo;Cuadrilla;Kilos Pesados\n" .
                      "1;19.369.672-4;Juan Muñoz Pérez;Cuadrilla 1;120.0\n";
        $tempFile = tempnam(sys_get_temp_dir(), 'test_col_');
        file_put_contents($tempFile, $csvContent);

        $resCsv = PlanillaParser::parse($tempFile, 'csv', $this->trabajadoresPrueba);
        unlink($tempFile);

        $this->assertArrayHasKey('columnas_detectadas', $resCsv);
        $this->assertNotEmpty($resCsv['columnas_detectadas']);
        
        $camposMapeados = array_column($resCsv['columnas_detectadas'], 'campo_mapeado');
        $this->assertContains('rut', $camposMapeados);
        $this->assertContains('nombre', $camposMapeados);
        $this->assertContains('kilos', $camposMapeados);

        // 2. Probar Scan de Foto / Imagen
        $dummyImg = tempnam(sys_get_temp_dir(), 'test_img_') . '.jpg';
        file_put_contents($dummyImg, 'fake-image-content');

        $resImg = PlanillaParser::parse($dummyImg, 'jpg', $this->trabajadoresPrueba);
        unlink($dummyImg);

        $this->assertArrayHasKey('columnas_detectadas', $resImg);
        $this->assertNotEmpty($resImg['columnas_detectadas']);
        $camposImg = array_column($resImg['columnas_detectadas'], 'campo_mapeado');
        $this->assertContains('rut', $camposImg);
        $this->assertContains('nombre', $camposImg);
        $this->assertContains('kilos', $camposImg);
    }

    /**
     * Prueba estricta REGLA-02: El escaneo de imágenes/PDF NO debe inventar kilos ni usar mocks.
     * Los kilos deben ser estrictamente 0.0, con advertencia y deseleccionados para requerir digitación manual (ADR-005).
     */
    public function testParseImageOrPdfNoInventaKilos(): void
    {
        $dummyImg = tempnam(sys_get_temp_dir(), 'test_zero_kilos_') . '.jpg';
        file_put_contents($dummyImg, 'imagen-de-prueba-terreno');

        $result = PlanillaParser::parse($dummyImg, 'jpg', $this->trabajadoresPrueba);
        unlink($dummyImg);

        $this->assertSame('imagen', $result['tipo']);
        $this->assertEquals(0.0, $result['total_kilos'], 'El total de kilos debe ser estrictamente 0.0 para imágenes');
        $this->assertSame('asistida', $result['confianza_clasificacion']);

        // Verificar que ninguna fila tenga kilos inventados
        foreach ($result['filas'] as $fila) {
            $this->assertEquals(0.0, $fila['kilos'], 'Los kilos individuales deben ser 0.0 (sin valores ficticios)');
            $this->assertTrue($fila['dudoso'], 'La fila debe marcarse como dudosa para requerir verificación humana');
            $this->assertSame('advertencia', $fila['estado_validacion']);
            $this->assertFalse($fila['incluir'], 'La fila no debe incluirse automáticamente hasta que se digiten kilos');
            $this->assertSame('requiere_digitacion_visual', $fila['tipo_incidencia']);
        }
    }
}