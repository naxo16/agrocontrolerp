<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TrabajadorModel;
use App\Models\ChoferJefeModel;
use App\Models\FundoModel;
use App\Models\CosechaRegistroModel;
use App\Models\AdelantoModel;

/**
 * Servicio de Dominio: Métricas y KPIs del Tablero de Control
 *
 * Agrega indicadores en tiempo real para consumo tanto de vistas web
 * como de la API RESTful.
 *
 * @package App\Services
 */
class DashboardService
{
    /**
     * Retorna los KPIs principales de la operación agrícola.
     *
     * @return array<string, mixed>
     */
    public function getKpis(): array
    {
        $trabajadorModel = new TrabajadorModel();
        $choferModel     = new ChoferJefeModel();
        $fundoModel      = new FundoModel();
        $cosechaModel    = new CosechaRegistroModel();
        $adelantoModel   = new AdelantoModel();

        $db = \Config\Database::connect();

        $ultimosRegistros = $cosechaModel->getDetallePorRango(date('Y-m-01'), date('Y-m-d'));
        if (empty($ultimosRegistros)) {
            $ultimosRegistros = $cosechaModel->getDetallePorRango('2025-01-01', '2030-12-31');
            $ultimosRegistros = array_slice($ultimosRegistros, 0, 15);
        }

        // Totales agregados directos para evitar inconsistencias de driver
        $rowCosecha = $db->query("
            SELECT 
                COALESCE(SUM(kilos), 0) as total_kilos, 
                COALESCE(SUM(pago_bruto), 0) as total_bruto 
            FROM cosecha_registros 
            WHERE is_active = TRUE
        ")->getRowArray() ?? [];

        $rowAdelantos = $db->query("
            SELECT COALESCE(SUM(monto), 0) as total_adelantos 
            FROM adelantos
        ")->getRowArray() ?? [];

        return [
            'totalTrabajadores' => (int)$trabajadorModel->where('is_active', true)->countAllResults(),
            'totalChoferes'     => (int)$choferModel->where('is_active', true)->countAllResults(),
            'totalFundos'       => (int)$fundoModel->where('is_active', true)->countAllResults(),
            'totalKilos'        => (float)($rowCosecha['total_kilos'] ?? 0.0),
            'totalBruto'        => (float)($rowCosecha['total_bruto'] ?? 0.0),
            'totalAdelantos'    => (float)($rowAdelantos['total_adelantos'] ?? 0.0),
            'ultimosRegistros'  => $ultimosRegistros
        ];
    }
}
