<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\TrabajadorService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador API RESTful: Choferes, Cuadrillas y Dotación en Terreno
 *
 * Expone endpoints JSON para resolver cuadrillas asignadas a un chofer:
 * - GET /api/v1/choferes/{id}/integrantes
 *
 * @package App\Controllers\Api
 */
class ChoferApiController extends BaseApiController
{
    protected TrabajadorService $trabajadorService;

    public function __construct(?TrabajadorService $trabajadorService = null)
    {
        $this->trabajadorService = $trabajadorService ?? new TrabajadorService();
    }

    /**
     * Retorna los cosechadores activos asignados al chofer/capataz.
     *
     * @param int $id ID del chofer
     * @return ResponseInterface
     */
    public function integrantes(int $id): ResponseInterface
    {
        if ($id <= 0) {
            return $this->respondError('Identificador de chofer inválido.', 400);
        }

        $integrantes = $this->trabajadorService->getIntegrantesPorChofer($id);

        $resultado = array_map(function(array $t): array {
            return [
                'id'                 => (int)$t['id_trabajador'],
                'id_trabajador'      => (int)$t['id_trabajador'],
                'nombre'             => $t['nombre_completo'],
                'nombre_completo'    => $t['nombre_completo'],
                'rut'                => $t['rut'],
                'modalidad_habitual' => $t['modalidad_habitual'] ?? 'Por kilo',
                'chofer_id'          => (int)($t['chofer_habitual_id'] ?? 0)
            ];
        }, $integrantes);

        return $this->respondSuccess([
            'chofer_id'   => $id,
            'total'       => count($resultado),
            'integrantes' => $resultado
        ], 'Integrantes de cuadrilla recuperados con éxito.');
    }
}
