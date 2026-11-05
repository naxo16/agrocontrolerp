<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\CosechaRegistroModel;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;

/**
 * Pruebas automatizadas de Recepción Scan con Rangos de Fechas y Multimodalidad
 */
final class ScanRangoFechasTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionSupervisor;
    protected int $trabajadorId;
    protected int $fundoId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sessionSupervisor = [
            'usuario_logueado'      => true,
            'usuario_id'            => 2,
            'username'              => 'lucia',
            'rol'                   => 'SUPERVISORA',
            'debe_cambiar_password' => false
        ];

        $db = \Config\Database::connect();
        $t = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $this->trabajadorId = (int)($t['id_trabajador'] ?? 1);

        $f = $db->table('fundos')->where('is_active', true)->get()->getRowArray();
        $this->fundoId = (int)($f['id_fundo'] ?? 1);
    }

    /**
     * Test: Guardar lote scan en un rango de fechas con distribución equitativa
     */
    public function testGuardarLoteScanRangoFechas(): void
    {
        $db = \Config\Database::connect();
        $fechaDesde = '2024-09-02'; // Lunes
        $fechaHasta = '2024-09-06'; // Viernes (5 días)

        $db->table('cosecha_registros')
            ->where('fecha >=', $fechaDesde)
            ->where('fecha <=', $fechaHasta)
            ->where('trabajador_id', $this->trabajadorId)
            ->delete();

        $postData = [
            'fundo_id'           => (string)$this->fundoId,
            'nombre_fundo'       => 'Fundo Los Aromos',
            'tipo_rango'         => 'rango',
            'fecha_desde'        => $fechaDesde,
            'fecha_hasta'        => $fechaHasta,
            'excluir_domingos'   => '1',
            'distribucion_rango' => 'total_repartido',
            'tarifa_sugerida'    => '700',
            'filas'              => [
                [
                    'incluir'         => '1',
                    'trabajador_id'   => (string)$this->trabajadorId,
                    'modalidad'       => 'Por kilo',
                    'kilos'           => '100.0', // 100 kg totales a repartir en 5 días = 20 kg/día
                    'tarifa_aplicada' => '700'
                ]
            ]
        ];

        $res = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar_lote_scan', $postData);
        $res->assertSessionHas('success');

        $regs = $db->table('cosecha_registros')
            ->where('fecha >=', $fechaDesde)
            ->where('fecha <=', $fechaHasta)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->orderBy('fecha', 'ASC')
            ->get()->getResultArray();

        $this->assertCount(5, $regs, 'Deben crearse 5 registros diarios para el período');
        foreach ($regs as $r) {
            $this->assertEquals(20.0, (float)$r['kilos'], 'Cada día debe recibir 20 kg');
            $this->assertEquals(14000.0, (float)$r['liquido_dia'], 'Cada día debe liquidar $14.000');
            $this->assertEquals('Por kilo', $r['modalidad']);
        }
    }
}
