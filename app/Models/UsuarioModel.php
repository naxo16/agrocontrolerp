<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Usuarios del Sistema ERP
 * 
 * Gestiona la autenticación, roles (ADMIN_TECNICO, GESTOR_OPERATIVO),
 * trazabilidad de accesos, bloqueo por fuerza bruta y políticas de seguridad
 * de acuerdo con el ERS (RF-01, RF-02) y modelo 3FN del sistema ERP.
 *
 * @package App\Models
 */
class UsuarioModel extends Model
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'nombre',
        'email',
        'username',
        'password_hash',
        'rol',
        'is_active',
        'debe_cambiar_password',
        'intentos_fallidos',
        'bloqueado_hasta',
        'ultimo_login'
    ];

    // Fechas automáticas
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Reglas de validación en servidor
    protected $validationRules = [
        'nombre'                => 'required|min_length[3]|max_length[120]',
        'email'                 => 'required|max_length[120]|valid_email|is_unique[usuarios.email,id_usuario,{id_usuario}]',
        'username'              => 'permit_empty|min_length[3]|max_length[50]|is_unique[usuarios.username,id_usuario,{id_usuario}]',
        'password_hash'         => 'required|min_length[60]|max_length[255]',
        'rol'                   => 'required|in_list[admin,supervisor,digitador,ADMIN_TECNICO,SUPERVISOR,SUPERVISORA,GESTOR_OPERATIVO,OPERARIO,PERSONAL]',
        'is_active'             => 'permit_empty',
        'debe_cambiar_password' => 'permit_empty',
        'intentos_fallidos'     => 'permit_empty|integer'
    ];

    protected $validationMessages = [
        'nombre' => [
            'required'   => 'El nombre completo es obligatorio',
            'max_length' => 'El nombre no puede exceder 120 caracteres'
        ],
        'email' => [
            'required'    => 'El correo electrónico es obligatorio',
            'valid_email' => 'El formato del correo electrónico no es válido',
            'is_unique'   => 'Este correo electrónico ya se encuentra registrado'
        ],
        'username' => [
            'is_unique'   => 'Este nombre de usuario ya se encuentra registrado'
        ],
        'rol' => [
            'required' => 'El rol de usuario es obligatorio',
            'in_list'  => 'El rol no es válido'
        ]
    ];

    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    /**
     * Mapeo de tipos para columnas BOOLEAN de PostgreSQL.
     *
     * PostgreSQL devuelve los campos BOOLEAN como strings 't'/'f' en PHP/PDO.
     * Sin estos casts, (bool)'f' === true, lo que provoca que debe_cambiar_password
     * se evalúe como verdadero incluso después de haberse desactivado en la base de datos.
     */
    protected array $casts = [
        'is_active'             => 'boolean',
        'debe_cambiar_password' => 'boolean',
    ];

    /**
     * Parámetros oficiales de seguridad y protección contra fuerza bruta:
     * - 5 intentos fallidos consecutivos activan bloqueo temporal.
     * - 15 minutos de duración del bloqueo.
     */
    public const MAX_INTENTOS_FALLIDOS = 5;
    public const MINUTOS_BLOQUEO = 15;

    protected ?string $lastAuthError = null;

    public function getLastAuthError(): ?string
    {
        return $this->lastAuthError;
    }

    /**
     * Autentica un operador por correo electrónico o username y contraseña en texto plano.
     * Gestiona bloqueo por intentos fallidos (5 intentos = 15 min de bloqueo)
     * y registra auditoría de seguridad completa.
     *
     * @param string $login Correo institucional o username del operador.
     * @param string $password Contraseña en texto plano ingresada.
     * @return array|null Datos del usuario autenticado (sin hash) o null si falla.
     */
    public function autenticar(string $login, string $password): ?array
    {
        $this->lastAuthError = null;
        $login = trim(mb_strtolower($login, 'UTF-8'));

        if ($login === '' || $password === '') {
            $this->lastAuthError = 'Usuario y contraseña son requeridos.';
            return null;
        }

        // Buscar por email o username (insensible a mayúsculas)
        $usuario = $this->groupStart()
                        ->where('LOWER(email)', $login)
                        ->orWhere('LOWER(username)', $login)
                        ->groupEnd()
                        ->first();

        if (!$usuario) {
            $this->lastAuthError = 'Credenciales incorrectas. Verifique su usuario y contraseña.';
            AuditoriaLogModel::log('usuarios', 0, 'AUTH_FAIL', null, [
                'login_intentado' => $login,
                'motivo'          => 'Usuario o correo inexistente'
            ]);
            return null;
        }

        $userId = (int)$usuario['id_usuario'];

        // Verificar si la cuenta está activa
        if (!$usuario['is_active']) {
            $this->lastAuthError = 'La cuenta de usuario está desactivada. Contacte al Administrador Técnico.';
            AuditoriaLogModel::log('usuarios', $userId, 'AUTH_FAIL', null, [
                'login'  => $login,
                'motivo' => 'Cuenta inactiva'
            ], $userId);
            return null;
        }

        // Verificar bloqueo temporal por fuerza bruta
        if (!empty($usuario['bloqueado_hasta'])) {
            $bloqueadoHasta = strtotime($usuario['bloqueado_hasta']);
            if ($bloqueadoHasta > time()) {
                $minutos = max(1, ceil(($bloqueadoHasta - time()) / 60));
                $this->lastAuthError = "Cuenta bloqueada temporalmente por exceso de intentos fallidos (" . self::MAX_INTENTOS_FALLIDOS . "). Reintente en {$minutos} minuto(s) o solicite desbloqueo al Administrador.";
                AuditoriaLogModel::log('usuarios', $userId, 'AUTH_FAIL', null, [
                    'login'           => $login,
                    'motivo'          => 'Cuenta bloqueada temporalmente',
                    'bloqueado_hasta' => $usuario['bloqueado_hasta']
                ], $userId);
                return null;
            }
        }

        // Verificar contraseña con password_verify
        if (!isset($usuario['password_hash']) || !password_verify($password, $usuario['password_hash'])) {
            $fallos = ((int)($usuario['intentos_fallidos'] ?? 0)) + 1;
            $updateData = ['intentos_fallidos' => $fallos];

            if ($fallos >= self::MAX_INTENTOS_FALLIDOS) {
                // Formatear con offset de zona horaria explícito (RFC 3339 / ISO 8601) para persistencia exacta
                $bloqueo = date('Y-m-d H:i:sP', strtotime('+' . self::MINUTOS_BLOQUEO . ' minutes'));
                $updateData['bloqueado_hasta'] = $bloqueo;
                $this->update($userId, $updateData);

                AuditoriaLogModel::log('usuarios', $userId, 'AUTH_LOCK', null, [
                    'login'           => $login,
                    'intentos'        => $fallos,
                    'bloqueado_hasta' => $bloqueo
                ], $userId);

                $this->lastAuthError = 'Demasiados intentos fallidos (' . self::MAX_INTENTOS_FALLIDOS . '). Su cuenta ha sido bloqueada temporalmente por ' . self::MINUTOS_BLOQUEO . ' minutos.';
                return null;
            }

            $restantes = self::MAX_INTENTOS_FALLIDOS - $fallos;
            $this->update($userId, $updateData);
            AuditoriaLogModel::log('usuarios', $userId, 'AUTH_FAIL', null, [
                'login'             => $login,
                'intentos_fallidos' => $fallos
            ], $userId);

            $this->lastAuthError = "Credenciales incorrectas. Le quedan {$restantes} intento(s) antes del bloqueo temporal de " . self::MINUTOS_BLOQUEO . " minutos.";
            return null;
        }

        // Autenticación exitosa: restablecer contadores de fallo y registrar último login
        $this->update($userId, [
            'intentos_fallidos' => 0,
            'bloqueado_hasta'   => null,
            'ultimo_login'      => date('Y-m-d H:i:s')
        ]);

        AuditoriaLogModel::log('usuarios', $userId, 'LOGIN', null, [
            'login' => $login,
            'rol'   => $usuario['rol']
        ], $userId);

        unset($usuario['password_hash']);
        return $usuario;
    }

    /**
     * Actualiza la contraseña del usuario logueado y desactiva bandera de cambio obligatorio.
     *
     * @param int $idUsuario
     * @param string $nuevaPassword
     * @return bool
     */
    public function cambiarPasswordUsuario(int $idUsuario, string $nuevaPassword): bool
    {
        $hash = password_hash($nuevaPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $ok = (bool)$this->skipValidation(true)->update($idUsuario, [
            'password_hash'         => $hash,
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0,
            'bloqueado_hasta'       => null
        ]);

        if ($ok) {
            AuditoriaLogModel::log('usuarios', $idUsuario, 'PASSWORD_CHANGE', null, [
                'debe_cambiar_password' => false
            ], $idUsuario);
        }

        return $ok;
    }

    /**
     * Restablece la contraseña de un usuario a una contraseña temporal por el Administrador Técnico.
     *
     * @param int $idUsuario
     * @param string $passwordTemporal
     * @param int $adminId
     * @return bool
     */
    public function restablecerPasswordAdmin(int $idUsuario, string $passwordTemporal, int $adminId): bool
    {
        $hash = password_hash($passwordTemporal, PASSWORD_BCRYPT, ['cost' => 12]);
        $ok = (bool)$this->skipValidation(true)->update($idUsuario, [
            'password_hash'         => $hash,
            'debe_cambiar_password' => true,
            'intentos_fallidos'     => 0,
            'bloqueado_hasta'       => null
        ]);

        if ($ok) {
            AuditoriaLogModel::log('usuarios', $idUsuario, 'PASSWORD_RESET', null, [
                'restablecido_por'      => $adminId,
                'debe_cambiar_password' => true
            ], $adminId);
        }

        return $ok;
    }

    /**
     * Desbloquea manualmente una cuenta que sufrió bloqueo por intentos fallidos.
     *
     * @param int $idUsuario
     * @param int $adminId
     * @return bool
     */
    public function desbloquearUsuario(int $idUsuario, int $adminId): bool
    {
        $ok = (bool)$this->update($idUsuario, [
            'intentos_fallidos' => 0,
            'bloqueado_hasta'   => null
        ]);

        if ($ok) {
            AuditoriaLogModel::log('usuarios', $idUsuario, 'UPDATE', null, [
                'accion_seguridad' => 'desbloqueo_manual',
                'admin_id'         => $adminId
            ], $adminId);
        }

        return $ok;
    }

    /**
     * Activa o desactiva el acceso de un usuario.
     *
     * @param int $idUsuario
     * @param int $adminId
     * @return bool
     */
    public function toggleActivoUsuario(int $idUsuario, int $adminId): bool
    {
        $usuario = $this->find($idUsuario);
        if (!$usuario) {
            return false;
        }

        $nuevoEstado = !$usuario['is_active'];
        $ok = (bool)$this->update($idUsuario, ['is_active' => $nuevoEstado]);

        if ($ok) {
            AuditoriaLogModel::log('usuarios', $idUsuario, 'UPDATE', [
                'is_active' => $usuario['is_active']
            ], [
                'is_active' => $nuevoEstado
            ], $adminId);
        }

        return $ok;
    }

    /**
     * Obtiene el listado completo de usuarios para la consola de administración técnica.
     *
     * @return array
     */
    public function getUsuarios(): array
    {
        return $this->select('id_usuario, nombre, email, username, rol, is_active, debe_cambiar_password, intentos_fallidos, bloqueado_hasta, ultimo_login, created_at')
                    ->orderBy('rol', 'ASC')
                    ->orderBy('nombre', 'ASC')
                    ->findAll();
    }
}
