<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador Base para APIs RESTful del Monolito Desacoplado
 *
 * Estandariza las respuestas JSON con formato canónico:
 * {
 *   "success": bool,
 *   "message": string,
 *   "data": mixed,
 *   "errors": ?array,
 *   "timestamp": string
 * }
 *
 * @package App\Controllers\Api
 */
abstract class BaseApiController extends BaseController
{
    /**
     * Retorna una respuesta JSON exitosa.
     *
     * @param mixed $data Carga útil de la respuesta.
     * @param string $message Mensaje explicativo opcional.
     * @param int $statusCode Código de estado HTTP (200, 201).
     * @return ResponseInterface
     */
    protected function respondSuccess(mixed $data = null, string $message = 'Operación completada con éxito', int $statusCode = 200): ResponseInterface
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'success'   => true,
            'message'   => $message,
            'data'      => $data,
            'errors'    => null,
            'timestamp' => date('c')
        ]);
    }

    /**
     * Retorna una respuesta JSON de error con código HTTP coherente.
     *
     * @param string $message Mensaje del error.
     * @param int $statusCode Código de estado HTTP (400, 401, 403, 404, 500).
     * @param array<string, mixed>|null $errors Detalle de validaciones fallidas.
     * @return ResponseInterface
     */
    protected function respondError(string $message, int $statusCode = 400, ?array $errors = null): ResponseInterface
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'success'   => false,
            'message'   => $message,
            'data'      => null,
            'errors'    => $errors,
            'timestamp' => date('c')
        ]);
    }
}
