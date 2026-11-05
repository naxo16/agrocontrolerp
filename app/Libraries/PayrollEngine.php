<?php

namespace App\Libraries;

use DateTime;

/**
 * Motor Financiero Canónico de Nómina y Liquidaciones
 *
 * Encapsula la lógica de cálculo financiero y resolución de fechas del ERP
 * del Sistema ERP. Implementa:
 * - Determinación de pago bruto por kilo, jornal o trato.
 * - Descuento condicional de transporte (furgón).
 * - Algoritmo canónico de generación de QR oficial (Excel Boleta!B56).
 * - Resolución de calendarios agrícolas (Diaria, Semanal ISO-8601, Quincenal, Mensual).
 *
 * @package App\Libraries
 */
class PayrollEngine
{
    /**
     * Calcula los montos de una transacción diaria de cosecha.
     * Regla de negocio: La tarifa de furgón / pasaje está liberada ($0 por defecto).
     *
     * @param string $modalidad Modalidad de pago ('Por kilo', 'Por día', 'A trato').
     * @param float $kilos Cantidad de kilos cosechados (si aplica).
     * @param float $dias Jornadas trabajadas (por defecto 1.0).
     * @param float $montoTrato Monto acordado para labores a trato.
     * @param float $tarifaAplicada Tarifa unitaria vigente en la faena.
     * @param float $tarifaFurgon Tarifa pactada de traslado en furgón (por defecto 0.0, sin descuento).
     * @return array [pago_bruto, descuento_furgon, liquido_dia]
     */
    public static function calculateDailyRecord(
        string $modalidad,
        float $kilos,
        float $dias,
        float $montoTrato,
        float $tarifaAplicada,
        float $tarifaFurgon = 0.0
    ): array {
        $pagoBruto = 0.0;

        switch ($modalidad) {
            case 'Por kilo':
                $pagoBruto = round($kilos * $tarifaAplicada, 2);
                break;
            case 'Por día':
                $diasTrabajados = ($dias > 0) ? $dias : 1.0;
                $pagoBruto = round($diasTrabajados * $tarifaAplicada, 2);
                break;
            case 'A trato':
                $pagoBruto = round($montoTrato, 2);
                break;
            default:
                $pagoBruto = 0.0;
                break;
        }

        // Regla oficial de negocio: Descuento de furgón ELIMINADO permanentemente ($0.00).
        // El transporte es 100% liberado y sin costo ni deducción para los cosechadores.
        $descuentoFurgon = 0.0;
        $liquidoDia      = $pagoBruto;

        return [
            'pago_bruto'       => $pagoBruto,
            'descuento_furgon' => $descuentoFurgon,
            'liquido_dia'      => $liquidoDia
        ];
    }

    /**
     * Resuelve los rangos de fecha [desde, hasta] a partir del tipo de período y una fecha de referencia.
     * Soporta rangos personalizados arbitrarios de faena ('Personalizado').
     *
     * @param string $tipoPeriodo 'Diaria', 'Semanal', 'Quincenal', 'Mensual', 'Trimestral', 'Semestral', 'Personalizado'.
     * @param string $fechaReferencia Fecha en formato YYYY-MM-DD.
     * @param string|null $customDesde Fecha de inicio personalizada (YYYY-MM-DD).
     * @param string|null $customHasta Fecha de término personalizada (YYYY-MM-DD).
     * @return array [tipo_periodo, referencia, desde, hasta]
     */
    public static function resolvePeriodDates(
        string $tipoPeriodo, 
        string $fechaReferencia, 
        ?string $customDesde = null, 
        ?string $customHasta = null
    ): array {
        if (($tipoPeriodo === 'Personalizado' || (!empty($customDesde) && !empty($customHasta))) 
            && !empty($customDesde) && !empty($customHasta)) {
            return [
                'tipo_periodo' => 'Personalizado',
                'referencia'   => $customDesde,
                'desde'        => $customDesde,
                'hasta'        => $customHasta
            ];
        }

        try {
            $dt = new DateTime($fechaReferencia);
        } catch (\Throwable $e) {
            $dt = new DateTime(); // Fallback seguro a la fecha actual si la entrada es inválida
        }

        switch ($tipoPeriodo) {
            case 'Diaria':
                $desde = $dt->format('Y-m-d');
                $hasta = $dt->format('Y-m-d');
                break;

            case 'Semanal':
                // Lunes a Domingo de la semana en curso (ISO-8601: 1 = Lunes, 7 = Domingo)
                $diaSemana = (int)$dt->format('N');
                $diasAlLunes = $diaSemana - 1;
                $lunes = (clone $dt)->modify("-{$diasAlLunes} days");
                $domingo = (clone $lunes)->modify('+6 days');
                $desde = $lunes->format('Y-m-d');
                $hasta = $domingo->format('Y-m-d');
                break;

            case 'Quincenal':
                $dia   = (int)$dt->format('j');
                $year  = $dt->format('Y');
                $month = $dt->format('m');
                if ($dia <= 15) {
                    $desde = "{$year}-{$month}-01";
                    $hasta = "{$year}-{$month}-15";
                } else {
                    $desde = "{$year}-{$month}-16";
                    $hasta = (clone $dt)->modify('last day of this month')->format('Y-m-d');
                }
                break;

            case 'Mensual':
                $desde = (clone $dt)->modify('first day of this month')->format('Y-m-d');
                $hasta = (clone $dt)->modify('last day of this month')->format('Y-m-d');
                break;

            case 'Trimestral':
                $mes = (int)$dt->format('n');
                $trimestreInicio = floor(($mes - 1) / 3) * 3 + 1;
                $desdeDt = new DateTime($dt->format('Y') . '-' . str_pad((string)$trimestreInicio, 2, '0', STR_PAD_LEFT) . '-01');
                $hastaDt = (clone $desdeDt)->modify('+3 months')->modify('-1 day');
                $desde = $desdeDt->format('Y-m-d');
                $hasta = $hastaDt->format('Y-m-d');
                break;

            case 'Semestral':
                $mes = (int)$dt->format('n');
                $semestreInicio = ($mes <= 6) ? 1 : 7;
                $desdeDt = new DateTime($dt->format('Y') . '-' . str_pad((string)$semestreInicio, 2, '0', STR_PAD_LEFT) . '-01');
                $hastaDt = (clone $desdeDt)->modify('+6 months')->modify('-1 day');
                $desde = $desdeDt->format('Y-m-d');
                $hasta = $hastaDt->format('Y-m-d');
                break;

            default:
                $desde = $dt->format('Y-m-d');
                $hasta = $dt->format('Y-m-d');
                break;
        }

        return [
            'tipo_periodo' => $tipoPeriodo,
            'referencia'   => $fechaReferencia,
            'desde'        => $desde,
            'hasta'        => $hasta
        ];
    }

    /**
     * Genera la cadena canónica de texto plano para el código QR oficial de la boleta impresa.
     * Formato canónico: LIQ|RUT|NOMBRE|DD-MM-YYYY|DD-MM-YYYY|KG X|LIQUIDO $Y
     *
     * @param string $rut RUT del cosechador con formato.
     * @param string $nombre Nombre completo del cosechador.
     * @param string $fechaDesde Fecha inicio del período.
     * @param string $fechaHasta Fecha término del período.
     * @param float $kilos Kilos totales cosechados.
     * @param float $liquido Monto líquido final a pagar.
     * @return string Cadena canónica para el QR.
     */
    public static function generateCanonicalQRString(
        string $rut,
        string $nombre,
        string $fechaDesde,
        string $fechaHasta,
        float $kilos,
        float $liquido
    ): string {
        $fDesde = (new DateTime($fechaDesde))->format('d-m-Y');
        $fHasta = (new DateTime($fechaHasta))->format('d-m-Y');
        $kgFmt  = number_format($kilos, 0, '', '');
        $liqFmt = number_format($liquido, 0, '', '');

        return "LIQ|{$rut}|{$nombre}|{$fDesde}|{$fHasta}|KG {$kgFmt}|LIQUIDO \${$liqFmt}";
    }

    /**
     * Convierte una cifra numérica entera a su representación textual en castellano.
     * Utilizada en comprobantes de vales de dinero y pagarés de anticipos.
     *
     * @param int $numero Monto en pesos chilenos.
     * @return string Monto expresado en palabras (ej: "TREINTA MIL PESOS").
     */
    public static function convertirNumeroAPalabras(int $numero): string
    {
        if ($numero <= 0) {
            return 'CERO PESOS';
        }

        $convertirMenorMil = function (int $n) use (&$convertirMenorMil): string {
            $unidades = ['', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
            $especiales = [
                10 => 'diez', 11 => 'once', 12 => 'doce', 13 => 'trece', 14 => 'catorce', 15 => 'quince',
                16 => 'dieciséis', 17 => 'diecisiete', 18 => 'dieciocho', 19 => 'diecinueve',
                20 => 'veinte', 21 => 'veintiún', 22 => 'veintidós', 23 => 'veintitrés', 24 => 'veinticuatro',
                25 => 'veinticinco', 26 => 'veintiséis', 27 => 'veintisiete', 28 => 'veintiocho', 29 => 'veintinueve'
            ];
            $decenas = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
            $centenas = [
                '', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
                'seiscientos', 'setecientos', 'ochocientos', 'novecientos'
            ];

            if ($n === 100) return 'cien';
            if ($n < 10) return $unidades[$n];
            if (isset($especiales[$n])) return $especiales[$n];
            if ($n < 100) {
                $d = (int)($n / 10);
                $u = $n % 10;
                return $u > 0 ? $decenas[$d] . ' y ' . $unidades[$u] : $decenas[$d];
            }

            $c = (int)($n / 100);
            $resto = $n % 100;
            return $resto > 0 ? $centenas[$c] . ' ' . $convertirMenorMil($resto) : ($c === 1 ? 'cien' : $centenas[$c]);
        };

        $resultado = '';

        // Millones
        if ($numero >= 1000000) {
            $millones = (int)($numero / 1000000);
            $numero %= 1000000;
            if ($millones === 1) {
                $resultado .= 'un millón ';
            } else {
                $resultado .= $convertirMenorMil($millones) . ' millones ';
            }
        }

        // Miles
        if ($numero >= 1000) {
            $miles = (int)($numero / 1000);
            $numero %= 1000;
            if ($miles === 1) {
                $resultado .= 'mil ';
            } else {
                $resultado .= $convertirMenorMil($miles) . ' mil ';
            }
        }

        // Cientos/Unidades
        if ($numero > 0) {
            $resultado .= $convertirMenorMil($numero) . ' ';
        }

        return mb_strtoupper(trim($resultado) . ' PESOS', 'UTF-8');
    }
}
