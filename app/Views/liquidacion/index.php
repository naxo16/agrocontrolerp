<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$conSaldoCount = 0;
$conProduccionCount = 0;
$conAlertaCount = 0;
$cuadrillasUnicas = [];
$choferesUnicos = [];

foreach ($filas as $f) {
    if ((float)$f['liquido'] > 0) $conSaldoCount++;
    elseif ((float)$f['liquido'] < 0) $conAlertaCount++;

    if ((float)$f['kilos'] > 0 || (float)$f['dias'] > 0) $conProduccionCount++;

    if (!empty($f['cuadrilla']) && $f['cuadrilla'] !== 'Sin asignar') {
        $cuadrillasUnicas[$f['cuadrilla']] = true;
    }
    if (!empty($f['chofer']) && $f['chofer'] !== 'Sin chofer') {
        $choferesUnicos[$f['chofer']] = true;
    }
}
ksort($cuadrillasUnicas);
ksort($choferesUnicos);
?>
<div class="container-fluid px-4">
    <!-- Header y Filtros Paramétricos -->
    <div class="vb-card mb-3 p-3 shadow-sm border">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold mb-1" style="color: var(--vb-primary);">
                    <i class="fas fa-calculator me-2"></i>Consolidado de Liquidaciones de Cosecha
                </h3>
                <div class="text-muted small">
                    Período: <strong class="text-dark"><?= esc($tipoPeriodo) ?></strong> | 
                    Rango Liquidado: <span class="badge bg-light text-dark border font-monospace"><?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?></span>
                </div>
            </div>

            <!-- Formulario de Filtros de Período y Rango Libre -->
            <form method="get" class="d-flex flex-wrap gap-2 align-items-end" data-tour="liq-filtros" id="formFiltroLiquidacion">
                <div>
                    <label class="form-label small fw-bold mb-1">Tipo de Período:</label>
                    <select name="tipo_periodo" id="selectTipoPeriodo" class="form-select form-select-sm fw-bold" onchange="toggleFiltroPeriodo(this.value)">
                        <option value="Personalizado" <?= ($tipoPeriodo === 'Personalizado') ? 'selected' : '' ?>>⭐ Rango Personalizado (Libre)</option>
                        <option value="Semanal" <?= ($tipoPeriodo === 'Semanal') ? 'selected' : '' ?>>Semanal (Lun a Dom)</option>
                        <option value="Quincenal" <?= ($tipoPeriodo === 'Quincenal') ? 'selected' : '' ?>>Quincenal (1-15 / 16-fin)</option>
                        <option value="Mensual" <?= ($tipoPeriodo === 'Mensual') ? 'selected' : '' ?>>Mensual (Mes Completo)</option>
                        <option value="Diaria" <?= ($tipoPeriodo === 'Diaria') ? 'selected' : '' ?>>Diaria</option>
                        <option value="Trimestral" <?= ($tipoPeriodo === 'Trimestral') ? 'selected' : '' ?>>Trimestral</option>
                        <option value="Semestral" <?= ($tipoPeriodo === 'Semestral') ? 'selected' : '' ?>>Semestral</option>
                    </select>
                </div>

                <div id="contFechaRef" class="<?= ($tipoPeriodo === 'Personalizado') ? 'd-none' : '' ?>">
                    <label class="form-label small fw-bold mb-1">Fecha Referencia:</label>
                    <input type="date" name="fecha_ref" id="inpFechaRef" value="<?= esc($fechaRef) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
                </div>

                <div id="contRangoFechas" class="d-flex gap-2 align-items-end <?= ($tipoPeriodo === 'Personalizado') ? '' : 'd-none' ?>">
                    <div>
                        <label class="form-label small fw-bold mb-1">Desde:</label>
                        <input type="date" name="desde" id="inpDesde" value="<?= esc($desde) ?>" class="form-control form-control-sm font-monospace fw-bold">
                    </div>
                    <div>
                        <label class="form-label small fw-bold mb-1">Hasta:</label>
                        <input type="date" name="hasta" id="inpHasta" value="<?= esc($hasta) ?>" class="form-control form-control-sm font-monospace fw-bold">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-vb-primary btn-sm fw-bold px-3">
                            <i class="fas fa-filter me-1"></i>Filtrar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Liquidaciones Consolidadas -->
    <div class="vb-card p-0 shadow-sm border">
        <div class="vb-card__header p-3 d-flex flex-wrap justify-content-between align-items-center bg-light border-bottom">
            <h5 class="vb-card__title mb-0">
                <i class="fas fa-users text-success me-2"></i>Detalle de Pago por Cosechador
            </h5>
            <div class="d-flex flex-wrap gap-2">
                <div class="dropdown">
                    <button class="btn btn-vb-primary btn-sm dropdown-toggle shadow-sm" type="button" id="dropdownExportar" data-bs-toggle="dropdown" aria-expanded="false" data-tour="liq-export">
                        <i class="fas fa-file-excel me-1"></i>Exportar Excel (.xlsx)
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="dropdownExportar">
                        <li>
                            <a class="dropdown-item" href="<?= base_url('/liquidacion/exportar_xlsx?tipo_periodo=' . urlencode($tipoPeriodo) . '&fecha_ref=' . urlencode($fechaRef) . '&desde=' . urlencode($desde) . '&hasta=' . urlencode($hasta)) ?>">
                                <i class="fas fa-file-excel text-success me-2"></i>Nómina General Consolidada (.xlsx)
                            </a>
                        </li>
                        <li>
                            <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#modalExportarChofer">
                                <i class="fas fa-bus text-primary me-2"></i>Planilla para Choferes (con Raya de Firma)
                            </button>
                        </li>
                        <li>
                            <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#modalExportarFundo">
                                <i class="fas fa-tree text-success me-2"></i>Estado de Pago para Fundos Mandantes
                            </button>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-muted small" href="<?= base_url('/liquidacion/exportar_csv?tipo_periodo=' . urlencode($tipoPeriodo) . '&fecha_ref=' . urlencode($fechaRef) . '&desde=' . urlencode($desde) . '&hasta=' . urlencode($hasta)) ?>">
                                <i class="fas fa-file-csv me-2"></i>Descarga Rápida CSV (Datos Crudos)
                            </a>
                        </li>
                    </ul>
                </div>
                <button onclick="window.print()" class="btn btn-outline-dark btn-sm shadow-sm" data-tour="liq-print">
                    <i class="fas fa-print me-1"></i>Imprimir Planilla
                </button>
                <a href="<?= base_url('/cosecha/registro?filtro_rango=todos') ?>" class="btn btn-outline-danger btn-sm shadow-sm" title="Revisar pesajes individuales o eliminar registros erróneos en lote">
                    <i class="fas fa-trash-alt me-1"></i>Gestionar Pesajes
                </a>
            </div>
        </div>

        <!-- Barra de Filtros Rápidos de Estado y Cuadrilla -->
        <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 no-print">
            <div class="d-flex flex-wrap align-items-center gap-1" id="vbFiltrosEstado">
                <span class="small fw-bold text-muted me-1"><i class="fas fa-filter me-1"></i>Filtrar:</span>
                <button type="button" class="btn btn-sm btn-vb-filter active" data-filter="todos">
                    Todos <span class="badge bg-secondary ms-1"><?= count($filas) ?></span>
                </button>
                <button type="button" class="btn btn-sm btn-vb-filter" data-filter="con-saldo" title="Mostrar sólo trabajadores con dinero a pagar listo para imprimir boleta">
                    <i class="fas fa-money-bill-wave text-success me-1"></i>Con Saldo a Pagar (&gt; $0) 
                    <span class="badge bg-success ms-1"><?= $conSaldoCount ?></span>
                </button>
                <button type="button" class="btn btn-sm btn-vb-filter" data-filter="con-produccion" title="Mostrar sólo trabajadores con kilos o días trabajados">
                    <i class="fas fa-weight-hanging text-primary me-1"></i>Con Producción 
                    <span class="badge bg-primary ms-1"><?= $conProduccionCount ?></span>
                </button>
                <?php if ($conAlertaCount > 0): ?>
                <button type="button" class="btn btn-sm btn-vb-filter" data-filter="con-alerta" title="Mostrar cosechadores con saldo negativo (anticipos superan haberes)">
                    <i class="fas fa-exclamation-triangle text-danger me-1"></i>Saldo Negativo 
                    <span class="badge bg-danger ms-1"><?= $conAlertaCount ?></span>
                </button>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (!empty($cuadrillasUnicas)): ?>
                <div>
                    <select id="selectFiltroCuadrilla" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Todas las cuadrillas</option>
                        <?php foreach (array_keys($cuadrillasUnicas) as $cuad): ?>
                            <option value="<?= esc($cuad) ?>"><?= esc($cuad) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <?php if (!empty($choferesUnicos)): ?>
                <div>
                    <select id="selectFiltroChofer" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Todos los choferes</option>
                        <?php foreach (array_keys($choferesUnicos) as $ch): ?>
                            <option value="<?= esc($ch) ?>"><?= esc($ch) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <button type="button" id="btnSortLiquido" class="btn btn-sm btn-outline-success" title="Ordenar de mayor a menor líquido para encontrar rápido los pagos">
                    <i class="fas fa-sort-amount-down me-1"></i>Mayor Saldo
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="vb-table mb-0" data-paginate="true" data-page-size="25" data-search-placeholder="Buscar cosechador, RUT, cuadrilla o chofer...">
                <thead>
                    <tr>
                        <th>Cosechador</th>
                        <th>Cuadrilla / Chofer</th>
                        <th class="text-center">Días</th>
                        <th class="text-end">Kilos</th>
                        <th class="text-end">Pago Bruto</th>
                        <th class="text-end">Adelantos</th>
                        <th class="text-end">LÍQUIDO FINAL</th>
                        <th class="text-center" data-no-sort="true">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filas as $f): ?>
                        <tr data-liquido="<?= (float)$f['liquido'] ?>"
                            data-kilos="<?= (float)$f['kilos'] ?>"
                            data-dias="<?= (float)$f['dias'] ?>"
                            data-cuadrilla="<?= esc($f['cuadrilla']) ?>"
                            data-chofer="<?= esc($f['chofer']) ?>">
                            <td>
                                <div class="fw-bold"><?= esc($f['nombre']) ?></div>
                                <small class="text-muted font-monospace"><?= esc($f['rut']) ?></small>
                            </td>
                            <td>
                                <div><span class="badge bg-light text-dark border"><?= esc($f['cuadrilla']) ?></span></div>
                                <small class="text-muted"><i class="fas fa-bus me-1"></i><?= esc($f['chofer']) ?></small>
                            </td>
                            <td class="text-center fw-bold" data-sort-value="<?= (float)$f['dias'] ?>"><?= $f['dias'] ?></td>
                            <td class="text-end fw-bold" data-sort-value="<?= (float)$f['kilos'] ?>"><?= number_format($f['kilos'], 1, ',', '.') ?> kg</td>
                            <td class="text-end" data-sort-value="<?= (float)$f['bruto'] ?>">$<?= number_format($f['bruto'], 0, ',', '.') ?></td>
                            <td class="text-end text-danger" data-sort-value="<?= (float)$f['adelantos'] ?>"><?= ($f['adelantos'] > 0) ? '-$' . number_format($f['adelantos'], 0, ',', '.') : '$0' ?></td>
                            <td class="text-end" data-sort-value="<?= (float)$f['liquido'] ?>">
                                <?php if ($f['alerta_negativa']): ?>
                                    <span class="vb-alert-negative">
                                        <i class="fas fa-exclamation-triangle me-1"></i>-$<?= number_format(abs($f['liquido']), 0, ',', '.') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="fw-bold fs-6 text-success">$<?= number_format($f['liquido'], 0, ',', '.') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" data-no-sort="true">
                                <a href="<?= base_url('/boleta/individual/' . $f['id_trabajador'] . '?tipo_periodo=' . urlencode($tipoPeriodo) . '&fecha_ref=' . urlencode($fechaRef) . '&desde=' . urlencode($desde) . '&hasta=' . urlencode($hasta)) ?>" class="btn btn-sm btn-outline-success shadow-xs">
                                    <i class="fas fa-qrcode me-1"></i>Boleta
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #eaf1ea; font-weight: 700;">
                        <td colspan="2">TOTALES DEL PERÍODO (<?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?>)</td>
                        <td class="text-center"><?= $totales['dias'] ?></td>
                        <td class="text-end"><?= number_format($totales['kilos'], 1, ',', '.') ?> kg</td>
                        <td class="text-end">$<?= number_format($totales['bruto'], 0, ',', '.') ?></td>
                        <td class="text-end text-danger">-$<?= number_format($totales['adelantos'], 0, ',', '.') ?></td>
                        <td class="text-end fs-5 text-success">$<?= number_format($totales['liquido'], 0, ',', '.') ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Modal Exportar Planilla por Chofer (Raya de Firma) -->
<div class="modal fade" id="modalExportarChofer" tabindex="-1" aria-labelledby="modalExportarChoferLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="modalExportarChoferLabel" style="color: var(--vb-primary);">
                    <i class="fas fa-bus me-2"></i>Planilla para Choferes (Raya de Firma)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="<?= base_url('/liquidacion/exportar_chofer_xlsx') ?>" method="get" target="_blank">
                <input type="hidden" name="tipo_periodo" value="<?= esc($tipoPeriodo) ?>">
                <input type="hidden" name="fecha_ref" value="<?= esc($fechaRef) ?>">
                <input type="hidden" name="desde" value="<?= esc($desde) ?>">
                <input type="hidden" name="hasta" value="<?= esc($hasta) ?>">
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Genera la nómina personalizada del furgón o autobús con anticipos, líquido a pagar, resumen de faena para el chofer y la columna en blanco para la <strong>firma física de cada trabajador</strong>.
                    </p>
                    <div class="mb-3">
                        <label for="selectChofer" class="form-label fw-bold">Seleccionar Chofer / Jefe de Cuadrilla:</label>
                        <select name="chofer_id" id="selectChofer" class="form-select" required>
                            <?php foreach ($choferes as $ch): ?>
                                <option value="<?= $ch['id_chofer'] ?>">
                                    <?= esc($ch['nombre_completo']) ?> (RUT: <?= esc($ch['rut']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="fas fa-info-circle me-1 text-primary"></i>
                        Período activo: <strong><?= esc($tipoPeriodo) ?> (<?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?>)</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-vb-primary">
                        <i class="fas fa-download me-1"></i>Descargar Excel (.xlsx)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Exportar Estado de Pago para Fundos Mandantes -->
<div class="modal fade" id="modalExportarFundo" tabindex="-1" aria-labelledby="modalExportarFundoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="modalExportarFundoLabel" style="color: var(--vb-primary);">
                    <i class="fas fa-tree me-2"></i>Estado de Pago para Fundos Mandantes
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form action="<?= base_url('/liquidacion/exportar_fundo_xlsx') ?>" method="get" target="_blank">
                <input type="hidden" name="tipo_periodo" value="<?= esc($tipoPeriodo) ?>">
                <input type="hidden" name="fecha_ref" value="<?= esc($fechaRef) ?>">
                <input type="hidden" name="desde" value="<?= esc($desde) ?>">
                <input type="hidden" name="hasta" value="<?= esc($hasta) ?>">
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Genera el informe ejecutivo de rendimiento y báscula para el cliente mandante. Agrupa kilos recepcionados por fecha y cuadrilla aplicando la tarifa contractual ($/kg), <strong>omitiendo datos confidenciales de anticipos</strong> de los trabajadores.
                    </p>
                    <div class="mb-3">
                        <label for="selectFundo" class="form-label fw-bold">Seleccionar Fundo / Predio:</label>
                        <select name="fundo_id" id="selectFundo" class="form-select" required>
                            <?php foreach ($fundos as $fu): ?>
                                <option value="<?= $fu['id_fundo'] ?>">
                                    <?= esc($fu['nombre_fundo']) ?> (Tarifa: $<?= number_format($fu['tarifa_kilo_base'], 0) ?>/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="fas fa-info-circle me-1 text-success"></i>
                        Período activo: <strong><?= esc($tipoPeriodo) ?> (<?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?>)</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-vb-primary">
                        <i class="fas fa-download me-1"></i>Descargar Excel (.xlsx)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleFiltroPeriodo(tipo) {
    const contRef = document.getElementById('contFechaRef');
    const contRango = document.getElementById('contRangoFechas');

    if (tipo === 'Personalizado') {
        if (contRef) contRef.classList.add('d-none');
        if (contRango) contRango.classList.remove('d-none');
    } else {
        if (contRef) contRef.classList.remove('d-none');
        if (contRango) contRango.classList.add('d-none');
        document.getElementById('formFiltroLiquidacion').submit();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.querySelector('table.vb-table');
    if (!tabla) return;

    const botonesEstado = document.querySelectorAll('#vbFiltrosEstado button[data-filter]');
    const selectCuadrilla = document.getElementById('selectFiltroCuadrilla');
    const selectChofer = document.getElementById('selectFiltroChofer');
    const btnSortLiquido = document.getElementById('btnSortLiquido');

    let estadoActivo = 'todos';
    let cuadrillaActiva = '';
    let choferActivo = '';

    function aplicarFiltros() {
        const filas = tabla.querySelectorAll('tbody tr');
        filas.forEach(tr => {
            if (tr.classList.contains('vb-no-results-row') || tr.classList.contains('vb-table-total')) return;

            const liquido = parseFloat(tr.dataset.liquido || '0');
            const kilos = parseFloat(tr.dataset.kilos || '0');
            const dias = parseFloat(tr.dataset.dias || '0');
            const cuadrilla = tr.dataset.cuadrilla || '';
            const chofer = tr.dataset.chofer || '';

            let cumple = true;

            // Filtro de Estado
            if (estadoActivo === 'con-saldo') {
                if (liquido <= 0) cumple = false;
            } else if (estadoActivo === 'con-produccion') {
                if (kilos <= 0 && dias <= 0) cumple = false;
            } else if (estadoActivo === 'con-alerta') {
                if (liquido >= 0) cumple = false;
            }

            // Filtro de Cuadrilla
            if (cumple && cuadrillaActiva && cuadrilla !== cuadrillaActiva) {
                cumple = false;
            }

            // Filtro de Chofer
            if (cumple && choferActivo && chofer !== choferActivo) {
                cumple = false;
            }

            tr.dataset.customHidden = cumple ? 'false' : 'true';
        });

        if (tabla._vbPagination) {
            tabla._vbPagination.refilter();
        }
    }

    botonesEstado.forEach(btn => {
        btn.addEventListener('click', () => {
            botonesEstado.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            estadoActivo = btn.dataset.filter;
            aplicarFiltros();
        });
    });

    if (selectCuadrilla) {
        selectCuadrilla.addEventListener('change', (e) => {
            cuadrillaActiva = e.target.value;
            aplicarFiltros();
        });
    }

    if (selectChofer) {
        selectChofer.addEventListener('change', (e) => {
            choferActivo = e.target.value;
            aplicarFiltros();
        });
    }

    if (btnSortLiquido) {
        btnSortLiquido.addEventListener('click', () => {
            if (tabla._vbPagination) {
                tabla._vbPagination.sortByColumn(6, false);
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
