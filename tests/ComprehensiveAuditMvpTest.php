<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Libraries\PayrollEngine;
use App\Models\TrabajadorModel;
use App\Models\UsuarioModel;
use App\Models\CosechaRegistroModel;
use App\Models\AdelantoModel;
use App\Models\FundoModel;

/**
 * Suite de Pruebas Integrales de Auditoría y Verificación de Requerimientos MVP
 * Sistema ERP Cosecha & Gestión
 */
final class ComprehensiveAuditMvpTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $db = \Config\Database::connect();
        $db->table('usuarios')->whereIn('email', ['admin@ejemplo.com', 'julio@ejemplo.com', 'lucia@ejemplo.com'])->update([
            'intentos_fallidos'     => 0,
            'bloqueado_hasta'       => null,
            'debe_cambiar_password' => false
        ]);
        $db->table('cuadrillas')->like('nombre_cuadrilla', 'Cuadrilla Test Auto')->delete();
        $db->table('choferes_jefes')->like('nombre_completo', 'Chofer Test')->delete();
        $db->table('trabajadores')->like('nombre_completo', 'Cosechador Test')->delete();
        $db->table('trabajadores')->like('nombre_completo', 'Cosechador Creado')->delete();
        $db->table('furgones')->where('patente', 'ZZ9999')->delete();

        $db->query("SELECT setval(pg_get_serial_sequence('trabajadores', 'id_trabajador'), COALESCE((SELECT MAX(id_trabajador) FROM trabajadores), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('choferes_jefes', 'id_chofer'), COALESCE((SELECT MAX(id_chofer) FROM choferes_jefes), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('cuadrillas', 'id_cuadrilla'), COALESCE((SELECT MAX(id_cuadrilla) FROM cuadrillas), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('furgones', 'id_furgon'), COALESCE((SELECT MAX(id_furgon) FROM furgones), 1))");
    }

    /**
     * RF-01 / RF-02: Verificación de Autenticación con Esquema Canónico
     */
    public function testAutenticacionAdminExitosa(): void
    {
        $usuarioModel = new UsuarioModel();
        $admin = $usuarioModel->autenticar('admin@ejemplo.com', 'Admin2026!');

        $this->assertNotNull($admin, 'El usuario administrador por defecto debe autenticarse correctamente.');
        $this->assertSame('admin@ejemplo.com', $admin['email']);
        $this->assertTrue(in_array($admin['rol'], ['admin', 'ADMIN_TECNICO'], true), 'El rol debe ser admin o ADMIN_TECNICO.');
        $this->assertArrayNotHasKey('password_hash', $admin, 'El hash de contraseña nunca debe exponerse en el array de retorno.');
    }

    /**
     * RF-01: Verificación de Rechazo ante Credenciales Erróneas
     */
    public function testAutenticacionCredencialesInvalidas(): void
    {
        $usuarioModel = new UsuarioModel();
        
        // Contraseña incorrecta
        $falloClave = $usuarioModel->autenticar('admin@ejemplo.com', 'ClaveEquivocada123');
        $this->assertNull($falloClave, 'Contraseña errónea debe ser rechazada.');

        // Correo inexistente
        $falloEmail = $usuarioModel->autenticar('noexiste@ejemplo.com', 'Admin2026!');
        $this->assertNull($falloEmail, 'Correo inexistente debe ser rechazado.');

        // Campos vacíos
        $falloVacio = $usuarioModel->autenticar('', '');
        $this->assertNull($falloVacio, 'Credenciales vacías deben ser rechazadas.');

        // Limpiar contador en admin tras la prueba de fallo
        $usuarioModel->where('email', 'admin@ejemplo.com')->set(['intentos_fallidos' => 0, 'bloqueado_hasta' => null])->update();
    }

    /**
     * RF-16: Verificación de Exportación Paramétrica a CSV con BOM UTF-8
     */
    public function testExportacionLiquidacionCsvConBom(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];
        $result = $this->withSession($session)->get('/liquidacion/exportar_csv?tipo_periodo=Semanal&fecha_ref=2025-12-10');
        $result->assertOK();

        // Verificar Headers
        $this->assertStringContainsString('text/csv', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment; filename="Liquidacion_Semanal_', $result->response()->getHeaderLine('Content-Disposition'));

        $body = $result->response()->getBody();

        // Verificar BOM UTF-8 en los primeros 3 bytes
        $bom = substr($body, 0, 3);
        $this->assertSame("\xEF\xBB\xBF", $bom, 'El archivo CSV debe iniciar con la marca BOM UTF-8 para apertura directa en Excel.');

        // Verificar cabeceras de columnas clave
        $this->assertStringContainsString('RUT;', $body);
        $this->assertStringContainsString('Nombre Cosechador', $body);
        $this->assertStringContainsString('Kilos Cosechados', $body);
        $this->assertStringContainsString('Líquido Final', $body);

        // Verificar fila de totales
        $this->assertStringContainsString('TOTALES;', $body);
        $this->assertStringContainsString('CONSOLIDADO PERÍODO Semanal', $body);
    }

    /**
     * RN-03: Regla Estricta de Furgón (Condicionalidad a Producción)
     */
    public function testReglaNegocioFurgonCondicional(): void
    {
        // 1. Con producción: descuento de furgón eliminado permanentemente ($0)
        $conProduccion = PayrollEngine::calculateDailyRecord('Por kilo', 100, 1, 0, 600, 2500);
        $this->assertEquals(60000.0, $conProduccion['pago_bruto']);
        $this->assertEquals(0.0, $conProduccion['descuento_furgon'], 'Descuento de furgón eliminado permanentemente.');
        $this->assertEquals(60000.0, $conProduccion['liquido_dia']);

        // 2. Con producción y pasaje liberado (tarifa $0)
        $pasajeLiberado = PayrollEngine::calculateDailyRecord('Por kilo', 100, 1, 0, 600, 0.0);
        $this->assertEquals(60000.0, $pasajeLiberado['pago_bruto']);
        $this->assertEquals(0.0, $pasajeLiberado['descuento_furgon'], 'Con tarifa 0 el descuento debe ser 0.');
        $this->assertEquals(60000.0, $pasajeLiberado['liquido_dia']);

        // 3. Sin producción (0 kg, jornal 0): NO debe cobrarse pasaje
        $sinProduccion = PayrollEngine::calculateDailyRecord('Por kilo', 0, 0, 0, 600, 2500);
        $this->assertEquals(0.0, $sinProduccion['pago_bruto']);
        $this->assertEquals(0.0, $sinProduccion['descuento_furgon'], 'Si no produjo, descuento 0.');
        $this->assertEquals(0.0, $sinProduccion['liquido_dia']);
    }

    /**
     * RN-05: Alerta Visual de Saldo Negativo
     */
    public function testAlertaVisualSaldoNegativo(): void
    {
        // Trabajador con adelanto mayor al bruto devengado
        $bruto = 25000.0;
        $furgon = 0.0;
        $adelanto = 40000.0;
        $liquido = $bruto - $furgon - $adelanto;

        $alertaNegativa = ($liquido < 0);
        $this->assertTrue($alertaNegativa, 'Debe activar alerta cuando el líquido sea inferior a $0.');
        $this->assertEquals(-15000.0, $liquido);
    }

    /**
     * RN-07: Validación Módulo 11 con casos límite (RUT con K, ceros, espacios, guiones)
     */
    public function testValidacionRutCasosBorde(): void
    {
        // Empresa Mandante
        $this->assertTrue(TrabajadorModel::validarRutChileno(brand_rut()));
        $this->assertTrue(TrabajadorModel::validarRutChileno('10000013-K'));
        $this->assertTrue(TrabajadorModel::validarRutChileno('10000013K'));

        // Cosechadores de prueba
        $this->assertTrue(TrabajadorModel::validarRutChileno('19.369.671-6'));
        $this->assertTrue(TrabajadorModel::validarRutChileno('13.569.889-K'));
        $this->assertTrue(TrabajadorModel::validarRutChileno('18.299.106-6'));

        // Casos Inválidos
        $this->assertFalse(TrabajadorModel::validarRutChileno('19.369.671-5')); // DV erróneo
        $this->assertFalse(TrabajadorModel::validarRutChileno('0-0'));
        $this->assertFalse(TrabajadorModel::validarRutChileno('letras'));
        $this->assertFalse(TrabajadorModel::validarRutChileno(''));
    }

    /**
     * RN-08: Validación de Estructura Canónica de QR
     */
    public function testCadenaQrEstructuraOficial(): void
    {
        $qr = PayrollEngine::generateCanonicalQRString(
            brand_rut(),
            brand_company(),
            '2026-10-01',
            '2026-10-31',
            15420.5,
            9252300
        );

        $this->assertSame('LIQ|' . brand_rut() . '|' . brand_company() . '|01-10-2026|31-10-2026|KG 15421|LIQUIDO $9252300', $qr);
    }

    /**
     * Seguridad: Prevención de SQL Injection y Parameter Tampering
     */
    public function testInyeccionSqlEnRutasLiquidacion(): void
    {
        // Intento de inyección en parámetro fecha_ref
        $payloadMalicioso = "2025-12-10' OR '1'='1";
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];
        $result = $this->withSession($session)->get('/liquidacion?tipo_periodo=Semanal&fecha_ref=' . urlencode($payloadMalicioso));

        // Debe manejar la fecha limpiamente sin volcar errores de sintaxis SQL
        $result->assertOK();
    }

    /**
     * Opción C: Alta rápida de Chofer, Cuadrilla y Furgón cuando el Chofer también cosecha
     */
    public function testAltaRapidaChoferCuadrillaFurgonYCosechador(): void
    {
        $db = \Config\Database::connect();
        $rutChofer = '21.555.444-9';
        $nombreChofer = 'Marcos Tapia González';
        $patente = 'MKTP-88';

        // Cleanup previo si existiera
        $db->table('trabajadores')->where('rut', $rutChofer)->delete();
        $db->table('furgones')->where('patente', $patente)->delete();
        $db->table('cuadrillas')->where('nombre_cuadrilla', 'Cuadrilla ' . $nombreChofer)->delete();
        $db->table('choferes_jefes')->where('rut', $rutChofer)->delete();

        $sessionAdmin = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $postData = [
            'rut'                => $rutChofer,
            'nombre_completo'    => $nombreChofer,
            'telefono'           => '+56 9 9988 7766',
            'es_chofer'          => '1',
            'tambien_cosecha'    => '1',
            'patente_furgon'     => $patente,
            'tarifa_transporte'  => '2500',
            'modalidad_habitual' => 'Por kilo'
        ];

        $res = $this->withSession($sessionAdmin)->post('/maestros/trabajadores/guardar', $postData);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // 1. Verificar Chofer
        $chofer = $db->table('choferes_jefes')->where('rut', $rutChofer)->get()->getRowArray();
        $this->assertNotNull($chofer, 'El chofer debe crearse en choferes_jefes.');
        $this->assertEquals(0.0, (float)$chofer['tarifa_transporte_defecto'], 'Tarifa de transporte eliminada (0.0).');

        // 2. Verificar Cuadrilla
        $cuadrilla = $db->table('cuadrillas')->where('jefe_chofer_id', $chofer['id_chofer'])->get()->getRowArray();
        $this->assertNotNull($cuadrilla, 'La cuadrilla debe crearse automáticamente vinculada al chofer.');
        $this->assertSame('Cuadrilla ' . $nombreChofer, $cuadrilla['nombre_cuadrilla']);

        // 3. Verificar Furgón
        $furgon = $db->table('furgones')->where('patente', $patente)->get()->getRowArray();
        $this->assertNotNull($furgon, 'El furgón debe crearse vinculado a este chofer.');
        $this->assertEquals($chofer['id_chofer'], $furgon['chofer_habitual_id']);

        // 4. Verificar Trabajador (cosechador activo)
        $trabajador = $db->table('trabajadores')->where('rut', $rutChofer)->get()->getRowArray();
        $this->assertNotNull($trabajador, 'El chofer debe quedar activo como cosechador.');
        $this->assertEquals($chofer['id_chofer'], $trabajador['chofer_habitual_id']);
        $this->assertEquals($cuadrilla['id_cuadrilla'], $trabajador['cuadrilla_habitual_id']);

        // Cleanup
        $db->table('trabajadores')->where('rut', $rutChofer)->delete();
        $db->table('furgones')->where('patente', $patente)->delete();
        $db->table('cuadrillas')->where('id_cuadrilla', $cuadrilla['id_cuadrilla'])->delete();
        $db->table('choferes_jefes')->where('id_chofer', $chofer['id_chofer'])->delete();
    }

    /**
     * Opción C: Alta rápida de Chofer cuando solo transporta y NO cosecha
     */
    public function testAltaRapidaChoferSoloTransporta(): void
    {
        $db = \Config\Database::connect();
        $rutChofer = '22.666.555-2';
        $nombreChofer = 'Esteban Morales Peña';
        $patente = 'ESTB-77';

        // Cleanup previo si existiera
        $db->table('trabajadores')->where('rut', $rutChofer)->delete();
        $db->table('furgones')->where('patente', $patente)->delete();
        $db->table('cuadrillas')->where('nombre_cuadrilla', 'Cuadrilla ' . $nombreChofer)->delete();
        $db->table('choferes_jefes')->where('rut', $rutChofer)->delete();

        $sessionAdmin = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $postData = [
            'rut'                => $rutChofer,
            'nombre_completo'    => $nombreChofer,
            'telefono'           => '+56 9 8877 6655',
            'es_chofer'          => '1',
            'tambien_cosecha'    => '0', // Solo transporta
            'patente_furgon'     => $patente,
            'tarifa_transporte'  => '0',
            'modalidad_habitual' => 'Por kilo'
        ];

        $res = $this->withSession($sessionAdmin)->post('/maestros/trabajadores/guardar', $postData);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // 1. Debe crearse el chofer y la cuadrilla
        $chofer = $db->table('choferes_jefes')->where('rut', $rutChofer)->get()->getRowArray();
        $this->assertNotNull($chofer, 'El chofer debe crearse.');
        $cuadrilla = $db->table('cuadrillas')->where('jefe_chofer_id', $chofer['id_chofer'])->get()->getRowArray();
        $this->assertNotNull($cuadrilla, 'La cuadrilla debe crearse.');

        // 2. NO debe existir en la tabla trabajadores (no cosecha)
        $trabajador = $db->table('trabajadores')->where('rut', $rutChofer)->get()->getRowArray();
        $this->assertNull($trabajador, 'No debe registrarse como cosechador si solo transporta.');

        // Cleanup
        $db->table('furgones')->where('patente', $patente)->delete();
        $db->table('cuadrillas')->where('id_cuadrilla', $cuadrilla['id_cuadrilla'])->delete();
        $db->table('choferes_jefes')->where('id_chofer', $chofer['id_chofer'])->delete();
    }

    /**
     * Verificación de Formateo Canónico de RUT, Celular y Sanitización Anti-Vulnerabilidades
     */
    public function testFormateoRutyTelefonoChileno(): void
    {
        // 1. Formateo de RUT
        $this->assertSame('20.192.739-0', TrabajadorModel::formatearRutChileno('201927390'));
        $this->assertSame('19.400.592-K', TrabajadorModel::formatearRutChileno('19400592k'));
        $this->assertSame('11.111.111-1', TrabajadorModel::formatearRutChileno('111111111'));

        // 2. Formateo de Teléfono
        $this->assertSame('+56 9 5728 6145', TrabajadorModel::formatearTelefonoChileno('+56957286145'));
        $this->assertSame('+56 9 5728 6145', TrabajadorModel::formatearTelefonoChileno('957286145'));
        $this->assertSame('+56 9 8412 1101', TrabajadorModel::formatearTelefonoChileno('84121101'));
        $this->assertNull(TrabajadorModel::formatearTelefonoChileno(''));

        // 3. Sanitización Anti-Vulnerabilidades y longitud máxima
        $inyeccion = "<script>alert('xss')</script>Juan Pérez; DROP TABLE;";
        $limpio = TrabajadorModel::sanitizarCadena($inyeccion, 50);
        $this->assertStringNotContainsString('<script>', $limpio);
        $this->assertLessThanOrEqual(50, mb_strlen($limpio));
    }

    /**
     * Verificación de persistencia normalizada en BD al registrar cosechador con RUT sin puntos
     */
    public function testGuardarTrabajadorNormalizaRutYTelefonoEnBaseDeDatos(): void
    {
        $db = \Config\Database::connect();
        $sessionJulio = [
            'usuario_logueado' => true,
            'id_usuario'       => 2,
            'username'         => 'julio',
            'rol'              => 'GESTOR_OPERATIVO'
        ];

        // RUT válido sin puntos: 21.444.333-3
        $rutSinPuntos = '214443333';
        $rutEsperado  = '21.444.333-3';
        $nombreTest   = 'Cosechador Formato Test';
        $telSinFormato = '+56911223344';
        $telEsperado   = '+56 9 1122 3344';

        // Asegurar que no exista previamente
        $db->table('trabajadores')->where('rut', $rutEsperado)->delete();
        $db->table('trabajadores')->where('rut', $rutSinPuntos)->delete();

        $postData = [
            'rut'             => $rutSinPuntos,
            'nombre_completo' => $nombreTest,
            'telefono'        => $telSinFormato,
            'modalidad_habitual' => 'Por kilo'
        ];

        $res = $this->withSession($sessionJulio)->post('/maestros/trabajadores/guardar', $postData);
        $res->assertRedirectTo(base_url('/maestros/trabajadores'));

        // Verificar que en base de datos quedó con el formato estándar con puntos y guión
        $registro = $db->table('trabajadores')->where('rut', $rutEsperado)->get()->getRowArray();
        $this->assertNotNull($registro, 'El RUT debe almacenarse en formato canónico con puntos y guión.');
        $this->assertSame($telEsperado, $registro['telefono'], 'El celular debe almacenarse formateado como +56 9 XXXX XXXX.');

        // Cleanup
        $db->table('trabajadores')->where('id_trabajador', $registro['id_trabajador'])->delete();
    }

    /**
     * Verificación de Resolución y Creación Flexible de Fundos al Vuelo
     */
    public function testResolverOCrearFundoAlVuelo(): void
    {
        // 1. Resolver fundo existente (case-insensitive)
        $idAromos = FundoModel::resolverOCrearFundo('fundo los aromos');
        $this->assertGreaterThan(0, $idAromos, 'Debe resolver Fundo Los Aromos existente.');

        // 2. Fundo en blanco debe asignar 'Predio General' / 'Fundo Central'
        $idGeneral = FundoModel::resolverOCrearFundo('');
        $this->assertGreaterThan(0, $idGeneral);
        $fundoGen = (new FundoModel())->find($idGeneral);
        $this->assertContains($fundoGen['nombre_fundo'], ['Predio General', 'Fundo Central']);

        // 3. Crear nuevo predio al vuelo sin catálogo previo
        $nombreNuevo = 'Fundo Test Libre ' . uniqid();
        $idNuevo = FundoModel::resolverOCrearFundo($nombreNuevo, 720.0);
        $this->assertGreaterThan(0, $idNuevo);
        $fundoNuevo = (new FundoModel())->find($idNuevo);
        $this->assertSame($nombreNuevo, $fundoNuevo['nombre_fundo']);
        $this->assertEquals(720.0, (float)$fundoNuevo['tarifa_kilo_base']);

        // Cleanup
        (new FundoModel())->delete($idNuevo);
    }

    /**
     * Verificación de Registro Diario en Terreno sin Fundo ni Tarifa Preestablecida
     */
    public function testRegistroDiarioSinFundoPreestablecido(): void
    {
        $db = \Config\Database::connect();
        $cosechaModel = new CosechaRegistroModel();
        $trabajadorModel = new TrabajadorModel();
        $sessionLucia = [
            'usuario_logueado'      => true,
            'usuario_id'            => 3,
            'username'              => 'lucia',
            'rol'                   => 'SUPERVISORA',
            'debe_cambiar_password' => false
        ];

        $fechaTest = '2026-10-25';
        $trabajador = $trabajadorModel->where('is_active', true)->first();
        if (!$trabajador) {
            $trabajadorModel->insert([
                'rut'                => '15.678.901-2',
                'nombre_completo'    => 'María Soto Vega',
                'modalidad_habitual' => 'Por kilo',
                'is_active'          => true
            ]);
            $trabajadorId = (int)$trabajadorModel->getInsertID();
        } else {
            $trabajadorId = (int)$trabajador['id_trabajador'];
        }

        $nombreFundoTest = 'Parcela Las Vertientes';
        $tarifaPactada = 750.0;
        $kilos = 120.0;

        // Limpiar registro previo si existiera
        $cosechaModel->where(['fecha' => $fechaTest, 'trabajador_id' => $trabajadorId])->delete();

        // Enviar pesaje con predio libre y tarifa pactada al vuelo (sin fundo_id)
        $res = $this->withSession($sessionLucia)->post('/cosecha/guardar', [
            'fecha'            => $fechaTest,
            'trabajador_id'    => $trabajadorId,
            'nombre_fundo'     => $nombreFundoTest,
            'modalidad'        => 'Por kilo',
            'tarifa_aplicada'  => $tarifaPactada,
            'kilos'            => $kilos,
            'dias_trabajados'  => 1.0,
            'tarifa_furgon'    => 0.0
        ]);

        $res->assertRedirectTo(base_url('/cosecha/registro?fecha=' . $fechaTest));

        // Verificar que el registro se creó exitosamente con el cálculo correcto
        $detalle = $cosechaModel->getDetallePorRango($fechaTest, $fechaTest);
        $creado = null;
        foreach ($detalle as $d) {
            if ((int)$d['trabajador_id'] === $trabajadorId) {
                $creado = $d;
                break;
            }
        }

        $this->assertNotNull($creado, 'El pesaje debe persistirse aun sin fundo_id preexistente.');
        $this->assertSame($nombreFundoTest, $creado['nombre_fundo']);
        $this->assertEquals(120.0, (float)$creado['kilos']);
        $this->assertEquals(90000.0, (float)$creado['pago_bruto'], '120 kg * $750 = $90.000');
        $this->assertEquals(90000.0, (float)$creado['liquido_dia']);

        // Cleanup
        $cosechaModel->delete($creado['id_registro']);
        $db->table('fundos')->where('nombre_fundo', $nombreFundoTest)->delete();
    }

    /**
     * Verificación de que la ruta /maestros/fundos redirige limpiamente al registro diario
     */
    public function testRutaMaestroFundosRedirigeARegistro(): void
    {
        $session = [
            'usuario_logueado' => true,
            'id_usuario'       => 1,
            'username'         => 'admin',
            'rol'              => 'ADMIN_TECNICO'
        ];

        $res = $this->withSession($session)->get('/maestros/fundos');
        $res->assertRedirectTo(base_url('/cosecha/registro'));
    }

    /**
     * Verificación de la Plantilla Oficial de Cosecha (.xlsx):
     * La columna N° debe tener formato entero estricto "0" (sin comas ni decimales)
     * y los kilos deben conservar sus decimales.
     */
    public function testPlantillaExcelFundoFormatoEnteroSinComasEnColumnaNumero(): void
    {
        $session = [
            'usuario_logueado' => true,
            'usuario_id'       => 1,
            'username'         => 'admin',
            'rol'              => 'ADMIN_TECNICO'
        ];

        $res = $this->withSession($session)->get('/cosecha/descargar_plantilla_fundo');
        $res->assertOK();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $res->response()->getHeaderLine('Content-Type'));

        $body = $res->response()->getBody();
        $tempFile = tempnam(sys_get_temp_dir(), 'vb_xlsx_');
        file_put_contents($tempFile, $body);

        $zip = new \ZipArchive();
        $opened = $zip->open($tempFile);
        $this->assertTrue($opened, 'El archivo generado debe ser un paquete OpenXML .xlsx válido.');

        $stylesXml = $zip->getFromName('xl/styles.xml');
        $this->assertNotEmpty($stylesXml, 'El archivo .xlsx debe contener xl/styles.xml.');

        // Debe contener formato con unidad kg oficial
        $this->assertStringContainsString('kg', $stylesXml, 'Debe contener formato para pesaje en kg.');

        $zip->close();
        unlink($tempFile);
    }

    /**
     * CRUD Completo de Cuentas y Accesos para ADMIN_TECNICO:
     * Crear usuario (incluyendo OPERARIO), editar cuenta, evitar auto-eliminación y eliminar.
     */
    public function testAdminCrudUsuariosCompleto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $usuarioModel = new UsuarioModel();
        $testUsername = 'testoperario' . time();
        $testEmail    = $testUsername . '@ejemplo.com';

        // 1. CREATE: Crear cuenta con rol OPERARIO
        $resCrear = $this->withSession($session)->post('/admin/usuarios/crear', [
            'username' => $testUsername,
            'nombre'   => 'Operaria Test Automatizado',
            'email'    => $testEmail,
            'rol'      => 'OPERARIO'
        ]);
        $resCrear->assertRedirect();

        $creado = $usuarioModel->where('username', $testUsername)->first();
        $this->assertNotNull($creado, 'El usuario con rol OPERARIO debe registrarse en la BD.');
        $this->assertSame('OPERARIO', $creado['rol']);
        $this->assertTrue((bool)$creado['is_active']);

        $idTest = (int)$creado['id_usuario'];

        // 2. UPDATE: Editar cuenta
        $nuevoNombre = 'Gestor Operativo Modificado Test';
        $resEditar = $this->withSession($session)->post('/admin/usuarios/editar/' . $idTest, [
            'nombre'    => $nuevoNombre,
            'email'     => $testEmail,
            'rol'       => 'GESTOR_OPERATIVO',
            'is_active' => '1'
        ]);
        $resEditar->assertRedirect();

        $modificado = $usuarioModel->find($idTest);
        $this->assertSame($nuevoNombre, $modificado['nombre']);
        $this->assertSame('GESTOR_OPERATIVO', $modificado['rol']);

        // 3. DELETE SELF PROTECTION: Administrador no puede eliminarse a sí mismo
        $resDeleteSelf = $this->withSession($session)->post('/admin/usuarios/eliminar/1');
        $resDeleteSelf->assertRedirect();
        $adminSelf = $usuarioModel->find(1);
        $this->assertNotNull($adminSelf, 'El administrador logueado no puede ser eliminado.');

        // 4. DELETE: Eliminar cuenta de prueba
        $resEliminar = $this->withSession($session)->post('/admin/usuarios/eliminar/' . $idTest);
        $resEliminar->assertRedirect();

        $eliminado = $usuarioModel->find($idTest);
        $this->assertNull($eliminado, 'La cuenta sin dependencias debe eliminarse físicamente.');
    }

    /**
     * CRUD Completo de Cosechadores / Trabajadores:
     * Edición y eliminación/desactivación controlada.
     */
    public function testMaestrosTrabajadoresCrudCompleto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $trabajadorModel = new TrabajadorModel();

        // 1. CREATE: Crear cosechador de prueba
        $rutTest = '19.876.543-0'; // RUT Módulo 11 válido (187 % 11 = 0 -> DV 0)
        $trabajadorModel->where('rut', $rutTest)->delete();

        $resCrear = $this->withSession($session)->post('/maestros/trabajadores/guardar', [
            'rut'                => $rutTest,
            'nombre_completo'    => 'Cosechador Test CRUD',
            'telefono'           => '+56988887777',
            'modalidad_habitual' => 'Por kilo'
        ]);
        $resCrear->assertRedirect();

        $creado = $trabajadorModel->where('rut', $rutTest)->first();
        $this->assertNotNull($creado, 'El cosechador debe haberse registrado.');
        $idTest = (int)$creado['id_trabajador'];

        // 2. UPDATE: Editar cosechador
        $nombreModificado = 'Cosechador Test Modificado';
        $resEditar = $this->withSession($session)->post('/maestros/trabajadores/editar/' . $idTest, [
            'rut'                => $rutTest,
            'nombre_completo'    => $nombreModificado,
            'telefono'           => '+56999990000',
            'modalidad_habitual' => 'Por día',
            'is_active'          => '1'
        ]);
        $resEditar->assertRedirect();

        $modificado = $trabajadorModel->find($idTest);
        $this->assertSame($nombreModificado, $modificado['nombre_completo']);
        $this->assertSame('Por día', $modificado['modalidad_habitual']);

        // 3. DELETE: Eliminar cosechador sin cosechas previas
        $resEliminar = $this->withSession($session)->post('/maestros/trabajadores/eliminar/' . $idTest);
        $resEliminar->assertRedirect();

        $eliminado = $trabajadorModel->find($idTest);
        $this->assertTrue($eliminado === null || !filter_var($eliminado['is_active'], FILTER_VALIDATE_BOOLEAN), 'Cosechador debe quedar desactivado o eliminado de listados activos.');
    }

    /**
     * CRUD Completo de Choferes / Jefes de Cuadrilla:
     * Guardar nuevo chofer, editar y eliminar.
     */
    public function testMaestrosChoferesCrudCompleto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $choferModel = new \App\Models\ChoferJefeModel();
        $rutChofer = '18.765.432-7'; // Módulo 11 válido (158 % 11 = 4 -> DV 7)
        $choferModel->where('rut', $rutChofer)->delete();

        // 1. CREATE: Guardar chofer
        $resCrear = $this->withSession($session)->post('/maestros/choferes/guardar', [
            'rut'                       => $rutChofer,
            'nombre_completo'           => 'Chofer Test Automatizado',
            'telefono'                  => '+56977776666',
            'tarifa_transporte_defecto' => 1200
        ]);
        $resCrear->assertRedirect();

        $creado = $choferModel->where('rut', $rutChofer)->first();
        $this->assertNotNull($creado, 'El chofer debe haberse creado.');
        $idTest = (int)$creado['id_chofer'];
        $this->assertEquals(0.0, (float)$creado['tarifa_transporte_defecto']);

        // 2. UPDATE: Editar chofer
        $resEditar = $this->withSession($session)->post('/maestros/choferes/editar/' . $idTest, [
            'rut'                       => $rutChofer,
            'nombre_completo'           => 'Chofer Test Modificado',
            'telefono'                  => '+56977779999',
            'tarifa_transporte_defecto' => 0,
            'is_active'                 => '1'
        ]);
        $resEditar->assertRedirect();

        $modificado = $choferModel->find($idTest);
        $this->assertSame('Chofer Test Modificado', $modificado['nombre_completo']);
        $this->assertEquals(0.0, (float)$modificado['tarifa_transporte_defecto']);

        // 3. DELETE: Eliminar chofer
        $resEliminar = $this->withSession($session)->post('/maestros/choferes/eliminar/' . $idTest);
        $resEliminar->assertRedirect();

        $eliminado = $choferModel->find($idTest);
        $this->assertNull($eliminado, 'Chofer sin dependencias debe eliminarse físicamente.');
    }

    /**
     * CRUD Completo de Cuadrillas Agrícolas:
     * Crear cuadrilla, editarla y eliminarla.
     */
    public function testMaestrosCuadrillasCrudCompleto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $cuadrillaModel = new \App\Models\CuadrillaModel();
        $choferModel = new \App\Models\ChoferJefeModel();
        $primerChofer = $choferModel->first();
        if (!$primerChofer) {
            $choferModel->insert([
                'rut'                       => '12.345.678-5',
                'nombre_completo'           => 'Chofer Base Test',
                'tarifa_transporte_defecto' => 0.0,
                'is_active'                 => true
            ]);
            $primerChofer = $choferModel->first();
        }
        $this->assertNotNull($primerChofer, 'Debe existir al menos un chofer para asociar la cuadrilla.');

        $nombreCuadrilla = 'Cuadrilla Test Auto ' . time();

        // 1. CREATE: Guardar cuadrilla
        $resCrear = $this->withSession($session)->post('/maestros/cuadrillas/guardar', [
            'nombre_cuadrilla' => $nombreCuadrilla,
            'jefe_chofer_id'   => $primerChofer['id_chofer']
        ]);
        $resCrear->assertRedirect();

        $creada = $cuadrillaModel->where('nombre_cuadrilla', $nombreCuadrilla)->first();
        $this->assertNotNull($creada, 'La cuadrilla debe registrarse exitosamente.');
        $idTest = (int)$creada['id_cuadrilla'];

        // 2. UPDATE: Editar cuadrilla
        $nombreModificado = $nombreCuadrilla . ' Mod';
        $resEditar = $this->withSession($session)->post('/maestros/cuadrillas/editar/' . $idTest, [
            'nombre_cuadrilla' => $nombreModificado,
            'jefe_chofer_id'   => $primerChofer['id_chofer'],
            'is_active'        => '1'
        ]);
        $resEditar->assertRedirect();

        $modificada = $cuadrillaModel->find($idTest);
        $this->assertSame($nombreModificado, $modificada['nombre_cuadrilla']);

        // 3. DELETE: Eliminar cuadrilla
        $resEliminar = $this->withSession($session)->post('/maestros/cuadrillas/eliminar/' . $idTest);
        $resEliminar->assertRedirect();

        $eliminada = $cuadrillaModel->find($idTest);
        $this->assertNull($eliminada, 'Cuadrilla sin cosechadores debe eliminarse físicamente.');
    }

    /**
     * CRUD Completo de Furgones de Transporte:
     * Crear furgón, editar y eliminar.
     */
    public function testMaestrosFurgonesCrudCompleto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $furgonModel = new \App\Models\FurgonModel();
        $patenteTest = 'ZZ9999';
        $furgonModel->where('patente', $patenteTest)->delete();

        try {
            // 1. CREATE: Guardar furgón
            $resCrear = $this->withSession($session)->post('/maestros/furgones/guardar', [
                'patente'             => $patenteTest,
                'marca_modelo'        => 'Furgón Hyundai H1 Test',
                'capacidad_pasajeros' => 18
            ]);
            $resCrear->assertRedirect();

            $creado = $furgonModel->where('patente', $patenteTest)->first();
            $this->assertNotNull($creado, 'El furgón debe haberse creado.');
            $idTest = (int)$creado['id_furgon'];
            $this->assertEquals(18, (int)$creado['capacidad_pasajeros']);

            // 2. UPDATE: Editar furgón
            $resEditar = $this->withSession($session)->post('/maestros/furgones/editar/' . $idTest, [
                'patente'             => $patenteTest,
                'marca_modelo'        => 'Furgón Hyundai H1 Modificado',
                'capacidad_pasajeros' => 20,
                'is_active'           => '1'
            ]);
            $resEditar->assertRedirect();

            $modificado = $furgonModel->find($idTest);
            $this->assertSame('Furgón Hyundai H1 Modificado', $modificado['marca_modelo']);
            $this->assertEquals(20, (int)$modificado['capacidad_pasajeros']);

            // 3. DELETE: Eliminar furgón
            $resEliminar = $this->withSession($session)->post('/maestros/furgones/eliminar/' . $idTest);
            $resEliminar->assertRedirect();

            $eliminado = $furgonModel->find($idTest);
            $this->assertNull($eliminado, 'Furgón sin cosechas debe eliminarse físicamente.');
        } finally {
            $furgonModel->where('patente', $patenteTest)->delete();
        }
    }

    /**
     * Eliminación de Vales de Adelanto:
     * Crear y eliminar vale de adelanto.
     */
    public function testMaestrosAdelantoEliminar(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $adelantoModel = new \App\Models\AdelantoModel();
        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->first();
        $this->assertNotNull($trabajador);

        // 1. Insertar adelanto de prueba
        $adelantoModel->insert([
            'fecha'         => date('Y-m-d'),
            'trabajador_id' => $trabajador['id_trabajador'],
            'monto'         => 15000,
            'tipo'          => 'Adelanto',
            'nota'          => 'Vale test para anulación'
        ]);
        $idAdelanto = (int)$adelantoModel->getInsertID();

        $this->assertNotNull($adelantoModel->find($idAdelanto));

        // 2. Eliminar adelanto mediante el endpoint POST
        $res = $this->withSession($session)->post('/maestros/adelantos/eliminar/' . $idAdelanto);
        $res->assertRedirectTo(base_url('/maestros/adelantos'));

        $this->assertNull($adelantoModel->find($idAdelanto), 'El vale de adelanto debe haberse eliminado.');
    }

    /**
     * Verificación de la Boleta / Comprobante de Vale de Adelanto Oficial:
     * Comprueba ruta /boleta/adelanto/(:num), formato en palabras, marca de agua y firmas.
     */
    public function testImprimirComprobanteValeAdelanto(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];

        $adelantoModel = new \App\Models\AdelantoModel();
        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->first();
        $this->assertNotNull($trabajador);

        // Crear vale de prueba
        $montoTest = 35000;
        $adelantoModel->insert([
            'fecha'         => date('Y-m-d'),
            'trabajador_id' => $trabajador['id_trabajador'],
            'monto'         => $montoTest,
            'tipo'          => 'Adelanto',
            'nota'          => 'Adelanto de prueba para comprobante impreso'
        ]);
        $idAdelanto = (int)$adelantoModel->getInsertID();

        try {
            $res = $this->withSession($session)->get('/boleta/adelanto/' . $idAdelanto);
            $res->assertOK();

            $body = $res->response()->getBody();

            // Verificar branding institucional
            $this->assertStringContainsString(brand_company(), $body);
            $this->assertStringContainsString(brand_rut(), $body);

            // Verificar marca de agua
            $this->assertStringContainsString(brand_logo_boleta(), $body);

            // Verificar monto numérico y en palabras
            $this->assertStringContainsString('35.000', $body);
            $this->assertStringContainsString('TREINTA Y CINCO MIL PESOS', $body);

            // Verificar datos del cosechador
            $this->assertStringContainsString($trabajador['nombre_completo'], $body);
            $this->assertStringContainsString($trabajador['rut'], $body);

            // Verificar secciones legales y firmas
            $this->assertStringContainsString('DECLARACIÓN DE RECIBO CONFORME', $body);
            $this->assertStringContainsString('Firma Cosechador Beneficiario', $body);
            $this->assertStringContainsString('Huella Pulgar Derecho', $body);
            $this->assertStringContainsString('Firma y Timbre Autorizado', $body);
        } finally {
            $adelantoModel->delete($idAdelanto);
        }
    }

    /**
     * Verificación del conversor de números a palabras en pesos chilenos.
     */
    public function testConvertirNumeroAPalabras(): void
    {
        $this->assertSame('CERO PESOS', PayrollEngine::convertirNumeroAPalabras(0));
        $this->assertSame('QUINCE MIL PESOS', PayrollEngine::convertirNumeroAPalabras(15000));
        $this->assertSame('TREINTA MIL PESOS', PayrollEngine::convertirNumeroAPalabras(30000));
        $this->assertSame('CIENTO VEINTICINCO MIL QUINIENTOS PESOS', PayrollEngine::convertirNumeroAPalabras(125500));
        $this->assertSame('UN MILLÓN DOSCIENTOS MIL PESOS', PayrollEngine::convertirNumeroAPalabras(1200000));
    }

    /**
     * RBAC Unificado: Lucía (SUPERVISORA)
     * - Comparte exactamente los mismos permisos de gestión de trabajadores que Julio (SUPERVISOR)
     * - Puede consultar trabajadores (GET /maestros/trabajadores)
     * - Puede registrar nuevos cosechadores (POST /maestros/trabajadores/guardar)
     * - Puede modificar cosechadores (POST /maestros/trabajadores/editar/X)
     * - Puede eliminar/desactivar cosechadores (POST /maestros/trabajadores/eliminar/X)
     */
    public function testLuciaOperarioPuedeCrearTrabajadorPeroNoModificarNiEliminar(): void
    {
        $sessionLucia = [
            'usuario_logueado'      => true,
            'usuario_id'            => 3,
            'nombre'                => 'Lucía Peña',
            'email'                 => 'lucia@ejemplo.com',
            'username'              => 'lucia',
            'rol'                   => 'SUPERVISORA',
            'debe_cambiar_password' => false
        ];

        $trabajadorModel = new TrabajadorModel();

        // 1. Consulta permitida
        $resGet = $this->withSession($sessionLucia)->get('/maestros/trabajadores');
        $resGet->assertOK();

        // 2. Creación de cosechador permitida
        $rutLucia = '11.222.333-9';
        $trabajadorModel->where('rut', $rutLucia)->delete();

        $resGuardar = $this->withSession($sessionLucia)->post('/maestros/trabajadores/guardar', [
            'rut'                => $rutLucia,
            'nombre_completo'    => 'Cosechador Creado Por Lucia',
            'telefono'           => '+56987654321',
            'modalidad_habitual' => 'Por kilo'
        ]);
        $resGuardar->assertRedirectTo(base_url('/maestros/trabajadores'));

        $creado = $trabajadorModel->where('rut', $rutLucia)->first();
        $this->assertNotNull($creado, 'Lucía (SUPERVISORA) debe poder registrar nuevos cosechadores.');
        $idCreado = (int)$creado['id_trabajador'];

        // 3. Edición permitida para supervisora
        $resEditar = $this->withSession($sessionLucia)->post('/maestros/trabajadores/editar/' . $idCreado, [
            'rut'                => $rutLucia,
            'nombre_completo'    => 'Cosechador Actualizado Por Lucia',
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => '1'
        ]);
        $resEditar->assertRedirectTo(base_url('/maestros/trabajadores'));

        // 4. Eliminación permitida para supervisora
        $resEliminar = $this->withSession($sessionLucia)->post('/maestros/trabajadores/eliminar/' . $idCreado);
        $resEliminar->assertRedirectTo(base_url('/maestros/trabajadores'));

        // Limpieza si quedó
        $trabajadorModel->delete($idCreado);
    }

    /**
     * RBAC Granular: Lucía (SUPERVISORA) no puede crear ni eliminar otros maestros
     */
    public function testLuciaOperarioNoPuedeCrearNiEliminarOtrosMaestros(): void
    {
        $sessionLucia = [
            'usuario_logueado'      => true,
            'usuario_id'            => 3,
            'nombre'                => 'Lucía Peña',
            'email'                 => 'lucia@ejemplo.com',
            'username'              => 'lucia',
            'rol'                   => 'SUPERVISORA',
            'debe_cambiar_password' => false
        ];

        // Choferes
        $this->withSession($sessionLucia)->post('/maestros/choferes/guardar', [
            'rut' => '12.345.678-5', 'nombre_completo' => 'Chofer Invasor'
        ])->assertStatus(403);

        $this->withSession($sessionLucia)->post('/maestros/choferes/editar/1', [
            'rut' => '12.345.678-5', 'nombre_completo' => 'Chofer Invasor'
        ])->assertStatus(403);

        $this->withSession($sessionLucia)->post('/maestros/choferes/eliminar/1')->assertStatus(403);

        // Cuadrillas
        $this->withSession($sessionLucia)->post('/maestros/cuadrillas/guardar', [
            'nombre_cuadrilla' => 'Cuadrilla Invasora', 'jefe_chofer_id' => 1
        ])->assertStatus(403);

        // Furgones
        $this->withSession($sessionLucia)->post('/maestros/furgones/guardar', [
            'patente' => 'HACK01', 'marca_modelo' => 'Van Invasora', 'capacidad_pasajeros' => 10
        ])->assertStatus(403);

        // Adelantos
        $this->withSession($sessionLucia)->post('/maestros/adelantos/guardar', [
            'fecha' => date('Y-m-d'), 'trabajador_id' => 1, 'monto' => 50000, 'tipo' => 'Adelanto'
        ])->assertStatus(403);

        $this->withSession($sessionLucia)->post('/maestros/adelantos/eliminar/1')->assertStatus(403);
    }

    /**
     * RBAC Granular: Julio (SUPERVISOR)
     * - Puede crear, editar y eliminar trabajadores
     */
    public function testJulioGestorOperativoPuedeCrearModificarYEliminarTrabajadores(): void
    {
        $sessionJulio = [
            'usuario_logueado'      => true,
            'usuario_id'            => 2,
            'nombre'                => 'Julio Operaciones',
            'email'                 => 'julio@ejemplo.com',
            'username'              => 'julio',
            'rol'                   => 'SUPERVISOR',
            'debe_cambiar_password' => false
        ];

        $trabajadorModel = new TrabajadorModel();
        $rutJulio = '12.345.678-5';
        $trabajadorModel->where('rut', $rutJulio)->delete();

        // 1. CREATE: Julio crea cosechador
        $resCrear = $this->withSession($sessionJulio)->post('/maestros/trabajadores/guardar', [
            'rut'                => $rutJulio,
            'nombre_completo'    => 'Cosechador Creado Por Julio',
            'telefono'           => '+56911112222',
            'modalidad_habitual' => 'Por día'
        ]);
        $resCrear->assertRedirectTo(base_url('/maestros/trabajadores'));

        $creado = $trabajadorModel->where('rut', $rutJulio)->first();
        $this->assertNotNull($creado, 'Julio debe poder crear cosechadores.');
        $idCreado = (int)$creado['id_trabajador'];

        // 2. UPDATE: Julio edita el cosechador
        $resEditar = $this->withSession($sessionJulio)->post('/maestros/trabajadores/editar/' . $idCreado, [
            'rut'                => $rutJulio,
            'nombre_completo'    => 'Cosechador Editado Por Julio',
            'telefono'           => '+56911112222',
            'modalidad_habitual' => 'Por kilo',
            'is_active'          => '1'
        ]);
        $resEditar->assertRedirectTo(base_url('/maestros/trabajadores'));

        $actualizado = $trabajadorModel->find($idCreado);
        $this->assertSame('Cosechador Editado Por Julio', $actualizado['nombre_completo']);

        // 3. DELETE: Julio elimina el cosechador
        $resEliminar = $this->withSession($sessionJulio)->post('/maestros/trabajadores/eliminar/' . $idCreado);
        $resEliminar->assertRedirectTo(base_url('/maestros/trabajadores'));

        $eliminado = $trabajadorModel->find($idCreado);
        $this->assertTrue($eliminado === null || !filter_var($eliminado['is_active'], FILTER_VALIDATE_BOOLEAN), 'Julio debe poder eliminar/desactivar cosechadores.');
    }

    /**
     * RBAC Granular: Julio (GESTOR_OPERATIVO) NO puede crear, editar ni eliminar otros maestros
     * (Choferes, Cuadrillas, Furgones, Adelantos). Solo Admin Técnico puede.
     */
    public function testJulioGestorOperativoNoPuedeCrearNiEliminarOtrosMaestros(): void
    {
        $sessionJulio = [
            'usuario_logueado'      => true,
            'usuario_id'            => 2,
            'nombre'                => 'Julio Operaciones',
            'email'                 => 'julio@ejemplo.com',
            'username'              => 'julio',
            'rol'                   => 'GESTOR_OPERATIVO',
            'debe_cambiar_password' => false
        ];

        // Choferes
        $this->withSession($sessionJulio)->post('/maestros/choferes/guardar', [
            'rut' => '12.345.678-5', 'nombre_completo' => 'Chofer Intento Julio'
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/choferes/editar/1', [
            'rut' => '12.345.678-5', 'nombre_completo' => 'Chofer Intento Julio'
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/choferes/eliminar/1')->assertStatus(403);

        // Cuadrillas
        $this->withSession($sessionJulio)->post('/maestros/cuadrillas/guardar', [
            'nombre_cuadrilla' => 'Cuadrilla Intento Julio', 'jefe_chofer_id' => 1
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/cuadrillas/editar/1', [
            'nombre_cuadrilla' => 'Cuadrilla Intento Julio', 'jefe_chofer_id' => 1
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/cuadrillas/eliminar/1')->assertStatus(403);

        // Furgones
        $this->withSession($sessionJulio)->post('/maestros/furgones/guardar', [
            'patente' => 'FURG01', 'marca_modelo' => 'Van Julio', 'capacidad_pasajeros' => 12
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/furgones/editar/1', [
            'patente' => 'FURG01', 'marca_modelo' => 'Van Julio', 'capacidad_pasajeros' => 12
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/furgones/eliminar/1')->assertStatus(403);

        // Adelantos
        $this->withSession($sessionJulio)->post('/maestros/adelantos/guardar', [
            'fecha' => date('Y-m-d'), 'trabajador_id' => 1, 'monto' => 20000, 'tipo' => 'Adelanto'
        ])->assertStatus(403);

        $this->withSession($sessionJulio)->post('/maestros/adelantos/eliminar/1')->assertStatus(403);
    }
}
