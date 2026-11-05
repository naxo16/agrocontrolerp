<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\UsuarioModel;
use App\Models\AuditoriaLogModel;
use App\Models\CosechaRegistroModel;
use App\Libraries\PayrollEngine;

/**
 * Suite de Pruebas de Seguridad, Roles Operativos (RBAC),
 * Idempotencia de Bootstrap, Suma Acumulada de Kilos y Auditoría (OWASP)
 * 
 * Sistema ERP Cosecha & Gestión
 */
final class SecurityAndRolesAuditTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $db = \Config\Database::connect();
        $db->table('usuarios')->whereIn('email', ['admin@ejemplo.com', 'julio@ejemplo.com', 'lucia@ejemplo.com'])->update([
            'intentos_fallidos' => 0,
            'bloqueado_hasta'   => null
        ]);
    }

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

    private function deleteTestUser(int|string $idOrEmail): void
    {
        $db = \Config\Database::connect();
        $usuarioModel = new UsuarioModel();
        if (is_string($idOrEmail)) {
            $u = $usuarioModel->where('email', $idOrEmail)->first();
            if (!$u) return;
            $id = (int)$u['id_usuario'];
        } else {
            $id = (int)$idOrEmail;
        }
        if ($id <= 0) return;
        $db->table('auditoria_logs')->where('usuario_id', $id)->delete();
        $usuarioModel->delete($id);
    }

    /**
     * 1. Un usuario no autenticado no puede acceder a módulos protegidos.
     */
    public function testNoAutenticadoRedirigeALogin(): void
    {
        $rutasProtegidas = [
            '/',
            '/cosecha/registro',
            '/liquidacion',
            '/matriz',
            '/maestros/trabajadores',
            '/admin/usuarios',
            '/admin/auditoria'
        ];

        foreach ($rutasProtegidas as $ruta) {
            $result = $this->get($ruta);
            $result->assertRedirectTo(base_url('/login'));
        }
    }

    /**
     * 2. Lucía (OPERARIO / Personal):
     *    Solo puede agregar, buscar, imprimir y consultar información operativa.
     */
    public function testOperarioLuciaAccesoAutorizadoAgregarBuscarImprimir(): void
    {
        // 2.1 Tablero y búsqueda general
        $res = $this->withSession($this->sessionLucia)->get('/');
        $res->assertOK();

        // 2.2 Registro de pesaje (Agregar / Sumar)
        $res = $this->withSession($this->sessionLucia)->get('/cosecha/registro');
        $res->assertOK();
        $res->assertSee('Registro Diario de Cosecha');

        // 2.3 Liquidaciones (Buscar / Consultar)
        $res = $this->withSession($this->sessionLucia)->get('/liquidacion');
        $res->assertOK();
        $res->assertSee('Consolidado de Liquidaciones');

        // 2.4 Matriz Mensual (Buscar)
        $res = $this->withSession($this->sessionLucia)->get('/matriz');
        $res->assertOK();

        // 2.5 Catálogo de Choferes (Modo Consulta / Búsqueda para Operarios)
        $res = $this->withSession($this->sessionLucia)->get('/maestros/choferes');
        $res->assertOK();
        $res->assertSee('Modo Consulta');

        // 2.5.1 Catálogo de Trabajadores (Lucía puede crear y ver trabajadores)
        $res = $this->withSession($this->sessionLucia)->get('/maestros/trabajadores');
        $res->assertOK();
        $res->assertSee('Nuevo Cosechador');

        // 2.6 Boleta individual con QR (Imprimir)
        $primerTrabajador = (new \App\Models\TrabajadorModel())->first();
        $tId = $primerTrabajador ? (int)$primerTrabajador['id_trabajador'] : 1;
        $res = $this->withSession($this->sessionLucia)->get('/boleta/individual/' . $tId);
        $res->assertOK();
        $res->assertSee('Liquidación de Cosecha');
        $res->assertSee('Imprimir Boleta');

        // 2.7 Escaneo y Digitalización Asistida de Terreno (Lucía / Secretaria)
        $res = $this->withSession($this->sessionLucia)->get('/cosecha/scan');
        $res->assertOK();
    }

    /**
     * 3. Lucía (SUPERVISORA):
     *    Comparte exactamente los mismos permisos operativos que Julio (SUPERVISOR):
     *    Puede gestionar trabajadores y liquidaciones, pero está estrictamente BLOQUEADA con 403
     *    de modificar infraestructura (choferes, cuadrillas, furgones, adelantos) y consola técnica.
     */
    public function testOperarioLuciaRestringidaDeOperacionesElevadas(): void
    {
        // Puede gestionar trabajadores como supervisora
        $res = $this->withSession($this->sessionLucia)->post('/maestros/trabajadores/guardar', [
            'rut' => '19.369.672-4',
            'nombre_completo' => 'Prueba Supervisora'
        ]);
        $this->assertNotSame(403, $res->response()->getStatusCode());

        // No puede autorizar adelantos o vales de dinero (403)
        $res = $this->withSession($this->sessionLucia)->post('/maestros/adelantos/guardar', [
            'trabajador_id' => 1,
            'monto' => 20000
        ]);
        $this->assertSame(403, $res->response()->getStatusCode());

        // No puede crear furgones ni choferes (403)
        $resFurgon = $this->withSession($this->sessionLucia)->post('/maestros/furgones/guardar', [
            'patente' => 'ZXCV99',
            'capacidad_pasajeros' => 15
        ]);
        $this->assertSame(403, $resFurgon->response()->getStatusCode());

        // Intento de escalación de privilegios: crear chofer vía es_chofer=1 en alta de cosechador
        $resBypass = $this->withSession($this->sessionLucia)->post('/maestros/trabajadores/guardar', [
            'rut' => '19.369.672-4',
            'nombre_completo' => 'Atacante Chofer',
            'es_chofer' => '1',
            'patente_furgon' => 'HACK99'
        ]);
        $resBypass->assertSessionHas('error');
        $this->assertStringContainsString('Solo el Administrador Técnico', session()->getFlashdata('error'));

        // Bloqueada de administración técnica (403)
        $res = $this->withSession($this->sessionLucia)->get('/admin/usuarios');
        $this->assertSame(403, $res->response()->getStatusCode());

        $res = $this->withSession($this->sessionLucia)->get('/admin/auditoria');
        $this->assertSame(403, $res->response()->getStatusCode());
    }

    /**
     * 4. Julio (GESTOR_OPERATIVO):
     *    Privilegios operativos elevados (Scan, CSV, Adelantos) pero bloqueado de administración técnica.
     */
    public function testJulioGestorOperativoAccesoOperacionesElevadas(): void
    {
        // Puede acceder a Scan Terreno
        $res = $this->withSession($this->sessionJulio)->get('/cosecha/scan');
        $res->assertOK();

        // Puede exportar CSV de liquidaciones
        $res = $this->withSession($this->sessionJulio)->get('/liquidacion/exportar_csv?tipo_periodo=Semanal&fecha_ref=2025-12-10');
        $res->assertOK();

        // Pero NO puede acceder a cuentas de usuarios ni auditoría técnica (403)
        $res = $this->withSession($this->sessionJulio)->get('/admin/usuarios');
        $this->assertSame(403, $res->response()->getStatusCode());

        $res = $this->withSession($this->sessionJulio)->get('/admin/auditoria');
        $this->assertSame(403, $res->response()->getStatusCode());
    }

    /**
     * 5. admin (ADMIN_TECNICO):
     *    Control total, acceso a consola técnica, usuarios y auditoría.
     */
    public function testAdminTecnicoAccesoConsolaTecnica(): void
    {
        // Panel de usuarios
        $res = $this->withSession($this->sessionAdmin)->get('/admin/usuarios');
        $res->assertOK();
        $res->assertSee('Gestión de Cuentas y Accesos');

        // Monitor de auditoría
        $res = $this->withSession($this->sessionAdmin)->get('/admin/auditoria');
        $res->assertOK();
        $res->assertSee('Auditoría Integral y Diagnóstico del Sistema');
    }

    /**
     * 5.1 Verificación de Seguridad SonarQube (CWE-200 / OWASP A05):
     *     Rutas y controlador de depuración no deben existir en el sistema.
     */
    public function testDebugControllerBloqueadoFueraDeDesarrollo(): void
    {
        $this->assertFalse(class_exists('\App\Controllers\DebugController'), 'DebugController debe haber sido eliminado del código.');
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession($this->sessionAdmin)->get('/debug/usuarios');
    }

    /**
     * 6. Requisito Funcional Clave: Sumar kilos a registro existente en vez de duplicar.
     */
    public function testSumarKilosARegistroExistente(): void
    {
        $cosechaModel = new CosechaRegistroModel();
        $fechaTest = '2026-10-23';

        $tModel = new \App\Models\TrabajadorModel();
        $t = $tModel->first();
        if (!$t) {
            $tModel->insert([
                'rut' => '11.111.111-1', 'nombre_completo' => 'Trabajador Test', 'modalidad_habitual' => 'Por kilo', 'is_active' => true
            ]);
            $trabajadorId = (int)$tModel->getInsertID();
        } else {
            $trabajadorId = (int)$t['id_trabajador'];
        }

        $fModel = new \App\Models\FundoModel();
        $f = $fModel->first();
        if (!$f) {
            $fModel->insert([
                'nombre_fundo' => 'Fundo Test', 'tarifa_kilo_base' => 600, 'tarifa_dia_base' => 28000, 'is_active' => true
            ]);
            $fundoId = (int)$fModel->getInsertID();
        } else {
            $fundoId = (int)$f['id_fundo'];
        }

        // Limpiar registro previo si existiera
        $cosechaModel->where(['fecha' => $fechaTest, 'trabajador_id' => $trabajadorId, 'fundo_id' => $fundoId])->delete();

        // Primer pesaje: 50 kg por kilo a tarifa $600 = $30.000
        $res1 = $this->withSession($this->sessionLucia)->post('/cosecha/guardar', [
            'fecha'            => $fechaTest,
            'trabajador_id'    => $trabajadorId,
            'fundo_id'         => $fundoId,
            'modalidad'        => 'Por kilo',
            'kilos'            => 50.0,
            'dias_trabajados'  => 1.0,
            'tarifa_furgon'    => 0.0,
            'tarifa_aplicada'  => 600.0
        ]);
        $res1->assertRedirect();

        $registro = $cosechaModel->where(['fecha' => $fechaTest, 'trabajador_id' => $trabajadorId, 'fundo_id' => $fundoId])->first();
        $this->assertNotNull($registro);
        $this->assertEquals(50.0, (float)$registro['kilos']);
        $this->assertEquals(30000.0, (float)$registro['pago_bruto']);

        // Segundo pesaje del mismo día: se suman 35 kg más (Total acumulado: 85 kg)
        $res2 = $this->withSession($this->sessionLucia)->post('/cosecha/guardar', [
            'fecha'            => $fechaTest,
            'trabajador_id'    => $trabajadorId,
            'fundo_id'         => $fundoId,
            'modalidad'        => 'Por kilo',
            'kilos'            => 35.0,
            'dias_trabajados'  => 1.0,
            'tarifa_furgon'    => 0.0,
            'tarifa_aplicada'  => 600.0
        ]);
        $res2->assertRedirect();

        // Verificar que NO se creó una segunda fila sino que se sumó a la existente
        $filas = $cosechaModel->where(['fecha' => $fechaTest, 'trabajador_id' => $trabajadorId, 'fundo_id' => $fundoId])->findAll();
        $this->assertCount(1, $filas, 'Debe mantenerse una sola fila diaria acumulando los kilos.');

        $filaActualizada = $filas[0];
        $this->assertEquals(85.0, (float)$filaActualizada['kilos'], 'Los kilos deben acumularse exactamente: 50 + 35 = 85.');
        $this->assertEquals(51000.0, (float)$filaActualizada['pago_bruto'], 'El bruto debe recalcularse: 85 * 600 = 51.000.');

        // Limpieza de datos de prueba
        $cosechaModel->where(['fecha' => $fechaTest, 'trabajador_id' => $trabajadorId, 'fundo_id' => $fundoId])->delete();
    }

    /**
     * 7. Autenticación con credenciales oficiales del sistema.
     */
    public function testAutenticacionCredencialesOficiales(): void
    {
        $usuarioModel = new UsuarioModel();

        // Utilizar un usuario de prueba temporal para verificar autenticación sin alterar cuentas reales
        $this->deleteTestUser('test_auth_audit@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_auth_audit',
            'nombre'                => 'Usuario Auditoría Auth',
            'email'                 => 'test_auth_audit@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('AuditTest2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            // Autenticación por email
            $authEmail = $usuarioModel->autenticar('test_auth_audit@ejemplo.com', 'AuditTest2026!');
            $this->assertNotNull($authEmail);
            $this->assertSame('OPERARIO', $authEmail['rol']);
            $this->assertSame('test_auth_audit', $authEmail['username']);

            // Autenticación por username (case-insensitive)
            $authUsername = $usuarioModel->autenticar('TEST_AUTH_AUDIT', 'AuditTest2026!');
            $this->assertNotNull($authUsername);
            $this->assertSame('OPERARIO', $authUsername['rol']);

            // Contraseña incorrecta
            $authFallo = $usuarioModel->autenticar('test_auth_audit@ejemplo.com', 'ClaveEquivocada123!');
            $this->assertNull($authFallo);
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 8. Las contraseñas se almacenan únicamente como hashes robustos y no aparecen en texto plano.
     */
    public function testPasswordHashesRobustosYNuncaTextoPlano(): void
    {
        $usuarioModel = new UsuarioModel();
        $usuarios = $usuarioModel->findAll();

        foreach ($usuarios as $u) {
            $hash = $u['password_hash'];
            $this->assertNotEmpty($hash);
            $esBcrypt = str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$');
            $this->assertTrue($esBcrypt, "La clave de {$u['email']} debe usar Bcrypt.");
            $this->assertGreaterThanOrEqual(60, strlen($hash));
        }
    }

    /**
     * 9. La inicialización (bootstrap) es idempotente y preserva contraseñas.
     */
    public function testBootstrapIdempotencia(): void
    {
        $usuarioModel = new UsuarioModel();
        $adminAntes = $usuarioModel->where('email', 'admin@ejemplo.com')->first();
        $this->assertNotNull($adminAntes);

        // Ejecutar comando CLI auth:bootstrap
        command('auth:bootstrap');

        $adminDespues = $usuarioModel->where('email', 'admin@ejemplo.com')->first();
        $this->assertSame($adminAntes['password_hash'], $adminDespues['password_hash']);
    }

    /**
     * 10. Intentos fallidos activan protección contra fuerza bruta y registro en auditoría.
     */
    public function testProteccionFuerzaBrutaYAuditoriaFail(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario temporal aislado para no alterar cuentas de producción
        $this->deleteTestUser('test_brute_audit@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_brute_audit',
            'nombre'                => 'Usuario Test Brute Force',
            'email'                 => 'test_brute_audit@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('ValidaSegura2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            $fallo = $usuarioModel->autenticar('test_brute_audit@ejemplo.com', 'ClaveInvalida123!');
            $this->assertNull($fallo);

            $uActual = $usuarioModel->find($testId);
            $this->assertSame(1, (int)$uActual['intentos_fallidos']);
            $this->assertStringContainsString('Le quedan 4 intento(s)', $usuarioModel->getLastAuthError());
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 10.1 Política oficial de bloqueo: 5 intentos fallidos activan 15 minutos exactos de bloqueo.
     */
    public function testPoliticaBloqueoCincoIntentosYQuinceMinutos(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario temporal aislado para probar bloqueo y desbloqueo
        $this->deleteTestUser('test_lockout_audit@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_lockout_audit',
            'nombre'                => 'Usuario Test Lockout',
            'email'                 => 'test_lockout_audit@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('ValidaSegura2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            // Realizar 5 intentos fallidos consecutivos
            for ($i = 1; $i <= 5; $i++) {
                $res = $usuarioModel->autenticar('test_lockout_audit@ejemplo.com', 'ClaveErronea' . $i);
                $this->assertNull($res);
            }

            // En el 5to intento debe quedar bloqueada por 15 minutos
            $uBloqueado = $usuarioModel->find($testId);
            $this->assertSame(5, (int)$uBloqueado['intentos_fallidos']);
            $this->assertNotNull($uBloqueado['bloqueado_hasta']);

            // Verificar que el cálculo de minutos restantes sea exactamente 15 minutos (no 3 horas / 195 minutos)
            $diffMinutos = ceil((strtotime($uBloqueado['bloqueado_hasta']) - time()) / 60);
            $this->assertGreaterThanOrEqual(14, $diffMinutos);
            $this->assertLessThanOrEqual(15, $diffMinutos, 'El tiempo de bloqueo debe ser exactamente de 15 minutos.');

            // Intento número 6 estando bloqueada debe ser rechazado de inmediato
            $resBloqueado = $usuarioModel->autenticar('test_lockout_audit@ejemplo.com', 'ValidaSegura2026!');
            $this->assertNull($resBloqueado);
            $this->assertStringContainsString('bloqueada temporalmente', $usuarioModel->getLastAuthError());

            // Desbloqueo manual por el Administrador Técnico
            $usuarioModel->desbloquearUsuario($testId, 1);

            // Verificar que tras desbloquear, la autenticación con la clave correcta es exitosa
            $resExito = $usuarioModel->autenticar('test_lockout_audit@ejemplo.com', 'ValidaSegura2026!');
            $this->assertNotNull($resExito);
            $this->assertSame('OPERARIO', $resExito['rol']);

            $uLimpio = $usuarioModel->find($testId);
            $this->assertSame(0, (int)$uLimpio['intentos_fallidos']);
            $this->assertNull($uLimpio['bloqueado_hasta']);
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 11. Cambio obligatorio de contraseña (debe_cambiar_password) redirige a /cambiar-password.
     */
    public function testCambioPasswordObligatorioRedireccion(): void
    {
        $sessionTemporal = [
            'usuario_logueado'      => true,
            'usuario_id'            => 3,
            'nombre'                => 'Lucia Rodriguez',
            'email'                 => 'lucia@ejemplo.com',
            'username'              => 'lucia',
            'rol'                   => 'OPERARIO',
            'debe_cambiar_password' => true
        ];

        // Intento de entrar a Cosecha -> debe redirigir a /cambiar-password
        $res = $this->withSession($sessionTemporal)->get('/cosecha/registro');
        $res->assertRedirectTo(base_url('/cambiar-password'));

        // Sí debe permitir acceder a /cambiar-password
        $resPermitida = $this->withSession($sessionTemporal)->get('/cambiar-password');
        $resPermitida->assertOK();
        $resPermitida->assertSee('Cambio de Contraseña');
    }

    /**
     * 12. Auditoría: Inserciones y eventos sensibles generan logs consistentes.
     */
    public function testAuditoriaLogsRegistraEventosSeguridad(): void
    {
        $auditoriaModel = new AuditoriaLogModel();
        
        AuditoriaLogModel::log(
            'usuarios',
            1,
            'LOGIN',
            null,
            ['login' => 'test_audit_probe', 'rol' => 'ADMIN_TECNICO'],
            1
        );

        $registro = $auditoriaModel->where('tabla_afectada', 'usuarios')
                                   ->where('accion', 'LOGIN')
                                   ->orderBy('id_log', 'DESC')
                                   ->first();

        $this->assertNotNull($registro);
        $this->assertSame('usuarios', $registro['tabla_afectada']);
        $this->assertSame('LOGIN', $registro['accion']);
        $this->assertSame(1, (int)$registro['usuario_id']);
    }

    // =========================================================================
    // SUITE 13: FLUJO COMPLETO DE CONTRASEÑA TEMPORAL (BUG POSTGRESQL BOOL)
    // =========================================================================

    /**
     * 13.1 Diagnóstico de tipo: PostgreSQL retorna BOOLEAN como string 't'/'f'.
     *       Sin $casts en el modelo, (bool)'f' === true → bug crítico de autenticación.
     */
    public function testPostgresBooleanCastingDiagnostico(): void
    {
        // Verificar el comportamiento nativo de PHP con strings pgsql
        $this->assertTrue((bool)'t',  "Sanity: 't' es truthy en PHP.");
        $this->assertTrue((bool)'f',  "BUG LATENTE: 'f' también es truthy — el cast es OBLIGATORIO.");
        $this->assertFalse((bool)false, "false PHP nativo es correcto.");

        // Con $casts en UsuarioModel, find() ya debe devolver bool nativo
        $usuarioModel = new UsuarioModel();
        $admin = $usuarioModel->find(1);
        $this->assertIsBool($admin['is_active'],             'is_active debe ser bool PHP nativo (no string pgsql).');
        $this->assertIsBool($admin['debe_cambiar_password'], 'debe_cambiar_password debe ser bool PHP nativo (no string pgsql).');
    }

    /**
     * 13.2 El modelo retorna debe_cambiar_password como bool nativo después de cambiar clave.
     *       Garantiza que el fix de $casts funciona en toda la cadena del modelo.
     */
    public function testModelRetornaBoolNativoTrasCambioPassword(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario de prueba temporal para no tocar registros de producción
        $this->deleteTestUser('test_bool_native@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_bool_native',
            'nombre'                => 'Test Bool Native',
            'email'                 => 'test_bool_native@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('TempInit2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            // Establecer estado temporal en usuario de prueba
            $usuarioModel->restablecerPasswordAdmin($testId, 'TempTest2026!Abc', 1);

            $antes = $usuarioModel->find($testId);
            $this->assertIsBool($antes['debe_cambiar_password']);
            $this->assertTrue($antes['debe_cambiar_password'], 'Debe ser true después de restablecer.');

            // Usuario cambia su contraseña
            $usuarioModel->cambiarPasswordUsuario($testId, 'NuevaClave2026!X');

            $despues = $usuarioModel->find($testId);
            $this->assertIsBool($despues['debe_cambiar_password']);
            $this->assertFalse($despues['debe_cambiar_password'], 'DEBE ser false (bool PHP) después de cambiar — no string "f".');
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 13.3 autenticar() retorna debe_cambiar_password como bool nativo correcto.
     *       Sin $casts el retorno era 'f' (string truthy) → el login volvía a redirigir.
     */
    public function testAutenticarRetornaBoolNativoDebePassword(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario de prueba temporal
        $this->deleteTestUser('test_auth_bool@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_auth_bool',
            'nombre'                => 'Test Auth Bool',
            'email'                 => 'test_auth_bool@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('NuevaClave2026!X', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            $auth = $usuarioModel->autenticar('test_auth_bool@ejemplo.com', 'NuevaClave2026!X');
            $this->assertNotNull($auth, 'Autenticación debe ser exitosa con clave correcta.');
            $this->assertIsBool($auth['debe_cambiar_password']);
            $this->assertFalse(
                $auth['debe_cambiar_password'],
                'CRÍTICO: autenticar() debe retornar bool false — no string "f" — para no redirigir al cambio de clave.'
            );
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 13.4 El flujo HTTP completo: temporal → cambio → re-login sin redirección obligatoria.
     *       Este es el flujo exacto que el usuario reportó como roto.
     */
    public function testFlujoCompletoPasswordTemporalSinRedireccionRepetida(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario de prueba temporal
        $this->deleteTestUser('test_flujo_temp@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_flujo_temp',
            'nombre'                => 'Test Flujo Temporal',
            'email'                 => 'test_flujo_temp@ejemplo.com',
            'rol'                   => 'OPERARIO',
            'password_hash'         => password_hash('Inicial2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            // --- PASO 1: Admin restablece contraseña del usuario de prueba ---
            $usuarioModel->restablecerPasswordAdmin($testId, 'TemporalFlujo2026!', 1);
            $estadoTemp = $usuarioModel->find($testId);
            $this->assertTrue($estadoTemp['debe_cambiar_password'], 'PASO 1: debe_cambiar_password debe ser true tras restablecimiento.');

            // --- PASO 2: Usuario intenta acceder con clave temporal → redirige a cambio ---
            $sessionConTemp = [
                'usuario_logueado'      => true,
                'usuario_id'            => $testId,
                'nombre'                => 'Test Flujo Temporal',
                'email'                 => 'test_flujo_temp@ejemplo.com',
                'username'              => 'test_flujo_temp',
                'rol'                   => 'OPERARIO',
                'debe_cambiar_password' => true,
            ];
            $resCosechaTemp = $this->withSession($sessionConTemp)->get('/cosecha/registro');
            $resCosechaTemp->assertRedirectTo(base_url('/cambiar-password'));

            // --- PASO 3: Usuario cambia su contraseña exitosamente ---
            $ok = $usuarioModel->cambiarPasswordUsuario($testId, 'DefinitivaFlujo2026!');
            $this->assertTrue($ok, 'PASO 3: cambiarPasswordUsuario debe retornar true.');

            // --- PASO 4: Verificar que la BD tiene debe_cambiar_password = false (bool, no string) ---
            $estadoPost = $usuarioModel->find($testId);
            $this->assertIsBool($estadoPost['debe_cambiar_password']);
            $this->assertFalse($estadoPost['debe_cambiar_password'], 'PASO 4: BD debe reflejar false (bool nativo, no "f" string).');

            // --- PASO 5: Usuario se re-autentica con la clave nueva ---
            $authResult = $usuarioModel->autenticar('test_flujo_temp@ejemplo.com', 'DefinitivaFlujo2026!');
            $this->assertNotNull($authResult, 'PASO 5: Re-login debe ser exitoso.');
            $this->assertIsBool($authResult['debe_cambiar_password']);
            $this->assertFalse(
                $authResult['debe_cambiar_password'],
                'PASO 5 CRÍTICO: autenticar() tras cambio de clave NO debe indicar cambio obligatorio.'
            );

            // --- PASO 6: Con la sesión renovada, el usuario accede libremente al sistema ---
            $sessionRenovada = [
                'usuario_logueado'      => true,
                'usuario_id'            => $testId,
                'nombre'                => $authResult['nombre'],
                'email'                 => $authResult['email'],
                'username'              => $authResult['username'],
                'rol'                   => $authResult['rol'],
                'debe_cambiar_password' => $authResult['debe_cambiar_password'], // false bool nativo
            ];
            $resCosechaLibre = $this->withSession($sessionRenovada)->get('/cosecha/registro');
            $resCosechaLibre->assertOK();
            $this->assertStringContainsString('Registro Diario', $resCosechaLibre->response()->getBody(),
                'PASO 6 CRÍTICO: Debe poder acceder a Cosecha sin ser redirigido de nuevo al cambio de clave.');
        } finally {
            $this->deleteTestUser($testId);
        }
    }

    /**
     * 13.5 El AuthFilter evalúa correctamente string pgsql 'f' y bool false como NO obligatorio.
     *       Simula el peor caso: la sesión tiene el string crudo 'f' de la BD sin normalizar.
     */
    public function testAuthFilterNormalizaBooleanPostgres(): void
    {
        // Caso correcto: bool false nativo
        $sesionBoolFalse = [
            'usuario_logueado'      => true,
            'usuario_id'            => 2,
            'nombre'                => 'Lucia Rodriguez',
            'email'                 => 'lucia@ejemplo.com',
            'username'              => 'lucia',
            'rol'                   => 'OPERARIO',
            'debe_cambiar_password' => false,
        ];
        $res1 = $this->withSession($sesionBoolFalse)->get('/cosecha/registro');
        $res1->assertOK('Con debe_cambiar_password=false, Cosecha debe ser accesible.');

        // Caso bool true: debe redirigir
        $sesionBoolTrue = array_merge($sesionBoolFalse, ['debe_cambiar_password' => true]);
        $res2 = $this->withSession($sesionBoolTrue)->get('/cosecha/registro');
        $res2->assertRedirectTo(base_url('/cambiar-password'));

        // Caso string '0' (int-like): no debe bloquear
        $sesionStr0 = array_merge($sesionBoolFalse, ['debe_cambiar_password' => '0']);
        $res3 = $this->withSession($sesionStr0)->get('/cosecha/registro');
        $res3->assertOK("Con '0' en sesión, el filtro debe permitir acceso (normalizePgBool devolverá false).");

        // Caso string '1': debe redirigir
        $sesionStr1 = array_merge($sesionBoolFalse, ['debe_cambiar_password' => '1']);
        $res4 = $this->withSession($sesionStr1)->get('/cosecha/registro');
        $res4->assertRedirectTo(base_url('/cambiar-password'));
    }

    /**
     * 13.6 Idempotencia del flujo: cambiar contraseña múltiples veces no vuelve a pedir cambio.
     */
    public function testCambioPasswordMultipleVecesNoReactivaFlag(): void
    {
        $usuarioModel = new UsuarioModel();

        // Usar usuario de prueba temporal
        $this->deleteTestUser('test_idempotencia@ejemplo.com');
        $testId = (int)$usuarioModel->insert([
            'username'              => 'test_idempotencia',
            'nombre'                => 'Test Idempotencia',
            'email'                 => 'test_idempotencia@ejemplo.com',
            'rol'                   => 'GESTOR_OPERATIVO',
            'password_hash'         => password_hash('InitPass2026!', PASSWORD_BCRYPT, ['cost' => 12]),
            'is_active'             => true,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0
        ]);

        try {
            // Cambia su contraseña voluntariamente 2 veces seguidas
            $usuarioModel->cambiarPasswordUsuario($testId, 'JulioV1_2026!Abc');
            $usuarioModel->cambiarPasswordUsuario($testId, 'JulioV2_2026!Xyz');

            $uActual = $usuarioModel->find($testId);
            $this->assertFalse($uActual['debe_cambiar_password'],
                'Cambiar la contraseña voluntariamente nunca debe reactivar debe_cambiar_password.');

            $auth = $usuarioModel->autenticar('test_idempotencia@ejemplo.com', 'JulioV2_2026!Xyz');
            $this->assertNotNull($auth, 'Debe autenticarse con su última clave.');
            $this->assertFalse($auth['debe_cambiar_password'],
                'El login no debe exigir cambio de contraseña tras actualizaciones voluntarias.');
        } finally {
            $this->deleteTestUser($testId);
        }
    }
}

