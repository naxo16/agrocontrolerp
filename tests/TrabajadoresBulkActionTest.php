<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\TrabajadorModel;
use App\Models\AuditoriaLogModel;

final class TrabajadoresBulkActionTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionLucia = [
        'usuario_logueado'      => true,
        'usuario_id'            => 2,
        'nombre'                => 'Lucía Rodríguez (Supervisora)',
        'email'                 => 'lucia@ejemplo.com',
        'username'              => 'lucia',
        'rol'                   => 'SUPERVISORA',
        'debe_cambiar_password' => false
    ];

    protected array $sessionJulio = [
        'usuario_logueado'      => true,
        'usuario_id'            => 3,
        'nombre'                => 'Julio Hernández (Supervisor)',
        'email'                 => 'julio@ejemplo.com',
        'username'              => 'julio',
        'rol'                   => 'SUPERVISOR',
        'debe_cambiar_password' => false
    ];

    protected array $sessionAdmin = [
        'usuario_logueado'      => true,
        'usuario_id'            => 1,
        'nombre'                => 'Administrador Técnico',
        'email'                 => 'admin@ejemplo.com',
        'username'              => 'admin',
        'rol'                   => 'ADMIN_TECNICO',
        'debe_cambiar_password' => false
    ];

    public function testLuciaSupervisoraPuedeEliminarTrabajadorIndividual(): void
    {
        $tModel = new TrabajadorModel();
        $rut = '23.456.789-1';

        // Limpiar previo si existe
        $previo = $tModel->where('rut', $rut)->first();
        if ($previo) {
            $tModel->delete($previo['id_trabajador'], true);
        }

        $id = $tModel->insert([
            'rut' => $rut,
            'nombre_completo' => 'Trabajador Test Lucia',
            'telefono' => '+56 9 1111 2222',
            'modalidad_habitual' => 'Por kilo',
            'is_active' => true
        ]);
        $this->assertIsNumeric($id);

        $res = $this->withSession($this->sessionLucia)->post('/maestros/trabajadores/eliminar/' . $id);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        $trabActualizado = $tModel->find($id);
        $this->assertNotNull($trabActualizado, 'El trabajador debe permanecer en la base de datos (Soft-Delete)');
        $this->assertFalse(filter_var($trabActualizado['is_active'], FILTER_VALIDATE_BOOLEAN));

        // Limpieza
        $tModel->delete($id, true);
    }

    public function testJulioSupervisorPuedeEliminarTrabajadoresMasivo(): void
    {
        $tModel = new TrabajadorModel();
        $rutA = '24.567.890-5';
        $rutB = '25.678.901-3';

        foreach ([$rutA, $rutB] as $r) {
            $prev = $tModel->where('rut', $r)->first();
            if ($prev) {
                $tModel->delete($prev['id_trabajador'], true);
            }
        }

        $idA = $tModel->insert([
            'rut' => $rutA,
            'nombre_completo' => 'Trabajador Masivo A',
            'telefono' => '+56 9 3333 4444',
            'modalidad_habitual' => 'Por kilo',
            'is_active' => true
        ]);
        $idB = $tModel->insert([
            'rut' => $rutB,
            'nombre_completo' => 'Trabajador Masivo B',
            'telefono' => '+56 9 5555 6666',
            'modalidad_habitual' => 'Por día',
            'is_active' => true
        ]);

        $res = $this->withSession($this->sessionJulio)->post('/maestros/trabajadores/eliminar-masivo', [
            'trabajador_ids' => [(string)$idA, (string)$idB]
        ]);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        $trabA = $tModel->find($idA);
        $trabB = $tModel->find($idB);

        $this->assertNotNull($trabA);
        $this->assertNotNull($trabB);
        $this->assertFalse(filter_var($trabA['is_active'], FILTER_VALIDATE_BOOLEAN));
        $this->assertFalse(filter_var($trabB['is_active'], FILTER_VALIDATE_BOOLEAN));

        // Limpieza
        $tModel->delete($idA, true);
        $tModel->delete($idB, true);
    }
}
