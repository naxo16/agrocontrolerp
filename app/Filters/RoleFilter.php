<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\AuditoriaLogModel;

/**
 * Filtro de Autorización Basado en Roles (RBAC)
 *
 * Aplica el principio de mínimo privilegio. Verifica que el usuario
 * posea uno de los roles requeridos para el recurso. Si se rechaza,
 * emite HTTP 403 y registra un evento AUTH_FAIL en auditoria_logs.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // 1. Verificar autenticación previa
        if (!$session->get('usuario_logueado')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'success'  => false,
                        'message'  => 'Sesión no iniciada.',
                        'redirect' => base_url('/login')
                    ]);
            }
            return redirect()->to(base_url('/login'))->with('error', 'Debe iniciar sesión para continuar.');
        }

        $rolActual = (string)$session->get('rol');
        $rolesPermitidos = !empty($arguments) ? $arguments : ['ADMIN_TECNICO', 'admin'];

        // Normalización y equivalencia de roles: Supervisores (Julio y Lucía) comparten los mismos permisos
        $esAdmin = in_array($rolActual, ['ADMIN_TECNICO', 'admin'], true);
        $esSupervisor = in_array($rolActual, ['SUPERVISOR', 'SUPERVISORA', 'supervisor', 'GESTOR_OPERATIVO', 'OPERARIO'], true);

        $permiteAdmin = in_array('ADMIN_TECNICO', $rolesPermitidos, true) || in_array('admin', $rolesPermitidos, true);
        $permiteSupervisor = in_array('SUPERVISOR', $rolesPermitidos, true) || in_array('SUPERVISORA', $rolesPermitidos, true) || in_array('supervisor', $rolesPermitidos, true) || in_array('GESTOR_OPERATIVO', $rolesPermitidos, true) || in_array('OPERARIO', $rolesPermitidos, true);

        $autorizado = in_array($rolActual, $rolesPermitidos, true) ||
                      ($esAdmin && $permiteAdmin) ||
                      ($esSupervisor && $permiteSupervisor);

        // 2. Comprobar pertenencia al rol autorizado
        if (!$autorizado) {
            $userId = (int)$session->get('usuario_id');
            $rutaIntentada = (string)$request->getUri()->getPath();

            // Trazabilidad de seguridad estricta en auditoria_logs
            AuditoriaLogModel::log('usuarios', $userId, 'AUTH_FAIL', null, [
                'motivo'           => 'Acceso denegado: rol insuficiente',
                'rol_usuario'      => $rolActual,
                'roles_requeridos' => $rolesPermitidos,
                'ruta'             => $rutaIntentada
            ], $userId);

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Acceso denegado. Se requieren privilegios de administración técnica.'
                    ]);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/html/error_403', [
                    'message' => 'Acceso denegado: este módulo está restringido exclusivamente a la Administración Técnica.'
                ]));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No se requiere posprocesamiento
    }
}
