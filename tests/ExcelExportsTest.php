<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Libraries\ExcelExportEngine;
use App\Libraries\PlanillaParser;

final class ExcelExportsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionOperativa = [
        'usuario_logueado'      => true,
        'usuario_id'            => 1,
        'nombre'                => 'Julio Operaciones',
        'email'                 => 'julio@ejemplo.com',
        'username'              => 'julio',
        'rol'                   => 'GESTOR_OPERATIVO',
        'debe_cambiar_password' => false
    ];

    public function testGeneracionPlantillaCapturaFundo(): void
    {
        $db = \Config\Database::connect();
        $fundoPrueba = $db->table('fundos')->where('is_active', true)->orderBy('id_fundo', 'ASC')->get()->getRowArray();
        $fundoId = (int)($fundoPrueba['id_fundo'] ?? 1);

        $res = ExcelExportEngine::generarPlantillaCapturaFundo($fundoId, '2026-10-23');

        $this->assertNotEmpty($res['filename']);
        $this->assertStringEndsWith('.xlsx', $res['filename']);
        $this->assertGreaterThan(1000, strlen($res['content']));

        // Verificar que PlanillaParser puede leer este .xlsx generado nativamente
        $tempFile = tempnam(sys_get_temp_dir(), 'test_parse_');
        file_put_contents($tempFile, $res['content']);

        $trabajadores = $db->table('trabajadores')->where('is_active', true)->get()->getResultArray();
        $fundos = $db->table('fundos')->where('is_active', true)->get()->getResultArray();

        $parsed = PlanillaParser::parseXlsx($tempFile, $trabajadores, ['fundosDisponibles' => $fundos]);
        @unlink($tempFile);

        $this->assertSame('excel', $parsed['tipo']);
        $this->assertNotNull($parsed['fundo_detectado'], 'Debe autodetectar el fundo desde la plantilla');
        $this->assertContains($parsed['fundo_detectado']['nombre_fundo'], [$fundoPrueba['nombre_fundo'], 'Predio General', 'Fundo Central', 'Fundo Báscula Central', 'Fundo Demo Los Aromos']);
        $this->assertCount(0, $parsed['filas'], 'La plantilla oficial vacía no debe tener cosechadores precargados.');
        $this->assertNotEmpty($parsed['columnas_detectadas'], 'Debe detectar las columnas oficiales de la plantilla vacía.');
    }

    public function testGeneracionPlanillaChofer(): void
    {
        $db = \Config\Database::connect();
        $chofer = $db->table('choferes_jefes')->where('is_active', true)->get()->getRowArray();
        if (!$chofer) {
            $this->markTestSkipped('No hay chofer activo en base de datos para la prueba.');
        }

        $res = ExcelExportEngine::generarPlanillaChofer((int)$chofer['id_chofer'], 'Semanal', '2026-10-23');

        $this->assertNotEmpty($res['filename']);
        $this->assertStringContainsString('Planilla_Chofer', $res['filename']);
        $this->assertStringEndsWith('.xlsx', $res['filename']);
        $this->assertGreaterThan(1000, strlen($res['content']));
    }

    public function testGeneracionPlanillaFundo(): void
    {
        $res = ExcelExportEngine::generarPlanillaFundo(1, 'Semanal', '2026-10-23');

        $this->assertNotEmpty($res['filename']);
        $this->assertStringContainsString('Informe_Fundo', $res['filename']);
        $this->assertStringEndsWith('.xlsx', $res['filename']);
        $this->assertGreaterThan(1000, strlen($res['content']));
    }

    public function testGeneracionConsolidadoGeneral(): void
    {
        $res = ExcelExportEngine::generarConsolidadoLiquidacion('Semanal', '2026-10-23');

        $this->assertNotEmpty($res['filename']);
        $this->assertStringContainsString('Consolidado_Liquidacion', $res['filename']);
        $this->assertStringEndsWith('.xlsx', $res['filename']);
        $this->assertGreaterThan(1000, strlen($res['content']));
    }

    public function testRutaDescargaPlantillaFundo(): void
    {
        $result = $this->withSession($this->sessionOperativa)
            ->get('/cosecha/descargar_plantilla_fundo?fundo_id=1&fecha=2026-10-23');

        $result->assertOK();
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment;', $result->response()->getHeaderLine('Content-Disposition'));
    }

    public function testRutaExportarLiquidacionXlsx(): void
    {
        $result = $this->withSession($this->sessionOperativa)
            ->get('/liquidacion/exportar_xlsx?tipo_periodo=Semanal&fecha_ref=2026-10-23');

        $result->assertOK();
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment;', $result->response()->getHeaderLine('Content-Disposition'));
    }

    public function testRutaExportarChoferXlsx(): void
    {
        $db = \Config\Database::connect();
        $chofer = $db->table('choferes_jefes')->where('is_active', true)->get()->getRowArray();
        if (!$chofer) {
            $this->markTestSkipped('No hay chofer activo en BD.');
        }
        $choferId = (int)$chofer['id_chofer'];

        $result = $this->withSession($this->sessionOperativa)
            ->get("/liquidacion/exportar_chofer_xlsx?chofer_id={$choferId}&tipo_periodo=Semanal&fecha_ref=2026-10-23");

        $result->assertOK();
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment;', $result->response()->getHeaderLine('Content-Disposition'));
    }

    public function testRutaExportarFundoXlsx(): void
    {
        $db = \Config\Database::connect();
        $fundo = $db->table('fundos')->where('is_active', true)->get()->getRowArray();
        if (!$fundo) {
            $this->markTestSkipped('No hay fundo activo en BD.');
        }
        $fundoId = (int)$fundo['id_fundo'];

        $result = $this->withSession($this->sessionOperativa)
            ->get("/liquidacion/exportar_fundo_xlsx?fundo_id={$fundoId}&tipo_periodo=Semanal&fecha_ref=2026-10-23");

        $result->assertOK();
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment;', $result->response()->getHeaderLine('Content-Disposition'));
    }
}
