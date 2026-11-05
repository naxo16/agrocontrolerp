<?php

namespace App\Controllers;

use App\Models\CosechaRegistroModel;
use App\Models\TrabajadorModel;
use App\Models\AdelantoModel;
use App\Libraries\PayrollEngine;
use App\Libraries\ExcelExportEngine;

/**
 * Controlador de Liquidaciones Multiperíodo
 *
 * Agrega y consolida la producción, retenciones de transporte (furgón) y
 * deducción de vales/adelantos para cualquier ventana temporal:
 * - Semanal (Lunes a Domingo ISO-8601)
 * - Quincenal (1 al 15 / 16 al fin de mes)
 * - Mensual (1 al último día de mes)
 * - Diaria, Trimestral o Semestral
 *
 * Identifica alertas preventivas de saldo negativo (adelantos > haberes líquidos).
 *
 * @package App\Controllers
 */
class Liquidacion extends BaseController
{
    private const CONTENT_DISPOSITION_ATTACHMENT = 'attachment; filename="';
    private const MIME_XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * Vista de consolidado de liquidaciones y balance de haberes.
     *
     * @return string Vista renderizada de liquidaciones consolidadas.
     */
    public function index(): string
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? '');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? '');
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        $db = \Config\Database::connect();

        // 0. Estadísticas de faenas registradas en la base de datos
        $statCosecha = $db->query("
            SELECT MIN(fecha) as min_fecha, MAX(fecha) as max_fecha, COUNT(*) as total_faenas, COALESCE(SUM(pago_bruto), 0) as total_bruto 
            FROM cosecha_registros
            WHERE is_active = TRUE
        ")->getRowArray() ?? [];

        // Si el usuario no especificó filtros y hay faenas registradas en la BD, predeterminar temporada con datos para mostrar cálculos de inmediato
        $tieneFiltroGet = ($this->request->getGet('tipo_periodo') !== null || 
                           $this->request->getGet('desde') !== null || 
                           $this->request->getGet('fecha_ref') !== null);

        if (!$tieneFiltroGet && !empty($statCosecha['max_fecha'])) {
            $tipoPeriodo = 'Personalizado';
            $desde       = $statCosecha['min_fecha'];
            $hasta       = $statCosecha['max_fecha'];
            $fechaRef    = $statCosecha['max_fecha'];
        } else {
            if (empty($tipoPeriodo)) {
                $tipoPeriodo = 'Semanal';
            }
            if (empty($fechaRef)) {
                $fechaRef = !empty($statCosecha['max_fecha']) ? $statCosecha['max_fecha'] : date('Y-m-d');
            }

            if (!empty($getDesde) && !empty($getHasta)) {
                $tipoPeriodo = 'Personalizado';
                $rango = PayrollEngine::resolvePeriodDates('Personalizado', $fechaRef, (string)$getDesde, (string)$getHasta);
            } else {
                $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef);
            }
            $desde = $rango['desde'];
            $hasta = $rango['hasta'];
        }

        // 1. Obtener faenas agrupadas por cosechador en el rango
        $queryCosecha = $db->query("
            SELECT 
                t.id_trabajador,
                t.rut as trabajador_rut,
                t.nombre_completo as trabajador_nombre,
                t.modalidad_habitual,
                COALESCE(STRING_AGG(DISTINCT cr.modalidad, ', '), t.modalidad_habitual) as modalidad_periodo,
                MAX(cr.tarifa_aplicada) as tarifa_max,
                c.nombre_cuadrilla,
                fur.patente as furgon_patente,
                ch.nombre_completo as chofer_nombre,
                COUNT(cr.id_registro) as total_faenas,
                SUM(cr.dias_trabajados) as total_dias,
                SUM(cr.kilos) as total_kilos,
                SUM(cr.pago_bruto) as subtotal_bruto,
                SUM(cr.descuento_furgon) as subtotal_furgon
            FROM trabajadores t
            LEFT JOIN cosecha_registros cr ON cr.trabajador_id = t.id_trabajador 
                 AND cr.is_active = TRUE
                 AND cr.fecha BETWEEN ? AND ?
            LEFT JOIN cuadrillas c ON c.id_cuadrilla = t.cuadrilla_habitual_id
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = t.chofer_habitual_id
            LEFT JOIN (SELECT chofer_habitual_id, MIN(patente) as patente FROM furgones GROUP BY chofer_habitual_id) fur ON fur.chofer_habitual_id = ch.id_chofer
            WHERE t.is_active = TRUE
            GROUP BY t.id_trabajador, t.rut, t.nombre_completo, t.modalidad_habitual, c.nombre_cuadrilla, fur.patente, ch.nombre_completo
            ORDER BY c.nombre_cuadrilla ASC, t.nombre_completo ASC
        ", [$desde, $hasta])->getResultArray();

        // 2. Obtener adelantos imputados al período
        $queryAdelantos = $db->query("
            SELECT trabajador_id, SUM(monto) as total_adelantos
            FROM adelantos
            WHERE fecha BETWEEN ? AND ?
            GROUP BY trabajador_id
        ", [$desde, $hasta])->getResultArray();

        $adelantosMap = [];
        foreach ($queryAdelantos as $ad) {
            $adelantosMap[$ad['trabajador_id']] = (float)$ad['total_adelantos'];
        }

        // 3. Consolidar balances por cosechador
        $filasLiquidacion = [];
        $totales = [
            'dias'       => 0,
            'kilos'      => 0,
            'bruto'      => 0,
            'furgon'     => 0,
            'adelantos'  => 0,
            'liquido'    => 0
        ];

        foreach ($queryCosecha as $row) {
            $id = $row['id_trabajador'];
            $dias = (float)($row['total_dias'] ?? 0);
            $kilos = (float)($row['total_kilos'] ?? 0);
            $bruto = (float)($row['subtotal_bruto'] ?? 0);
            $furgon = (float)($row['subtotal_furgon'] ?? 0);
            $adelanto = $adelantosMap[$id] ?? 0.0;
            $liquidoFinal = $bruto - $furgon - $adelanto;

            // Regla de negocio: detección de saldo negativo
            $alertaNegativa = ($liquidoFinal < 0);

            $filasLiquidacion[] = [
                'id_trabajador'      => $id,
                'rut'                => $row['trabajador_rut'],
                'nombre'             => $row['trabajador_nombre'],
                'cuadrilla'          => $row['nombre_cuadrilla'] ?? 'Sin asignar',
                'furgon'             => $row['furgon_patente'] ?? 'Sin transporte',
                'chofer'             => $row['chofer_nombre'] ?? 'Sin chofer',
                'modalidad'          => $row['modalidad_periodo'] ?? $row['modalidad_habitual'] ?? 'Por kilo',
                'tarifa'             => (float)($row['tarifa_max'] ?? 0),
                'dias'               => $dias,
                'kilos'              => $kilos,
                'bruto'              => $bruto,
                'furgon'             => $furgon,
                'adelantos'          => $adelanto,
                'liquido'            => $liquidoFinal,
                'alerta_negativa'    => $alertaNegativa
            ];

            $totales['dias']      += $dias;
            $totales['kilos']     += $kilos;
            $totales['bruto']     += $bruto;
            $totales['furgon']    += $furgon;
            $totales['adelantos'] += $adelanto;
            $totales['liquido']   += $liquidoFinal;
        }

        $choferes = $db->table('choferes_jefes')->where('is_active', true)->orderBy('nombre_completo', 'ASC')->get()->getResultArray();
        $fundos = $db->table('fundos')->where('is_active', true)->orderBy('nombre_fundo', 'ASC')->get()->getResultArray();

        $data = [
            'titulo'         => 'Consolidado de Liquidaciones | ' . (function_exists('brand_company') ? brand_company() : 'ERP Agrícola'),
            'tipoPeriodo'    => $tipoPeriodo,
            'fechaRef'       => $fechaRef,
            'desde'          => $desde,
            'hasta'          => $hasta,
            'filas'          => $filasLiquidacion,
            'totales'        => $totales,
            'choferes'       => $choferes,
            'fundos'         => $fundos,
            'temporadaStats' => $statCosecha
        ];

        return view('liquidacion/index', $data);
    }

    /**
     * Exporta el consolidado de liquidaciones a formato CSV con codificación UTF-8 con BOM.
     * Compatible con apertura nativa en Microsoft Excel (RF-16).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function exportarCsv()
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? '');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? '');
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        $db = \Config\Database::connect();

        $statCosecha = $db->query("
            SELECT MIN(fecha) as min_fecha, MAX(fecha) as max_fecha, COUNT(*) as total_faenas, COALESCE(SUM(pago_bruto), 0) as total_bruto 
            FROM cosecha_registros
            WHERE is_active = TRUE
        ")->getRowArray() ?? [];

        $tieneFiltroGet = ($this->request->getGet('tipo_periodo') !== null || 
                           $this->request->getGet('desde') !== null || 
                           $this->request->getGet('fecha_ref') !== null);

        if (!$tieneFiltroGet && !empty($statCosecha['max_fecha'])) {
            $tipoPeriodo = 'Personalizado';
            $desde       = $statCosecha['min_fecha'];
            $hasta       = $statCosecha['max_fecha'];
            $fechaRef    = $statCosecha['max_fecha'];
        } else {
            if (empty($tipoPeriodo)) {
                $tipoPeriodo = 'Semanal';
            }
            if (empty($fechaRef)) {
                $fechaRef = !empty($statCosecha['max_fecha']) ? $statCosecha['max_fecha'] : date('Y-m-d');
            }

            if (!empty($getDesde) && !empty($getHasta)) {
                $tipoPeriodo = 'Personalizado';
                $rango = PayrollEngine::resolvePeriodDates('Personalizado', $fechaRef, (string)$getDesde, (string)$getHasta);
            } else {
                $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef);
            }
            $desde = $rango['desde'];
            $hasta = $rango['hasta'];
        }

        $queryCosecha = $db->query("
            SELECT 
                t.id_trabajador,
                t.rut as trabajador_rut,
                t.nombre_completo as trabajador_nombre,
                t.modalidad_habitual,
                c.nombre_cuadrilla,
                fur.patente as furgon_patente,
                ch.nombre_completo as chofer_nombre,
                COUNT(cr.id_registro) as total_faenas,
                SUM(cr.dias_trabajados) as total_dias,
                SUM(cr.kilos) as total_kilos,
                SUM(cr.pago_bruto) as subtotal_bruto,
                SUM(cr.descuento_furgon) as subtotal_furgon
            FROM trabajadores t
            LEFT JOIN cosecha_registros cr ON cr.trabajador_id = t.id_trabajador 
                 AND cr.is_active = TRUE
                 AND cr.fecha BETWEEN ? AND ?
            LEFT JOIN cuadrillas c ON c.id_cuadrilla = t.cuadrilla_habitual_id
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = t.chofer_habitual_id
            LEFT JOIN (SELECT chofer_habitual_id, MIN(patente) as patente FROM furgones GROUP BY chofer_habitual_id) fur ON fur.chofer_habitual_id = ch.id_chofer
            WHERE t.is_active = TRUE
            GROUP BY t.id_trabajador, t.rut, t.nombre_completo, t.modalidad_habitual, c.nombre_cuadrilla, fur.patente, ch.nombre_completo
            ORDER BY c.nombre_cuadrilla ASC, t.nombre_completo ASC
        ", [$desde, $hasta])->getResultArray();

        $queryAdelantos = $db->query("
            SELECT trabajador_id, SUM(monto) as total_adelantos
            FROM adelantos
            WHERE fecha BETWEEN ? AND ?
            GROUP BY trabajador_id
        ", [$desde, $hasta])->getResultArray();

        $adelantosMap = [];
        foreach ($queryAdelantos as $ad) {
            $adelantosMap[$ad['trabajador_id']] = (float)$ad['total_adelantos'];
        }

        // Generar archivo CSV en memoria con BOM UTF-8
        $output = fopen('php://temp', 'r+');
        // UTF-8 BOM para apertura perfecta en Excel
        fputs($output, "\xEF\xBB\xBF");

        // Encabezados
        fputcsv($output, [
            'RUT',
            'Nombre Cosechador',
            'Cuadrilla',
            'Chofer / Jefe',
            'Furgón',
            'Modalidad',
            'Días Trabajados',
            'Kilos Cosechados',
            'Pago Bruto ($)',
            'Descuento Furgón ($)',
            'Adelantos Deducidos ($)',
            'Líquido Final ($)'
        ], ';');

        $totales = [
            'dias'       => 0,
            'kilos'      => 0,
            'bruto'      => 0,
            'furgon'     => 0,
            'adelantos'  => 0,
            'liquido'    => 0
        ];

        foreach ($queryCosecha as $row) {
            $id = $row['id_trabajador'];
            $dias = (float)($row['total_dias'] ?? 0);
            $kilos = (float)($row['total_kilos'] ?? 0);
            $bruto = (float)($row['subtotal_bruto'] ?? 0);
            $furgon = (float)($row['subtotal_furgon'] ?? 0);
            $adelanto = $adelantosMap[$id] ?? 0.0;
            $liquidoFinal = $bruto - $furgon - $adelanto;

            $totales['dias']      += $dias;
            $totales['kilos']     += $kilos;
            $totales['bruto']     += $bruto;
            $totales['furgon']    += $furgon;
            $totales['adelantos'] += $adelanto;
            $totales['liquido']   += $liquidoFinal;

            fputcsv($output, [
                $row['trabajador_rut'],
                $row['trabajador_nombre'],
                $row['nombre_cuadrilla'] ?? 'Sin asignar',
                $row['chofer_nombre'] ?? 'Sin chofer',
                $row['furgon_patente'] ?? 'Sin furgón',
                $row['modalidad_habitual'],
                number_format($dias, 1, ',', ''),
                number_format($kilos, 2, ',', ''),
                number_format($bruto, 0, '', ''),
                number_format($furgon, 0, '', ''),
                number_format($adelanto, 0, '', ''),
                number_format($liquidoFinal, 0, '', '')
            ], ';');
        }

        // Fila de Totales
        fputcsv($output, [
            'TOTALES',
            'CONSOLIDADO PERÍODO ' . $tipoPeriodo . ' (' . $desde . ' al ' . $hasta . ')',
            '',
            '',
            '',
            '',
            number_format($totales['dias'], 1, ',', ''),
            number_format($totales['kilos'], 2, ',', ''),
            number_format($totales['bruto'], 0, '', ''),
            number_format($totales['furgon'], 0, '', ''),
            number_format($totales['adelantos'], 0, '', ''),
            number_format($totales['liquido'], 0, '', '')
        ], ';');

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        $filename = "Liquidacion_{$tipoPeriodo}_{$desde}_{$hasta}.csv";

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', self::CONTENT_DISPOSITION_ATTACHMENT . $filename . '"')
            ->setBody($csvContent);
    }

    /**
     * Exporta la Nómina Maestra en Formato Oficial Excel (.xlsx) con estilos corporativos y fórmulas.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function exportarXlsx()
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? '');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? '');
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        if (empty($getDesde) && empty($getHasta) && empty($tipoPeriodo)) {
            $db = \Config\Database::connect();
            $statCosecha = $db->query("SELECT MIN(fecha) as min_fecha, MAX(fecha) as max_fecha FROM cosecha_registros WHERE is_active = TRUE")->getRowArray();
            if (!empty($statCosecha['max_fecha'])) {
                $tipoPeriodo = 'Personalizado';
                $getDesde    = $statCosecha['min_fecha'];
                $getHasta    = $statCosecha['max_fecha'];
                $fechaRef    = $statCosecha['max_fecha'];
            }
        }

        $res = ExcelExportEngine::generarConsolidadoLiquidacion(
            !empty($tipoPeriodo) ? $tipoPeriodo : 'Semanal', 
            !empty($fechaRef) ? $fechaRef : date('Y-m-d'), 
            !empty($getDesde) ? (string)$getDesde : null, 
            !empty($getHasta) ? (string)$getHasta : null
        );

        return $this->response
            ->setHeader('Content-Type', self::MIME_XLSX)
            ->setHeader('Content-Disposition', self::CONTENT_DISPOSITION_ATTACHMENT . $res['filename'] . '"')
            ->setBody($res['content']);
    }

    /**
     * Exporta la Planilla Oficial Personalizada para un Chofer / Cuadrilla (.xlsx)
     * Incluye los 12-15 cosechadores, deducciones, resumen para el chofer y recuadro de firma física.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function exportarChoferXlsx()
    {
        $choferId    = (int)($this->request->getGet('chofer_id') ?? 1);
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? 'Semanal');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? date('Y-m-d'));
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        try {
            $res = ExcelExportEngine::generarPlanillaChofer(
                $choferId, 
                $tipoPeriodo, 
                $fechaRef,
                !empty($getDesde) ? (string)$getDesde : null, 
                !empty($getHasta) ? (string)$getHasta : null
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error al exportar chofer: ' . $e->getMessage());
        }

        return $this->response
            ->setHeader('Content-Type', self::MIME_XLSX)
            ->setHeader('Content-Disposition', self::CONTENT_DISPOSITION_ATTACHMENT . $res['filename'] . '"')
            ->setBody($res['content']);
    }

    /**
     * Exporta la Planilla Oficial de Respaldo de Báscula y Cobro para Fundos Mandantes (.xlsx).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function exportarFundoXlsx()
    {
        $fundoId     = (int)($this->request->getGet('fundo_id') ?? 1);
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? 'Semanal');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? date('Y-m-d'));
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        try {
            $res = ExcelExportEngine::generarPlanillaFundo(
                $fundoId, 
                $tipoPeriodo, 
                $fechaRef,
                !empty($getDesde) ? (string)$getDesde : null, 
                !empty($getHasta) ? (string)$getHasta : null
            );
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error al exportar fundo: ' . $e->getMessage());
        }

        return $this->response
            ->setHeader('Content-Type', self::MIME_XLSX)
            ->setHeader('Content-Disposition', self::CONTENT_DISPOSITION_ATTACHMENT . $res['filename'] . '"')
            ->setBody($res['content']);
    }
}
