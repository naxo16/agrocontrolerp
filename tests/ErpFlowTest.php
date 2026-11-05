<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Models\TrabajadorModel;
use App\Models\CosechaRegistroModel;
use App\Models\AdelantoModel;
use App\Libraries\PayrollEngine;

/**
 * Pruebas de integración del flujo transaccional del ERP
 */
final class ErpFlowTest extends CIUnitTestCase
{
    public function testCalculoFlujoCompletoLiquidacion(): void
    {
        // 1. Simular faenas de un cosechador
        $modalidad = 'Por kilo';
        $tarifaKilo = 600.0;
        $tarifaFurgon = 2500.0;
        
        // Día 1: 100 kg
        $dia1 = PayrollEngine::calculateDailyRecord($modalidad, 100.0, 0, 0, $tarifaKilo, $tarifaFurgon);
        $this->assertEquals(60000.0, $dia1['pago_bruto']);
        $this->assertEquals(0.0, $dia1['descuento_furgon'], 'Descuento de furgón eliminado.');
        $this->assertEquals(60000.0, $dia1['liquido_dia']);

        // Día 2: 120 kg
        $dia2 = PayrollEngine::calculateDailyRecord($modalidad, 120.0, 0, 0, $tarifaKilo, $tarifaFurgon);
        $this->assertEquals(72000.0, $dia2['pago_bruto']);
        $this->assertEquals(0.0, $dia2['descuento_furgon'], 'Descuento de furgón eliminado.');
        $this->assertEquals(72000.0, $dia2['liquido_dia']);

        // Total acumulado
        $totalBruto = $dia1['pago_bruto'] + $dia2['pago_bruto']; // 132000
        $totalFurgon = $dia1['descuento_furgon'] + $dia2['descuento_furgon']; // 0
        $totalAdelantos = 10000.0; // Vale de 10.000

        $liquidoFinal = $totalBruto - $totalFurgon - $totalAdelantos;
        $this->assertEquals(122000.0, $liquidoFinal);

        // Generar QR Canónico
        $qr = PayrollEngine::generateCanonicalQRString(
            '19.369.672-4',
            'Juan Muñoz Pérez',
            '2025-12-08',
            '2025-12-14',
            220.0,
            $liquidoFinal
        );

        $this->assertSame('LIQ|19.369.672-4|Juan Muñoz Pérez|08-12-2025|14-12-2025|KG 220|LIQUIDO $122000', $qr);
    }

    public function testAlertaSaldoNegativo(): void
    {
        // Caso de sobre-endeudamiento por adelantos
        $bruto = 30000.0;
        $furgon = 0.0;
        $adelanto = 40000.0; // Mayor a lo ganado
        $liquido = $bruto - $furgon - $adelanto;

        $this->assertLessThan(0, $liquido);
        $this->assertEquals(-10000.0, $liquido);
    }
}
