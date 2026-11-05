<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\TrabajadorModel;
use DateTime;
use DatePeriod;
use DateInterval;

/**
 * Controlador de Matriz de Cosecha Pivote (Trabajador vs Fechas / Días)
 *
 * Genera el consolidado bidimensional de faena agrícola que replica la
 * cuadrícula del Excel maestro. Ofrece versatilidad para consultar:
 * - Mes calendario completo (1 al último día de mes con navegación mensual).
 * - Rango personalizado libre continuo (ej. 26 de octubre al 04 de noviembre).
 * - Conmutación de métrica entre Kilos recolectados y Monto Líquido a pagar ($).
 *
 * @package App\Controllers
 */
class Matriz extends BaseController
{
    /**
     * Muestra la grilla pivote de cosecha (mensual o por rango versátil).
     *
     * @return string Vista renderizada con la matriz completa.
     */
    public function index(): string
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? '');
        $desdeParam  = (string)($this->request->getGet('desde') ?? '');
        $hastaParam  = (string)($this->request->getGet('hasta') ?? '');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? '');
        $mesGet      = (string)($this->request->getGet('mes') ?? '');
        $vista       = (string)($this->request->getGet('vista') ?? 'kilos'); // 'kilos' o 'liquido'
        if (!in_array($vista, ['kilos', 'liquido'], true)) {
            $vista = 'kilos';
        }

        // Si se reciben parámetros 'desde' y 'hasta' explícitos, o se selecciona modo rango:
        $esRango = ($tipoPeriodo === 'rango') || (!empty($desdeParam) && !empty($hastaParam));

        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        if ($esRango) {
            $tipoPeriodo = 'rango';
            // Validar formato YYYY-MM-DD
            $dtDesde = DateTime::createFromFormat('Y-m-d', $desdeParam);
            $dtHasta = DateTime::createFromFormat('Y-m-d', $hastaParam);

            if (!$dtDesde || !$dtHasta) {
                // Fechas por defecto si vienen inválidas
                $dtDesde = new DateTime(date('Y-m-01'));
                $dtHasta = new DateTime(date('Y-m-t'));
            }

            if ($dtDesde > $dtHasta) {
                // Invertir si desde es mayor que hasta
                $temp = $dtDesde;
                $dtDesde = $dtHasta;
                $dtHasta = $temp;
            }

            // Limitar a máximo 62 días para salvaguardar memoria de renderizado
            $diff = $dtDesde->diff($dtHasta)->days;
            if ($diff > 62) {
                $dtHasta = (clone $dtDesde)->modify('+62 days');
            }

            $desde = $dtDesde->format('Y-m-d');
            $hasta = $dtHasta->format('Y-m-d');
            $mesAnio = $dtDesde->format('Y-m');
            $nombreMes = 'Período ' . formato_rango_cl($desde, $hasta);
            $diasEnMes = $dtDesde->diff($dtHasta)->days + 1;

            $fechaPrev = (clone $dtDesde)->modify('-1 month')->format('Y-m-d');
            $fechaNext = (clone $dtHasta)->modify('+1 month')->format('Y-m-d');
            $fechaRefActual = $desde;
        } else {
            $tipoPeriodo = 'mes';
            if (!empty($fechaRef) && preg_match('/^\d{4}-\d{2}/', $fechaRef)) {
                $mesAnio = substr($fechaRef, 0, 7);
            } elseif (!empty($mesGet) && preg_match('/^\d{4}-\d{2}/', $mesGet)) {
                $mesAnio = $mesGet;
            } else {
                $mesAnio = date('Y-m');
            }

            $dtInicio = new DateTime("{$mesAnio}-01");
            $diasEnMes = (int)$dtInicio->format('t');
            $desde = "{$mesAnio}-01";
            $hasta = "{$mesAnio}-{$diasEnMes}";

            $mesNum = (int)$dtInicio->format('n');
            $anioNum = $dtInicio->format('Y');
            $nombreMes = ($meses[$mesNum] ?? '') . ' ' . $anioNum;

            $dtPrev = (clone $dtInicio)->modify('-1 month');
            $dtNext = (clone $dtInicio)->modify('+1 month');
            $fechaPrev = $dtPrev->format('Y-m-d');
            $fechaNext = $dtNext->format('Y-m-d');
            $fechaRefActual = !empty($fechaRef) ? $fechaRef : $dtInicio->format('Y-m-01');
        }

        // Construir listado ordenado de columnas por fecha
        $periodoObj = new DatePeriod(
            new DateTime($desde),
            new DateInterval('P1D'),
            (new DateTime($hasta))->modify('+1 day')
        );

        $diasSemanaEs = [
            'Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mié',
            'Thu' => 'Jue', 'Fri' => 'Vie', 'Sat' => 'Sáb', 'Sun' => 'Dom'
        ];

        $columnasDias = [];
        foreach ($periodoObj as $dt) {
            $fKey = $dt->format('Y-m-d');
            $diaSem = $diasSemanaEs[$dt->format('D')] ?? $dt->format('D');
            $esFinDeSemana = in_array($dt->format('N'), ['6', '7'], true);

            $columnasDias[$fKey] = [
                'fecha'         => $fKey,
                'fecha_cl'      => $dt->format('d-m-Y'),
                'dia'           => (int)$dt->format('j'),
                'mes'           => (int)$dt->format('n'),
                'label'         => ($tipoPeriodo === 'rango') ? $dt->format('d/m') : (string)(int)$dt->format('j'),
                'dia_sem'       => $diaSem,
                'es_fin_semana' => $esFinDeSemana,
            ];
        }

        $db = \Config\Database::connect();

        // 1. Obtener cosechadores activos con cuadrilla y chofer
        $trabajadorModel = new TrabajadorModel();
        $trabajadores = $trabajadorModel->getActivosConRelaciones();

        // 2. Obtener todas las faenas del rango seleccionado
        $registros = $db->query("
            SELECT trabajador_id, TO_CHAR(fecha, 'YYYY-MM-DD') as fecha_str, 
                   EXTRACT(DAY FROM fecha) as dia, kilos, liquido_dia, modalidad, dias_trabajados
            FROM cosecha_registros
            WHERE fecha BETWEEN ? AND ?
              AND is_active = TRUE
        ", [$desde, $hasta])->getResultArray();

        // Mapear acumulados por [trabajador_id][fecha_str]
        $matriz = [];
        $totalGeneralKilos = 0.0;
        $totalGeneralLiquido = 0.0;
        $totalGeneralJornadas = 0.0;

        foreach ($registros as $r) {
            $tId = (int)$r['trabajador_id'];
            $fStr = (string)$r['fecha_str'];
            $kilos = (float)($r['kilos'] ?? 0.0);
            $liquido = (float)($r['liquido_dia'] ?? 0.0);
            $val = ($vista === 'kilos') ? $kilos : $liquido;

            if (!isset($matriz[$tId])) {
                $matriz[$tId] = [];
            }
            $matriz[$tId][$fStr] = ($matriz[$tId][$fStr] ?? 0.0) + $val;

            $totalGeneralKilos += $kilos;
            $totalGeneralLiquido += $liquido;
            $totalGeneralJornadas += ($r['modalidad'] === 'Por día' || (float)($r['dias_trabajados'] ?? 0) > 0)
                ? (float)($r['dias_trabajados'] ?? 1)
                : 1.0;
        }

        // Totales por columna de fecha (eje vertical)
        $totalesPorColumna = [];
        $totalesPorDia = []; // Compatibilidad con índices numéricos 1..diasEnMes
        foreach ($columnasDias as $fKey => $col) {
            $totalesPorColumna[$fKey] = 0.0;
            $totalesPorDia[$col['dia']] = 0.0;
        }

        $totalGeneral = 0.0;

        // Consolidar filas horizontales por trabajador
        foreach ($trabajadores as &$t) {
            $tId = (int)$t['id_trabajador'];
            $t['dias_data'] = [];
            $totalTrabajador = 0.0;

            foreach ($columnasDias as $fKey => $col) {
                $valor = $matriz[$tId][$fKey] ?? 0.0;
                // Asignar por clave de fecha Y-m-d y por día numérico para compatibilidad
                $t['dias_data'][$fKey] = $valor;
                $t['dias_data'][$col['dia']] = $valor;
                $totalTrabajador += $valor;
                $totalesPorColumna[$fKey] += $valor;
                $totalesPorDia[$col['dia']] += $valor;
            }
            $t['total_periodo'] = $totalTrabajador;
            $t['total_mensual'] = $totalTrabajador; // Compatibilidad
            $totalGeneral += $totalTrabajador;
        }
        unset($t);

        $data = [
            'titulo'               => 'Matriz Mensual de Cosecha & Rango Versátil | ' . (function_exists('brand_name') ? brand_name() : 'ERP Agrícola'),
            'mesAnio'              => $mesAnio,
            'nombreMes'            => $nombreMes,
            'tipoPeriodo'          => $tipoPeriodo,
            'desde'                => $desde,
            'hasta'                => $hasta,
            'columnasDias'         => $columnasDias,
            'fechaRef'             => $fechaRefActual,
            'fechaPrev'            => $fechaPrev,
            'fechaNext'            => $fechaNext,
            'fechaHoy'             => date('Y-m-d'),
            'vista'                => $vista,
            'diasEnMes'            => $diasEnMes,
            'trabajadores'         => $trabajadores,
            'totalesPorColumna'    => $totalesPorColumna,
            'totalesPorDia'        => $totalesPorDia,
            'totalGeneral'         => $totalGeneral,
            'totalGeneralKilos'    => $totalGeneralKilos,
            'totalGeneralLiquido'  => $totalGeneralLiquido,
            'totalGeneralJornadas' => $totalGeneralJornadas,
        ];

        return view('matriz/index', $data);
    }
}
