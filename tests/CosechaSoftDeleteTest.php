<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\CosechaRegistroModel;
use App\Models\AuditoriaLogModel;

/**
 * Pruebas automatizadas de Eliminación Segura (Soft Delete) de Registros de Cosecha
 */
final class CosechaSoftDeleteTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionSupervisor;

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
    }

    public function testEliminacionIndividualSoftDelete(): void
    {
        $db = \Config\Database::connect();
        $cosechaModel = new CosechaRegistroModel();

        $t = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $trabId = (int)($t['id_trabajador'] ?? 1);

        $f = $db->table('fundos')->where('is_active', true)->get()->getRowArray();
        $fundoId = (int)($f['id_fundo'] ?? 1);

        // Crear registro de prueba
        $insertData = [
            'fecha' => '2026-10-28',
            'trabajador_id' => $trabId,
            'fundo_id' => $fundoId,
            'modalidad' => 'Por kilo',
            'kilos' => 50.0,
            'dias_trabajados' => 1.0,
            'monto_trato' => 0.0,
            'tarifa_aplicada' => 700.0,
            'pago_bruto' => 35000.0,
            'descuento_furgon' => 0.0,
            'liquido_dia' => 35000.0,
            'origen_ingreso' => 'manual',
            'is_active' => true
        ];

        // Limpiar previo si existiera
        $db->table('cosecha_registros')->where('fecha', '2026-10-28')->where('trabajador_id', $trabId)->where('fundo_id', $fundoId)->delete();

        $id = $cosechaModel->insert($insertData);
        $this->assertIsNumeric($id);

        $regAntes = $cosechaModel->find($id);
        $this->assertTrue((bool)$regAntes['is_active']);

        // Ejecutar eliminación individual
        $res = $this->withSession($this->sessionSupervisor)->post('/cosecha/eliminar/' . $id);
        $res->assertRedirectTo(base_url('/cosecha/registro?fecha=2026-10-28'));

        // Verificar que el registro NO fue eliminado físicamente de la base de datos
        $regDespues = $db->table('cosecha_registros')->where('id_registro', $id)->get()->getRowArray();
        $this->assertNotNull($regDespues, 'El registro debe permanecer en la base de datos por seguridad y auditoría');
        $this->assertFalse(filter_var($regDespues['is_active'], FILTER_VALIDATE_BOOLEAN), 'El registro debe tener is_active = false');

        // Verificar que CosechaRegistroModel::getDetallePorRango lo oculta
        $listado = $cosechaModel->getDetallePorRango('2026-10-28', '2026-10-28');
        $idsListado = array_column($listado, 'id_registro');
        $this->assertNotContains((int)$id, array_map('intval', $idsListado), 'El registro inactivo no debe aparecer en los listados operativos');

        // Limpieza final
        $db->table('auditoria_logs')->where('tabla_afectada', 'cosecha_registros')->where('registro_id', (string)$id)->delete();
        $db->table('cosecha_registros')->where('id_registro', $id)->delete();
    }

    public function testEliminacionMasivaSoftDelete(): void
    {
        $db = \Config\Database::connect();
        $cosechaModel = new CosechaRegistroModel();

        $trabajadores = $db->table('trabajadores')->where('is_active', true)->limit(3)->get()->getResultArray();
        $trabajadorModel = new \App\Models\TrabajadorModel();
        while (count($trabajadores) < 3) {
            $nuevoId = $trabajadorModel->insert([
                'rut'                => '2' . rand(1000000, 9999999) . '-K',
                'nombre_completo'    => 'Trabajador Test Temp ' . rand(100, 999),
                'modalidad_habitual' => 'Por día',
                'is_active'          => true
            ]);
            $trabajadores[] = $trabajadorModel->find($nuevoId);
        }
        $f = $db->table('fundos')->where('is_active', true)->get()->getRowArray();
        $fundoId = (int)($f['id_fundo'] ?? 1);

        $tId1 = (int)$trabajadores[0]['id_trabajador'];
        $tId2 = (int)$trabajadores[1]['id_trabajador'];
        $tId3 = (int)$trabajadores[2]['id_trabajador'];

        // Limpiar previos
        $db->table('cosecha_registros')->where('fecha', '2026-10-29')->delete();

        // Crear 3 registros
        $id1 = $cosechaModel->insert([
            'fecha' => '2026-10-29', 'trabajador_id' => $tId1, 'fundo_id' => $fundoId,
            'modalidad' => 'Por kilo', 'kilos' => 30.0, 'tarifa_aplicada' => 700.0,
            'pago_bruto' => 21000.0, 'descuento_furgon' => 0.0, 'liquido_dia' => 21000.0,
            'is_active' => true
        ]);
        $id2 = $cosechaModel->insert([
            'fecha' => '2026-10-29', 'trabajador_id' => $tId2, 'fundo_id' => $fundoId,
            'modalidad' => 'Por kilo', 'kilos' => 40.0, 'tarifa_aplicada' => 700.0,
            'pago_bruto' => 28000.0, 'descuento_furgon' => 0.0, 'liquido_dia' => 28000.0,
            'is_active' => true
        ]);
        $id3 = $cosechaModel->insert([
            'fecha' => '2026-10-29', 'trabajador_id' => $tId3, 'fundo_id' => $fundoId,
            'modalidad' => 'Por kilo', 'kilos' => 50.0, 'tarifa_aplicada' => 700.0,
            'pago_bruto' => 35000.0, 'descuento_furgon' => 0.0, 'liquido_dia' => 35000.0,
            'is_active' => true
        ]);

        // Ejecutar eliminación masiva de los 3 registros (valores de formulario HTTP como strings)
        $res = $this->withSession($this->sessionSupervisor)->post('/cosecha/eliminar-masivo', [
            'fecha' => '2026-10-29',
            'ids' => [(string)$id1, (string)$id2, (string)$id3]
        ]);
        $res->assertRedirectTo(base_url('/cosecha/registro?fecha=2026-10-29'));

        // Verificar que los 3 registros siguen en la base de datos pero con is_active = false
        $regs = $db->table('cosecha_registros')->whereIn('id_registro', [$id1, $id2, $id3])->get()->getResultArray();
        $this->assertCount(3, $regs, 'Los 3 registros deben permanecer en PostgreSQL');
        foreach ($regs as $r) {
            $this->assertFalse(filter_var($r['is_active'], FILTER_VALIDATE_BOOLEAN), "El registro {$r['id_registro']} debe estar inactivo");
        }

        // Limpieza final
        $db->table('auditoria_logs')->where('tabla_afectada', 'cosecha_registros')->whereIn('registro_id', [(string)$id1, (string)$id2, (string)$id3])->delete();
        $db->table('cosecha_registros')->whereIn('id_registro', [$id1, $id2, $id3])->delete();
    }
}
