<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CosechaRegistroModel;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;
use App\Models\AuditoriaLogModel;
use App\Libraries\PayrollEngine;

/**
 * Servicio de Dominio: Operaciones de Cosecha, Báscula y Lotes Masivos
 *
 * Encapsula la lógica de negocio para:
 * - Registro transaccional individual de pesajes.
 * - Registro masivo por furgón / cuadrilla.
 * - Ingestión atómica de lotes de escaneo / Excel por bloques de 500 filas.
 * - Soft-deletes con auditoría transaccional.
 *
 * @package App\Services
 */
class CosechaService
{
    public const MODALIDAD_KILO = 'Por kilo';

    protected CosechaRegistroModel $cosechaModel;
    protected TrabajadorService $trabajadorService;

    public function __construct(
        ?CosechaRegistroModel $cosechaModel = null,
        ?TrabajadorService $trabajadorService = null
    ) {
        $this->cosechaModel = $cosechaModel ?? new CosechaRegistroModel();
        $this->trabajadorService = $trabajadorService ?? new TrabajadorService();
    }

    /**
     * Consulta registros detallados para un rango de fechas con filtros opcionales.
     *
     * @param string $desde Fecha inicial (YYYY-MM-DD).
     * @param string $hasta Fecha final (YYYY-MM-DD).
     * @param int|null $fundoId
     * @param int|null $cuadrillaId
     * @return array<int, array<string, mixed>>
     */
    public function getRegistros(string $desde, string $hasta, ?int $fundoId = null, ?int $cuadrillaId = null): array
    {
        return $this->cosechaModel->getDetallePorRango($desde, $hasta, $fundoId, $cuadrillaId);
    }

    /**
     * Guarda transaccionalmente un pesaje individual (o rango de fechas para un cosechador).
     *
     * @param array<string, mixed> $params
     * @param int|null $usuarioId
     * @return array<string, mixed> Resumen de registros insertados y actualizados.
     */
    public function guardarIndividual(array $params, ?int $usuarioId = null): array
    {
        $trabajadorId = (int)($params['trabajador_id'] ?? 0);
        if ($trabajadorId <= 0) {
            throw new \InvalidArgumentException('Debe seleccionar un cosechador válido.');
        }

        $fundoId = (int)($params['fundo_id'] ?? 0);
        $nombreFundo = trim((string)($params['nombre_fundo'] ?? ''));
        if (!empty($nombreFundo) || $fundoId <= 0) {
            $tarifaKiloSugerida = (float)($params['tarifa_kilo'] ?? 600.0);
            $fundoId = FundoModel::resolverOCrearFundo($nombreFundo, $tarifaKiloSugerida > 0 ? $tarifaKiloSugerida : 600.0);
        }

        $fecha = trim((string)($params['fecha'] ?? date('Y-m-d')));
        $tipoRango = (string)($params['tipo_rango'] ?? 'unico');
        $fechaDesdeRango = trim((string)($params['fecha_desde_rango'] ?? ''));
        $fechaHasta = trim((string)($params['fecha_hasta'] ?? ''));
        if ($tipoRango === 'rango' && !empty($fechaDesdeRango)) {
            $fecha = $fechaDesdeRango;
        }

        $esRango = ($tipoRango === 'rango' || ($params['es_rango'] ?? '') === '1') && !empty($fechaHasta) && $fechaHasta >= $fecha;
        $excluirDomingos = ($params['excluir_domingos'] ?? '') === '1' || ($params['excluir_domingos'] ?? false) === true;

        $modalidad = (string)($params['modalidad'] ?? self::MODALIDAD_KILO);
        $kilos = (float)($params['kilos'] ?? 0);
        $dias = (float)($params['dias_trabajados'] ?? 1);
        $montoTrato = (float)($params['monto_trato'] ?? 0);
        $tarifaManual = $params['tarifa_aplicada'] ?? null;

        $distribucionKilos = (string)($params['distribucion_kilos'] ?? 'por_dia');
        $distribucionTrato = (string)($params['distribucion_trato'] ?? 'por_dia');

        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->find($trabajadorId);
        if (!$trabajador) {
            throw new \InvalidArgumentException('El cosechador seleccionado no existe.');
        }

        // Asegurar que el trabajador quede activo
        if (!$trabajador['is_active']) {
            $trabajadorModel->update($trabajadorId, ['is_active' => true]);
        }

        $fundoModel = new FundoModel();
        $fundo = $fundoModel->find($fundoId);

        $tarifaKilo = ($tarifaManual !== null && $tarifaManual !== '' && (float)$tarifaManual > 0)
            ? (float)$tarifaManual
            : (float)($fundo['tarifa_kilo_base'] ?? 600.0);

        $listaFechas = [];
        if ($esRango) {
            $dtCurrent = new \DateTime($fecha);
            $dtEnd = new \DateTime($fechaHasta);
            while ($dtCurrent <= $dtEnd) {
                $diaSem = (int)$dtCurrent->format('N');
                if (!$excluirDomingos || $diaSem !== 7) {
                    $listaFechas[] = $dtCurrent->format('Y-m-d');
                }
                $dtCurrent->modify('+1 day');
            }
        } else {
            $listaFechas = [$fecha];
        }

        if (empty($listaFechas)) {
            $listaFechas = [$fecha];
        }

        $cantDias = count($listaFechas);
        $kilosPorDia = ($esRango && $distribucionKilos === 'total_repartido' && $cantDias > 0) ? round($kilos / $cantDias, 2) : $kilos;
        $tratoPorDia = ($esRango && $distribucionTrato === 'total_repartido' && $cantDias > 0) ? round($montoTrato / $cantDias, 0) : $montoTrato;

        $calc = PayrollEngine::calculateDailyRecord($modalidad, $kilosPorDia, $dias, $tratoPorDia, $tarifaKilo, 0.0);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $insertados = 0;
            $actualizados = 0;

            foreach ($listaFechas as $fec) {
                $existente = $this->cosechaModel->where([
                    'fecha'         => $fec,
                    'trabajador_id' => $trabajadorId,
                    'fundo_id'      => $fundoId,
                    'is_active'     => true
                ])->first();

                if ($existente) {
                    if ($modalidad === self::MODALIDAD_KILO && $existente['modalidad'] === self::MODALIDAD_KILO) {
                        $kilosNuevos = (float)$existente['kilos'] + $kilosPorDia;
                        $calcAcum = PayrollEngine::calculateDailyRecord(self::MODALIDAD_KILO, $kilosNuevos, 0, 0, $tarifaKilo, 0.0);

                        $this->cosechaModel->update($existente['id_registro'], [
                            'kilos'           => $kilosNuevos,
                            'tarifa_aplicada' => $tarifaKilo,
                            'pago_bruto'      => $calcAcum['pago_bruto'],
                            'liquido_dia'     => $calcAcum['liquido_dia']
                        ]);

                        AuditoriaLogModel::log('cosecha_registros', (int)$existente['id_registro'], 'UPDATE', $existente, [
                            'accion'       => 'pesaje_acumulado_mismo_dia',
                            'kilos_viejos' => $existente['kilos'],
                            'kilos_sumados'=> $kilosPorDia,
                            'kilos_totales'=> $kilosNuevos
                        ], $usuarioId);
                    } else {
                        $this->cosechaModel->update($existente['id_registro'], [
                            'modalidad'        => $modalidad,
                            'kilos'            => $kilosPorDia,
                            'dias_trabajados'  => $dias,
                            'monto_trato'      => $tratoPorDia,
                            'tarifa_aplicada'  => $tarifaKilo,
                            'pago_bruto'       => $calc['pago_bruto'],
                            'descuento_furgon' => 0.0,
                            'liquido_dia'      => $calc['liquido_dia']
                        ]);

                        AuditoriaLogModel::log('cosecha_registros', (int)$existente['id_registro'], 'UPDATE', $existente, [
                            'accion'           => 'actualizacion_modalidad_o_tarifa',
                            'modalidad_nueva'  => $modalidad,
                            'tarifa_nueva'     => $tarifaKilo
                        ], $usuarioId);
                    }
                    $actualizados++;
                } else {
                    $insertData = [
                        'fecha'                 => $fec,
                        'trabajador_id'         => $trabajadorId,
                        'fundo_id'              => $fundoId,
                        'cuadrilla_id'          => $trabajador['cuadrilla_habitual_id'] ?? null,
                        'chofer_id'             => $trabajador['chofer_habitual_id'] ?? null,
                        'modalidad'             => $modalidad,
                        'kilos'                 => $kilosPorDia,
                        'dias_trabajados'       => $dias,
                        'monto_trato'           => $tratoPorDia,
                        'tarifa_aplicada'       => $tarifaKilo,
                        'pago_bruto'            => $calc['pago_bruto'],
                        'descuento_furgon'      => 0.0,
                        'liquido_dia'           => $calc['liquido_dia'],
                        'creado_por_usuario_id' => $usuarioId,
                        'is_active'             => true
                    ];

                    $this->cosechaModel->insert($insertData);
                    $nuevoId = (int)$this->cosechaModel->getInsertID();
                    AuditoriaLogModel::log('cosecha_registros', $nuevoId, 'INSERT', null, $insertData, $usuarioId);
                    $insertados++;
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Fallo al persistir pesajes en la base de datos.');
            }

            $db->transCommit();

            return [
                'success'      => true,
                'insertados'   => $insertados,
                'actualizados' => $actualizados,
                'total_dias'   => $cantDias,
                'modalidad'    => $modalidad,
                'liquido_dia'  => $calc['liquido_dia']
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Eliminación de un registro mediante Soft-Delete seguro con trazabilidad.
     *
     * @param int $id
     * @param int|null $usuarioId
     * @return bool
     */
    public function eliminar(int $id, ?int $usuarioId = null): bool
    {
        $registro = $this->cosechaModel->find($id);
        if (!$registro) {
            return false;
        }

        $ok = (bool)$this->cosechaModel->update($id, ['is_active' => false]);
        if ($ok) {
            AuditoriaLogModel::log('cosecha_registros', $id, 'DEACTIVATE', $registro, ['is_active' => false], $usuarioId);
        }
        return $ok;
    }

    /**
     * Eliminación masiva de registros mediante Soft-Delete.
     *
     * @param array<int> $ids
     * @param int|null $usuarioId
     * @return int Total de registros eliminados.
     */
    public function eliminarMasivo(array $ids, ?int $usuarioId = null): int
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $eliminados = 0;
            foreach ($ids as $idRaw) {
                $id = (int)$idRaw;
                if ($id <= 0) continue;

                $reg = $this->cosechaModel->find($id);
                if ($reg && ($reg['is_active'] ?? true)) {
                    $this->cosechaModel->update($id, ['is_active' => false]);
                    AuditoriaLogModel::log('cosecha_registros', $id, 'DEACTIVATE', $reg, ['is_active' => false], $usuarioId);
                    $eliminados++;
                }
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Fallo durante la eliminación masiva.');
            }

            $db->transCommit();
            return $eliminados;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Limpieza rápida de registros provenientes de importación Excel.
     *
     * @param int|null $usuarioId
     * @return int Total eliminados.
     */
    public function eliminarLoteExcel(?int $usuarioId = null): int
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $regs = $this->cosechaModel->where('origen_ingreso', 'excel_import')->where('is_active', true)->findAll();
            $total = count($regs);
            foreach ($regs as $r) {
                $this->cosechaModel->update($r['id_registro'], ['is_active' => false]);
            }

            AuditoriaLogModel::log('cosecha_registros', 0, 'DEACTIVATE', null, [
                'accion' => 'limpieza_lote_excel',
                'total'  => $total
            ], $usuarioId);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new \RuntimeException('Fallo al limpiar lote Excel.');
            }

            $db->transCommit();
            return $total;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
