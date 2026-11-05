<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\DashboardService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador API RESTful: KPIs y Estadísticas en Tiempo Real
 *
 * Expone endpoints JSON para widgets y gráficos del panel:
 * - GET /api/v1/dashboard/kpis
 *
 * @package App\Controllers\Api
 */
class DashboardApiController extends BaseApiController
{
    protected DashboardService $dashboardService;

    public function __construct(?DashboardService $dashboardService = null)
    {
        $this->dashboardService = $dashboardService ?? new DashboardService();
    }

    /**
     * Retorna los KPIs consolidados del dashboard en formato JSON.
     *
     * @return ResponseInterface
     */
    public function kpis(): ResponseInterface
    {
        $kpis = $this->dashboardService->getKpis();
        return $this->respondSuccess($kpis, 'Indicadores clave calculados exitosamente.');
    }
}
