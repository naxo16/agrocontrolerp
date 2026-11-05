<?php

namespace App\Controllers;

use App\Models\UsuarioModel;
use App\Models\AuditoriaLogModel;

/**
 * Controlador de Administración Técnica y Auditoría de Seguridad
 *
 * Exclusivo para el rol ADMIN_TECNICO.
 * Proporciona:
 * - Gestión y control de cuentas (bloqueo, desbloqueo, reseteo de claves con forzado de cambio).
 * - Monitor de seguridad, trazabilidad de accesos y logs de auditoría contable.
 * - Diagnóstico de infraestructura de base de datos y estado del sistema.
 *
 * @package App\Controllers
 */
class Admin extends BaseController
{
    protected $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        helper(['form', 'url', 'security']);
    }

    /**
     * Consola de administración de cuentas y accesos.
     */
    public function usuarios()
    {
        $data = [
            'titulo'   => 'Gestión de Cuentas y Accesos | Administración Técnica',
            'usuarios' => $this->usuarioModel->getUsuarios()
        ];

        return view('admin/usuarios', $data);
    }

    /**
     * Activa o desactiva una cuenta de usuario.
     */
    public function toggleActivo(int $id)
    {
        $currentUserId = (int)session()->get('usuario_id');
        if ($id === $currentUserId) {
            return redirect()->back()->with('error', 'No puede desactivar su propia cuenta de administrador.');
        }

        $usuario = $this->usuarioModel->find($id);
        if (!$usuario) {
            return redirect()->back()->with('error', 'Usuario no encontrado.');
        }

        $this->usuarioModel->toggleActivoUsuario($id, $currentUserId);
        $estado = $usuario['is_active'] ? 'desactivada' : 'activada';

        return redirect()->back()->with('success', "La cuenta de '{$usuario['username']}' ha sido {$estado}.");
    }

    /**
     * Desbloquea una cuenta bloqueada por intentos fallidos de autenticación.
     */
    public function desbloquear(int $id)
    {
        $currentUserId = (int)session()->get('usuario_id');
        $usuario = $this->usuarioModel->find($id);
        if (!$usuario) {
            return redirect()->back()->with('error', 'Usuario no encontrado.');
        }

        $this->usuarioModel->desbloquearUsuario($id, $currentUserId);

        return redirect()->back()->with('success', "La cuenta de '{$usuario['username']}' ha sido desbloqueada exitosamente.");
    }

    /**
     * Restablece la contraseña de un usuario a una clave temporal segura y exige cambio en primer inicio.
     */
    public function resetPassword(int $id)
    {
        $currentUserId = (int)session()->get('usuario_id');
        $usuario = $this->usuarioModel->find($id);
        if (!$usuario) {
            return redirect()->back()->with('error', 'Usuario no encontrado.');
        }

        // Generar contraseña temporal segura: 12 caracteres con letras, números y símbolos
        $alfabeto = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%';
        $tempPassword = '';
        $maxIndex = strlen($alfabeto) - 1;
        for ($i = 0; $i < 12; $i++) {
            $tempPassword .= $alfabeto[random_int(0, $maxIndex)];
        }
        // Asegurar que cumpla con mayúscula, minúscula y número
        $tempPassword .= 'A1!';

        $this->usuarioModel->restablecerPasswordAdmin($id, $tempPassword, $currentUserId);

        $msg = "Contraseña temporal para <strong>{$usuario['username']}</strong>: <code class='fs-5 user-select-all'>{$tempPassword}</code><br>El usuario deberá cambiarla obligatoriamente al iniciar sesión.";
        return redirect()->back()->with('temp_cred_success', $msg);
    }

    /**
     * Crea una nueva cuenta de usuario en el sistema.
     */
    public function crearUsuario()
    {
        $currentUserId = (int)session()->get('usuario_id');

        $username = trim((string)$this->request->getPost('username'));
        $nombre   = trim((string)$this->request->getPost('nombre'));
        $email    = trim((string)$this->request->getPost('email'));
        $rol      = (string)$this->request->getPost('rol');

        if (!in_array($rol, ['ADMIN_TECNICO', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'], true)) {
            return redirect()->back()->withInput()->with('error', 'Rol no permitido. Debe ser ADMIN_TECNICO, SUPERVISOR o SUPERVISORA.');
        }

        // Generar contraseña temporal
        $alfabeto = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $tempPassword = '';
        for ($i = 0; $i < 10; $i++) {
            $tempPassword .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        $tempPassword .= 'T1#';

        $payload = [
            'username'              => $username,
            'nombre'                => $nombre,
            'email'                 => $email,
            'password_hash'         => password_hash($tempPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            'rol'                   => $rol,
            'is_active'             => true,
            'debe_cambiar_password' => true,
            'intentos_fallidos'     => 0
        ];

        $inserted = $this->usuarioModel->insert($payload);
        if (!$inserted) {
            $errors = implode(', ', $this->usuarioModel->errors());
            return redirect()->back()->withInput()->with('error', "No fue posible crear la cuenta: {$errors}");
        }

        $newId = (int)$this->usuarioModel->getInsertID();
        AuditoriaLogModel::log('usuarios', $newId, 'INSERT', null, [
            'username' => $username,
            'email'    => $email,
            'rol'      => $rol
        ], $currentUserId);

        $msg = "Usuario <strong>{$username}</strong> creado exitosamente.<br>Contraseña temporal asignada: <code class='fs-5 user-select-all'>{$tempPassword}</code><br>Se solicitará cambio en su primer inicio de sesión.";
        return redirect()->back()->with('temp_cred_success', $msg);
    }

    /**
     * Actualiza los datos de un usuario (nombre, email, rol, estado).
     */
    public function editarUsuario(int $id)
    {
        $currentUserId = (int)session()->get('usuario_id');
        $usuario = $this->usuarioModel->find($id);
        if (!$usuario) {
            return redirect()->back()->with('error', 'Usuario no encontrado.');
        }

        $nombre   = trim((string)$this->request->getPost('nombre'));
        $email    = trim((string)$this->request->getPost('email'));
        $rol      = (string)$this->request->getPost('rol');
        $isActive = ($this->request->getPost('is_active') === '1' || $this->request->getPost('is_active') === 'true');

        if (!in_array($rol, ['ADMIN_TECNICO', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'], true)) {
            return redirect()->back()->withInput()->with('error', 'Rol no permitido. Debe ser ADMIN_TECNICO, SUPERVISOR o SUPERVISORA.');
        }

        // Si es el usuario actual, impedir auto-desactivación o auto-degradación de rol
        if ($id === $currentUserId) {
            $rol = $usuario['rol'];
            $isActive = true;
        }

        // Verificar unicidad de email excluyendo el usuario actual
        $existente = $this->usuarioModel->where('email', $email)->where('id_usuario !=', $id)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "El correo {$email} ya está registrado en otra cuenta.");
        }

        $payload = [
            'nombre'    => $nombre,
            'email'     => $email,
            'rol'       => $rol,
            'is_active' => $isActive,
        ];

        $this->usuarioModel->skipValidation(true)->update($id, $payload);

        AuditoriaLogModel::log('usuarios', $id, 'UPDATE', [
            'nombre'    => $usuario['nombre'],
            'email'     => $usuario['email'],
            'rol'       => $usuario['rol'],
            'is_active' => $usuario['is_active'],
        ], $payload, $currentUserId);

        return redirect()->back()->with('success', "Cuenta de usuario '{$usuario['username']}' actualizada exitosamente.");
    }

    /**
     * Elimina físicamente o desactiva de forma permanente a un usuario resguardando la trazabilidad.
     */
    public function eliminarUsuario(int $id)
    {
        $currentUserId = (int)session()->get('usuario_id');
        if ($id === $currentUserId) {
            return redirect()->back()->with('error', 'No puede eliminar su propia cuenta de administrador.');
        }

        $usuario = $this->usuarioModel->find($id);
        if (!$usuario) {
            return redirect()->back()->with('error', 'Usuario no encontrado.');
        }

        $db = \Config\Database::connect();
        // Verificar dependencias en tablas operativas y de auditoría
        $tieneCosechas  = $db->table('cosecha_registros')->where('creado_por_usuario_id', $id)->countAllResults();
        $tieneAdelantos = $db->table('adelantos')->where('creado_por_usuario_id', $id)->countAllResults();
        $tieneLogs      = $db->table('auditoria_logs')->where('usuario_id', $id)->countAllResults();

        if ($tieneCosechas > 0 || $tieneAdelantos > 0 || $tieneLogs > 0) {
            // Desactivación permanente protegida para mantener trazabilidad
            $this->usuarioModel->update($id, ['is_active' => false]);
            AuditoriaLogModel::log('usuarios', $id, 'DEACTIVATE', ['is_active' => $usuario['is_active']], ['is_active' => false, 'motivo' => 'Eliminación con historial asociado'], $currentUserId);

            return redirect()->back()->with('info', "El usuario '{$usuario['username']}' registra historial operativo o auditoría ({$tieneCosechas} cosechas, {$tieneAdelantos} adelantos, {$tieneLogs} logs). Se desactivó permanentemente para resguardar la integridad legal del sistema.");
        }

        // Eliminación física si no tiene dependencias
        $this->usuarioModel->delete($id);
        AuditoriaLogModel::log('usuarios', $id, 'DELETE', $usuario, null, $currentUserId);

        return redirect()->back()->with('success', "Cuenta de usuario '{$usuario['username']}' eliminada exitosamente del sistema.");
    }

    /**
     * Centro de trazabilidad, eventos de seguridad y bitácora de auditoría contable.
     */
    public function auditoria()
    {
        $db = \Config\Database::connect();

        $filtroAccion = trim((string)$this->request->getGet('accion'));
        $filtroTabla  = trim((string)$this->request->getGet('tabla'));

        $builder = $db->table('auditoria_logs al')
                      ->select('al.*, u.username, u.nombre as nombre_usuario')
                      ->join('usuarios u', 'u.id_usuario = al.usuario_id', 'left')
                      ->orderBy('al.id_log', 'DESC')
                      ->limit(150);

        if ($filtroAccion !== '') {
            $builder->where('al.accion', $filtroAccion);
        }
        if ($filtroTabla !== '') {
            $builder->where('al.tabla_afectada', $filtroTabla);
        }

        $logs = $builder->get()->getResultArray();

        // Diagnóstico de estado del sistema y métricas de seguridad
        $totalLogs        = $db->table('auditoria_logs')->countAllResults();
        $totalUsuarios    = $this->usuarioModel->countAllResults();
        $usuariosBloqueados = $this->usuarioModel->where('bloqueado_hasta >', date('Y-m-d H:i:sP'))->countAllResults();
        $eventosSeguridad = $db->table('auditoria_logs')
                               ->whereIn('accion', ['LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET', 'AUTH_FAIL', 'AUTH_LOCK'])
                               ->countAllResults();

        // Verificación de conexión y versión de base de datos
        $dbVersionQuery = $db->query("SELECT version();")->getRowArray();
        $dbVersion = $dbVersionQuery['version'] ?? 'PostgreSQL (Activo)';

        $data = [
            'titulo'             => 'Auditoría Integral y Diagnóstico del Sistema | Administración Técnica',
            'logs'               => $logs,
            'filtroAccion'       => $filtroAccion,
            'filtroTabla'        => $filtroTabla,
            'totalLogs'          => $totalLogs,
            'totalUsuarios'      => $totalUsuarios,
            'usuariosBloqueados' => $usuariosBloqueados,
            'eventosSeguridad'   => $eventosSeguridad,
            'dbVersion'          => $dbVersion
        ];

        return view('admin/auditoria', $data);
    }
}
