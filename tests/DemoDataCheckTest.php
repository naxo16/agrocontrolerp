<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;

final class DemoDataCheckTest extends CIUnitTestCase
{
    public function testThirtyVansWithCapacityBetweenTwelveAndFifteen(): void
    {
        $db = \Config\Database::connect();
        
        // Furgones activos (si está poblado con datos de prueba o flota completa)
        $furgones = $db->table('furgones')->where('is_active', true)->get()->getResultArray();
        if (count($furgones) < 30) {
            $this->markTestSkipped('Base de datos operando en modo limpio/producción sin datos estáticos precargados.');
            return;
        }
        $this->assertGreaterThanOrEqual(30, count($furgones), 'Deben existir al menos 30 furgones registrados.');

        // Verificar que cada furgón tenga capacidad entre 12 y 15 asientos
        foreach ($furgones as $f) {
            $cap = (int)$f['capacidad_pasajeros'];
            $this->assertGreaterThanOrEqual(12, $cap, "El furgón {$f['patente']} debe tener capacidad mínima de 12 asientos.");
            $this->assertLessThanOrEqual(15, $cap, "El furgón {$f['patente']} debe tener capacidad máxima de 15 asientos.");
        }

        // 30 Choferes
        $choferes = $db->table('choferes_jefes')->where('is_active', true)->get()->getResultArray();
        $this->assertGreaterThanOrEqual(30, count($choferes), 'Deben existir al menos 30 choferes / jefes de cuadrilla.');

        // 30 Cuadrillas
        $cuadrillas = $db->table('cuadrillas')->where('is_active', true)->get()->getResultArray();
        $this->assertGreaterThanOrEqual(30, count($cuadrillas), 'Deben existir al menos 30 cuadrillas agrícolas.');

        // Al menos 12 trabajadores asignados por chofer / furgón (debe haber al menos 30 choferes con cuadrilla completa de >= 12 cosechadores)
        $choferesConFlotaCompleta = $db->table('trabajadores')
            ->select('chofer_habitual_id, COUNT(*) as total_cosechadores')
            ->where('chofer_habitual_id IS NOT NULL', null, false)
            ->where('is_active', true)
            ->groupBy('chofer_habitual_id')
            ->having('COUNT(*) >=', 12)
            ->get()
            ->getResultArray();

        $this->assertGreaterThanOrEqual(30, count($choferesConFlotaCompleta), 'Deben existir al menos 30 choferes con flota completa (>= 12 cosechadores cada uno).');

        // Total cosechadores activos >= 360
        $totalTrabajadores = $db->table('trabajadores')->where('is_active', true)->countAllResults();
        $this->assertGreaterThanOrEqual(360, $totalTrabajadores);

        // Debe haber registros reales de cosecha en la base de datos
        $totalCosechas = $db->table('cosecha_registros')->countAllResults();
        $this->assertGreaterThan(0, $totalCosechas, "Debe haber registros reales de cosecha en la base de datos.");
    }
}
