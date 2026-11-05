<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class ErpRoutesFeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionOperativa = [
        'usuario_logueado'      => true,
        'usuario_id'            => 1,
        'nombre'                => 'Administrador General',
        'email'                 => 'admin@ejemplo.com',
        'username'              => 'admin',
        'rol'                   => 'ADMIN_TECNICO',
        'debe_cambiar_password' => false
    ];

    public function testDashboardRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/');
        $result->assertOK();
        $result->assertSee('Panel General de Cosecha');
        $result->assertSee('assets/js/tour.js');
        $result->assertSee('assets/css/tour.css');
        $result->assertSee('vbBtnIniciarTour');
    }

    public function testCosechaRegistroRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/cosecha/registro');
        $result->assertOK();
        $result->assertSee('Registro Diario de Cosecha');
        $result->assertSee('data-tour="reg-fundo"');
        $result->assertSee('data-tour="reg-trabajador"');
        $result->assertDontSee('name="tarifa_furgon"');
        $result->assertDontSee('Descuento de Furgón / Pasaje');
    }

    public function testLiquidacionRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/liquidacion');
        $result->assertOK();
        $result->assertSee('Consolidado de Liquidaciones de Cosecha');
        $result->assertSee('data-tour="liq-filtros"');
    }

    public function testBoletaIndividualRouteConLogoEsquinado(): void
    {
        $db = \Config\Database::connect();
        $trabajador = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $trabajadorId = $trabajador['id_trabajador'] ?? 1;

        $result = $this->withSession($this->sessionOperativa)->get('/boleta/individual/' . $trabajadorId . '?desde=2026-08-29&hasta=2026-10-22');
        $result->assertOK();
        $result->assertSee('vb-boleta-header-logo');
        $result->assertSee(brand_logo_boleta());
        $result->assertSee(brand_rut());
        $result->assertSee('Liquidaci');
    }

    public function testBoletaPublicaMovilParaCelular(): void
    {
        $db = \Config\Database::connect();
        $trabajador = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $trabajadorId = (int)($trabajador['id_trabajador'] ?? 1);

        // 1. Verificación de Defensa Anti-IDOR: Intento de enumeración directa sin firma debe ser rechazado (403 Forbidden)
        $idorAttempt = $this->get('/boleta/publica/' . $trabajadorId . '?desde=2026-08-29&hasta=2026-10-22&descargar=1');
        $idorAttempt->assertStatus(403);
        $idorAttempt->assertSee('Acceso no autorizado');

        // 2. Intento con token adulterado / manipulado debe ser rechazado (403 Forbidden)
        $tamperedAttempt = $this->get('/boleta/publica?token=invalid_token_payload&descargar=1');
        $tamperedAttempt->assertStatus(403);

        // 3. Acceso legítimo con token criptográficamente firmado y con expiración
        $token = \App\Controllers\Boleta::generateSignedToken($trabajadorId, '2026-08-29', '2026-10-22');
        $result = $this->get('/boleta/publica?token=' . $token . '&descargar=1');
        $result->assertOK();
        $result->assertSee('Descargar PDF a mi Celular');
        $result->assertSee('html2pdf.bundle.min.js');
        $result->assertSee('vb-boleta-header-logo');
        $result->assertSee(brand_logo_boleta());
        $result->assertSee(brand_rut());
        $result->assertSee('Total Acumulado de Kilos Cosechados');
        $result->assertSee('***'); // PII enmascarada
    }

    public function testMatrizRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/matriz');
        $result->assertOK();
        $result->assertSee('Matriz Mensual de Cosecha');
        $result->assertSee('data-tour="matriz-filtros"');
        $result->assertSee('type="date"');
        $result->assertSee('id="inputFechaRefMatriz"');
        $result->assertSee('Mes Anterior');
        $result->assertSee('Mes Siguiente');

        // Prueba con parámetro de fecha específico (compatibilidad fecha_ref y mes)
        $resultConFecha = $this->withSession($this->sessionOperativa)->get('/matriz?fecha_ref=2026-09-15');
        $resultConFecha->assertOK();
        $resultConFecha->assertSee('Septiembre 2026');

        // Prueba con rango personalizado versatil en formato chileno dd-mm-yyyy
        $resultRango = $this->withSession($this->sessionOperativa)->get('/matriz?tipo_periodo=rango&desde=2026-10-26&hasta=2026-11-04');
        $resultRango->assertOK();
        $resultRango->assertSee('26-10-2026 al 04-11-2026');

        // Prueba con metrica liquido (debe mostrar Total Liquido a Pagar y no atribuir kilos erroneos)
        $resultLiquido = $this->withSession($this->sessionOperativa)->get('/matriz?vista=liquido');
        $resultLiquido->assertOK();
        $resultLiquido->assertSee('Total Líquido a Pagar');
        $resultLiquido->assertDontSee('· Total Cosechado:');

        $resultConMes = $this->withSession($this->sessionOperativa)->get('/matriz?mes=2026-09');
        $resultConMes->assertOK();
        $resultConMes->assertSee('Septiembre 2026');
    }

    public function testMaestroFurgonesRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/maestros/furgones');
        $result->assertOK();
        $result->assertSee('Maestro de Furgones de Transporte');
        $result->assertSee('Patente');
    }

    public function testMaestroChoferesRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/maestros/choferes');
        $result->assertOK();
        $result->assertSee('Maestro de Choferes');
        $result->assertSee('Liberado');
    }

    public function testMaestroTrabajadoresRoute(): void
    {
        $result = $this->withSession($this->sessionOperativa)->get('/maestros/trabajadores');
        $result->assertOK();
        $result->assertSee('Maestro de Trabajadores (Cosechadores)');
        $result->assertSee('data-tour="mae-trab-btn"');
    }
}
