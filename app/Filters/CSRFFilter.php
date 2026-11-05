<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CSRFFilter implements FilterInterface
{
    /**
     * Verificar token CSRF antes de procesar la solicitud
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // Solo aplicar a métodos POST, PUT, DELETE
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['POST', 'PUT', 'DELETE'])) {
            return;
        }

        // Verificar si es una solicitud AJAX
        if ($request->isAJAX()) {
            $token = $request->getHeaderLine('X-CSRF-TOKEN') ?: $request->getPost('csrf_token');
        } else {
            $token = $request->getPost('csrf_token');
        }

        // Verificar el token CSRF
        if (!hash_equals(csrf_hash(), $token)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setJSON(['success' => false, 'message' => 'Token CSRF inválido'])
                    ->setStatusCode(403);
            } else {
                return redirect()->back()->with('error', 'Token de seguridad inválido');
            }
        }
    }

    /**
     * Después de procesar la solicitud
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No se necesita procesamiento posterior
    }
}