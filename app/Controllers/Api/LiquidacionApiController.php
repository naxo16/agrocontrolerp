<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\LiquidacionService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador API RESTful: Liquidaciones y Balances de Nómina
 *
 * Expone endpoints JSON para consulta agregada:
 * - GET /api/v1/liquidaciones
 *
 * @package App\Controllers\Api
 */
class LiquidacionApiController extends BaseApiController
{
    protected LiquidacionService $liquidacionService;

    public function __construct(?LiquidacionService $liquidacionService = null)
    {
        $this->liquidacionService = $liquidacionService ?? new LiquidacionService();
    }

    /**
     * Retorna el consolidado de liquidaciones para un período.
     *
     * @return ResponseInterface
     */
    public function index(): ResponseInterface
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? 'Semanal');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? '');
        $getDesde    = $this->request->getGet('desde') ? (string)$this->request->getGet('desde') : null;
        $getHasta    = $this->request->getGet('hasta') ? (string)$this->request->getGet('hasta') : null;

        $datos = $this->liquidacionService->calcularConsolidado($tipoPeriodo, $fechaRef, $getDesde, $getHasta);

        return $this->respondSuccess($datos, 'Consolidado de liquidaciones calculado exitosamente.');
    }
}
