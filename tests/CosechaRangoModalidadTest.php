<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\CosechaRegistroModel;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;

/**
 * Pruebas automatizadas de Registro Multifecha, Fechas Pasadas, Rangos y Cambio de Modalidad
 */
final class CosechaRangoModalidadTest extends CIUnitTestCase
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
     * Test 1: Permite registrar faenas en fechas de años pasados (ej. 2024 o 2020)
     */
    public function testRegistroFechaPasadaCualquierAno(): void
    {
        $db = \Config\Database::connect();
        $fechaPasada = '2024-05-15';

        // Limpiar previo
        $db->table('cosecha_registros')
            ->where('fecha', $fechaPasada)
            ->where('trabajador_id', $this->trabajadorId)
            ->delete();

        $postData = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaPasada,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Fundo Los Aromos',
            'modalidad'       => 'Por kilo',
            'tarifa_aplicada' => 750,
            'kilos'           => 65.5
        ];

        $res = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $postData);
        $res->assertSessionHas('success');

        $reg = $db->table('cosecha_registros')
            ->where('fecha', $fechaPasada)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->get()->getRowArray();

        $this->assertNotNull($reg, 'El registro de fecha pasada (2024) debe existir en la base de datos');
        $this->assertEquals('2024-05-15', $reg['fecha']);
        $this->assertEquals(65.5, (float)$reg['kilos']);
        $this->assertEquals('Por kilo', $reg['modalidad']);
        $this->assertEquals(49125.0, (float)$reg['liquido_dia']);
    }

    /**
     * Test 2: Permite registrar un rango de fechas continuo distribuyendo jornadas limpiamente
     */
    public function testRegistroRangoFechas(): void
    {
        $db = \Config\Database::connect();
        $fechaDesde = '2024-06-03'; // Lunes
        $fechaHasta = '2024-06-07'; // Viernes (5 días laborales)

        // Limpiar previo
        $db->table('cosecha_registros')
            ->where('fecha >=', $fechaDesde)
            ->where('fecha <=', $fechaHasta)
            ->where('trabajador_id', $this->trabajadorId)
            ->delete();

        $postData = [
            'trabajador_id'      => $this->trabajadorId,
            'tipo_rango'         => 'rango',
            'fecha_desde_rango'  => $fechaDesde,
            'fecha_hasta'        => $fechaHasta,
            'excluir_domingos'   => '1',
            'nombre_fundo'       => 'Fundo Test Rango',
            'modalidad'          => 'Por día',
            'tarifa_aplicada'    => 32000,
            'dias_trabajados'    => 1.0
        ];

        $res = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $postData);
        $res->assertSessionHas('success');

        $registros = $db->table('cosecha_registros')
            ->where('fecha >=', $fechaDesde)
            ->where('fecha <=', $fechaHasta)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->orderBy('fecha', 'ASC')
            ->get()->getResultArray();

        $this->assertCount(5, $registros, 'Debe haber creado 5 registros para los 5 días de la semana');
        foreach ($registros as $r) {
            $this->assertEquals('Por día', $r['modalidad']);
            $this->assertEquals(32000.0, (float)$r['liquido_dia']);
            $this->assertEquals(1.0, (float)$r['dias_trabajados']);
        }
    }

    /**
     * Test 3: Si ya existe un registro para la fecha y la modalidad cambia (ej: de Kilo a Jornal),
     * actualiza limpiamente sin lanzar error de clave única ni duplicados.
     */
    public function testCambioDeModalidadSinErrorDuplicado(): void
    {
        $db = \Config\Database::connect();
        $fechaCambio = '2024-07-10';

        // 1. Crear registro inicial Por kilo
        $db->table('cosecha_registros')
            ->where('fecha', $fechaCambio)
            ->where('trabajador_id', $this->trabajadorId)
            ->delete();

        $inicial = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaCambio,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Predio Los Robles',
            'modalidad'       => 'Por kilo',
            'tarifa_aplicada' => 700,
            'kilos'           => 100.0
        ];
        $res1 = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $inicial);
        $res1->assertSessionHas('success');

        $regInicial = $db->table('cosecha_registros')
            ->where('fecha', $fechaCambio)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->get()->getRowArray();
        $this->assertEquals('Por kilo', $regInicial['modalidad']);
        $this->assertEquals(70000.0, (float)$regInicial['liquido_dia']);

        // 2. Modificar el mismo día a "Por día" (Jornal) con el mismo fundo
        $cambio = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaCambio,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Predio Los Robles',
            'modalidad'       => 'Por día',
            'tarifa_aplicada' => 35000,
            'dias_trabajados' => 1.0
        ];
        $res2 = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $cambio);
        $res2->assertSessionHas('success');

        $regModificado = $db->table('cosecha_registros')
            ->where('fecha', $fechaCambio)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->get()->getRowArray();

        $this->assertEquals($regInicial['id_registro'], $regModificado['id_registro'], 'Debe actualizar el mismo ID sin duplicar');
        $this->assertEquals('Por día', $regModificado['modalidad']);
        $this->assertEquals(0.0, (float)$regModificado['kilos']);
        $this->assertEquals(1.0, (float)$regModificado['dias_trabajados']);
        $this->assertEquals(35000.0, (float)$regModificado['liquido_dia']);

        // 3. Modificar de nuevo a "A trato"
        $trato = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaCambio,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Predio Los Robles',
            'modalidad'       => 'A trato',
            'monto_trato'     => 45000
        ];
        $res3 = $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $trato);
        $res3->assertSessionHas('success');

        $regTrato = $db->table('cosecha_registros')
            ->where('fecha', $fechaCambio)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->get()->getRowArray();

        $this->assertEquals($regInicial['id_registro'], $regTrato['id_registro']);
        $this->assertEquals('A trato', $regTrato['modalidad']);
        $this->assertEquals(45000.0, (float)$regTrato['monto_trato']);
        $this->assertEquals(45000.0, (float)$regTrato['liquido_dia']);
    }

    /**
     * Test 4: En modalidad Por kilo para la misma fecha y fundo, suma kilos acumulativos en un solo día
     */
    public function testAcumulacionKilosMismaModalidad(): void
    {
        $db = \Config\Database::connect();
        $fechaAcum = '2024-08-01';

        $db->table('cosecha_registros')
            ->where('fecha', $fechaAcum)
            ->where('trabajador_id', $this->trabajadorId)
            ->delete();

        // Pesaje 1: 30 kilos
        $pesaje1 = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaAcum,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Fundo Báscula Central',
            'modalidad'       => 'Por kilo',
            'tarifa_aplicada' => 700,
            'kilos'           => 30.0
        ];
        $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $pesaje1);

        // Pesaje 2 (misma tarde): 25 kilos adicionales
        $pesaje2 = [
            'trabajador_id'   => $this->trabajadorId,
            'fecha'           => $fechaAcum,
            'tipo_rango'      => 'unico',
            'nombre_fundo'    => 'Fundo Báscula Central',
            'modalidad'       => 'Por kilo',
            'tarifa_aplicada' => 700,
            'kilos'           => 25.0
        ];
        $this->withSession($this->sessionSupervisor)->post('/cosecha/guardar', $pesaje2);

        $regAcum = $db->table('cosecha_registros')
            ->where('fecha', $fechaAcum)
            ->where('trabajador_id', $this->trabajadorId)
            ->where('is_active', true)
            ->get()->getRowArray();

        $this->assertNotNull($regAcum);
        $this->assertEquals(55.0, (float)$regAcum['kilos'], 'Los kilos deben acumularse: 30 + 25 = 55 kg');
        $this->assertEquals(38500.0, (float)$regAcum['liquido_dia'], 'Líquido acumulado debe ser 55 * 700 = $38.500');
    }
}
