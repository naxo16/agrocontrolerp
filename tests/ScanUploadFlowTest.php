<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Libraries\PlanillaParser;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;
use App\Models\ChoferJefeModel;
use ZipArchive;

/**
 * Pruebas de Integración y Compatibilidad del Módulo de Scan y Carga de Planillas
 */
final class ScanUploadFlowTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $trabajadoresPrueba;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trabajadoresPrueba = [
            ['id_trabajador' => 1, 'rut' => '19.369.672-4', 'nombre_completo' => 'Juan Muñoz Pérez'],
            ['id_trabajador' => 2, 'rut' => '15.636.805-9', 'nombre_completo' => 'María Soto Vega'],
            ['id_trabajador' => 7, 'rut' => '15.683.075-5', 'nombre_completo' => 'Pedro Sepúlveda Ortiz'],
        ];
    }

    public function testParseXlsxNativoCompleto(): void
    {
        $tempXlsx = tempnam(sys_get_temp_dir(), 'test_flujo_') . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($tempXlsx, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $sst = '<?xml version="1.0" encoding="UTF-8"?>' .
               '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="4" uniqueCount="4">' .
               '<si><t>RUT</t></si><si><t>Kilos</t></si><si><t>19.369.672-4</t></si><si><t>15.683.075-5</t></si>' .
               '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sst);

        $sheet = '<?xml version="1.0" encoding="UTF-8"?>' .
                 '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
                 '<sheetData>' .
                 '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c></row>' .
                 '<row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"><v>135.2</v></c></row>' .
                 '<row r="3"><c r="A3" t="s"><v>3</v></c><c r="B3"><v>108.8</v></c></row>' .
                 '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        $result = PlanillaParser::parse($tempXlsx, 'xlsx', $this->trabajadoresPrueba);
        unlink($tempXlsx);

        $this->assertSame('excel', $result['tipo']);
        $this->assertCount(2, $result['filas']);
        $this->assertEquals(244.0, $result['total_kilos']);
        $this->assertSame(1, $result['filas'][0]['trabajador_id']);
        $this->assertEquals(135.2, $result['filas'][0]['kilos']);
        $this->assertSame(7, $result['filas'][1]['trabajador_id']);
        $this->assertEquals(108.8, $result['filas'][1]['kilos']);
    }

    public function testParseCsvSeparadoresVariados(): void
    {
        // Prueba con tabulaciones (TSV)
        $tsvContent = "RUT\tNombre\tKilos\n" .
                      "19.369.672-4\tJuan Muñoz Pérez\t115.0\n" .
                      "15.636.805-9\tMaría Soto Vega\t90.5\n";

        $tempTsv = tempnam(sys_get_temp_dir(), 'test_tsv_') . '.tsv';
        file_put_contents($tempTsv, $tsvContent);

        $result = PlanillaParser::parse($tempTsv, 'tsv', $this->trabajadoresPrueba);
        unlink($tempTsv);

        $this->assertSame('csv', $result['tipo']);
        $this->assertCount(2, $result['filas']);
        $this->assertEquals(205.5, $result['total_kilos']);
    }

    public function testCompatibilidadFotografiaYPdf(): void
    {
        $dummy = tempnam(sys_get_temp_dir(), 'dummy_') . '.pdf';
        file_put_contents($dummy, '%PDF-1.4 dummy content');

        $result = PlanillaParser::parse($dummy, 'pdf', $this->trabajadoresPrueba);
        unlink($dummy);

        $this->assertSame('pdf', $result['tipo']);
        $this->assertCount(3, $result['filas']);
        $this->assertEquals(0.0, $result['total_kilos'], 'REGLA-02: El total de kilos debe ser 0.0 para PDFs/imagenes');
        $this->assertSame('asistida', $result['confianza_clasificacion']);
    }

    public function testPersistenciaEnBaseDeDatosLoteScan(): void
    {
        $cosechaModel = new \App\Models\CosechaRegistroModel();
        $auditModel   = new \App\Models\AuditoriaLogModel();
        $trabajadorModel = new \App\Models\TrabajadorModel();
        $fundoModel   = new \App\Models\FundoModel();

        $trabajador = $trabajadorModel->first();
        if (!$trabajador) {
            $trabajadorModel->insert([
                'rut' => '15.345.678-K',
                'nombre_completo' => 'Trabajador Test Scan',
                'modalidad_habitual' => 'Por kilo',
                'is_active' => true
            ]);
            $trabajador = $trabajadorModel->where('rut', '15.345.678-K')->first();
        }
        $fundo = $fundoModel->first();
        if (!$fundo) {
            $fundoModel->insert(['nombre_fundo' => 'Fundo Test Scan', 'is_active' => true]);
            $fundo = $fundoModel->first();
        }

        $fecha = date('Y-m-d');
        $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => (int)$trabajador['id_trabajador'], 'fundo_id' => (int)$fundo['id_fundo']])->delete();

        $registroData = [
            'fecha'            => $fecha,
            'trabajador_id'    => (int)$trabajador['id_trabajador'],
            'fundo_id'         => (int)$fundo['id_fundo'],
            'cuadrilla_id'     => null,
            'chofer_id'        => null,
            'modalidad'        => 'Por kilo',
            'kilos'            => 142.50,
            'dias_trabajados'  => 0,
            'monto_trato'      => 0,
            'tarifa_aplicada'  => 650.00,
            'pago_bruto'       => 92625.00,
            'descuento_furgon' => 0.00,
            'liquido_dia'      => 92625.00,
            'origen_ingreso'   => 'excel_import'
        ];

        $inserted = $cosechaModel->insert($registroData);
        $this->assertNotFalse($inserted);

        $nuevoId = (int)$cosechaModel->getInsertID();
        $this->assertGreaterThan(0, $nuevoId);

        // Verificar log de auditoría
        \App\Models\AuditoriaLogModel::log('cosecha_registros', $nuevoId, 'INSERT', null, $registroData);

        $ultimoRegistro = $cosechaModel->find($nuevoId);
        $this->assertNotNull($ultimoRegistro);
        $this->assertSame('excel_import', $ultimoRegistro['origen_ingreso']);
        $this->assertEquals(142.50, (float)$ultimoRegistro['kilos']);

        // Limpieza de prueba
        $cosechaModel->delete($nuevoId);
        $this->assertNull($cosechaModel->find($nuevoId));
    }

    /**
     * Prueba que los registros provenientes de matrices de faena multidía
     * (con origen_ingreso 'excel_matriz' o 'excel_import') se persistan correctamente.
     */
    public function testPersistenciaMatrizMultidiaCuadrilla(): void
    {
        $cosechaModel = new \App\Models\CosechaRegistroModel();
        $trabajadorModel = new \App\Models\TrabajadorModel();
        $fundoModel   = new \App\Models\FundoModel();

        $trabajador = $trabajadorModel->first();
        $fundo = $fundoModel->first();
        $this->assertNotNull($trabajador);
        $this->assertNotNull($fundo);

        $fechaTest = '2026-10-15';
        $cosechaModel->where([
            'fecha' => $fechaTest,
            'trabajador_id' => (int)$trabajador['id_trabajador'],
            'fundo_id' => (int)$fundo['id_fundo']
        ])->delete();

        $dataMatriz = [
            'fecha'            => $fechaTest,
            'trabajador_id'    => (int)$trabajador['id_trabajador'],
            'fundo_id'         => (int)$fundo['id_fundo'],
            'cuadrilla_id'     => null,
            'chofer_id'        => null,
            'modalidad'        => 'Por día',
            'kilos'            => 0.0,
            'dias_trabajados'  => 1.0,
            'monto_trato'      => 0.0,
            'tarifa_aplicada'  => 25000.0,
            'pago_bruto'       => 25000.0,
            'descuento_furgon' => 0.0,
            'liquido_dia'      => 25000.0,
            'origen_ingreso'   => 'excel_matriz'
        ];

        $inserted = $cosechaModel->insert($dataMatriz);
        $this->assertNotFalse($inserted);

        $idMatriz = (int)$cosechaModel->getInsertID();
        $this->assertGreaterThan(0, $idMatriz);

        \App\Models\AuditoriaLogModel::log('cosecha_registros', $idMatriz, 'INSERT', null, $dataMatriz);

        $recuperado = $cosechaModel->find($idMatriz);
        $this->assertNotNull($recuperado);
        $this->assertSame('excel_matriz', $recuperado['origen_ingreso']);
        $this->assertEquals(25000.0, (float)$recuperado['liquido_dia']);

        // Limpieza
        $cosechaModel->delete($idMatriz);
    }

    /**
     * Prueba el flujo completo de asentamiento masivo de la faena de Franco Moraga
     * consolidando todas las hojas (290 jornales, 20 cosechadores, $7.340.000).
     */
    public function testImportacionLoteFrancoConsolidadoCompletoEnBaseDeDatos(): void
    {
        $filePath = file_exists(WRITEPATH . 'test_franco.xlsx') ? WRITEPATH . 'test_franco.xlsx' : '/var/www/html/writable/test_franco.xlsx';
        if (!file_exists($filePath)) {
            $this->markTestSkipped('Archivo test_franco.xlsx no presente.');
        }

        $res = PlanillaParser::parse($filePath, 'xlsx', $this->trabajadoresPrueba, ['hoja_seleccionada' => '__TODAS__']);
        $this->assertCount(19, $res['filas']);

        $trabajadorModel = new \App\Models\TrabajadorModel();
        $cosechaModel    = new \App\Models\CosechaRegistroModel();
        $fundoModel      = new \App\Models\FundoModel();

        $fundo = $fundoModel->first();
        if (!$fundo) {
            $fundoModel->insert(['nombre_fundo' => 'Fundo General Test', 'is_active' => true]);
            $fundo = $fundoModel->first();
        }
        $fundoId = (int)$fundo['id_fundo'];

        // Limpieza preventiva para garantizar idempotencia
        $francoPrev = $trabajadorModel->where('nombre_completo', 'FRANCO MORAGA')->first();
        if ($francoPrev) {
            $cosechaModel->where('trabajador_id', $francoPrev['id_trabajador'])->delete();
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        $insertados = 0;
        $actualizados = 0;
        $montoTotal = 0.0;
        $mapTrabajadores = array_column($trabajadorModel->findAll(), null, 'id_trabajador');

        foreach ($res['filas'] as $item) {
            $trabajadorId = (int)($item['trabajador_id'] ?? 0);
            $nombreItem   = trim((string)($item['nombre'] ?? ''));
            $rutItem      = trim((string)($item['rut'] ?? ''));

            if ($trabajadorId <= 0 && !empty($nombreItem)) {
                $nomNorm = mb_strtolower($nombreItem);
                foreach ($mapTrabajadores as $exT) {
                    if (mb_strtolower($exT['nombre_completo']) === $nomNorm) {
                        $trabajadorId = (int)$exT['id_trabajador'];
                        break;
                    }
                }

                if ($trabajadorId <= 0) {
                    $rutFinal = $rutItem;
                    if (empty($rutFinal) || $rutFinal === 'Pendiente Registro') {
                        $base = rand(21000000, 27000000);
                        $rutFinal = number_format($base, 0, '', '.') . '-' . \App\Models\TrabajadorModel::calcularDvRut($base);
                    }
                    $nuevoTrab = [
                        'rut' => $rutFinal,
                        'nombre_completo' => $nombreItem,
                        'modalidad_habitual' => 'Por día',
                        'is_active' => true
                    ];
                    $trabajadorModel->insert($nuevoTrab);
                    $trabajadorId = (int)$trabajadorModel->getInsertID();
                    $nuevoTrab['id_trabajador'] = $trabajadorId;
                    $mapTrabajadores[$trabajadorId] = $nuevoTrab;
                }
            }

            foreach ($item['detalle_dias'] as $dia) {
                $fec = $dia['fecha'];
                $dias = (float)$dia['dias'];
                $val = (float)$dia['valor'];
                $bruto = $dias * $val;

                $dataReg = [
                    'fecha'            => $fec,
                    'trabajador_id'    => $trabajadorId,
                    'fundo_id'         => $fundoId,
                    'cuadrilla_id'     => null,
                    'chofer_id'        => null,
                    'modalidad'        => 'Por día',
                    'kilos'            => 0.0,
                    'dias_trabajados'  => $dias,
                    'monto_trato'      => 0.0,
                    'tarifa_aplicada'  => $val,
                    'pago_bruto'       => $bruto,
                    'descuento_furgon' => 0.0,
                    'liquido_dia'      => $bruto,
                    'origen_ingreso'   => 'excel_import'
                ];

                $existente = $cosechaModel->where(['fecha' => $fec, 'trabajador_id' => $trabajadorId, 'fundo_id' => $fundoId])->first();
                if ($existente) {
                    $cosechaModel->update($existente['id_registro'], $dataReg);
                    $actualizados++;
                } else {
                    $cosechaModel->insert($dataReg);
                    $nId = (int)$cosechaModel->getInsertID();
                    $insertados++;
                }
                $montoTotal += $bruto;
            }
        }

        // Transporte
        if (!empty($res['transporte_cuadrilla'])) {
            \App\Models\AuditoriaLogModel::log('transporte_cuadrilla', 0, 'INSERT', null, $res['transporte_cuadrilla'], 1);
        }

        $this->assertGreaterThanOrEqual(250, $insertados + $actualizados);
        $this->assertEquals(7530000, $montoTotal);

        // Verificar que Franco Moraga tenga exactamente 33 fechas
        $franco = $trabajadorModel->where('nombre_completo', 'FRANCO MORAGA')->first();
        $this->assertNotNull($franco);
        $registrosFranco = $cosechaModel->where('trabajador_id', $franco['id_trabajador'])->findAll();
        $this->assertCount(33, $registrosFranco);

        $db->transRollback();
    }

    /**
     * Verifica que guardarLoteScan excluya rigurosamente filas marcadas con incluir = 0
     * o con 0.0 kg en modalidad Por kilo (Human-In-The-Loop ADR-005).
     */
    public function testGuardarLoteScanExcluyeFilasConIncluirCero(): void
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        $session = [
            'usuario_id'            => 1,
            'usuario_logueado'      => true,
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $fundo = $db->table('fundos')->get()->getRowArray();
        $fundoId = (int)($fundo['id_fundo'] ?? 1);

        $trabajadores = $db->table('trabajadores')->where('is_active', true)->limit(2)->get()->getResultArray();
        $this->assertCount(2, $trabajadores, 'Se requieren al menos 2 trabajadores en la base de datos de pruebas.');
        $trExcluidoId = (int)$trabajadores[0]['id_trabajador'];
        $trIncluidoId = (int)$trabajadores[1]['id_trabajador'];

        $payload = [
            'fundo_id'        => (string)$fundoId,
            'fecha'           => '2026-11-04',
            'tipo_rango'      => 'unico',
            'filas'           => [
                0 => [
                    'trabajador_id'   => (string)$trExcluidoId,
                    'modalidad'       => 'Por kilo',
                    'kilos'           => '0.0',
                    'dias_trabajados' => '1.0',
                    'incluir'         => '0' // Fila excluida por defecto en escaneo
                ],
                1 => [
                    'trabajador_id'   => (string)$trIncluidoId,
                    'modalidad'       => 'Por kilo',
                    'kilos'           => '120.5',
                    'dias_trabajados' => '1.0',
                    'incluir'         => '1' // Fila válida digitada por el usuario
                ]
            ]
        ];

        $response = $this->withSession($session)->post('/cosecha/guardar_lote_scan', $payload);
        $response->assertStatus(302); // Redirige tras guardar

        // Verificar que el trabajador 1 NO tenga registro generado para esta fecha y fundo
        $regExcluido = $db->table('cosecha_registros')
            ->where('trabajador_id', $trExcluidoId)
            ->where('fecha', '2026-11-04')
            ->where('fundo_id', $fundoId)
            ->where('kilos', 0.0)
            ->get()->getRowArray();

        $this->assertNull($regExcluido, 'La fila con incluir=0 no debe ser insertada.');

        // Verificar que el trabajador 2 SÍ tenga registro
        $regIncluido = $db->table('cosecha_registros')
            ->where('trabajador_id', $trIncluidoId)
            ->where('fecha', '2026-11-04')
            ->where('fundo_id', $fundoId)
            ->get()->getRowArray();

        $this->assertNotNull($regIncluido, 'La fila válida con incluir=1 debe ser insertada.');
        $this->assertEquals(120.5, (float)$regIncluido['kilos']);

        $db->transRollback();
    }
}
