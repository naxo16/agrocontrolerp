<?php

namespace App\Controllers;

use App\Models\TrabajadorModel;
use App\Models\ChoferJefeModel;
use App\Models\FundoModel;
use App\Models\CosechaRegistroModel;
use App\Models\AdelantoModel;
use App\Models\UsuarioModel;
use App\Models\AuditoriaLogModel;

/**
 * Controlador de Inicio y Tablero de Control (Dashboard)
 *
 * Consolida los principales indicadores clave de rendimiento (KPIs) de la faena agrícola:
 * - Cosechadores y choferes activos.
 * - Kilos totales acumulados en la temporada.
 * - Monto bruto devengado y total de adelantos entregados.
 * - Tabla cronológica de las últimas faenas registradas en terreno.
 *
 * @package App\Controllers
 */
class Home extends BaseController
{
    private const ROUTE_LOGIN = '/login';

    protected $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        helper(['form', 'url']);
    }

    /**
     * Normaliza un valor BOOLEAN proveniente del driver PostgreSQL/PDO.
     *
     * El driver pgsql retorna BOOLEAN como strings 't'/'f' en lugar de bool PHP.
     * Esta función garantiza que cualquier representación sea convertida a bool real,
     * actuando como barrera de defensa en profundidad frente al resultado del modelo.
     *
     * @param mixed $value Valor recibido de la base de datos o de la sesión.
     * @return bool
     */
    private static function normalizePgBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value !== 0;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 't', 'true', 'on', 'yes', 'y'], true);
        }
        return false;
    }

    /**
     * Muestra la vista principal del Dashboard gerencial.
     *
     * @return string Vista renderizada del Dashboard.
     */
    public function index(): string
    {
        $trabajadorModel = new TrabajadorModel();
        $choferModel     = new ChoferJefeModel();
        $fundoModel      = new FundoModel();
        $cosechaModel    = new CosechaRegistroModel();
        $adelantoModel   = new AdelantoModel();

        $ultimosRegistros = $cosechaModel->getDetallePorRango(date('Y-m-01'), date('Y-m-d'));
        if (empty($ultimosRegistros)) {
            $ultimosRegistros = $cosechaModel->getDetallePorRango('2025-01-01', '2030-12-31');
            $ultimosRegistros = array_slice($ultimosRegistros, 0, 15);
        }

        $data = [
            'titulo'             => 'Panel de Control | ' . (function_exists('brand_company') ? brand_company() : 'ERP Agrícola'),
            'totalTrabajadores'  => $trabajadorModel->where('is_active', true)->countAllResults(),
            'totalChoferes'      => $choferModel->where('is_active', true)->countAllResults(),
            'totalFundos'        => $fundoModel->where('is_active', true)->countAllResults(),
            'totalKilos'         => $cosechaModel->selectSum('kilos')->first()['kilos'] ?? 0,
            'totalBruto'         => $cosechaModel->selectSum('pago_bruto')->first()['pago_bruto'] ?? 0,
            'totalAdelantos'     => $adelantoModel->selectSum('monto')->first()['monto'] ?? 0,
            'ultimosRegistros'   => $ultimosRegistros
        ];

        return view('dashboard', $data);
    }

    public function menu()
    {
        // Redirigir al panel principal del ERP
        $res = redirect()->to('/');
        if (PHP_SAPI !== 'cli') { $res->setHeader('Location', '/'); }
        return $res;
    }

    public function login()
    {
        if (session()->get('usuario_logueado')) {
            $dest = session()->get('debe_cambiar_password') ? '/cambiar-password' : '/';
            $res = redirect()->to($dest);
            if (PHP_SAPI !== 'cli') { $res->setHeader('Location', $dest); }
            return $res;
        }
        return view('login');
    }

    public function authenticate()
    {
        try {
            // Verificar que sea una petición POST
            if (strtolower($this->request->getMethod()) !== 'post') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Método no permitido'
                ])->setStatusCode(405);
            }

            // Obtener y sanitizar datos de entrada (acepta 'login', 'email' o 'usuario')
            $login = trim(strip_tags((string)(
                $this->request->getPost('login') ?? 
                $this->request->getPost('email') ?? 
                $this->request->getPost('usuario')
            )));
            $password = (string)($this->request->getPost('clave') ?? $this->request->getPost('password'));

            // Validar que los campos no estén vacíos
            if ($login === '' || $password === '') {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Usuario/correo institucional y contraseña son obligatorios'
                    ]);
                }
                return redirect()->back()->withInput()->with('error', 'Usuario/correo institucional y contraseña son obligatorios');
            }

            // Intentar autenticar con la base de datos canónica del sistema
            $usuario = $this->usuarioModel->autenticar($login, $password);

            if ($usuario) {
                // Crear sesión segura con roles canónicos (ADMIN_TECNICO, GESTOR_OPERATIVO)
                // Nota: normalizePgBool() es necesario como defensa en profundidad frente al
                // driver pgsql que retorna BOOLEAN como strings 't'/'f' en lugar de bool PHP.
                $sessionData = [
                    'usuario_logueado'      => true,
                    'usuario_id'            => (int)$usuario['id_usuario'],
                    'nombre'                => $usuario['nombre'],
                    'email'                 => $usuario['email'],
                    'username'              => $usuario['username'] ?? $usuario['email'],
                    'rol'                   => $usuario['rol'],
                    'debe_cambiar_password' => self::normalizePgBool($usuario['debe_cambiar_password'] ?? false)
                ];

                session()->set($sessionData);
                session()->regenerate();

                // Determinar destino: cambio obligatorio o dashboard
                // Usar normalizePgBool para garantizar evaluación correcta incluso si
                // los $casts del modelo no se aplicaron (ej. por llamadas directas).
                $debeCambiar = self::normalizePgBool($usuario['debe_cambiar_password'] ?? false);
                $redirectPath = $debeCambiar ? '/cambiar-password' : '/';

                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success'  => true,
                        'message'  => '¡Acceso autorizado!',
                        'redirect' => $redirectPath
                    ]);
                }

                $res = redirect()->to($redirectPath);
                if (PHP_SAPI !== 'cli') {
                    $res->setHeader('Location', $redirectPath);
                }

                if ($debeCambiar) {
                    return $res->with('warning', 'Por seguridad debe cambiar su contraseña temporal antes de operar el sistema.');
                }

                return $res;
            } else {
                // Pequeño delay de protección contra ataques de fuerza bruta
                usleep(250000); // 250ms

                $errorMsg = $this->usuarioModel->getLastAuthError() ?? 'Credenciales incorrectas. Verifique su usuario y contraseña.';

                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => $errorMsg
                    ]);
                }

                return redirect()->back()->withInput()->with('error', $errorMsg);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error en autenticación: ' . $e->getMessage());
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Error al procesar la solicitud de acceso.'
                ])->setStatusCode(500);
            }
            return redirect()->back()->with('error', 'Error al procesar el acceso.');
        }
    }

    /**
     * Muestra la interfaz para cambio obligatorio o voluntario de contraseña.
     */
    public function cambiarPassword()
    {
        if (!session()->get('usuario_logueado')) {
            return redirect()->to(base_url(self::ROUTE_LOGIN));
        }

        $data = [
            'titulo'               => 'Actualizar Contraseña | ' . (function_exists('brand_company') ? brand_company() : 'ERP Agrícola'),
            'esCambioObligatorio'  => (bool)session()->get('debe_cambiar_password'),
            'username'             => session()->get('username'),
            'nombre'               => session()->get('nombre')
        ];

        return view('auth/cambiar_password', $data);
    }

    /**
     * Procesa y valida el cambio de contraseña con directrices OWASP.
     */
    public function guardarPassword()
    {
        if (!session()->get('usuario_logueado')) {
            return redirect()->to(base_url(self::ROUTE_LOGIN));
        }

        $userId = (int)session()->get('usuario_id');
        $usuario = $this->usuarioModel->find($userId);

        if (!$usuario) {
            session()->destroy();
            return redirect()->to(base_url(self::ROUTE_LOGIN))->with('error', 'Sesión inválida.');
        }

        $passwordActual = (string)$this->request->getPost('password_actual');
        $nuevaPassword  = (string)$this->request->getPost('nueva_password');
        $confirmar      = (string)$this->request->getPost('confirmar_password');

        // 1. Validar que la contraseña actual sea correcta
        if (!password_verify($passwordActual, $usuario['password_hash'])) {
            return redirect()->back()->with('error', 'La contraseña actual ingresada es incorrecta.');
        }

        // 2. Validar coincidencia de la nueva contraseña
        if ($nuevaPassword !== $confirmar) {
            return redirect()->back()->with('error', 'La nueva contraseña y su confirmación no coinciden.');
        }

        // 3. Validar que la nueva no sea igual a la actual
        if ($nuevaPassword === $passwordActual) {
            return redirect()->back()->with('error', 'La nueva contraseña no puede ser igual a la anterior.');
        }

        // 4. Validar robustez OWASP: mínimo 8 caracteres, al menos 1 mayúscula, 1 minúscula y 1 número
        if (strlen($nuevaPassword) < 8) {
            return redirect()->back()->with('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
        }
        if (!preg_match('/[A-Z]/', $nuevaPassword)) {
            return redirect()->back()->with('error', 'La nueva contraseña debe contener al menos una letra mayúscula.');
        }
        if (!preg_match('/[a-z]/', $nuevaPassword)) {
            return redirect()->back()->with('error', 'La nueva contraseña debe contener al menos una letra minúscula.');
        }
        if (!preg_match('/[0-9]/', $nuevaPassword)) {
            return redirect()->back()->with('error', 'La nueva contraseña debe contener al menos un número.');
        }

        // 5. Aplicar cambio seguro
        $ok = $this->usuarioModel->cambiarPasswordUsuario($userId, $nuevaPassword);

        if ($ok) {
            session()->set('debe_cambiar_password', false);
            $res = redirect()->to('/');
            if (PHP_SAPI !== 'cli') { $res->setHeader('Location', '/'); }
            return $res->with('success', 'Contraseña actualizada exitosamente. Ahora puede operar el sistema.');
        }

        return redirect()->back()->with('error', 'No fue posible actualizar la contraseña. Intente nuevamente.');
    }

    public function logout()
    {
        $userId = session()->get('usuario_id');
        if ($userId) {
            AuditoriaLogModel::log('usuarios', (int)$userId, 'LOGOUT', null, [
                'username' => session()->get('username'),
                'rol'      => session()->get('rol')
            ], (int)$userId);
        }

        session()->destroy();
        $res = redirect()->to(self::ROUTE_LOGIN);
        if (PHP_SAPI !== 'cli') { $res->setHeader('Location', self::ROUTE_LOGIN); }
        return $res->with('success', 'Sesión cerrada correctamente.');
    }
}
