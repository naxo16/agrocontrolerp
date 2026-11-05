<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use App\Libraries\PayrollEngine;
use App\Models\TrabajadorModel;

/**
 * Suite de pruebas unitarias para el motor financiero y validaciones del ERP.
 * Sistema ERP Cosecha & Gestión.
 */
final class PayrollEngineTest extends CIUnitTestCase
{
    /**
     * CP-01: Cálculo de pesaje por kilo y descuento de furgón
     * Caso: Juan Muñoz (118 kg a $600 - $2.500 furgón)
     */
    public function testCalculateDailyRecordPorKilo(): void
    {
        $result = PayrollEngine::calculateDailyRecord('Por kilo', 118, 0, 0, 600, 2500);

        $this->assertEquals(70800.0, $result['pago_bruto']);
        $this->assertEquals(0.0, $result['descuento_furgon'], 'Descuento de furgón eliminado permanentemente ($0).');
        $this->assertEquals(70800.0, $result['liquido_dia'], 'Líquido igual a bruto sin deducción de furgón.');
    }

    /**
     * CP-02: Generación canónica de cadena QR
     * Caso: Pedro Sepúlveda Ortiz
     */
    public function testGenerateCanonicalQRString(): void
    {
        $qr = PayrollEngine::generateCanonicalQRString(
            '15.683.075-5',
            'Pedro Sepúlveda Ortiz',
            '2025-12-10',
            '2025-12-10',
            93,
            23300
        );

        $expected = 'LIQ|15.683.075-5|Pedro Sepúlveda Ortiz|10-12-2025|10-12-2025|KG 93|LIQUIDO $23300';
        $this->assertSame($expected, $qr);
    }

    /**
     * CP-03: Resolución de período quincenal
     */
    public function testResolvePeriodDatesQuincenal(): void
    {
        $period = PayrollEngine::resolvePeriodDates('Quincenal', '2025-12-10');

        $this->assertSame('2025-12-01', $period['desde']);
        $this->assertSame('2025-12-15', $period['hasta']);
    }

    /**
     * CP-04: Resolución de período semanal (Lunes a Domingo ISO-8601)
     */
    public function testResolvePeriodDatesSemanal(): void
    {
        $period = PayrollEngine::resolvePeriodDates('Semanal', '2025-12-10');

        $this->assertSame('2025-12-08', $period['desde']);
        $this->assertSame('2025-12-14', $period['hasta']);
    }

    /**
     * CP-05: Validación de RUT chileno con algoritmo oficial Módulo 11
     */
    public function testValidarRutChileno(): void
    {
        // Válidos
        $this->assertTrue(TrabajadorModel::validarRutChileno('19.369.672-4'));
        $this->assertTrue(TrabajadorModel::validarRutChileno('15683075-5'));
        $this->assertTrue(TrabajadorModel::validarRutChileno(brand_rut()));

        // Inválidos
        $this->assertFalse(TrabajadorModel::validarRutChileno('19.369.672-9'));
        $this->assertFalse(TrabajadorModel::validarRutChileno('123'));
        $this->assertFalse(TrabajadorModel::validarRutChileno(''));
    }
}
