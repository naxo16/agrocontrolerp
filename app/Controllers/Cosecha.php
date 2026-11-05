<?php

namespace App\Controllers;

use App\Models\CosechaRegistroModel;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;
use App\Models\ChoferJefeModel;
use App\Models\CuadrillaModel;
use App\Models\AuditoriaLogModel;
use App\Libraries\PayrollEngine;
use App\Libraries\ExcelExportEngine;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de Captura y Registro de Cosecha
 *
 * Gestiona el pesaje diario transaccional en báscula de predio y la inserción
 * de lotes provenientes de digitalización de terreno.
 * Integra validaciones inmediatas, cálculo reactivo de bruto/líquido mediante
 * `PayrollEngine` y registro inmutable de tarifas históricas.
 *
 * @package App\Controllers
 */
class Cosecha extends BaseController
{
    public const MODALIDAD_KILO  = 'Por kilo';
    public const MODALIDAD_DIA   = 'Por día';
    public const MODALIDAD_TRATO = 'A trato';

    /**
     * Muestra la pantalla de captura diaria de pesaje en báscula.
     * Carga el maestro de trabajadores activos, predios y los registros de la fecha.
     *
     * @return string Vista renderizada de registro diario.
     */
    public function registro(): string
    {
        $trabajadorModel = new TrabajadorModel();
        $fundoModel      = new FundoModel();
        $cuadrillaModel  = new CuadrillaModel();
        $choferModel     = new ChoferJefeModel();
        $cosechaModel    = new CosechaRegistroModel();

        $fechaHoy = (string)($this->request->getGet('fecha') ?? date('Y-m-d'));
        $filtroRango = (string)($this->request->getGet('filtro_rango') ?? 'hoy');

        $desde = $fechaHoy;
        $hasta = $fechaHoy;

        if ($filtroRango === 'semana') {
            $desde = date('Y-m-d', strtotime('-6 days', strtotime($fechaHoy)));
            $hasta = $fechaHoy;
        } elseif ($filtroRango === 'mes') {
            $desde = date('Y-m-01', strtotime($fechaHoy));
            $hasta = date('Y-m-t', strtotime($fechaHoy));
        } elseif ($filtroRango === 'todos') {
            $desde = '1990-01-01';
            $hasta = '2099-12-31';
        }

        $desdeParam = (string)($this->request->getGet('desde') ?? '');
        $hastaParam = (string)($this->request->getGet('hasta') ?? '');
        if (!empty($desdeParam) && !empty($hastaParam)) {
            $desde = $desdeParam;
            $hasta = $hastaParam;
            $filtroRango = 'rango';
        }

        $registros = $cosechaModel->getDetallePorRango($desde, $hasta);

        $data = [
            'titulo'        => 'Registro Diario de Cosecha · Terreno | ' . (function_exists('brand_name') ? brand_name() : 'ERP Agrícola'),
            'fecha'         => $fechaHoy,
            'filtroRango'   => $filtroRango,
            'desde'         => $desde,
            'hasta'         => $hasta,
            'trabajadores'  => $trabajadorModel->getActivosConRelaciones(),
            'fundos'        => $fundoModel->where('is_active', true)->findAll(),
            'cuadrillas'    => $cuadrillaModel->where('is_active', true)->findAll(),
            'choferes'      => $choferModel->getChoferesConResumen(),
            'registrosDia'  => $registros
        ];

        return view('cosecha/registro', $data);
    }

    /**
     * Almacena transaccionalmente un pesaje individual manual.
     * Calcula bruto, descuento de furgón y líquido del día según modalidad.
     * Guarda auditoría completa en `auditoria_logs`.
     *
     * @return ResponseInterface Redirección con mensaje flash.
     */
    public function guardar(): ResponseInterface
    {
        $usuarioId      = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $trabajadorId   = (int)$this->request->getPost('trabajador_id');
        $fundoId        = (int)($this->request->getPost('fundo_id') ?? 0);
        $nombreFundo    = trim((string)($this->request->getPost('nombre_fundo') ?? ''));
        $fecha          = trim((string)($this->request->getPost('fecha') ?? date('Y-m-d')));
        $fechaDesdeRango= trim((string)($this->request->getPost('fecha_desde_rango') ?? ''));
        $fechaHasta     = trim((string)($this->request->getPost('fecha_hasta') ?? ''));
        $tipoRango      = (string)($this->request->getPost('tipo_rango') ?? 'unico');
        if ($tipoRango === 'rango' && !empty($fechaDesdeRango)) {
            $fecha = $fechaDesdeRango;
        }
        $esRango        = ($tipoRango === 'rango' || $this->request->getPost('es_rango') === '1') && !empty($fechaHasta) && $fechaHasta >= $fecha;
        $excluirDomingos= $this->request->getPost('excluir_domingos') === '1';

        $modalidad      = (string)($this->request->getPost('modalidad') ?? self::MODALIDAD_KILO);
        $kilos          = (float)($this->request->getPost('kilos') ?? 0);
        $dias           = (float)($this->request->getPost('dias_trabajados') ?? 1);
        $montoTrato     = (float)($this->request->getPost('monto_trato') ?? 0);
        $tarifaManual   = $this->request->getPost('tarifa_aplicada');

        $distribucionKilos = (string)($this->request->getPost('distribucion_kilos') ?? 'por_dia');
        $distribucionTrato = (string)($this->request->getPost('distribucion_trato') ?? 'por_dia');

        if ($trabajadorId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Debe seleccionar un cosechador.');
        }

        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->find($trabajadorId);
        if (!$trabajador) {
            return redirect()->back()->withInput()->with('error', 'Cosechador no encontrado.');
        }

        // Tarifa de transporte y descuento de furgón ELIMINADOS: siempre 0.0 (transporte 100% liberado)
        $furgonTarifa = 0.0;

        // Resolver tarifa si no se especificó valor manual
        if ($tarifaManual !== null && $tarifaManual !== '') {
            $tarifa = (float)$tarifaManual;
        } else {
            $tarifa = 0.0;
            if ($modalidad === self::MODALIDAD_KILO) {
                $tarifa = 600.0;
            } elseif ($modalidad === self::MODALIDAD_DIA) {
                $tarifa = 28000.0;
            }
        }

        // Resolución flexible de fundo: no requiere preexistencia ni catálogo maestro obligatorio
        if (!empty($nombreFundo) || $fundoId <= 0) {
            $fundoId = FundoModel::resolverOCrearFundo($nombreFundo, $tarifa);
        }

        // Construir listado de fechas a procesar (permite fechas de cualquier año)
        $listaFechas = [];
        if ($esRango) {
            try {
                $dtCurrent = new \DateTime($fecha);
                $dtEnd     = new \DateTime($fechaHasta);
                while ($dtCurrent <= $dtEnd) {
                    $diaSem = (int)$dtCurrent->format('N'); // 7 = Domingo
                    if (!$excluirDomingos || $diaSem !== 7) {
                        $listaFechas[] = $dtCurrent->format('Y-m-d');
                    }
                    $dtCurrent->modify('+1 day');
                }
            } catch (\Throwable $e) {
                $listaFechas = [$fecha];
            }
        } else {
            $listaFechas = [$fecha];
        }

        if (empty($listaFechas)) {
            $listaFechas = [$fecha];
        }
        $cantDias = count($listaFechas);

        // Distribuir valores según la modalidad
        if ($modalidad === self::MODALIDAD_KILO) {
            $kilosPorDia = ($distribucionKilos === 'total_repartido' && $cantDias > 1)
                ? round($kilos / $cantDias, 2)
                : $kilos;
            $diasPorDia  = 1.0;
            $tratoPorDia = 0.0;
        } elseif ($modalidad === self::MODALIDAD_DIA) {
            $kilosPorDia = 0.0;
            $diasPorDia  = ($dias > 0) ? $dias : 1.0;
            $tratoPorDia = 0.0;
        } elseif ($modalidad === self::MODALIDAD_TRATO) {
            $kilosPorDia = 0.0;
            $diasPorDia  = 1.0;
            $tratoPorDia = ($distribucionTrato === 'total_repartido' && $cantDias > 1)
                ? round($montoTrato / $cantDias, 0)
                : $montoTrato;
        } else {
            $kilosPorDia = 0.0;
            $diasPorDia  = 1.0;
            $tratoPorDia = 0.0;
        }

        $calc = PayrollEngine::calculateDailyRecord($modalidad, $kilosPorDia, $diasPorDia, $tratoPorDia, $tarifa, $furgonTarifa);

        $cosechaModel = new CosechaRegistroModel();
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $totalActualizados = 0;
            $totalInsertados   = 0;

            foreach ($listaFechas as $fec) {
                $registroExistente = $cosechaModel->where([
                    'fecha'         => $fec,
                    'trabajador_id' => $trabajadorId,
                    'fundo_id'      => $fundoId,
                    'is_active'     => true
                ])->first();

                if ($registroExistente) {
                    // Si ya existe y la modalidad previa y nueva son self::MODALIDAD_KILO y es un registro de 1 solo día:
                    if ($cantDias === 1 && $registroExistente['modalidad'] === self::MODALIDAD_KILO && $modalidad === self::MODALIDAD_KILO) {
                        $kilosAnteriores = (float)$registroExistente['kilos'];
                        $kilosTotales    = $kilosAnteriores + $kilosPorDia;
                        $calcAcum = PayrollEngine::calculateDailyRecord(self::MODALIDAD_KILO, $kilosTotales, 1.0, 0.0, $tarifa, 0.0);

                        $updatePayload = [
                            'kilos'            => $kilosTotales,
                            'tarifa_aplicada'  => $tarifa,
                            'pago_bruto'       => $calcAcum['pago_bruto'],
                            'descuento_furgon' => 0.0,
                            'liquido_dia'      => $calcAcum['liquido_dia']
                        ];
                        $cosechaModel->update($registroExistente['id_registro'], $updatePayload);

                        AuditoriaLogModel::log(
                            'cosecha_registros', 
                            (int)$registroExistente['id_registro'], 
                            'UPDATE', 
                            ['kilos' => $kilosAnteriores, 'liquido_dia' => $registroExistente['liquido_dia']],
                            array_merge($updatePayload, [
                                'kilos_agregados' => $kilosPorDia,
                                'operador'        => session()->get('username') ?? 'operario'
                            ]),
                            $usuarioId
                        );
                        $totalActualizados++;
                    } else {
                        // La modalidad cambió o se sobreescribe el día/rango con la nueva configuración:
                        $updatePayload = [
                            'modalidad'        => $modalidad,
                            'kilos'            => $kilosPorDia,
                            'dias_trabajados'  => $diasPorDia,
                            'monto_trato'      => $tratoPorDia,
                            'tarifa_aplicada'  => $tarifa,
                            'pago_bruto'       => $calc['pago_bruto'],
                            'descuento_furgon' => 0.0,
                            'liquido_dia'      => $calc['liquido_dia'],
                            'chofer_id'        => $trabajador['chofer_habitual_id'] ?? null,
                            'cuadrilla_id'     => $trabajador['cuadrilla_habitual_id'] ?? null,
                            'origen_ingreso'   => 'manual',
                            'is_active'        => true
                        ];
                        $cosechaModel->update($registroExistente['id_registro'], $updatePayload);

                        AuditoriaLogModel::log(
                            'cosecha_registros',
                            (int)$registroExistente['id_registro'],
                            'UPDATE',
                            ['modalidad' => $registroExistente['modalidad'], 'liquido_dia' => $registroExistente['liquido_dia']],
                            $updatePayload,
                            $usuarioId
                        );
                        $totalActualizados++;
                    }
                } else {
                    // Inserción normal para la fecha
                    $insertPayload = [
                        'fecha'                 => $fec,
                        'trabajador_id'         => $trabajadorId,
                        'fundo_id'              => $fundoId,
                        'cuadrilla_id'          => $trabajador['cuadrilla_habitual_id'] ?? null,
                        'chofer_id'             => $trabajador['chofer_habitual_id'] ?? null,
                        'modalidad'             => $modalidad,
                        'kilos'                 => $kilosPorDia,
                        'dias_trabajados'       => $diasPorDia,
                        'monto_trato'           => $tratoPorDia,
                        'tarifa_aplicada'       => $tarifa,
                        'pago_bruto'            => $calc['pago_bruto'],
                        'descuento_furgon'      => 0.0,
                        'liquido_dia'           => $calc['liquido_dia'],
                        'origen_ingreso'        => 'manual',
                        'creado_por_usuario_id' => $usuarioId,
                        'is_active'             => true
                    ];
                    $cosechaModel->insert($insertPayload);
                    $nuevoId = (int)$cosechaModel->getInsertID();

                    AuditoriaLogModel::log(
                        'cosecha_registros', 
                        $nuevoId, 
                        'INSERT', 
                        null, 
                        $insertPayload,
                        $usuarioId
                    );
                    $totalInsertados++;
                }
            }

            $db->transCommit();

            if ($cantDias === 1) {
                if ($totalActualizados > 0 && ($modalidad === self::MODALIDAD_KILO) && ($calc['kilos'] > 0)) {
                    $msg = "Se sumaron {$kilosPorDia} kg al registro existente de {$trabajador['nombre_completo']}.";
                } elseif ($totalActualizados > 0) {
                    $msg = "Se actualizó el registro de faena para {$trabajador['nombre_completo']} ({$fecha}, {$modalidad}).";
                } else {
                    $msg = "Pesaje registrado exitosamente para {$trabajador['nombre_completo']} ({$fecha}, {$modalidad}).";
                }
                return redirect()->to(base_url('/cosecha/registro?fecha=' . $fecha))->with('success', $msg);
            }

            $msg = "Se registraron/actualizaron exitosamente {$cantDias} jornadas de faena para {$trabajador['nombre_completo']} ({$modalidad}) entre el {$fecha} y el {$fechaHasta} ({$totalInsertados} nuevas, {$totalActualizados} actualizadas).";
            return redirect()->to(base_url("/cosecha/registro?fecha={$fecha}&filtro_rango=todos"))->with('success', $msg);

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al registrar faena: ' . $e->getMessage());
        }
    }

    /**
     * Guarda un lote verificado de pesajes provenientes de la planilla escaneada.
     * Itera por los trabajadores verificados en el formulario side-by-side y aplica
     * la lógica de cálculo financiero antes de insertar en la nómina.
     *
     * @return ResponseInterface Redirección al registro diario con el resumen del lote.
     */
    public function guardarLoteScan(): ResponseInterface
    {
        $usuarioId   = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $fundoId     = (int)($this->request->getPost('fundo_id') ?? 0);
        $nombreFundo = trim((string)($this->request->getPost('nombre_fundo') ?? ''));
        $fecha       = trim((string)($this->request->getPost('fecha') ?? date('Y-m-d')));
        $tipoRango   = (string)($this->request->getPost('tipo_rango') ?? 'unico');
        $fechaDesde  = trim((string)($this->request->getPost('fecha_desde') ?? $fecha));
        $fechaHasta  = trim((string)($this->request->getPost('fecha_hasta') ?? $fecha));
        $excluirDomingos   = $this->request->getPost('excluir_domingos') === '1' || $this->request->getPost('excluir_domingos') === 'true';
        $distribucionRango = (string)($this->request->getPost('distribucion_rango') ?? 'total_repartido');
        $tarifaSugerida    = (float)($this->request->getPost('tarifa_sugerida') ?? 0);
        $filas             = $this->request->getPost('filas');

        if (empty($filas) || !is_array($filas)) {
            return redirect()->to(base_url('/cosecha/scan'))
                ->with('error', 'No se recibieron filas válidas para procesar el lote.');
        }

        if (!empty($nombreFundo) || $fundoId <= 0) {
            $fundoId = FundoModel::resolverOCrearFundo($nombreFundo, ($tarifaSugerida > 0 ? $tarifaSugerida : 600.0));
        }

        $fundoModel = new FundoModel();
        $fundo = $fundoModel->find($fundoId);
        $tarifaKiloBase = $tarifaSugerida > 0 ? $tarifaSugerida : (float)($fundo['tarifa_kilo_base'] ?? 600);

        // Construir listado de fechas a procesar (permite fechas de cualquier año y rangos)
        $esRango = ($tipoRango === 'rango') && !empty($fechaHasta) && $fechaHasta >= $fechaDesde;
        $listaFechas = [];
        if ($esRango) {
            try {
                $dtCurrent = new \DateTime($fechaDesde);
                $dtEnd     = new \DateTime($fechaHasta);
                while ($dtCurrent <= $dtEnd) {
                    $diaSem = (int)$dtCurrent->format('N'); // 7 = Domingo
                    if (!$excluirDomingos || $diaSem !== 7) {
                        $listaFechas[] = $dtCurrent->format('Y-m-d');
                    }
                    $dtCurrent->modify('+1 day');
                }
            } catch (\Throwable $e) {
                $listaFechas = [$fechaDesde];
            }
        } else {
            $listaFechas = [$fecha];
        }

        if (empty($listaFechas)) {
            $listaFechas = [$fecha];
        }
        $cantDias = count($listaFechas);

        $trabajadorModel = new TrabajadorModel();
        $todosTrabajadores = $trabajadorModel->findAll();
        $mapTrabajadores = array_column($todosTrabajadores, null, 'id_trabajador');

        $cosechaModel = new CosechaRegistroModel();
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // 1. Recolectar todas las fechas involucradas en el lote
            $fechasInvolucradas = [];
            foreach ($filas as $item) {
                if ((isset($item['incluir']) ? (int)$item['incluir'] : 1) === 0) {
                    continue;
                }
                if (!empty($item['detalle_dias_json'])) {
                    $decoded = json_decode($item['detalle_dias_json'], true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $dd) {
                            if (!empty($dd['fecha'])) {
                                $fechasInvolucradas[$dd['fecha']] = true;
                            }
                        }
                    }
                } elseif (!empty($item['fecha'])) {
                    $fechasInvolucradas[$item['fecha']] = true;
                } else {
                    foreach ($listaFechas as $fec) {
                        $fechasInvolucradas[$fec] = true;
                    }
                }
            }

            if (empty($fechasInvolucradas)) {
                $fechasInvolucradas[$fecha] = true;
            }

            // 2. Pre-cargar en memoria todos los registros existentes para las fechas y el fundo (evita miles de queries N+1)
            $fechasLista = array_keys($fechasInvolucradas);
            $registrosExistentesRaw = $cosechaModel
                ->whereIn('fecha', $fechasLista)
                ->where('fundo_id', $fundoId)
                ->where('is_active', true)
                ->findAll();

            $mapExistentes = [];
            foreach ($registrosExistentesRaw as $r) {
                $k = $r['fecha'] . '_' . $r['trabajador_id'] . '_' . $r['fundo_id'];
                $mapExistentes[$k] = $r;
            }

            // 3. Procesar las filas acumulando operaciones para inserción / actualización en masa
            $batchInsert = [];
            $batchUpdate = [];
            $insertados = 0;
            $actualizados = 0;
            $excluidos = 0;
            $kilosTotales = 0.0;

            foreach ($filas as $item) {
                $incluir = isset($item['incluir']) ? (int)$item['incluir'] : 1;
                $trabajadorId = (int)($item['trabajador_id'] ?? 0);
                $modalidad    = (string)($item['modalidad'] ?? self::MODALIDAD_KILO);
                $kilos        = (float)($item['kilos'] ?? 0);
                $dias         = (float)($item['dias_trabajados'] ?? 0);
                $trato        = (float)($item['monto_trato'] ?? 0);

                if ($incluir === 0) {
                    $excluidos++;
                    continue;
                }

                // Si no tiene ID asignado, auto-resolver o crear en catálogo
                if ($trabajadorId <= 0) {
                    $nombreFila = trim((string)($item['nombre'] ?? ''));
                    $rutFila    = trim((string)($item['rut'] ?? ''));
                    if (!empty($nombreFila)) {
                        $trabajadorId = TrabajadorModel::resolverOCrearTrabajador($nombreFila, $rutFila ?: null, null, $modalidad);
                    }
                }

                if ($trabajadorId <= 0) {
                    $excluidos++;
                    continue;
                }

                if ($modalidad === self::MODALIDAD_KILO && $kilos <= 0 && empty($item['detalle_dias_json'])) {
                    $excluidos++;
                    continue;
                }

                $trabajador = $mapTrabajadores[$trabajadorId] ?? null;
                if (!$trabajador) {
                    $trabajador = $trabajadorModel->find($trabajadorId);
                    if ($trabajador) {
                        $mapTrabajadores[$trabajadorId] = $trabajador;
                    } else {
                        $excluidos++;
                        continue;
                    }
                }

                // CASO A: Matriz multi-día (cuando vienen jornadas por fecha específica desde la planilla)
                $detalleDias = [];
                if (!empty($item['detalle_dias_json'])) {
                    $decoded = json_decode($item['detalle_dias_json'], true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $detalleDias = $decoded;
                    }
                }

                if (!empty($detalleDias)) {
                    foreach ($detalleDias as $dd) {
                        $fecDia = $dd['fecha'] ?? null;
                        if (!$fecDia) continue;
                        $valDia = (float)($dd['valor'] ?? 0);
                        $diasDia = (float)($dd['dias'] ?? 1.0);
                        if ($diasDia <= 0 && $valDia <= 0) continue;

                        $tarifaDia = $valDia;
                        $calcDia = PayrollEngine::calculateDailyRecord(self::MODALIDAD_DIA, 0.0, $diasDia, 0.0, $tarifaDia, 0.0);
                        $keyExist = $fecDia . '_' . $trabajadorId . '_' . $fundoId;

                        if (isset($mapExistentes[$keyExist])) {
                            $exId = (int)$mapExistentes[$keyExist]['id_registro'];
                            $batchUpdate[] = [
                                'id_registro'      => $exId,
                                'modalidad'        => self::MODALIDAD_DIA,
                                'kilos'            => 0.0,
                                'dias_trabajados'  => $diasDia,
                                'monto_trato'      => 0.0,
                                'tarifa_aplicada'  => $tarifaDia,
                                'pago_bruto'       => $calcDia['pago_bruto'],
                                'descuento_furgon' => 0.0,
                                'liquido_dia'      => $calcDia['liquido_dia'],
                                'origen_ingreso'   => 'excel_import'
                            ];
                            $actualizados++;
                        } else {
                            $regNuevo = [
                                'fecha'                 => $fecDia,
                                'trabajador_id'         => $trabajadorId,
                                'fundo_id'              => $fundoId,
                                'cuadrilla_id'          => $trabajador['cuadrilla_habitual_id'] ?? null,
                                'chofer_id'             => $trabajador['chofer_habitual_id'] ?? null,
                                'modalidad'             => self::MODALIDAD_DIA,
                                'kilos'                 => 0.0,
                                'dias_trabajados'       => $diasDia,
                                'monto_trato'           => 0.0,
                                'tarifa_aplicada'       => $tarifaDia,
                                'pago_bruto'            => $calcDia['pago_bruto'],
                                'descuento_furgon'      => 0.0,
                                'liquido_dia'           => $calcDia['liquido_dia'],
                                'origen_ingreso'        => 'excel_import',
                                'creado_por_usuario_id' => $usuarioId,
                                'is_active'             => true
                            ];
                            $batchInsert[] = $regNuevo;
                            $mapExistentes[$keyExist] = $regNuevo;
                            $insertados++;
                        }
                    }
                    continue;
                }

                // CASO B: Filas tabulares estándar
                // Resolver tarifa de la fila
                if (isset($item['tarifa_aplicada']) && $item['tarifa_aplicada'] !== '' && (float)$item['tarifa_aplicada'] > 0) {
                    $tarifaFila = (float)$item['tarifa_aplicada'];
                } elseif ($modalidad === self::MODALIDAD_DIA) {
                    $tarifaFila = $tarifaSugerida > 0 ? $tarifaSugerida : 30000.0;
                } else {
                    $tarifaFila = $tarifaKiloBase;
                }

                // Si la fila tiene su propia fecha específica, procesarla sólo en esa fecha (no duplicar en el rango)
                if (!empty($item['fecha'])) {
                    $fechasFila = [$item['fecha']];
                    $kilosPorDia = $kilos;
                    $diasPorDia  = 0.0;
                    if ($dias > 0) {
                        $diasPorDia = $dias;
                    } elseif ($modalidad === self::MODALIDAD_DIA) {
                        $diasPorDia = 1.0;
                    }
                    $tratoPorDia = $trato;
                } else {
                    $fechasFila = $listaFechas;
                    if ($modalidad === self::MODALIDAD_KILO) {
                        $kilosPorDia = ($distribucionRango === 'total_repartido' && $cantDias > 1)
                            ? round($kilos / $cantDias, 2)
                            : $kilos;
                        $diasPorDia  = 0.0;
                        $tratoPorDia = 0.0;
                    } elseif ($modalidad === self::MODALIDAD_DIA) {
                        $kilosPorDia = 0.0;
                        $diasPorDia  = ($dias > 0) ? $dias : 1.0;
                        $tratoPorDia = 0.0;
                    } elseif ($modalidad === self::MODALIDAD_TRATO) {
                        $kilosPorDia = 0.0;
                        $diasPorDia  = 1.0;
                        $tratoPorDia = ($distribucionRango === 'total_repartido' && $cantDias > 1)
                            ? round($trato / $cantDias, 0)
                            : $trato;
                    } else {
                        $kilosPorDia = $kilos;
                        $diasPorDia  = 0.0;
                        $tratoPorDia = 0.0;
                    }
                }

                $calc = PayrollEngine::calculateDailyRecord($modalidad, $kilosPorDia, $diasPorDia, $tratoPorDia, $tarifaFila, 0.0);

                foreach ($fechasFila as $fec) {
                    $keyExist = $fec . '_' . $trabajadorId . '_' . $fundoId;

                    if (isset($mapExistentes[$keyExist])) {
                        $exRec = $mapExistentes[$keyExist];
                        $exId = (int)($exRec['id_registro'] ?? 0);

                        // Si ya existe registro de pesaje en el mismo día y ambos son Por kilo, acumula pesajes (ej: pesaje 1 + pesaje 2)
                        if ($modalidad === self::MODALIDAD_KILO && ($exRec['modalidad'] ?? '') === self::MODALIDAD_KILO) {
                            $kilosNuevos = (float)($exRec['kilos'] ?? 0) + $kilosPorDia;
                            $calcAcum = PayrollEngine::calculateDailyRecord(self::MODALIDAD_KILO, $kilosNuevos, 0, 0, $tarifaFila, 0.0);
                            if ($exId > 0) {
                                $batchUpdate[] = [
                                    'id_registro'     => $exId,
                                    'kilos'           => $kilosNuevos,
                                    'tarifa_aplicada' => $tarifaFila,
                                    'pago_bruto'      => $calcAcum['pago_bruto'],
                                    'liquido_dia'     => $calcAcum['liquido_dia'],
                                    'origen_ingreso'  => 'excel_import'
                                ];
                            }
                            $mapExistentes[$keyExist]['kilos'] = $kilosNuevos;
                            $actualizados++;
                        } else {
                            if ($exId > 0) {
                                $batchUpdate[] = [
                                    'id_registro'      => $exId,
                                    'modalidad'        => $modalidad,
                                    'kilos'            => $kilosPorDia,
                                    'dias_trabajados'  => $diasPorDia,
                                    'monto_trato'      => $tratoPorDia,
                                    'tarifa_aplicada'  => $tarifaFila,
                                    'pago_bruto'       => $calc['pago_bruto'],
                                    'descuento_furgon' => 0.0,
                                    'liquido_dia'      => $calc['liquido_dia'],
                                    'origen_ingreso'   => 'excel_import'
                                ];
                            }
                            $actualizados++;
                        }
                    } else {
                        $regNuevo = [
                            'fecha'                 => $fec,
                            'trabajador_id'         => $trabajadorId,
                            'fundo_id'              => $fundoId,
                            'cuadrilla_id'          => $trabajador['cuadrilla_habitual_id'] ?? null,
                            'chofer_id'             => $trabajador['chofer_habitual_id'] ?? null,
                            'modalidad'             => $modalidad,
                            'kilos'                 => $kilosPorDia,
                            'dias_trabajados'       => $diasPorDia,
                            'monto_trato'           => $tratoPorDia,
                            'tarifa_aplicada'       => $tarifaFila,
                            'pago_bruto'            => $calc['pago_bruto'],
                            'descuento_furgon'      => 0.0,
                            'liquido_dia'           => $calc['liquido_dia'],
                            'origen_ingreso'        => 'excel_import',
                            'creado_por_usuario_id' => $usuarioId,
                            'is_active'             => true
                        ];
                        $batchInsert[] = $regNuevo;
                        $mapExistentes[$keyExist] = $regNuevo;
                        $insertados++;
                    }

                    if ($modalidad === self::MODALIDAD_KILO) {
                        $kilosTotales += $kilosPorDia;
                    }
                }
            }

            // 4. Ejecución masiva atómica por chunks (soporta 1.000 a 5.000+ registros sin timeout ni degradación)
            if (!empty($batchInsert)) {
                foreach (array_chunk($batchInsert, 500) as $chunk) {
                    $cosechaModel->insertBatch($chunk);
                }
            }

            if (!empty($batchUpdate)) {
                $validUpdates = array_filter($batchUpdate, fn($u) => !empty($u['id_registro']));
                if (!empty($validUpdates)) {
                    foreach (array_chunk($validUpdates, 500) as $chunk) {
                        $cosechaModel->updateBatch($chunk, 'id_registro');
                    }
                }
            }

            // 5. Auditoría consolidada del lote de importación
            AuditoriaLogModel::log(
                'cosecha_registros',
                0,
                'INSERT',
                null,
                [
                    'tipo_operacion' => 'IMPORT_EXCEL_BATCH',
                    'insertados'    => $insertados,
                    'actualizados'  => $actualizados,
                    'excluidos'     => $excluidos,
                    'kilos_totales' => $kilosTotales,
                    'total_filas'   => count($filas),
                    'fundo_id'      => $fundoId,
                    'fechas'        => $fechasLista
                ],
                $usuarioId
            );

            $db->transCommit();
            $periodoTexto = ($cantDias > 1) ? "en el período {$fechaDesde} al {$fechaHasta} ({$cantDias} jornadas)" : "para la fecha {$fecha}";
            $msg = "Lote importado con éxito {$periodoTexto}: {$insertados} pesajes nuevos, {$actualizados} actualizados (" . number_format($kilosTotales, 1, ',', '.') . " kg consolidados a la nómina).";
            if ($excluidos > 0) {
                $msg .= " Se excluyeron {$excluidos} filas desmarcadas o con inconsistencias.";
            }

            $redirUrl = ($cantDias > 1) 
                ? base_url("/cosecha/registro?fecha={$fechaDesde}&filtro_rango=todos")
                : base_url("/cosecha/registro?fecha={$fecha}");

            return redirect()->to($redirUrl)->with('success', $msg);
        } catch (\Exception $e) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al guardar el lote escaneado: ' . $e->getMessage());
        }
    }

    /**
     * Descarga la Plantilla Oficial de Captura de Cosecha para Fundos en Excel (.xlsx) (HU-11 / RF-16).
     *
     * Permite a los fundos mandantes o encargados de báscula completar los pesajes de terreno
     * en un formato pre-formateado con fórmulas y cosechadores activos, listo para auto-carga.
     *
     * @return ResponseInterface
     */
    public function descargarPlantillaFundo(): ResponseInterface
    {
        $fundoId = (int)($this->request->getGet('fundo_id') ?? 0);
        $fecha   = (string)($this->request->getGet('fecha') ?? date('Y-m-d'));

        $res = ExcelExportEngine::generarPlantillaCapturaFundo($fundoId, $fecha);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $res['filename'] . '"')
            ->setBody($res['content']);
    }

    /**
     * Devuelve en formato JSON los integrantes activos asignados a un Chofer específico.
     * Útil para refrescos asíncronos y precarga ágil de cuadrículas de pesaje.
     *
     * @param int $choferId ID del chofer
     * @return ResponseInterface JSON con array de integrantes
     */
    public function integrantesChofer(int $choferId): ResponseInterface
    {
        $trabajadorModel = new TrabajadorModel();
        $integrantes = $trabajadorModel->where('chofer_habitual_id', $choferId)
                                      ->where('is_active', true)
                                      ->orderBy('nombre_completo', 'ASC')
                                      ->findAll();

        return $this->response->setJSON([
            'status'      => 'success',
            'chofer_id'   => $choferId,
            'total'       => count($integrantes),
            'integrantes' => array_map(function($t) {
                return [
                    'id'                 => (int)$t['id_trabajador'],
                    'id_trabajador'      => (int)$t['id_trabajador'],
                    'nombre'             => $t['nombre_completo'],
                    'nombre_completo'    => $t['nombre_completo'],
                    'rut'                => $t['rut'],
                    'modalidad'          => $t['modalidad_habitual'] ?? self::MODALIDAD_KILO,
                    'modalidad_habitual' => $t['modalidad_habitual'] ?? self::MODALIDAD_KILO,
                    'chofer_id'          => (int)($t['chofer_habitual_id'] ?? 0),
                    'chofer_habitual_id' => (int)($t['chofer_habitual_id'] ?? 0)
                ];
            }, $integrantes)
        ]);
    }

    /**
     * Almacena transaccionalmente un lote masivo de pesajes para los integrantes de un chofer/furgón.
     * Permite al supervisor en terreno registrar a toda la cuadrilla en una sola acción atómica sin errores.
     * Soporta modalidades mixtas por cosechador: Por kilo (kg), Por día (jornada) y A trato (pesos).
     *
     * @return ResponseInterface Redirección con mensaje flash
     */
    public function guardarLoteChofer(): ResponseInterface
    {
        $fecha = (string)($this->request->getPost('fecha') ?? date('Y-m-d'));
        $choferId = (int)$this->request->getPost('chofer_id');
        $nombreFundo = trim((string)($this->request->getPost('nombre_fundo') ?? ''));
        $fundoId = (int)($this->request->getPost('fundo_id') ?? 0);
        $tarifaKiloInput = $this->request->getPost('tarifa_kilo');
        $tarifaDiaInput = $this->request->getPost('tarifa_dia');
        $tarifaLegacyInput = $this->request->getPost('tarifa_aplicada');
        $pesajes = (array)$this->request->getPost('pesajes');

        if (empty($pesajes)) {
            return redirect()->back()->withInput()->with('error', 'No se enviaron pesajes para procesar.');
        }

        $tarifaBaseKilo = ($tarifaKiloInput !== null && $tarifaKiloInput !== '') 
            ? (float)$tarifaKiloInput 
            : (($tarifaLegacyInput !== null && $tarifaLegacyInput !== '') ? (float)$tarifaLegacyInput : 700.0);

        $tarifaBaseDia = ($tarifaDiaInput !== null && $tarifaDiaInput !== '') 
            ? (float)$tarifaDiaInput 
            : 30000.0;

        if (!empty($nombreFundo) || $fundoId <= 0) {
            $fundoId = FundoModel::resolverOCrearFundo($nombreFundo, $tarifaBaseKilo);
        }

        $choferModel = new ChoferJefeModel();
        $chofer = $choferModel->find($choferId);
        $nombreChofer = $chofer ? $chofer['nombre_completo'] : "Chofer #{$choferId}";

        $trabajadorModel = new TrabajadorModel();
        $cosechaModel = new CosechaRegistroModel();
        $db = \Config\Database::connect();
        $db->transBegin();

        $guardados = 0;
        $totalKilosLote = 0.0;
        $totalDiasLote = 0.0;
        $totalMontoLote = 0.0;

        try {
            foreach ($pesajes as $p) {
                $incluido = !empty($p['incluido']);
                $trabajadorId = isset($p['trabajador_id']) ? (int)$p['trabajador_id'] : 0;

                if (!$incluido || $trabajadorId <= 0) {
                    continue;
                }

                $trabajador = $trabajadorModel->find($trabajadorId);
                if (!$trabajador) {
                    continue;
                }

                $modalidad = trim((string)($p['modalidad'] ?? self::MODALIDAD_KILO));
                if (mb_strtolower($modalidad, 'UTF-8') === 'por dia' || mb_strtolower($modalidad, 'UTF-8') === 'por día' || mb_strtolower($modalidad, 'UTF-8') === 'dia' || mb_strtolower($modalidad, 'UTF-8') === 'día') {
                    $modalidad = self::MODALIDAD_DIA;
                }
                if (!in_array($modalidad, [self::MODALIDAD_KILO, self::MODALIDAD_DIA, self::MODALIDAD_TRATO], true)) {
                    $modalidad = self::MODALIDAD_KILO;
                }

                $kilos = 0.0;
                $diasTrabajados = 0.0;
                $montoTrato = 0.0;
                $tarifaAplicada = 0.0;

                if ($modalidad === self::MODALIDAD_KILO) {
                    $kilos = isset($p['kilos']) ? (float)$p['kilos'] : 0.0;
                    $diasTrabajados = 1.0;
                    $tarifaAplicada = (isset($p['tarifa_aplicada']) && $p['tarifa_aplicada'] !== '') 
                        ? (float)$p['tarifa_aplicada'] 
                        : $tarifaBaseKilo;

                    if ($kilos <= 0) {
                        continue;
                    }
                } elseif ($modalidad === self::MODALIDAD_DIA) {
                    $diasTrabajados = isset($p['dias_trabajados']) ? (float)$p['dias_trabajados'] : 1.0;
                    $tarifaAplicada = (isset($p['tarifa_aplicada']) && $p['tarifa_aplicada'] !== '') 
                        ? (float)$p['tarifa_aplicada'] 
                        : $tarifaBaseDia;

                    if ($diasTrabajados <= 0) {
                        continue;
                    }
                } elseif ($modalidad === self::MODALIDAD_TRATO) {
                    $montoTrato = isset($p['monto_trato']) ? (float)$p['monto_trato'] : 0.0;
                    $tarifaAplicada = 0.0;

                    if ($montoTrato <= 0) {
                        continue;
                    }
                }

                $calc = PayrollEngine::calculateDailyRecord(
                    $modalidad, 
                    $kilos, 
                    $diasTrabajados, 
                    $montoTrato, 
                    $tarifaAplicada, 
                    0.0
                );

                // Verificar si ya existe pesaje activo para este trabajador, fecha y predio
                $existente = $cosechaModel->where([
                    'fecha'         => $fecha,
                    'trabajador_id' => $trabajadorId,
                    'fundo_id'      => $fundoId,
                    'is_active'     => true
                ])->first();

                if ($existente && $existente['modalidad'] === self::MODALIDAD_KILO && $modalidad === self::MODALIDAD_KILO) {
                    $kilosAnteriores = (float)$existente['kilos'];
                    $kilosTotales = $kilosAnteriores + $kilos;
                    $calcAcum = PayrollEngine::calculateDailyRecord(self::MODALIDAD_KILO, $kilosTotales, 1.0, 0, $tarifaAplicada, 0.0);

                    $updateData = [
                        'kilos'            => $kilosTotales,
                        'tarifa_aplicada'  => $tarifaAplicada,
                        'pago_bruto'       => $calcAcum['pago_bruto'],
                        'descuento_furgon' => 0.0,
                        'liquido_dia'      => $calcAcum['liquido_dia'],
                        'chofer_id'        => $choferId ?: ($trabajador['chofer_habitual_id'] ?? null)
                    ];
                    $cosechaModel->update($existente['id_registro'], $updateData);
                    AuditoriaLogModel::log(
                        'cosecha_registros',
                        (int)$existente['id_registro'],
                        'UPDATE',
                        ['kilos' => $kilosAnteriores],
                        array_merge($updateData, ['kilos_sumados' => $kilos, 'origen' => 'lote_chofer'])
                    );
                } elseif ($existente) {
                    $updateData = [
                        'modalidad'        => $modalidad,
                        'kilos'            => $kilos,
                        'dias_trabajados'  => $diasTrabajados,
                        'monto_trato'      => $montoTrato,
                        'tarifa_aplicada'  => $tarifaAplicada,
                        'pago_bruto'       => $calc['pago_bruto'],
                        'descuento_furgon' => 0.0,
                        'liquido_dia'      => $calc['liquido_dia'],
                        'chofer_id'        => $choferId ?: ($trabajador['chofer_habitual_id'] ?? null)
                    ];
                    $cosechaModel->update($existente['id_registro'], $updateData);
                    AuditoriaLogModel::log(
                        'cosecha_registros',
                        (int)$existente['id_registro'],
                        'UPDATE',
                        ['modalidad' => $existente['modalidad']],
                        array_merge($updateData, ['origen' => 'lote_chofer'])
                    );
                } else {
                    $insertData = [
                        'fecha'            => $fecha,
                        'trabajador_id'    => $trabajadorId,
                        'fundo_id'         => $fundoId,
                        'cuadrilla_id'     => $trabajador['cuadrilla_habitual_id'] ?? null,
                        'chofer_id'        => $choferId ?: ($trabajador['chofer_habitual_id'] ?? null),
                        'modalidad'        => $modalidad,
                        'kilos'            => $kilos,
                        'dias_trabajados'  => $diasTrabajados,
                        'monto_trato'      => $montoTrato,
                        'tarifa_aplicada'  => $tarifaAplicada,
                        'pago_bruto'       => $calc['pago_bruto'],
                        'descuento_furgon' => 0.0,
                        'liquido_dia'      => $calc['liquido_dia'],
                        'origen_ingreso'   => 'manual',
                        'is_active'        => true
                    ];
                    $nuevoId = (int)$cosechaModel->insert($insertData);
                    AuditoriaLogModel::log('cosecha_registros', $nuevoId, 'INSERT', null, $insertData);
                }

                $guardados++;
                if ($modalidad === self::MODALIDAD_KILO) {
                    $totalKilosLote += $kilos;
                } elseif ($modalidad === self::MODALIDAD_DIA) {
                    $totalDiasLote += $diasTrabajados;
                }
                $totalMontoLote += $calc['liquido_dia'];
            }

            if ($guardados === 0) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'No se registró ningún pesaje. Verifique que al menos un cosechador esté marcado con producción válida (kilos > 0, jornada > 0 o monto a trato > 0).');
            }

            $db->transCommit();

            $resumen = [];
            if ($totalKilosLote > 0) {
                $resumen[] = number_format($totalKilosLote, 1, ',', '.') . ' kg';
            }
            if ($totalDiasLote > 0) {
                $resumen[] = number_format($totalDiasLote, 1, ',', '.') . ' día(s)';
            }
            $resumen[] = '$' . number_format($totalMontoLote, 0, ',', '.') . ' a pagar';
            $resumenTxt = implode(' · ', $resumen);

            return redirect()->to(base_url('/cosecha/registro?fecha=' . $fecha))
                ->with('success', "¡Registro por lote exitoso! Se guardaron {$guardados} registros para el furgón de {$nombreChofer} ({$resumenTxt}).");

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Error al procesar el lote de pesajes: ' . $e->getMessage());
        }
    }

    /**
     * Eliminación de un registro de cosecha individual mediante Soft Delete (HU-Seguridad).
     * No borra físicamente el registro de la base de datos para preservar auditoría e integridad.
     */
    public function eliminar(int $id): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $cosechaModel = new CosechaRegistroModel();
        $registro = $cosechaModel->find($id);

        if (!$registro) {
            return redirect()->back()->with('error', 'El registro de pesaje no existe.');
        }

        // Soft delete: marcar como inactivo en la base de datos
        $cosechaModel->update($id, ['is_active' => false]);

        AuditoriaLogModel::log(
            'cosecha_registros',
            $id,
            'DEACTIVATE',
            $registro,
            ['is_active' => false],
            $usuarioId
        );

        $fecha = $registro['fecha'] ?? date('Y-m-d');
        $filtroRango = (string)($this->request->getGet('filtro_rango') ?? '');
        $rangoParam = ($filtroRango !== '' && $filtroRango !== 'hoy') ? "&filtro_rango={$filtroRango}" : '';
        return redirect()->to(base_url("/cosecha/registro?fecha={$fecha}{$rangoParam}"))
            ->with('success', 'Registro de cosecha eliminado correctamente (resguardado en base de datos para trazabilidad y auditoría).');
    }

    /**
     * Eliminación masiva de registros de cosecha seleccionados mediante Soft Delete.
     * Permite seleccionar varios o todos los registros y eliminarlos en conjunto sin borrar la base de datos.
     * También soporta limpieza de lotes importados de Excel mediante el parámetro 'eliminar_lote_excel'.
     */
    public function eliminarMasivo(): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $ids = $this->request->getPost('ids');
        $fecha = (string)($this->request->getPost('fecha') ?? date('Y-m-d'));
        $filtroRango = (string)($this->request->getPost('filtro_rango') ?? 'hoy');
        $eliminarLoteExcel = $this->request->getPost('eliminar_lote_excel') === '1';

        $cosechaModel = new CosechaRegistroModel();
        $db = \Config\Database::connect();

        // Opción de limpieza rápida para importaciones erróneas de Excel
        if ($eliminarLoteExcel) {
            $db->transBegin();
            try {
                $regsExcel = $cosechaModel->where('origen_ingreso', 'excel_import')->where('is_active', true)->findAll();
                $totalEliminados = count($regsExcel);
                foreach ($regsExcel as $r) {
                    $cosechaModel->update($r['id_registro'], ['is_active' => false]);
                }
                AuditoriaLogModel::log('cosecha_registros', 0, 'DEACTIVATE', null, ['accion' => 'limpieza_lote_excel', 'total' => $totalEliminados], $usuarioId);
                $db->transCommit();
                return redirect()->to(base_url("/cosecha/registro?fecha={$fecha}&filtro_rango=todos"))
                    ->with('success', "Se eliminaron {$totalEliminados} registros importados desde Excel exitosamente.");
            } catch (\Throwable $e) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Error al eliminar lote Excel: ' . $e->getMessage());
            }
        }

        if (empty($ids) || !is_array($ids)) {
            return redirect()->back()->with('error', 'No se seleccionó ningún registro para eliminar.');
        }

        $db->transBegin();
        try {
            $totalEliminados = 0;
            foreach ($ids as $idStr) {
                $id = (int)$idStr;
                if ($id <= 0) continue;

                $registro = $cosechaModel->find($id);
                if ($registro && ($registro['is_active'] ?? true)) {
                    $cosechaModel->update($id, ['is_active' => false]);
                    AuditoriaLogModel::log(
                        'cosecha_registros',
                        $id,
                        'DEACTIVATE',
                        $registro,
                        ['is_active' => false],
                        $usuarioId
                    );
                    $totalEliminados++;
                }
            }

            $db->transCommit();

            $rangoParam = ($filtroRango !== '' && $filtroRango !== 'hoy') ? "&filtro_rango={$filtroRango}" : '';
            return redirect()->to(base_url("/cosecha/registro?fecha={$fecha}{$rangoParam}"))
                ->with('success', "Se eliminaron {$totalEliminados} registros de cosecha exitosamente (resguardados en base de datos sin pérdida de información histórica).");

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Error al eliminar registros masivos: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        }
    }
}
