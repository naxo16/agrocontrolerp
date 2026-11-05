<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filtro de Autenticación y Verificación de Estado de Sesión
 *
 * Exige sesión activa para rutas protegidas y obliga al cambio
 * de contraseña si debe_cambiar_password está activo.
 *
 * Nota de seguridad: el valor de debe_cambiar_password se normaliza
 * explícitamente mediante normalizePgBool() para evitar que el driver
 * PostgreSQL/PDO entregue la string 'f' (que en PHP es truthy) en lugar
 * del bool false nativo. Esta es una segunda línea de defensa adicional
 * a los $casts definidos en UsuarioModel.
 */
class AuthFilter implements FilterInterface
{
    private const ROUTE_LOGIN = '/login';
    private const ROUTE_CAMBIAR_PASSWORD = '/cambiar-password';

    /**
     * Convierte valores booleanos provenientes de PostgreSQL/PDO a bool PHP real.
     * PostgreSQL retorna BOOLEAN como 't'/'f'; sin esta normalización, 'f' == true.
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

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // 1. Verificar si el usuario está autenticado
        if (!$session->get('usuario_logueado')) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'success'  => false,
                        'message'  => 'Sesión no iniciada o expirada.',
                        'redirect' => base_url(self::ROUTE_LOGIN)
                    ]);
            }
            $res = redirect()->to(base_url(self::ROUTE_LOGIN));
            if (PHP_SAPI !== 'cli') { $res->setHeader('Location', self::ROUTE_LOGIN); }
            return $res->with('error', 'Debe iniciar sesión para acceder al sistema.');
        }

        // 2. Si debe cambiar su contraseña obligatoriamente:
        // Solo permitir /cambiar-password, /cambiar-password/guardar y /logout.
        // Se usa normalizePgBool() porque la sesión puede haber sido escrita con
        // el valor raw del driver pgsql ('t'/'f') en lugar de bool PHP nativo.
        if (self::normalizePgBool($session->get('debe_cambiar_password'))) {
            $uriPath   = trim($request->getUri()->getPath(), '/');
            $cleanPath = ltrim(preg_replace('#^index\.php/?#i', '', $uriPath), '/');
            $allowed   = ['cambiar-password', 'cambiar-password/guardar', 'logout'];

            if (!in_array($cleanPath, $allowed, true)) {
                if ($request->isAJAX()) {
                    return service('response')
                        ->setStatusCode(403)
                        ->setJSON([
                            'success'  => false,
                            'message'  => 'Debe actualizar su contraseña temporal antes de continuar.',
                            'redirect' => self::ROUTE_CAMBIAR_PASSWORD
                        ]);
                }
                $res = redirect()->to(base_url(self::ROUTE_CAMBIAR_PASSWORD));
                if (PHP_SAPI !== 'cli') { $res->setHeader('Location', self::ROUTE_CAMBIAR_PASSWORD); }
                return $res->with('warning', 'Por motivos de seguridad, debe cambiar su contraseña temporal antes de continuar operando.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No se requiere posprocesamiento
    }
}
