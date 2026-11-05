<?php

declare(strict_types=1);

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Services\CosechaService;
use App\Services\LiquidacionService;
use App\Services\DashboardService;
use App\Services\TrabajadorService;

/**
 * Pruebas Automatizadas de la Arquitectura Desacoplada y Modular (API RESTful + Servicios)
 */
final class ApiDecoupledArchitectureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionAdmin;
    protected int $trabajadorId;
    protected int $choferId;
    protected int $fundoId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sessionAdmin = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $db = \Config\Database::connect();
        $t = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $this->trabajadorId = (int)($t['id_trabajador'] ?? 1);

        $ch = $db->table('choferes_jefes')->where('is_active', true)->get()->getRowArray();
        $this->choferId = (int)($ch['id_chofer'] ?? 1);

        $f = $db->table('fundos')->where('is_active', true)->get()->getRowArray();
        $this->fundoId = (int)($f['id_fundo'] ?? 1);
    }

    /**
     * Test: Capa de Servicios - TrabajadorService
     */
    public function testTrabajadorService(): void
    {
        $service = new TrabajadorService();
        $activos = $service->getActivosConRelaciones();
        $this->assertIsArray($activos);

        $integrantes = $service->getIntegrantesPorChofer($this->choferId);
        $this->assertIsArray($integrantes);

        $resueltoId = $service->resolverOCrear('Test Worker Decoupled', '11.111.111-1', null, 'Por día');
        $this->assertGreaterThan(0, $resueltoId);
    }

    /**
     * Test: Capa de Servicios - CosechaService
     */
    public function testCosechaService(): void
    {
        $service = new CosechaService();
        $guardado = $service->guardarIndividual([
            'trabajador_id'   => $this->trabajadorId,
            'fundo_id'        => $this->fundoId,
            'fecha'           => '2026-09-15',
            'modalidad'       => 'Por día',
            'dias_trabajados' => 1.0,
            'tarifa_aplicada' => 25000.0
        ], 1);

        $this->assertTrue($guardado['success']);
        $this->assertGreaterThanOrEqual(1, $guardado['insertados'] + $guardado['actualizados']);

        $registros = $service->getRegistros('2026-09-15', '2026-09-15');
        $this->assertNotEmpty($registros);
    }

    /**
     * Test: Capa de Servicios - LiquidacionService y DashboardService
     */
    public function testLiquidacionYDashboardServices(): void
    {
        $liqService = new LiquidacionService();
        $liq = $liqService->calcularConsolidado('Semanal', '2026-09-15');
        $this->assertArrayHasKey('periodo', $liq);
        $this->assertArrayHasKey('totales', $liq);
        $this->assertArrayHasKey('filas', $liq);

        $dashService = new DashboardService();
        $kpis = $dashService->getKpis();
        $this->assertArrayHasKey('totalTrabajadores', $kpis);
        $this->assertArrayHasKey('totalChoferes', $kpis);
        $this->assertArrayHasKey('totalKilos', $kpis);
        $this->assertArrayHasKey('totalBruto', $kpis);
    }

    /**
     * Test: API RESTful - GET /api/v1/cosecha
     */
    public function testApiGetCosecha(): void
    {
        $res = $this->withSession($this->sessionAdmin)->get('/api/v1/cosecha?fecha=2026-09-15&filtro_rango=todos');
        $res->assertStatus(200);

        $json = json_decode($res->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('registros', $json['data']);
    }

    /**
     * Test: API RESTful - POST /api/v1/cosecha
     */
    public function testApiPostCosecha(): void
    {
        $payload = [
            'trabajador_id'   => (string)$this->trabajadorId,
            'fundo_id'        => (string)$this->fundoId,
            'fecha'           => '2026-09-20',
            'modalidad'       => 'Por kilo',
            'kilos'           => '50.5',
            'tarifa_aplicada' => '700'
        ];

        $res = $this->withSession($this->sessionAdmin)->post('/api/v1/cosecha', $payload);
        $res->assertStatus(201);

        $json = json_decode($res->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertEquals(201, $res->response()->getStatusCode());
    }

    /**
     * Test: API RESTful - GET /api/v1/choferes/{id}/integrantes
     */
    public function testApiGetChoferIntegrantes(): void
    {
        $res = $this->withSession($this->sessionAdmin)->get("/api/v1/choferes/{$this->choferId}/integrantes");
        $res->assertStatus(200);

        $json = json_decode($res->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('integrantes', $json['data']);
    }

    /**
     * Test: API RESTful - GET /api/v1/liquidaciones
     */
    public function testApiGetLiquidaciones(): void
    {
        $res = $this->withSession($this->sessionAdmin)->get('/api/v1/liquidaciones?tipo_periodo=Semanal&fecha_ref=2026-09-20');
        $res->assertStatus(200);

        $json = json_decode($res->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('totales', $json['data']);
    }

    /**
     * Test: API RESTful - GET /api/v1/dashboard/kpis
     */
    public function testApiGetDashboardKpis(): void
    {
        $res = $this->withSession($this->sessionAdmin)->get('/api/v1/dashboard/kpis');
        $res->assertStatus(200);

        $json = json_decode($res->getJSON(), true);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('totalTrabajadores', $json['data']);
    }

    /**
     * Test: API RESTful - DELETE /api/v1/cosecha/{id}
     */
    public function testApiDeleteCosecha(): void
    {
        $db = \Config\Database::connect();
        $reg = $db->table('cosecha_registros')->where('is_active', true)->get()->getRowArray();
        if ($reg) {
            $id = (int)$reg['id_registro'];
            $res = $this->withSession($this->sessionAdmin)->delete("/api/v1/cosecha/{$id}");
            $res->assertStatus(200);

            $json = json_decode($res->getJSON(), true);
            $this->assertTrue($json['success']);
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * Test: API RESTful - Rechazo de Acceso No Autenticado (401 Unauthorized con formato JSON)
     */
    public function testApiRechazaAccesoSinAutenticacionDevolviendo401ConJson(): void
    {
        // Petición AJAX/API sin sesión
        $res = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('/api/v1/cosecha');
        $res->assertStatus(401);

        $json = json_decode($res->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('Sesión no iniciada', $json['message']);
    }

    /**
     * Test: API RESTful - Validación de Entrada y Rechazo de Payload Inválido (400 Bad Request)
     */
    public function testApiPostRechazaPayloadInvalidoCon400(): void
    {
        // Payload inválido sin trabajador ni datos mínimos requeridos
        $payload = [
            'modalidad' => 'Por kilo',
            'kilos'     => '-10'
        ];

        $res = $this->withSession($this->sessionAdmin)->post('/api/v1/cosecha', $payload);
        $res->assertStatus(400);

        $json = json_decode($res->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertNotEmpty($json['message']);
    }

    /**
     * Test: Configuración de Proxy IPs Dinámicas para resolución de IP real detrás de Reverse Proxy
     */
    public function testProxyIPsConfigurationLoadsFromEnvironment(): void
    {
        putenv('app.proxyIPs=127.0.0.1, 172.16.0.1, 10.0.0.1');
        $_ENV['app.proxyIPs'] = '127.0.0.1, 172.16.0.1, 10.0.0.1';

        $config = new \Config\App();
        $this->assertArrayHasKey('127.0.0.1', $config->proxyIPs);
        $this->assertArrayHasKey('172.16.0.1', $config->proxyIPs);
        $this->assertArrayHasKey('10.0.0.1', $config->proxyIPs);
        $this->assertEquals('X-Forwarded-For', $config->proxyIPs['127.0.0.1']);

        // Limpieza de entorno
        putenv('app.proxyIPs');
        unset($_ENV['app.proxyIPs']);
    }

    /**
     * Test: API RESTful - Rechazo de Payload JSON Malformado o con Tipos Inválidos (400 Bad Request)
     */
    public function testApiPostRechazaPayloadJsonConDatosInvalidosTipados(): void
    {
        $payloadInvalido = [
            'trabajador_id'   => 'no-es-un-id',
            'fundo_id'        => 999999,
            'fecha'           => 'fecha-invalida',
            'modalidad'       => 'ModalidadDesconocida',
            'kilos'           => 'abc'
        ];

        $res = $this->withSession($this->sessionAdmin)->post('/api/v1/cosecha', $payloadInvalido);
        $res->assertStatus(400);

        $json = json_decode($res->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertNotEmpty($json['message']);
    }

    /**
     * Test: Seguridad RBAC - Rechazo de Petición AJAX con 403 Forbidden cuando el Rol es Insuficiente
     */
    public function testRoleFilterRechazaPeticionAjaxCon403PorRolInsuficiente(): void
    {
        $sessionOperario = [
            'usuario_logueado'      => true,
            'usuario_id'            => 3,
            'username'              => 'lucia',
            'rol'                   => 'OPERARIO',
            'debe_cambiar_password' => false
        ];

        // Intentar acceder a ruta técnica administrativa protegida por role:ADMIN_TECNICO
        $res = $this->withSession($sessionOperario)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/admin/usuarios');

        $res->assertStatus(403);
        $json = json_decode($res->getJSON(), true);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('Acceso denegado', $json['message']);
    }
}
