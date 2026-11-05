<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\CosechaService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador API RESTful: Operaciones de Cosecha y Báscula
 *
 * Expone endpoints JSON para consumo asíncrono y desacoplado del frontend:
 * - GET    /api/v1/cosecha
 * - POST   /api/v1/cosecha
 * - DELETE /api/v1/cosecha/{id}
 * - POST   /api/v1/cosecha/eliminar-masivo
 *
 * @package App\Controllers\Api
 */
class CosechaApiController extends BaseApiController
{
    protected CosechaService $cosechaService;

    public function __construct(?CosechaService $cosechaService = null)
    {
        $this->cosechaService = $cosechaService ?? new CosechaService();
    }

    /**
     * Listado filtrado de pesajes en formato JSON.
     *
     * @return ResponseInterface
     */
    public function index(): ResponseInterface
    {
        $fecha = (string)($this->request->getGet('fecha') ?? date('Y-m-d'));
        $filtroRango = (string)($this->request->getGet('filtro_rango') ?? 'hoy');

        $desde = $fecha;
        $hasta = $fecha;

        if ($filtroRango === 'semana') {
            $desde = date('Y-m-d', strtotime('-6 days', strtotime($fecha)));
        } elseif ($filtroRango === 'mes') {
            $desde = date('Y-m-01', strtotime($fecha));
            $hasta = date('Y-m-t', strtotime($fecha));
        } elseif ($filtroRango === 'todos') {
            $desde = '1990-01-01';
            $hasta = '2099-12-31';
        }

        $desdeParam = (string)($this->request->getGet('desde') ?? '');
        $hastaParam = (string)($this->request->getGet('hasta') ?? '');
        if (!empty($desdeParam) && !empty($hastaParam)) {
            $desde = $desdeParam;
            $hasta = $hastaParam;
        }

        $fundoId = $this->request->getGet('fundo_id') ? (int)$this->request->getGet('fundo_id') : null;
        $cuadrillaId = $this->request->getGet('cuadrilla_id') ? (int)$this->request->getGet('cuadrilla_id') : null;

        $registros = $this->cosechaService->getRegistros($desde, $hasta, $fundoId, $cuadrillaId);

        return $this->respondSuccess([
            'desde'     => $desde,
            'hasta'     => $hasta,
            'total'     => count($registros),
            'registros' => $registros
        ], 'Registros de cosecha recuperados exitosamente.');
    }

    /**
     * Almacenamiento transaccional de un nuevo pesaje individual.
     *
     * @return ResponseInterface
     */
    public function store(): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;

        // Soporta payload JSON o Form-Data
        $input = $this->request->getJSON(true) ?: $this->request->getPost();

        try {
            $resultado = $this->cosechaService->guardarIndividual($input, $usuarioId);
            return $this->respondSuccess($resultado, 'Pesaje registrado exitosamente.', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->respondError($e->getMessage(), 400);
        } catch (\Throwable $e) {
            log_message('error', 'Error en CosechaApiController::store: ' . $e->getMessage());
            return $this->respondError('Error al guardar el pesaje: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Eliminación de un registro mediante Soft-Delete.
     *
     * @param int $id
     * @return ResponseInterface
     */
    public function delete(int $id): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;

        $ok = $this->cosechaService->eliminar($id, $usuarioId);
        if (!$ok) {
            return $this->respondError('El registro no existe o ya fue eliminado.', 404);
        }

        return $this->respondSuccess(['id' => $id], 'Registro de cosecha eliminado correctamente.');
    }

    /**
     * Eliminación masiva de registros mediante Soft-Delete.
     *
     * @return ResponseInterface
     */
    public function deleteBatch(): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $ids = $input['ids'] ?? [];

        if (empty($ids) || !is_array($ids)) {
            return $this->respondError('Debe especificar un arreglo de identificadores a eliminar.', 400);
        }

        try {
            $total = $this->cosechaService->eliminarMasivo($ids, $usuarioId);
            return $this->respondSuccess([
                'total_eliminados' => $total
            ], "Se eliminaron {$total} registros de cosecha exitosamente.");
        } catch (\Throwable $e) {
            return $this->respondError('Error al eliminar registros masivos: ' . $e->getMessage(), 500);
        }
    }
}
