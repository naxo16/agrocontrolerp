<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\TrabajadorModel;
use App\Models\ChoferJefeModel;
use App\Models\CuadrillaModel;
use App\Models\FurgonModel;

/**
 * Pruebas de integración para el flujo de la Secretaria:
 * 1. Clasificación inmediata de Chofer/Conductor al registrar cosechador.
 * 2. Creación automática de Furgón y Cuadrilla vinculados.
 * 3. Opción reducida a 1 solo selector (Furgón / Chofer Asignado) para los demás pasajeros.
 */
final class TrabajadorChoferWorkflowTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected array $sessionAdmin = [
        'usuario_logueado'      => true,
        'usuario_id'            => 1,
        'nombre'                => 'Administrador Técnico',
        'email'                 => 'admin@ejemplo.com',
        'username'              => 'admin',
        'rol'                   => 'ADMIN_TECNICO',
        'debe_cambiar_password' => false
    ];

    protected array $sessionLucia = [
        'usuario_logueado'      => true,
        'usuario_id'            => 2,
        'nombre'                => 'Lucía Rodríguez (Operadora Terreno)',
        'email'                 => 'lucia@ejemplo.com',
        'username'              => 'lucia',
        'rol'                   => 'OPERARIO',
        'debe_cambiar_password' => false
    ];

    protected array $sessionJulio = [
        'usuario_logueado'      => true,
        'usuario_id'            => 3,
        'nombre'                => 'Julio Hernández (Gestor Operativo)',
        'email'                 => 'julio@ejemplo.com',
        'username'              => 'julio',
        'rol'                   => 'GESTOR_OPERATIVO',
        'debe_cambiar_password' => false
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->limpiarDatosPrueba();
    }

    protected function tearDown(): void
    {
        $this->limpiarDatosPrueba();
        parent::tearDown();
    }

    private function limpiarDatosPrueba(): void
    {
        $tModel = new TrabajadorModel();
        $chModel = new ChoferJefeModel();
        $cModel = new CuadrillaModel();
        $fModel = new FurgonModel();

        $ruts = ['15.345.678-K', '18.765.432-7', '19.876.543-2', '14.567.890-1', '16.789.012-3', '17.890.123-4'];
        foreach ($ruts as $r) {
            $t = $tModel->where('rut', $r)->first();
            if ($t) {
                (new \App\Models\CosechaRegistroModel())->where('trabajador_id', $t['id_trabajador'])->delete();
                $tModel->delete($t['id_trabajador']);
            }
            $ch = $chModel->where('rut', $r)->first();
            if ($ch) {
                $fModel->where('chofer_habitual_id', $ch['id_chofer'])->delete();
                $cModel->where('jefe_chofer_id', $ch['id_chofer'])->delete();
                $chModel->delete($ch['id_chofer']);
            }
        }
        $fModel->where('patente', 'HRTV-48')->delete();
    }

    /**
     * Test 1: Segregación RBAC: Lucía es bloqueada al intentar crear chofer; el Administrador sí puede.
     */
    public function testSecretariaPuedeDarDeAltaChoferConFurgonYCuadrilla(): void
    {
        $rutChofer = '15.345.678-K';
        $patente = 'HRTV-48';

        // 1. Intento por Lucía (OPERARIO): Debe ser bloqueado por segregación de funciones
        $resBloqueo = $this->withSession($this->sessionLucia)->post('/maestros/trabajadores/guardar', [
            'rut'               => $rutChofer,
            'nombre_completo'   => 'Rodrigo Chofer Valenzuela',
            'telefono'          => '+56 9 8765 4321',
            'es_chofer'         => '1',
            'patente_furgon'    => $patente,
            'tambien_cosecha'   => '1',
            'modalidad_habitual'=> 'Por kilo'
        ]);
        $resBloqueo->assertSessionHas('error');

        // 2. Ejecución por Administrador Técnico: Operación autorizada
        $res = $this->withSession($this->sessionAdmin)->post('/maestros/trabajadores/guardar', [
            'rut'               => $rutChofer,
            'nombre_completo'   => 'Rodrigo Chofer Valenzuela',
            'telefono'          => '+56 9 8765 4321',
            'es_chofer'         => '1',
            'patente_furgon'    => $patente,
            'tambien_cosecha'   => '1',
            'modalidad_habitual'=> 'Por kilo'
        ]);

        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // 1. Chofer creado en choferes_jefes
        $chModel = new ChoferJefeModel();
        $chofer = $chModel->where('rut', $rutChofer)->first();
        $this->assertNotNull($chofer, 'El chofer debe existir en choferes_jefes.');
        $this->assertEquals(0.0, (float)$chofer['tarifa_transporte_defecto'], 'La tarifa de transporte es 0.0 (eliminada/liberada).');

        // 2. Cuadrilla automática asignada a este chofer
        $cModel = new CuadrillaModel();
        $cuadrilla = $cModel->where('jefe_chofer_id', $chofer['id_chofer'])->first();
        $this->assertNotNull($cuadrilla, 'La cuadrilla del chofer debe haberse creado.');
        $this->assertStringContainsString('Rodrigo Chofer Valenzuela', $cuadrilla['nombre_cuadrilla']);

        // 3. Furgón creado o vinculado
        $fModel = new FurgonModel();
        $furgon = $fModel->where('patente', $patente)->first();
        $this->assertNotNull($furgon, 'El furgón debe haberse registrado.');
        $this->assertEquals((int)$chofer['id_chofer'], (int)$furgon['chofer_habitual_id']);

        // 4. Trabajador registrado y marcado como chofer propio
        $tModel = new TrabajadorModel();
        $trabajador = $tModel->where('rut', $rutChofer)->first();
        $this->assertNotNull($trabajador, 'El chofer que también cosecha debe figurar en trabajadores.');
        $this->assertEquals((int)$chofer['id_chofer'], (int)$trabajador['chofer_habitual_id']);
        $this->assertEquals((int)$cuadrilla['id_cuadrilla'], (int)$trabajador['cuadrilla_habitual_id']);

        // 5. Verificar getActivosConRelaciones incluye es_chofer_propio = 1
        $activos = $tModel->getActivosConRelaciones();
        $rodrigoActivo = null;
        foreach ($activos as $a) {
            if ($a['rut'] === $rutChofer) {
                $rodrigoActivo = $a;
                break;
            }
        }
        $this->assertNotNull($rodrigoActivo);
        $this->assertEquals(1, (int)$rodrigoActivo['es_chofer_propio'], 'Debe identificarse con es_chofer_propio = 1.');
    }

    /**
     * Test 2: Al registrar a un integrante del furgón (NO chofer), se usa 1 solo campo (chofer_habitual_id)
     * y el sistema auto-asigna tanto el chofer como la cuadrilla correspondiente.
     */
    public function testSecretariaIngresaPasajerosDelFurgonConUnSoloCampoChofer(): void
    {
        // 1. Primero creamos el chofer para el furgón
        $chModel = new ChoferJefeModel();
        $chModel->insert([
            'rut'                       => '15.345.678-K',
            'nombre_completo'           => 'Rodrigo Chofer Valenzuela',
            'telefono'                  => '+56 9 8765 4321',
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ]);
        $choferId = (int)$chModel->getInsertID();

        $cModel = new CuadrillaModel();
        $cModel->insert([
            'nombre_cuadrilla' => 'Cuadrilla Rodrigo Chofer',
            'jefe_chofer_id'   => $choferId,
            'is_active'        => true
        ]);
        $cuadrillaId = (int)$cModel->getInsertID();

        // 2. La secretaria ingresa a la pasajera (no es chofer, selecciona SOLO el chofer)
        $rutPasajera = '18.765.432-7';
        $res = $this->withSession($this->sessionJulio)->post('/maestros/trabajadores/guardar', [
            'rut'                => $rutPasajera,
            'nombre_completo'    => 'Marta Pasajera Gomez',
            'telefono'           => '+56 9 1122 3344',
            'chofer_habitual_id' => $choferId, // Solo 1 selección: chofer_habitual_id
            'modalidad_habitual' => 'Por día'
        ]);

        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // 3. Verificar que Marta quedó guardada con chofer Y cuadrilla resueltos
        $tModel = new TrabajadorModel();
        $marta = $tModel->where('rut', $rutPasajera)->first();
        $this->assertNotNull($marta, 'Marta debe estar registrada.');
        $this->assertEquals($choferId, (int)$marta['chofer_habitual_id'], 'Chofer debe ser Rodrigo.');
        $this->assertEquals($cuadrillaId, (int)$marta['cuadrilla_habitual_id'], 'Cuadrilla debe auto-vincularse a la de Rodrigo.');

        // 4. En getActivosConRelaciones Marta NO es chofer propio
        $activos = $tModel->getActivosConRelaciones();
        $martaActiva = null;
        foreach ($activos as $a) {
            if ($a['rut'] === $rutPasajera) {
                $martaActiva = $a;
                break;
            }
        }
        $this->assertNotNull($martaActiva);
        $this->assertEquals(0, (int)$martaActiva['es_chofer_propio']);
        $this->assertEquals('Rodrigo Chofer Valenzuela', $martaActiva['chofer_nombre']);
        $this->assertEquals('Cuadrilla Rodrigo Chofer', $martaActiva['nombre_cuadrilla']);
    }

    /**
     * Test 3: La secretaria puede editar a un trabajador cambiando de furgón/chofer con el selector único.
     */
    public function testSecretariaEditaPasajeroCambiandoDeFurgon(): void
    {
        $chModel = new ChoferJefeModel();
        $chModel->insert([
            'rut'                       => '15.345.678-K',
            'nombre_completo'           => 'Rodrigo Chofer Valenzuela',
            'telefono'                  => '+56 9 8765 4321',
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ]);
        $choferId = (int)$chModel->getInsertID();

        $cModel = new CuadrillaModel();
        $cModel->insert([
            'nombre_cuadrilla' => 'Cuadrilla Rodrigo Chofer',
            'jefe_chofer_id'   => $choferId,
            'is_active'        => true
        ]);
        $cuadrillaId = (int)$cModel->getInsertID();

        $tModel = new TrabajadorModel();
        $tModel->insert([
            'rut'                   => '18.765.432-7',
            'nombre_completo'       => 'Marta Pasajera Gomez',
            'telefono'              => '+56 9 1122 3344',
            'modalidad_habitual'    => 'Por día',
            'is_active'             => true
        ]);
        $martaId = (int)$tModel->getInsertID();

        // Julio (GESTOR_OPERATIVO) o secretaria edita y le asigna el chofer
        $res = $this->withSession($this->sessionJulio)->post('/maestros/trabajadores/editar/' . $martaId, [
            'rut'                => '18.765.432-7',
            'nombre_completo'    => 'Marta Pasajera Gomez Editada',
            'telefono'           => '+56 9 1122 3344',
            'chofer_habitual_id' => $choferId,
            'modalidad_habitual' => 'Por día',
            'is_active'          => '1'
        ]);

        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        $martaActualizada = $tModel->find($martaId);
        $this->assertEquals($choferId, (int)$martaActualizada['chofer_habitual_id']);
        $this->assertEquals($cuadrillaId, (int)$martaActualizada['cuadrilla_habitual_id']);
    }

    /**
     * Test 4: La vista renderizada contiene la opción de Chofer, el selector unificado de Furgón / Chofer,
     * ambos accesibles para Lucía y Julio, y confirma que tarifa de transporte y descuento de furgón fueron eliminados.
     */
    public function testVistaContieneOpcionChoferYSelectorUnificado(): void
    {
        // 1. Verificación para Lucía (OPERARIO)
        $resLucia = $this->withSession($this->sessionLucia)->get('/maestros/trabajadores');
        $resLucia->assertOK();
        $resLucia->assertSee('¿Es Chofer / Conductor del Furgón?');
        $resLucia->assertSee('checkEsChofer');
        $resLucia->assertSee('patente_furgon');
        $resLucia->assertSee('Furgón / Chofer Asignado');
        $resLucia->assertSee('selectChofer');
        $resLucia->assertSee('inputCuadrillaHidden');
        // Tarifa transporte eliminada: no debe existir el input
        $resLucia->assertDontSee('name="tarifa_transporte"');

        // 2. Verificación para Julio (GESTOR_OPERATIVO)
        $resJulio = $this->withSession($this->sessionJulio)->get('/maestros/trabajadores');
        $resJulio->assertOK();
        $resJulio->assertSee('¿Es Chofer / Conductor del Furgón?');
        $resJulio->assertSee('checkEsChofer');
        $resJulio->assertSee('Furgón / Chofer Asignado');
        $resJulio->assertDontSee('name="tarifa_transporte"');

        // 3. Verificación en Liquidaciones: Descuento de Furgón eliminado
        $resLiq = $this->withSession($this->sessionLucia)->get('/liquidacion');
        $resLiq->assertOK();
        $resLiq->assertDontSee('Desc. Furgón');
    }

    /**
     * Test 5: Requerimiento Comercial y RBAC Estricto:
     * Tanto Julio como Lucía tienen SOLO modo consulta en Choferes, Cuadrillas, Furgones y Adelantos/Vales
     * (módulos sujetos a pago para integración). Solo el ADMIN_TECNICO tiene acceso total a estos maestros.
     * Julio y Lucía pueden gestionar su flota y cuadrillas a través del módulo de Trabajadores.
     */
    public function testJulioYLuciaModoConsultaEnModulosAdicionalesYAdminAccesoTotal(): void
    {
        $sessionAdmin = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador Técnico',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $modulosConsulta = [
            '/maestros/choferes'   => 'Nuevo Chofer / Jefe',
            '/maestros/cuadrillas' => 'Nueva Cuadrilla',
            '/maestros/furgones'   => 'Nuevo Furgón',
            '/maestros/adelantos'  => 'Nuevo Vale / Adelanto'
        ];

        // 1. Verificación para Lucía (OPERARIO): solo consulta, sin botones de creación ni acciones
        foreach ($modulosConsulta as $url => $botonNuevo) {
            $res = $this->withSession($this->sessionLucia)->get($url);
            $res->assertOK();
            $res->assertSee('Modo Consulta');
            $res->assertDontSee($botonNuevo);
        }

        // 2. Verificación para Julio (GESTOR_OPERATIVO): solo consulta, sin botones de creación ni acciones
        foreach ($modulosConsulta as $url => $botonNuevo) {
            $res = $this->withSession($this->sessionJulio)->get($url);
            $res->assertOK();
            $res->assertSee('Modo Consulta');
            $res->assertDontSee($botonNuevo);
        }

        // 3. Verificación para ADMIN_TECNICO: acceso total y botones de alta activos
        foreach ($modulosConsulta as $url => $botonNuevo) {
            $res = $this->withSession($sessionAdmin)->get($url);
            $res->assertOK();
            $res->assertDontSee('Modo Consulta');
            $res->assertSee($botonNuevo);
        }

        // 4. Protección HTTP 403 a nivel de rutas para Julio y Lucía ante intentos de mutación directa
        $endpointsProhibidos = [
            ['post', '/maestros/choferes/guardar', ['rut' => '19.111.222-3', 'nombre_completo' => 'Hack Chofer']],
            ['post', '/maestros/cuadrillas/guardar', ['nombre_cuadrilla' => 'Hack Cuadrilla', 'jefe_chofer_id' => 1]],
            ['post', '/maestros/furgones/guardar', ['patente' => 'HACK99', 'marca_modelo' => 'Van Hack']],
            ['post', '/maestros/adelantos/guardar', ['trabajador_id' => 1, 'monto' => 10000]]
        ];

        foreach ($endpointsProhibidos as [$method, $endpoint, $payload]) {
            $this->withSession($this->sessionLucia)->$method($endpoint, $payload)->assertStatus(403);
            $this->withSession($this->sessionJulio)->$method($endpoint, $payload)->assertStatus(403);
        }
    }

    /**
     * Test 5: Supervisor puede alternar el rol de Chofer ágilmente (toggleChofer) y editarlo.
     */
    public function testSupervisorPuedeAlternarRolChoferYEditarEstadoChofer(): void
    {
        $rut = '19.876.543-2';
        $tModel = new TrabajadorModel();
        $chModel = new ChoferJefeModel();

        // 1. Insertar cosechador base sin rol de chofer
        $tModel->insert([
            'rut'                => $rut,
            'nombre_completo'    => 'Gonzalo Cosechador Test',
            'telefono'           => '+56 9 9988 7766',
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => true
        ]);
        $trabajadorId = (int)$tModel->getInsertID();

        // 2. Ejecutar toggleChofer -> debe convertirse en Chofer
        $res = $this->withSession($this->sessionJulio)->post("/maestros/trabajadores/toggle-chofer/{$trabajadorId}");
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        $chofer = $chModel->where('rut', $rut)->first();
        $this->assertNotNull($chofer, 'Debe existir registro en choferes_jefes.');
        $this->assertTrue((bool)$chofer['is_active']);

        $activos = $tModel->getActivosConRelaciones();
        $gonzalo = null;
        foreach ($activos as $a) {
            if ($a['rut'] === $rut) {
                $gonzalo = $a;
                break;
            }
        }
        $this->assertNotNull($gonzalo);
        $this->assertEquals(1, (int)$gonzalo['es_chofer_propio']);

        // 3. Ejecutar toggleChofer nuevamente -> debe removerse el rol de chofer
        $res2 = $this->withSession($this->sessionJulio)->post("/maestros/trabajadores/toggle-chofer/{$trabajadorId}");
        $res2->assertRedirectTo(base_url('/maestros/trabajadores'));

        $choferInactivo = $chModel->where('rut', $rut)->first();
        $this->assertFalse(in_array($choferInactivo['is_active'], [true, 't', '1', 1], true), 'Debe quedar inactivo en choferes_jefes.');
    }

    /**
     * Test 6: Asignación masiva de cosechadores a un Chofer y consulta de integrantes.
     */
    public function testSupervisorPuedeAsignarMasivamenteGrupoDeCosechadoresAChofer(): void
    {
        $chModel = new ChoferJefeModel();
        $tModel = new TrabajadorModel();

        // Chofer
        $chModel->insert([
            'rut'                       => '14.567.890-1',
            'nombre_completo'           => 'Hernán Conductor Lote',
            'telefono'                  => '+56 9 7788 9900',
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ]);
        $choferId = (int)$chModel->getInsertID();

        // 2 Cosechadores
        $tModel->insert([
            'rut'                => '16.789.012-3',
            'nombre_completo'    => 'Pasajero Uno Test',
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => true
        ]);
        $t1 = (int)$tModel->getInsertID();

        $tModel->insert([
            'rut'                => '17.890.123-4',
            'nombre_completo'    => 'Pasajera Dos Test',
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => true
        ]);
        $t2 = (int)$tModel->getInsertID();

        // Asignación masiva (usando strings para compatibilidad con filtros HTTP)
        $res = $this->withSession($this->sessionLucia)->post('/maestros/trabajadores/asignar-chofer-masivo', [
            'chofer_id'      => (string)$choferId,
            'trabajador_ids' => [(string)$t1, (string)$t2]
        ]);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // Verificar que ambos cosechadores quedaron asignados a Hernán
        $actualizado1 = $tModel->find($t1);
        $actualizado2 = $tModel->find($t2);
        $this->assertEquals($choferId, (int)$actualizado1['chofer_habitual_id']);
        $this->assertEquals($choferId, (int)$actualizado2['chofer_habitual_id']);

        // Verificar endpoint de consulta JSON de integrantes
        $resJson = $this->withSession($this->sessionLucia)->get("/cosecha/integrantes-chofer/{$choferId}");
        $resJson->assertOK();
        $resJson->assertJSONFragment(['total' => 2]);
    }

    /**
     * Test 7: Registro masivo por chofer guarda pesajes en una sola transacción atómica.
     */
    public function testRegistroMasivoPorChoferGuardaPesajesEnUnaSolaTransaccion(): void
    {
        $tModel = new TrabajadorModel();
        $chModel = new ChoferJefeModel();
        $cosechaModel = new \App\Models\CosechaRegistroModel();

        $chModel->insert([
            'rut'                       => '14.567.890-1',
            'nombre_completo'           => 'Hernán Conductor Lote',
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ]);
        $choferId = (int)$chModel->getInsertID();

        $tModel->insert([
            'rut'                => '16.789.012-3',
            'nombre_completo'    => 'Pasajero Uno Test',
            'chofer_habitual_id' => $choferId,
            'is_active'          => true
        ]);
        $t1 = (int)$tModel->getInsertID();

        $tModel->insert([
            'rut'                => '17.890.123-4',
            'nombre_completo'    => 'Pasajera Dos Test',
            'chofer_habitual_id' => $choferId,
            'is_active'          => true
        ]);
        $t2 = (int)$tModel->getInsertID();

        $fecha = '2026-10-28';
        $res = $this->withSession($this->sessionJulio)->post('/cosecha/guardar-lote-chofer', [
            'fecha'           => $fecha,
            'chofer_id'       => (string)$choferId,
            'nombre_fundo'    => 'Fundo Test Lote',
            'tarifa_aplicada' => '750',
            'pesajes'         => [
                0 => ['trabajador_id' => (string)$t1, 'kilos' => '120.5', 'incluido' => '1'],
                1 => ['trabajador_id' => (string)$t2, 'kilos' => '95.0',  'incluido' => '1']
            ]
        ]);

        $res->assertRedirectTo(base_url("/cosecha/registro?fecha={$fecha}"));

        // Verificar que se crearon los 2 pesajes
        $p1 = $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => $t1])->first();
        $p2 = $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => $t2])->first();

        $this->assertNotNull($p1);
        $this->assertEquals(120.5, (float)$p1['kilos']);
        $this->assertEquals(750.0, (float)$p1['tarifa_aplicada']);
        $this->assertEquals('manual', $p1['origen_ingreso']);

        $this->assertNotNull($p2);
        $this->assertEquals(95.0, (float)$p2['kilos']);
        $this->assertEquals(750.0, (float)$p2['tarifa_aplicada']);

        // Limpiar registros de cosecha
        $cosechaModel->where('trabajador_id', $t1)->delete();
        $cosechaModel->where('trabajador_id', $t2)->delete();
    }

    /**
     * Test 8: Registro masivo por chofer soporta modalidades mixtas (Por kilo, Por día, A trato).
     * Garantiza que trabajadores de jornal o trato no queden vacíos ni omitidos en el lote del furgón.
     */
    public function testRegistroMasivoPorChoferSoportaModalidadesMixtasKiloDiaTrato(): void
    {
        $tModel = new TrabajadorModel();
        $chModel = new ChoferJefeModel();
        $cosechaModel = new \App\Models\CosechaRegistroModel();

        $chModel->insert([
            'rut'                       => '14.567.890-1',
            'nombre_completo'           => 'Hernán Conductor Mixto',
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ]);
        $choferId = (int)$chModel->getInsertID();

        // 1. Trabajador Por Kilo
        $tModel->insert([
            'rut'                => '16.789.012-3',
            'nombre_completo'    => 'Operario Kilo Test',
            'chofer_habitual_id' => $choferId,
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => true
        ]);
        $tKilo = (int)$tModel->getInsertID();

        // 2. Trabajador Por Día (Jornal)
        $tModel->insert([
            'rut'                => '17.890.123-4',
            'nombre_completo'    => 'Operario Jornal Test',
            'chofer_habitual_id' => $choferId,
            'modalidad_habitual' => 'Por día',
            'is_active'          => true
        ]);
        $tDia = (int)$tModel->getInsertID();

        // 3. Trabajador A Trato
        $tModel->insert([
            'rut'                => '18.765.432-7',
            'nombre_completo'    => 'Operario Trato Test',
            'chofer_habitual_id' => $choferId,
            'modalidad_habitual' => 'A trato',
            'is_active'          => true
        ]);
        $tTrato = (int)$tModel->getInsertID();

        $fecha = '2026-10-28';
        $res = $this->withSession($this->sessionJulio)->post('/cosecha/guardar-lote-chofer', [
            'fecha'        => $fecha,
            'chofer_id'    => (string)$choferId,
            'nombre_fundo' => 'Fundo Mixto Test',
            'tarifa_kilo'  => '700',
            'tarifa_dia'   => '32000',
            'pesajes'      => [
                0 => [
                    'trabajador_id'   => (string)$tKilo,
                    'modalidad'       => 'Por kilo',
                    'kilos'           => '80.0',
                    'tarifa_aplicada' => '700',
                    'incluido'        => '1'
                ],
                1 => [
                    'trabajador_id'   => (string)$tDia,
                    'modalidad'       => 'Por día',
                    'dias_trabajados' => '1.0',
                    'tarifa_aplicada' => '32000',
                    'incluido'        => '1'
                ],
                2 => [
                    'trabajador_id'   => (string)$tTrato,
                    'modalidad'       => 'A trato',
                    'monto_trato'     => '45000',
                    'tarifa_aplicada' => '0',
                    'incluido'        => '1'
                ]
            ]
        ]);

        $res->assertRedirectTo(base_url("/cosecha/registro?fecha={$fecha}"));

        // 1. Verificación del registro Por Kilo
        $regKilo = $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => $tKilo, 'is_active' => true])->first();
        $this->assertNotNull($regKilo);
        $this->assertEquals('Por kilo', $regKilo['modalidad']);
        $this->assertEquals(80.0, (float)$regKilo['kilos']);
        $this->assertEquals(700.0, (float)$regKilo['tarifa_aplicada']);
        $this->assertEquals(56000.0, (float)$regKilo['pago_bruto']);
        $this->assertEquals(56000.0, (float)$regKilo['liquido_dia']);

        // 2. Verificación del registro Por Día
        $regDia = $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => $tDia, 'is_active' => true])->first();
        $this->assertNotNull($regDia);
        $this->assertEquals('Por día', $regDia['modalidad']);
        $this->assertEquals(1.0, (float)$regDia['dias_trabajados']);
        $this->assertEquals(32000.0, (float)$regDia['tarifa_aplicada']);
        $this->assertEquals(32000.0, (float)$regDia['pago_bruto']);
        $this->assertEquals(32000.0, (float)$regDia['liquido_dia']);

        // 3. Verificación del registro A Trato
        $regTrato = $cosechaModel->where(['fecha' => $fecha, 'trabajador_id' => $tTrato, 'is_active' => true])->first();
        $this->assertNotNull($regTrato);
        $this->assertEquals('A trato', $regTrato['modalidad']);
        $this->assertEquals(45000.0, (float)$regTrato['monto_trato']);
        $this->assertEquals(45000.0, (float)$regTrato['pago_bruto']);
        $this->assertEquals(45000.0, (float)$regTrato['liquido_dia']);

        // Limpieza
        $cosechaModel->where('trabajador_id', $tKilo)->delete();
        $cosechaModel->where('trabajador_id', $tDia)->delete();
        $cosechaModel->where('trabajador_id', $tTrato)->delete();
    }
}
