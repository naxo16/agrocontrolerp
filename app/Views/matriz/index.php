<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Header y Selector Pivote -->
    <div class="vb-card mb-3 p-3 shadow-sm border">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold mb-1" style="color: var(--vb-primary);">
                    <i class="fas fa-th me-2"></i>Matriz Mensual de Cosecha & Rango Versátil
                </h3>
                <div class="text-muted small d-flex flex-wrap align-items-center gap-2">
                    <span>Período:</span>
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1 fs-6">
                        <i class="fas fa-calendar-alt me-1"></i>
                        <?php if ($tipoPeriodo === 'rango'): ?>
                            Personalizado: <?= formato_rango_cl($desde, $hasta) ?> (<?= count($columnasDias) ?> días)
                        <?php else: ?>
                            <?= esc($nombreMes ?? $mesAnio) ?> (<?= formato_rango_cl($desde, $hasta) ?>)
                        <?php endif; ?>
                    </span>

                    <?php if ($vista === 'kilos'): ?>
                        <span class="text-secondary">· Total Cosechado: <strong class="text-success"><?= number_format($totalGeneral, 1, ',', '.') ?> kg</strong></span>
                        <?php if ($totalGeneralLiquido > 0): ?>
                            <span class="badge bg-light text-dark border"><i class="fas fa-dollar-sign text-success me-1"></i>Líquido est.: $<?= number_format($totalGeneralLiquido, 0, ',', '.') ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-secondary">· Total Líquido a Pagar: <strong class="text-primary">$<?= number_format($totalGeneral, 0, ',', '.') ?></strong></span>
                        <?php if ($totalGeneralKilos > 0): ?>
                            <span class="badge bg-light text-dark border"><i class="fas fa-weight-hanging text-muted me-1"></i>Cosechado: <?= number_format($totalGeneralKilos, 1, ',', '.') ?> kg</span>
                        <?php else: ?>
                            <span class="badge bg-light text-secondary border"><i class="fas fa-user-clock text-info me-1"></i>Trabajos / Jornadas al Día</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulario de Filtros de Período, Rango y Métrica -->
            <form method="get" action="<?= base_url('/matriz') ?>" class="d-flex flex-wrap gap-2 align-items-end" data-tour="matriz-filtros" id="formFiltroMatriz">
                <input type="hidden" name="vista" id="inputModoVista" value="<?= esc($vista) ?>">
                <input type="hidden" name="tipo_periodo" id="inputTipoPeriodoMatriz" value="<?= esc($tipoPeriodo) ?>">

                <!-- Alternador de Modo de Consulta -->
                <div>
                    <label class="form-label small fw-bold mb-1 text-dark d-block">Modo de Consulta:</label>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" 
                                class="btn <?= ($tipoPeriodo === 'mes') ? 'btn-success fw-bold' : 'btn-outline-secondary' ?>" 
                                onclick="setTipoPeriodoMatriz('mes')"
                                title="Visualizar mes calendario">
                            <i class="fas fa-calendar-alt me-1"></i>Mes Completo
                        </button>
                        <button type="button" 
                                class="btn <?= ($tipoPeriodo === 'rango') ? 'btn-success fw-bold' : 'btn-outline-secondary' ?>" 
                                onclick="setTipoPeriodoMatriz('rango')"
                                title="Visualizar rango personalizado libre">
                            <i class="fas fa-calendar-week me-1"></i>Rango Libre
                        </button>
                    </div>
                </div>

                <!-- Panel Modo Mes (Navegación Mensual Clásica) -->
                <div id="panelModoMes" class="<?= ($tipoPeriodo === 'rango') ? 'd-none' : '' ?>">
                    <label for="inputFechaRefMatriz" class="form-label small fw-bold mb-1 d-flex align-items-center gap-1 text-dark">
                        <i class="fas fa-calendar-day text-success"></i>
                        <span>Mes / Fecha:</span>
                    </label>
                    <div class="input-group input-group-sm">
                        <!-- Botón Mes Anterior -->
                        <a href="<?= base_url('/matriz?fecha_ref=' . ($fechaPrev ?? '') . '&vista=' . esc($vista) . '&tipo_periodo=mes') ?>" 
                           class="btn btn-outline-secondary" 
                           title="Mes Anterior">
                            <i class="fas fa-chevron-left"></i>
                        </a>

                        <!-- Input de Fecha Nativo con Selector de Calendario -->
                        <input type="date" 
                               name="fecha_ref" 
                               id="inputFechaRefMatriz" 
                               value="<?= esc($fechaRef ?? ($mesAnio . '-01')) ?>" 
                               class="form-control form-control-sm fw-semibold text-center" 
                               style="min-width: 135px; cursor: pointer;"
                               title="Haga clic para abrir el calendario y seleccionar cualquier fecha del mes a consultar"
                               onchange="this.form.submit()">

                        <!-- Botón Mes Siguiente -->
                        <a href="<?= base_url('/matriz?fecha_ref=' . ($fechaNext ?? '') . '&vista=' . esc($vista) . '&tipo_periodo=mes') ?>" 
                           class="btn btn-outline-secondary" 
                           title="Mes Siguiente">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <!-- Panel Modo Rango Personalizado -->
                <div id="panelModoRango" class="<?= ($tipoPeriodo === 'mes') ? 'd-none' : '' ?>">
                    <div class="d-flex align-items-end gap-1">
                        <div>
                            <label for="inputMatrizDesde" class="form-label small fw-bold mb-1 text-dark">Desde:</label>
                            <input type="date" 
                                   name="desde" 
                                   id="inputMatrizDesde" 
                                   value="<?= esc($desde) ?>" 
                                   class="form-control form-control-sm fw-bold">
                        </div>
                        <div>
                            <label for="inputMatrizHasta" class="form-label small fw-bold mb-1 text-dark">Hasta:</label>
                            <input type="date" 
                                   name="hasta" 
                                   id="inputMatrizHasta" 
                                   value="<?= esc($hasta) ?>" 
                                   class="form-control form-control-sm fw-bold">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold" title="Consultar Rango">
                            <i class="fas fa-filter me-1"></i>Filtrar
                        </button>
                    </div>
                </div>

                <!-- Botón Mes Actual / Hoy -->
                <div>
                    <a href="<?= base_url('/matriz?fecha_ref=' . ($fechaHoy ?? date('Y-m-d')) . '&vista=' . esc($vista) . '&tipo_periodo=mes') ?>" 
                       class="btn btn-sm btn-outline-secondary" 
                       title="Volver al mes actual">
                        <i class="fas fa-clock me-1"></i>Mes Actual
                    </a>
                </div>

                <!-- Selector de Métrica (Kilos / Líquido) -->
                <div>
                    <label class="form-label small fw-bold mb-1 text-dark d-block">Métrica:</label>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" 
                                onclick="cambiarModoVista('kilos')" 
                                class="btn <?= ($vista === 'kilos') ? 'btn-success fw-bold' : 'btn-outline-secondary' ?>">
                            <i class="fas fa-weight-hanging me-1"></i>Kilos
                        </button>
                        <button type="button" 
                                onclick="cambiarModoVista('liquido')" 
                                class="btn <?= ($vista === 'liquido') ? 'btn-primary fw-bold' : 'btn-outline-secondary' ?>">
                            <i class="fas fa-dollar-sign me-1"></i>Líquido ($)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Grilla Pivote Bidimensional -->
    <div class="vb-card p-2" data-tour="matriz-grid">
        <div class="table-responsive" style="max-height: 75vh;">
            <table class="vb-table vb-matrix-table table-bordered mb-0" data-paginate="true" data-page-size="25" data-search-placeholder="Buscar cosechador en la matriz...">
                <thead>
                    <tr>
                        <th class="col-worker" style="min-width: 180px;">Cosechador</th>
                        <?php foreach ($columnasDias as $fKey => $col): ?>
                            <th class="text-center px-1 <?= $col['es_fin_semana'] ? 'bg-light text-muted' : '' ?>" 
                                style="min-width: 48px;" 
                                title="<?= esc($col['fecha_cl']) ?> (<?= esc($col['dia_sem']) ?>)">
                                <span class="d-block fw-bold"><?= esc($col['label']) ?></span>
                                <small class="text-muted d-block" style="font-size: 0.65rem;"><?= esc($col['dia_sem']) ?></small>
                            </th>
                        <?php endforeach; ?>
                        <th class="text-end bg-dark text-white" style="min-width: 100px;">TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trabajadores as $t): ?>
                        <tr>
                            <td class="col-worker text-truncate" style="max-width: 180px;" title="<?= esc($t['nombre_completo']) ?>">
                                <div class="fw-bold"><?= esc($t['nombre_completo']) ?></div>
                                <small class="text-muted font-monospace"><?= esc($t['rut']) ?></small>
                            </td>
                            <?php foreach ($columnasDias as $fKey => $col): ?>
                                <?php $val = $t['dias_data'][$fKey] ?? 0; ?>
                                <td class="text-center <?= ($val > 0) ? 'fw-bold text-success bg-light' : 'text-muted opacity-50' ?>" 
                                    title="<?= esc($col['fecha_cl']) ?>: <?= ($vista === 'kilos') ? number_format($val, 1, ',', '.') . ' kg' : '$' . number_format($val, 0, ',', '.') ?>">
                                    <?php if ($val > 0): ?>
                                        <?= ($vista === 'kilos') ? number_format($val, 0, ',', '.') : '$' . number_format($val, 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="text-end fw-bold bg-light">
                                <?= ($vista === 'kilos') ? number_format($t['total_periodo'], 1, ',', '.') . ' kg' : '$' . number_format($t['total_periodo'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #eaf1ea; font-weight: 700;">
                        <td class="col-worker">TOTAL DÍA</td>
                        <?php foreach ($columnasDias as $fKey => $col): ?>
                            <?php $valDia = $totalesPorColumna[$fKey] ?? 0.0; ?>
                            <td class="text-center px-1" title="<?= esc($col['fecha_cl']) ?>">
                                <?php if ($valDia > 0): ?>
                                    <?= ($vista === 'kilos') ? number_format($valDia, 0, ',', '.') : '$' . number_format($valDia, 0, ',', '.') ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="text-end fs-6 <?= ($vista === 'kilos') ? 'text-success' : 'text-primary' ?> bg-dark text-white">
                            <?= ($vista === 'kilos') ? number_format($totalGeneral, 1, ',', '.') . ' kg' : '$' . number_format($totalGeneral, 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function cambiarModoVista(modo) {
    const input = document.getElementById('inputModoVista');
    if (input) {
        input.value = modo;
        document.getElementById('formFiltroMatriz').submit();
    }
}

function setTipoPeriodoMatriz(tipo) {
    const inpTipo = document.getElementById('inputTipoPeriodoMatriz');
    const panelMes = document.getElementById('panelModoMes');
    const panelRango = document.getElementById('panelModoRango');

    if (inpTipo) {
        inpTipo.value = tipo;
    }

    if (tipo === 'rango') {
        if (panelMes) panelMes.classList.add('d-none');
        if (panelRango) panelRango.classList.remove('d-none');
    } else {
        if (panelRango) panelRango.classList.add('d-none');
        if (panelMes) panelMes.classList.remove('d-none');
        document.getElementById('formFiltroMatriz').submit();
    }
}
</script>
<?= $this->endSection() ?>
