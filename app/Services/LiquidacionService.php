<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\PayrollEngine;

/**
 * Servicio de Dominio: Cálculo y Consolidación de Liquidaciones Multiperíodo
 *
 * Centraliza la agregación de faenas, cálculo de haberes brutos, retenciones
 * de transporte y deducciones de adelantos sin acoplamiento a vistas HTML.
 *
 * @package App\Services
 */
class LiquidacionService
{
    /**
     * Calcula y consolida la nómina de liquidaciones para un período determinado.
     *
     * @param string $tipoPeriodo ('Semanal', 'Quincenal', 'Mensual', 'Personalizado', etc.)
     * @param string $fechaRef Fecha de referencia (YYYY-MM-DD).
     * @param string|null $getDesde
     * @param string|null $getHasta
     * @return array<string, mixed> Estructura con rango, estadísticas y filas detalladas.
     */
    public function calcularConsolidado(
        string $tipoPeriodo = 'Semanal',
        string $fechaRef = '',
        ?string $getDesde = null,
        ?string $getHasta = null
    ): array {
        $db = \Config\Database::connect();

        $statCosecha = $this->getEstadisticasTemporada();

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

        // Consulta de cosecha agregada por trabajador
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
            ORDER BY subtotal_bruto DESC NULLS LAST, t.nombre_completo ASC
        ", [$desde, $hasta])->getResultArray();

        // Consulta de adelantos en el período
        $queryAdelantos = $db->query("
            SELECT trabajador_id, SUM(monto) as total_adelantos
            FROM adelantos
            WHERE fecha BETWEEN ? AND ?
            GROUP BY trabajador_id
        ", [$desde, $hasta])->getResultArray();

        $mapAdelantos = array_column($queryAdelantos, 'total_adelantos', 'trabajador_id');

        $filas = [];
        $totalKilos = 0.0;
        $totalDias = 0.0;
        $totalBruto = 0.0;
        $totalFurgon = 0.0;
        $totalAdelantos = 0.0;
        $totalLiquido = 0.0;
        $conSaldo = 0;
        $conProduccion = 0;

        foreach ($queryCosecha as $row) {
            $tId = (int)$row['id_trabajador'];
            $kilos = (float)($row['total_kilos'] ?? 0);
            $dias = (float)($row['total_dias'] ?? 0);
            $bruto = (float)($row['subtotal_bruto'] ?? 0);
            $furgon = (float)($row['subtotal_furgon'] ?? 0);
            $adelanto = (float)($mapAdelantos[$tId] ?? 0);

            $liquido = max(0.0, $bruto - $furgon - $adelanto);

            if ($bruto > 0 || $kilos > 0 || $dias > 0) {
                $conProduccion++;
            }
            if ($liquido > 0) {
                $conSaldo++;
            }

            $totalKilos += $kilos;
            $totalDias += $dias;
            $totalBruto += $bruto;
            $totalFurgon += $furgon;
            $totalAdelantos += $adelanto;
            $totalLiquido += $liquido;

            $filas[] = [
                'trabajador_id'    => $tId,
                'rut'              => $row['trabajador_rut'],
                'nombre'           => $row['trabajador_nombre'],
                'modalidad'        => $row['modalidad_periodo'],
                'cuadrilla'        => $row['nombre_cuadrilla'] ?? 'Sin asignar',
                'chofer'           => $row['chofer_nombre'] ?? 'Sin chofer',
                'furgon_patente'   => $row['furgon_patente'] ?? '',
                'dias'             => $dias,
                'kilos'            => $kilos,
                'pago_bruto'       => $bruto,
                'descuento_furgon' => $furgon,
                'adelantos'        => $adelanto,
                'liquido_final'    => $liquido,
                'alerta_negativo'  => ($adelanto > ($bruto - $furgon))
            ];
        }

        return [
            'periodo' => [
                'tipo'      => $tipoPeriodo,
                'fecha_ref' => $fechaRef,
                'desde'     => $desde,
                'hasta'     => $hasta
            ],
            'totales' => [
                'total_trabajadores' => count($filas),
                'con_produccion'     => $conProduccion,
                'con_saldo'          => $conSaldo,
                'kilos'              => $totalKilos,
                'dias'               => $totalDias,
                'pago_bruto'         => $totalBruto,
                'descuento_furgon'   => $totalFurgon,
                'adelantos'          => $totalAdelantos,
                'liquido_final'      => $totalLiquido
            ],
            'filas' => $filas
        ];
    }

    /**
     * Retorna estadísticas globales de faenas registradas en base de datos.
     *
     * @return array<string, mixed>
     */
    public function getEstadisticasTemporada(): array
    {
        $db = \Config\Database::connect();
        return $db->query("
            SELECT 
                MIN(fecha) as min_fecha, 
                MAX(fecha) as max_fecha, 
                COUNT(*) as total_faenas, 
                COALESCE(SUM(pago_bruto), 0) as total_bruto 
            FROM cosecha_registros
            WHERE is_active = TRUE
        ")->getRowArray() ?? [];
    }
}
