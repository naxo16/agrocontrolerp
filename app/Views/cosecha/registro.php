<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Encabezado Principal y Selector Rápido de Fecha -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-weight-hanging me-2"></i>Registro Diario de Cosecha
            </h3>
            <span class="text-muted small">Captura ágil en báscula de predio · Pesaje individual o por furgón</span>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center" id="formFiltroFecha">
            <input type="hidden" name="filtro_rango" value="<?= esc($filtroRango ?? 'hoy') ?>">
            <label class="fw-bold small text-muted text-uppercase mb-0">Fecha Faena:</label>
            <input type="date" name="fecha" value="<?= esc($fecha) ?>" class="form-control form-control-sm fw-bold" onchange="this.form.submit()">
        </form>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('info')): ?>
        <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-info-circle me-1"></i><?= session()->getFlashdata('info') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Panel Izquierdo: Formularios de Registro (Rápido y Por Furgón) -->
        <div class="col-lg-5">
            <div class="vb-card p-0 shadow-sm border">
                <!-- Selector de Modo de Captura -->
                <div class="vb-card__header p-2 bg-light border-bottom">
                    <ul class="nav nav-pills nav-fill w-100" id="tabsModoCaptura" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold py-2" id="tab-individual" data-bs-toggle="pill" data-bs-target="#pane-individual" type="button" role="tab">
                                <i class="fas fa-bolt text-primary me-1"></i>Pesaje Rápido (1 Cosechador)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold py-2" id="tab-masivo" data-bs-toggle="pill" data-bs-target="#pane-masivo" type="button" role="tab">
                                <i class="fas fa-bus text-success me-1"></i>Por Furgón / Lote
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content p-3">
                    <!-- ========================================================= -->
                    <!-- MODO 1: REGISTRO RÁPIDO (INDIVIDUAL O RANGO DE DÍAS)      -->
                    <!-- ========================================================= -->
                    <div class="tab-pane fade show active" id="pane-individual" role="tabpanel">
                        <form action="<?= base_url('/cosecha/guardar') ?>" method="post" id="formPesaje">
                            <?= csrf_field() ?>

                            <!-- Selector de Período: Día Único vs Rango Multidía -->
                            <div class="p-2 mb-3 bg-light rounded border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-uppercase text-muted">Temporalidad:</span>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <input type="radio" class="btn-check" name="tipo_rango" id="tipoUnico" value="unico" checked onchange="toggleTipoRango()">
                                        <label class="btn btn-outline-primary fw-bold" for="tipoUnico"><i class="fas fa-calendar-day me-1"></i>1 Día</label>

                                        <input type="radio" class="btn-check" name="tipo_rango" id="tipoRango" value="rango" onchange="toggleTipoRango()">
                                        <label class="btn btn-outline-primary fw-bold" for="tipoRango"><i class="fas fa-calendar-week me-1"></i>Rango de Fechas</label>
                                    </div>
                                </div>

                                <!-- Vista Día Único -->
                                <div id="campoFechaUnica">
                                    <input type="date" name="fecha" id="wizFecha" value="<?= esc($fecha) ?>" class="form-control form-control-sm fw-bold">
                                </div>

                                <!-- Vista Rango de Fechas -->
                                <div id="campoFechaRango" class="d-none">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Desde:</label>
                                            <input type="date" name="fecha_desde_rango" id="wizFechaDesde" value="<?= esc($fecha) ?>" class="form-control form-control-sm fw-bold" onchange="calcularDiasRango()">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Hasta:</label>
                                            <input type="date" name="fecha_hasta" id="wizFechaHasta" value="<?= esc($fecha) ?>" class="form-control form-control-sm fw-bold" onchange="calcularDiasRango()">
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="excluir_domingos" id="wizExcluirDomingos" value="1" checked onchange="calcularDiasRango()">
                                        <label class="form-check-label small text-muted" for="wizExcluirDomingos">Excluir domingos (faenas Lun-Sáb)</label>
                                    </div>
                                    <div class="text-primary small fw-semibold" id="textoDiasRango">
                                        <i class="fas fa-calendar-check me-1"></i>1 jornada seleccionada
                                    </div>
                                </div>
                            </div>

                            <!-- Cosechador con Buscador Predictivo -->
                            <div class="mb-3" data-tour="reg-trabajador">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0 small text-uppercase text-muted">Cosechador</label>
                                    <span class="badge bg-light text-muted border small" id="contadorTrabajadoresFiltrados"><?= count($trabajadores) ?> disponibles</span>
                                </div>

                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-light text-muted"><i class="fas fa-search"></i></span>
                                    <input type="text" 
                                           id="buscarTrabajador" 
                                           class="form-control" 
                                           placeholder="Escriba Nombre o RUT para filtrar..."
                                           autocomplete="off">
                                    <button class="btn btn-outline-secondary" type="button" onclick="limpiarFiltroTrabajador()" title="Limpiar búsqueda">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>

                                <select name="trabajador_id" id="trabajador_id" class="form-select form-select-sm" required onchange="actualizarTrabajador()">
                                    <option value="">-- Seleccione Cosechador --</option>
                                    <?php foreach ($trabajadores as $t): ?>
                                        <option value="<?= $t['id_trabajador'] ?>"
                                                data-rut="<?= esc($t['rut']) ?>"
                                                data-modalidad="<?= esc($t['modalidad_habitual'] ?? 'Por kilo') ?>"
                                                data-cuadrilla="<?= esc($t['nombre_cuadrilla'] ?? '') ?>"
                                                data-chofer="<?= esc($t['chofer_nombre'] ?? '') ?>"
                                                data-chofer-id="<?= (int)($t['chofer_habitual_id'] ?? 0) ?>">
                                            <?= esc($t['nombre_completo']) ?> (<?= esc($t['rut']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="infoAsignacion" class="small text-muted mt-1"></div>
                            </div>

                            <!-- Fundo / Predio -->
                            <div class="mb-3" data-tour="reg-fundo">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-1">Predio / Fundo</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" 
                                           name="nombre_fundo" 
                                           id="inputNombreFundo" 
                                           list="datalistFundos" 
                                           class="form-control" 
                                           placeholder="Ej: Fundo Los Aromos o Predio General" 
                                           value="Predio General"
                                           maxlength="150" 
                                           autocomplete="off">
                                </div>
                                <datalist id="datalistFundos">
                                    <?php foreach ($fundos as $f): ?>
                                        <option value="<?= esc($f['nombre_fundo'] ?? '') ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>

                            <!-- Modalidad y Tarifa -->
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-1">Modalidad</label>
                                    <select name="modalidad" id="modalidad" class="form-select form-select-sm fw-bold" onchange="cambiarModalidad()">
                                        <option value="Por kilo">Por kilo</option>
                                        <option value="Por día">Por día (Jornal)</option>
                                        <option value="A trato">A trato</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-1">Tarifa ($)</label>
                                    <input type="number" step="0.01" name="tarifa_aplicada" id="tarifa_aplicada" class="form-control form-control-sm fw-bold text-success" placeholder="Ej: 700" oninput="calcularEnVivo()">
                                </div>
                            </div>

                            <!-- Campos dinámicos según Modalidad -->
                            <div id="campoKilos" class="mb-3">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-1">Kilos Recolectados</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="kilos" id="kilos" class="form-control form-control-lg text-primary fw-bold font-monospace" placeholder="0.00" oninput="calcularEnVivo()">
                                    <span class="input-group-text fw-bold">kg</span>
                                </div>
                                <div id="distribucionKilosContainer" class="p-2 mt-2 bg-light rounded border d-none small">
                                    <span class="fw-bold d-block mb-1">Distribución en el rango:</span>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="distribucion_kilos" id="distKiloDia" value="por_dia" checked onchange="calcularEnVivo()">
                                        <label class="form-check-label" for="distKiloDia">Mismos kg por día</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="distribucion_kilos" id="distKiloRepartido" value="total_repartido" onchange="calcularEnVivo()">
                                        <label class="form-check-label" for="distKiloRepartido">Repartir kg totales</label>
                                    </div>
                                </div>
                            </div>

                            <div id="campoJornada" class="mb-3 d-none">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-1">Jornada Trabajada por Día</label>
                                <select name="dias_trabajados" id="dias_trabajados" class="form-select form-select-lg fw-bold text-info" onchange="calcularEnVivo()">
                                    <option value="1.0">Día Completo (1.0)</option>
                                    <option value="0.5">Medio Día (0.5)</option>
                                    <option value="1.5">1.5 Jornadas</option>
                                    <option value="2.0">2.0 Jornadas</option>
                                </select>
                            </div>

                            <div id="campoTrato" class="mb-3 d-none">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-1">Monto Acordado A Trato ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="1" name="monto_trato" id="monto_trato" class="form-control form-control-lg fw-bold font-monospace" placeholder="0" oninput="calcularEnVivo()">
                                </div>
                                <div id="distribucionTratoContainer" class="p-2 mt-2 bg-light rounded border d-none small">
                                    <span class="fw-bold d-block mb-1">Distribución del trato:</span>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="distribucion_trato" id="distTratoDia" value="por_dia" checked onchange="calcularEnVivo()">
                                        <label class="form-check-label" for="distTratoDia">Monto por cada día</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="distribucion_trato" id="distTratoRepartido" value="total_repartido" onchange="calcularEnVivo()">
                                        <label class="form-check-label" for="distTratoRepartido">Monto global a repartir</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Cuadro de Cálculo en Vivo -->
                            <div class="p-3 bg-light rounded border mb-3">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Pago Bruto Estimado:</span>
                                    <span id="txtBruto" class="fw-bold">$0</span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2">
                                    <strong style="color: var(--vb-primary);">Líquido Total Estimado:</strong>
                                    <strong id="txtLiquido" class="fs-5 text-success">$0</strong>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-vb-primary w-100 py-2 fs-5 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i>Guardar Pesaje
                            </button>
                        </form>
                    </div>

                    <!-- ========================================================= -->
                    <!-- MODO 2: REGISTRO MASIVO POR CHOFER / FURGÓN               -->
                    <!-- ========================================================= -->
                    <div class="tab-pane fade" id="pane-masivo" role="tabpanel">
                        <form action="<?= base_url('/cosecha/guardar-lote-chofer') ?>" method="post" id="formLoteChofer">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label fw-bold mb-1 small text-uppercase text-muted">Fecha Faena</label>
                                <input type="date" name="fecha" value="<?= esc($fecha) ?>" class="form-control form-control-sm fw-bold">
                            </div>
                            <input type="hidden" name="tarifa_aplicada" id="tarifaMasivoLegacy" value="700">

                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted text-uppercase mb-1">
                                    <i class="fas fa-bus text-success me-1"></i>Seleccione Chofer / Furgón
                                </label>
                                <select name="chofer_id" id="selectChoferMasivoLote" class="form-select form-select-lg fw-bold border-success" required onchange="cargarIntegrantesChoferMasivo(this.value)">
                                    <option value="">-- Seleccionar Chofer / Furgón --</option>
                                    <?php foreach ($choferes as $ch): ?>
                                        <option value="<?= $ch['id_chofer'] ?>" data-patente="<?= esc($ch['patente_habitual'] ?? '') ?>">
                                            <?= esc($ch['nombre_completo']) ?><?= !empty($ch['patente_habitual']) ? ' · Furgón ' . esc($ch['patente_habitual']) : '' ?> (<?= (int)($ch['total_pasajeros_activos'] ?? 0) ?> integrantes)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-1">Fundo</label>
                                    <input type="text" name="nombre_fundo" list="datalistFundosMasivo" class="form-control form-control-sm" placeholder="Ej: Fundo Los Aromos">
                                    <datalist id="datalistFundosMasivo">
                                        <?php foreach ($fundos as $f): ?>
                                            <option value="<?= esc($f['nombre_fundo'] ?? '') ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-1">Tarifa Kilo ($)</label>
                                    <input type="number" step="0.01" name="tarifa_kilo" id="tarifaMasivoKilo" class="form-control form-control-sm fw-bold text-success" value="700" oninput="actualizarTarifasEnTablaMasiva()">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label fw-bold small text-muted text-uppercase mb-1">Tarifa Jornal ($)</label>
                                    <input type="number" step="1" name="tarifa_dia" id="tarifaMasivoDia" class="form-control form-control-sm fw-bold text-info" value="30000" oninput="actualizarTarifasEnTablaMasiva()">
                                </div>
                            </div>

                            <!-- Barra de control y modalidad de lote -->
                            <div class="p-2 mb-2 bg-light border rounded d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.72rem;"><i class="fas fa-sliders-h me-1"></i>Modalidad Lote:</span>
                                    <select id="selectModalidadLoteGeneral" class="form-select form-select-sm py-0 px-2 fw-semibold" style="width: auto; font-size: 0.78rem;" onchange="aplicarModalidadGeneralLote(this.value)">
                                        <option value="auto">Habitual de c/u (Automático)</option>
                                        <option value="Por kilo">Todos Por Kilo (kg)</option>
                                        <option value="Por día">Todos Por Día (Jornal)</option>
                                        <option value="A trato">Todos A Trato ($)</option>
                                    </select>
                                </div>
                                <span class="badge bg-white text-dark border small font-monospace" id="contadorIntegrantesFurgon">0 personas</span>
                            </div>

                            <!-- Tabla reactiva de integrantes del chofer -->
                            <div class="mb-3">
                                <div class="border rounded" style="max-height: 380px; overflow-y: auto; background-color: #fafbfc;">
                                    <table class="table table-sm table-hover align-middle mb-0" id="tablaLoteChofer">
                                        <thead class="table-light sticky-top small text-uppercase" style="z-index: 2;">
                                            <tr>
                                                <th style="width: 28px;" class="text-center">
                                                    <input type="checkbox" id="checkAllMasivo" checked onchange="toggleAllMasivo(this.checked)" title="Marcar/Desmarcar todos">
                                                </th>
                                                <th>Cosechador</th>
                                                <th style="width: 105px;">Modalidad</th>
                                                <th style="width: 135px;" class="text-end">Producción / Monto</th>
                                                <th style="width: 85px;" class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyIntegrantesChofer">
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4 small">
                                                    <i class="fas fa-bus fa-2x mb-2 text-secondary opacity-50"></i><br>
                                                    Seleccione un Chofer arriba para cargar a su cuadrilla automáticamente.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Agregar cosechador extra al furgón hoy -->
                            <div class="mb-3 p-2 bg-light border rounded">
                                <label class="form-label small fw-bold text-muted mb-1"><i class="fas fa-user-plus me-1"></i>¿Viajó alguien extra en este furgón hoy?</label>
                                <div class="input-group input-group-sm">
                                    <select id="selectAgregarExtraFurgon" class="form-select">
                                        <option value="">-- Agregar cosechador adicional --</option>
                                        <?php foreach ($trabajadores as $t): ?>
                                            <option value="<?= $t['id_trabajador'] ?>" 
                                                    data-nombre="<?= esc($t['nombre_completo']) ?>" 
                                                    data-rut="<?= esc($t['rut']) ?>"
                                                    data-modalidad="<?= esc($t['modalidad_habitual'] ?? 'Por kilo') ?>">
                                                <?= esc($t['nombre_completo']) ?> (<?= esc($t['rut']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-outline-primary" type="button" onclick="agregarCosechadorExtraAFurgon()">
                                        <i class="fas fa-plus me-1"></i>Agregar
                                    </button>
                                </div>
                            </div>

                            <!-- Totalizador en Vivo de Lote -->
                            <div class="p-3 bg-success-subtle border border-success-subtle rounded mb-3">
                                <div class="row text-center g-2">
                                    <div class="col-4 border-end border-success-subtle">
                                        <span class="small text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Total Kilos</span>
                                        <strong class="fs-5 text-primary" id="txtTotalKilosMasivo">0.0 kg</strong>
                                    </div>
                                    <div class="col-4 border-end border-success-subtle">
                                        <span class="small text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Total Jornadas</span>
                                        <strong class="fs-5 text-info" id="txtTotalDiasMasivo">0.0 d</strong>
                                    </div>
                                    <div class="col-4">
                                        <span class="small text-muted d-block text-uppercase fw-bold" style="font-size: 0.7rem;">Líquido Furgón</span>
                                        <strong class="fs-5 text-success" id="txtTotalDineroMasivo">$0</strong>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-success-subtle small">
                                    <span class="text-muted fw-semibold">Cosechadores a registrar hoy:</span>
                                    <span class="badge bg-success font-monospace" id="badgePesajesMasivo">0 personas</span>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success w-100 py-3 fs-5 fw-bold shadow-sm" id="btnGuardarLoteChofer">
                                <i class="fas fa-save me-2"></i>Guardar Todos los Pesajes del Furgón
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Derecho: Tabla de Registros y Acciones -->
        <div class="col-lg-7">
            <div class="vb-card p-0 shadow-sm border">
                <div class="vb-card__header p-3 flex-wrap gap-2 d-flex justify-content-between align-items-center bg-light border-bottom">
                    <div>
                        <h5 class="vb-card__title mb-0">
                            <i class="fas fa-list-ul me-2 text-primary"></i>Pesajes Registrados
                        </h5>
                        <small class="text-muted">
                            <?= (($filtroRango ?? 'hoy') === 'todos') ? 'Toda la Temporada (Todos los registros activos)' : ((($filtroRango ?? 'hoy') === 'mes') ? 'Mes en curso' : ((($filtroRango ?? 'hoy') === 'semana') ? 'Últimos 7 días' : 'Fecha: ' . esc(formato_fecha_cl($fecha)))) ?>
                        </small>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <select id="filtroRangoRegistros" class="form-select form-select-sm py-1 fw-semibold" style="width: auto;" onchange="cambiarRangoRegistros(this.value)">
                            <option value="hoy" <?= ($filtroRango ?? 'hoy') === 'hoy' ? 'selected' : '' ?>>📅 Solo hoy (<?= esc(formato_fecha_cl($fecha)) ?>)</option>
                            <option value="semana" <?= ($filtroRango ?? 'hoy') === 'semana' ? 'selected' : '' ?>>🗓️ Últimos 7 días</option>
                            <option value="mes" <?= ($filtroRango ?? 'hoy') === 'mes' ? 'selected' : '' ?>>📊 Este mes</option>
                            <option value="todos" <?= ($filtroRango ?? 'hoy') === 'todos' ? 'selected' : '' ?>>🌐 Toda la Temporada (Ver Todos)</option>
                        </select>
                        <span class="badge bg-success" id="badgeTotalRegistros"><?= count($registrosDia) ?> registros</span>
                        <a href="<?= base_url('/cosecha/descargar_plantilla_fundo?fecha=' . $fecha) ?>" class="btn btn-outline-success btn-sm shadow-sm" title="Descargar plantilla Excel oficial vacía y entablada">
                            <i class="fas fa-file-excel me-1"></i>Plantilla Excel
                        </a>
                    </div>
                </div>

                <!-- Barra de Acciones Masivas (Aparece al seleccionar registros) -->
                <div id="barraAccionesMasivas" class="p-2 bg-danger-subtle border-bottom border-danger-subtle d-flex flex-wrap justify-content-between align-items-center gap-2 d-none">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-check-square text-danger"></i>
                        <span class="small fw-bold text-danger-emphasis" id="txtSeleccionadosCount">0 seleccionados</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" onclick="deseleccionarTodosRegistros()">
                            Cancelar
                        </button>
                        <button type="button" class="btn btn-danger btn-sm py-1 px-3 fw-bold shadow-xs" onclick="confirmarEliminarMasivo()">
                            <i class="fas fa-trash-alt me-1"></i>Eliminar Seleccionados
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="vb-table mb-0" data-paginate="true" data-page-size="15" data-search-placeholder="Buscar pesaje por cosechador, RUT, fecha o fundo...">
                        <thead>
                            <tr>
                                <th style="width: 36px;" class="text-center" data-no-sort="true">
                                    <input type="checkbox" class="form-check-input" id="masterCheckRegistros" onchange="toggleAllRegistros(this.checked)" title="Seleccionar/Deseleccionar todos los registros visibles">
                                </th>
                                <?php if (($filtroRango ?? 'hoy') !== 'hoy'): ?>
                                    <th style="width: 95px;">Fecha</th>
                                <?php endif; ?>
                                <th>Cosechador</th>
                                <th>Fundo</th>
                                <th>Mod.</th>
                                <th>Prod.</th>
                                <th>Tarifa</th>
                                <th>Bruto</th>
                                <th>Líquido</th>
                                <th style="width: 45px;" class="text-center" data-no-sort="true">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyRegistrosCosecha">
                            <?php if (empty($registrosDia)): ?>
                                <tr>
                                    <td colspan="<?= (($filtroRango ?? 'hoy') !== 'hoy') ? '10' : '9' ?>" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 text-secondary opacity-50"></i><br>
                                        No hay registros de cosecha para este período. Ingrese uno nuevo en el formulario o seleccione <strong>"Toda la Temporada"</strong> arriba para ver faenas anteriores.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($registrosDia as $r): ?>
                                    <tr id="fila-reg-<?= $r['id_registro'] ?>">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input chk-registro" value="<?= $r['id_registro'] ?>" onchange="actualizarBarraEliminacion()">
                                        </td>
                                        <?php if (($filtroRango ?? 'hoy') !== 'hoy'): ?>
                                            <td class="font-monospace small text-muted"><?= esc(formato_fecha_cl($r['fecha'])) ?></td>
                                        <?php endif; ?>
                                        <td>
                                            <div class="fw-bold"><?= esc($r['trabajador_nombre']) ?></div>
                                            <small class="text-muted font-monospace"><?= esc($r['trabajador_rut']) ?></small>
                                        </td>
                                        <td><?= esc($r['nombre_fundo']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= esc($r['modalidad']) ?></span></td>
                                        <td class="fw-bold">
                                            <?= ($r['modalidad'] === 'Por kilo') ? number_format($r['kilos'], 1, ',', '.') . ' kg' : (($r['modalidad'] === 'Por día') ? $r['dias_trabajados'] . ' d' : '$' . number_format($r['monto_trato'], 0, ',', '.')) ?>
                                        </td>
                                        <td>$<?= number_format($r['tarifa_aplicada'], 0, ',', '.') ?></td>
                                        <td>$<?= number_format($r['pago_bruto'], 0, ',', '.') ?></td>
                                        <td class="fw-bold text-success fs-6">$<?= number_format($r['liquido_dia'], 0, ',', '.') ?></td>
                                        <td class="text-center">
                                            <button type="button" 
                                                    class="btn btn-outline-danger btn-sm p-1 px-2" 
                                                    onclick="eliminarPesajeIndividual(<?= $r['id_registro'] ?>, '<?= esc($r['trabajador_nombre'], 'js') ?>')" 
                                                    title="Eliminar este pesaje (Soft-Delete seguro: no borra de BD)">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Formularios Ocultos para Eliminación Segura -->
                <form id="formEliminarIndividual" method="post" style="display: none;">
                    <?= csrf_field() ?>
                </form>

                <form id="formEliminarMasivo" action="<?= base_url('/cosecha/eliminar-masivo') ?>" method="post" style="display: none;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="fecha" value="<?= esc($fecha) ?>">
                    <input type="hidden" name="filtro_rango" value="<?= esc($filtroRango ?? 'hoy') ?>">
                    <input type="hidden" name="eliminar_lote_excel" id="inpEliminarLoteExcel" value="0">
                    <div id="contenedorIdsEliminar"></div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Cache offline instantáneo en cliente
window.VB_TRABAJADORES = <?= json_encode(array_map(function($t) {
    return [
        'id'        => (int)$t['id_trabajador'],
        'nombre'    => $t['nombre_completo'],
        'rut'       => $t['rut'],
        'chofer_id' => (int)($t['chofer_habitual_id'] ?? 0),
        'cuadrilla' => $t['nombre_cuadrilla'] ?? '',
        'modalidad' => $t['modalidad_habitual'] ?? 'Por kilo'
    ];
}, $trabajadores)) ?>;

let autocompleteTrabajador = null;

document.addEventListener('DOMContentLoaded', () => {
    actualizarTarifas();

    const inputBuscar = document.getElementById('buscarTrabajador');
    const selectTrab = document.getElementById('trabajador_id');
    const contador = document.getElementById('contadorTrabajadoresFiltrados');

    // Inicializar autocompletado reactivo para registro individual
    if (inputBuscar && selectTrab && window.ErpLiveAutocomplete) {
        autocompleteTrabajador = new ErpLiveAutocomplete(inputBuscar, selectTrab, {
            autoFillFirst: true,
            nextFocus: () => {
                const mod = document.getElementById('modalidad').value;
                if (mod === 'Por kilo') return document.getElementById('kilos');
                if (mod === 'Por día') return document.getElementById('dias_trabajados');
                return document.getElementById('monto_trato');
            },
            onSelect: (opt, isConfirmed) => {
                actualizarTrabajador();
                if (contador) {
                    const nombre = opt.dataset.nombreCompleto || opt.text.split('(')[0].trim();
                    contador.innerText = isConfirmed ? `✓ ${nombre}` : `Auto-rellenado: ${nombre}`;
                }
            },
            onClear: () => {
                selectTrab.selectedIndex = 0;
                document.getElementById('infoAsignacion').innerText = '';
                if (contador) {
                    contador.innerText = `${selectTrab.options.length - 1} disponibles`;
                }
                actualizarTarifas();
            }
        });
    }

    toggleTipoRango();
});

function toggleTipoRango() {
    const esRango = document.getElementById('tipoRango')?.checked;
    const campoUnico = document.getElementById('campoFechaUnica');
    const campoRango = document.getElementById('campoFechaRango');
    const distKgCont = document.getElementById('distribucionKilosContainer');
    const distTraCont = document.getElementById('distribucionTratoContainer');

    if (esRango) {
        if (campoUnico) campoUnico.classList.add('d-none');
        if (campoRango) campoRango.classList.remove('d-none');
        if (distKgCont) distKgCont.classList.remove('d-none');
        if (distTraCont) distTraCont.classList.remove('d-none');
    } else {
        if (campoUnico) campoUnico.classList.remove('d-none');
        if (campoRango) campoRango.classList.add('d-none');
        if (distKgCont) distKgCont.classList.add('d-none');
        if (distTraCont) distTraCont.classList.add('d-none');
    }

    calcularDiasRango();
    calcularEnVivo();
}

function calcularDiasRango() {
    const esRango = document.getElementById('tipoRango')?.checked;
    const txtDias = document.getElementById('textoDiasRango');
    if (!esRango) {
        if (txtDias) txtDias.innerText = '1 jornada seleccionada';
        return 1;
    }

    const fDesde = document.getElementById('wizFechaDesde')?.value;
    const fHasta = document.getElementById('wizFechaHasta')?.value;
    const excluirDom = document.getElementById('wizExcluirDomingos')?.checked;

    if (!fDesde || !fHasta || fDesde > fHasta) {
        if (txtDias) txtDias.innerText = 'Seleccione un rango de fechas válido';
        return 0;
    }

    let cant = 0;
    let curr = new Date(fDesde + 'T00:00:00');
    const end = new Date(fHasta + 'T00:00:00');

    while (curr <= end) {
        if (!excluirDom || curr.getDay() !== 0) {
            cant++;
        }
        curr.setDate(curr.getDate() + 1);
    }

    if (txtDias) {
        txtDias.innerText = `${cant} jornada(s) seleccionada(s)` + (excluirDom ? ' (sin domingos)' : '');
    }
    return cant;
}

function limpiarFiltroTrabajador() {
    const input = document.getElementById('buscarTrabajador');
    if (input) input.value = '';
    const select = document.getElementById('trabajador_id');
    if (select) select.selectedIndex = 0;
    document.getElementById('infoAsignacion').innerText = '';
    const contador = document.getElementById('contadorTrabajadoresFiltrados');
    if (contador && select) {
        contador.innerText = `${select.options.length - 1} disponibles`;
    }
    if (autocompleteTrabajador) {
        autocompleteTrabajador.close();
    }
    actualizarTarifas();
    if (input) input.focus();
}

function cambiarRangoRegistros(rango) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('filtro_rango', rango);
    window.location.href = currentUrl.toString();
}

function actualizarTarifas() {
    const mod = document.getElementById('modalidad').value;
    const tarifaInput = document.getElementById('tarifa_aplicada');
    
    if (!tarifaInput.value || parseFloat(tarifaInput.value) === 0) {
        if (mod === 'Por kilo') {
            tarifaInput.value = 700;
        } else if (mod === 'Por día') {
            tarifaInput.value = 30000;
        } else {
            tarifaInput.value = 0;
        }
    }
    calcularEnVivo();
}

function actualizarTrabajador() {
    const selTrab = document.getElementById('trabajador_id');
    const opt = selTrab.options[selTrab.selectedIndex];
    if (!opt || !opt.value) return;

    const mod = opt.getAttribute('data-modalidad') || 'Por kilo';
    const cuadrilla = opt.getAttribute('data-cuadrilla');
    const chofer = opt.getAttribute('data-chofer');

    document.getElementById('modalidad').value = mod;
    document.getElementById('infoAsignacion').innerText = `Cuadrilla: ${cuadrilla || 'N/A'} | Chofer: ${chofer || 'N/A'}`;

    cambiarModalidad();
    actualizarTarifas();
}

function cambiarModalidad() {
    const mod = document.getElementById('modalidad').value;
    const campoKg = document.getElementById('campoKilos');
    const campoJor = document.getElementById('campoJornada');
    const campoTra = document.getElementById('campoTrato');
    const tarifaInput = document.getElementById('tarifa_aplicada');

    campoKg.classList.add('d-none');
    campoJor.classList.add('d-none');
    campoTra.classList.add('d-none');

    if (mod === 'Por kilo') {
        campoKg.classList.remove('d-none');
        if (parseFloat(tarifaInput.value) > 2000 || !tarifaInput.value) tarifaInput.value = 700;
    } else if (mod === 'Por día') {
        campoJor.classList.remove('d-none');
        if (parseFloat(tarifaInput.value) < 2000 || !tarifaInput.value) tarifaInput.value = 30000;
    } else if (mod === 'A trato') {
        campoTra.classList.remove('d-none');
        tarifaInput.value = 0;
    }

    calcularEnVivo();
}

function calcularEnVivo() {
    const mod = document.getElementById('modalidad').value;
    const tarifa = parseFloat(document.getElementById('tarifa_aplicada').value) || 0;
    const esRango = document.getElementById('tipoRango')?.checked;
    const diasEnRango = esRango ? (calcularDiasRango() || 1) : 1;
    let bruto = 0;

    if (mod === 'Por kilo') {
        const kg = parseFloat(document.getElementById('kilos').value) || 0;
        const distKg = document.querySelector('input[name="distribucion_kilos"]:checked')?.value || 'por_dia';
        const kgTotales = (esRango && distKg === 'por_dia') ? (kg * diasEnRango) : kg;
        bruto = kgTotales * tarifa;
    } else if (mod === 'Por día') {
        const diasJornal = parseFloat(document.getElementById('dias_trabajados').value) || 1;
        bruto = (diasJornal * diasEnRango) * tarifa;
    } else if (mod === 'A trato') {
        const montoTrato = parseFloat(document.getElementById('monto_trato').value) || 0;
        const distTrato = document.querySelector('input[name="distribucion_trato"]:checked')?.value || 'por_dia';
        bruto = (esRango && distTrato === 'por_dia') ? (montoTrato * diasEnRango) : montoTrato;
    }

    document.getElementById('txtBruto').innerText = '$' + Math.round(bruto).toLocaleString('es-CL');
    document.getElementById('txtLiquido').innerText = '$' + Math.round(bruto).toLocaleString('es-CL');
}

// =========================================================================
// MÓDULO: REGISTRO MASIVO POR CHOFER / FURGÓN
// =========================================================================
function cargarIntegrantesChoferMasivo(choferId) {
    const tbody = document.getElementById('tbodyIntegrantesChofer');
    const contador = document.getElementById('contadorIntegrantesFurgon');
    if (!tbody) return;

    if (!choferId) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-muted py-4 small">
                    <i class="fas fa-bus fa-2x mb-2 text-secondary opacity-50"></i><br>
                    Seleccione un Chofer arriba para cargar a su cuadrilla automáticamente.
                </td>
            </tr>`;
        if (contador) contador.innerText = '0 personas';
        calcularTotalMasivo();
        return;
    }

    const integrantes = window.VB_TRABAJADORES.filter(t => t.chofer_id === parseInt(choferId));

    if (integrantes.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-muted py-3 small">
                    <i class="fas fa-info-circle text-warning me-1"></i>
                    Este chofer no tiene cosechadores asignados actualmente. Puede asignarlos en el <a href="<?= base_url('/maestros/trabajadores') ?>">Maestro de Trabajadores</a> o agregar integrantes adicionales abajo.
                </td>
            </tr>`;
        if (contador) contador.innerText = '0 personas';
        calcularTotalMasivo();
        return;
    }

    if (contador) contador.innerText = `${integrantes.length} personas`;

    const modoGeneral = document.getElementById('selectModalidadLoteGeneral')?.value;
    const modForzada = (modoGeneral && modoGeneral !== 'auto') ? modoGeneral : null;

    let html = '';
    integrantes.forEach((t, idx) => {
        html += generarFilaMasivo(t, idx, modForzada);
    });

    tbody.innerHTML = html;
    calcularTotalMasivo();

    setTimeout(() => {
        const firstRow = tbody.querySelector('.fila-masivo');
        if (firstRow) enfocarInputActivoFila(firstRow);
    }, 100);
}

function generarFilaMasivo(t, idx, modForzada = null) {
    const mod = modForzada || t.modalidad || 'Por kilo';
    const isExtra = !!t.es_extra;
    const tarifaKilo = parseFloat(document.getElementById('tarifaMasivoKilo')?.value) || 700;
    const tarifaDia = parseFloat(document.getElementById('tarifaMasivoDia')?.value) || 30000;
    const tarifaInicial = (mod === 'Por kilo') ? tarifaKilo : ((mod === 'Por día') ? tarifaDia : 0);

    return `
        <tr class="fila-masivo ${isExtra ? 'table-warning' : ''}" data-idx="${idx}" data-trabajador-id="${t.id}" data-modalidad-habitual="${escapeHtml(t.modalidad || 'Por kilo')}">
            <td class="text-center">
                <input type="checkbox" 
                       class="form-check-input check-incluido-masivo" 
                       name="pesajes[${idx}][incluido]" 
                       value="1" 
                       checked 
                       onchange="calcularTotalMasivo()"
                       title="Incluir este cosechador en el guardado">
                <input type="hidden" name="pesajes[${idx}][trabajador_id]" value="${t.id}">
                <input type="hidden" name="pesajes[${idx}][tarifa_aplicada]" class="input-tarifa-fila" value="${tarifaInicial}">
            </td>
            <td>
                <div class="fw-bold small text-truncate" style="max-width: 170px;" title="${escapeHtml(t.nombre)}">
                    ${escapeHtml(t.nombre)}
                    ${isExtra ? '<span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">Extra</span>' : ''}
                </div>
                <div class="text-muted font-monospace" style="font-size: 0.72rem;">${escapeHtml(t.rut)}</div>
            </td>
            <td>
                <select name="pesajes[${idx}][modalidad]" 
                        class="form-select form-select-sm select-modalidad-fila fw-semibold" 
                        style="font-size: 0.78rem; padding: 2px 6px;"
                        data-idx="${idx}"
                        onchange="cambiarModalidadFila(${idx})">
                    <option value="Por kilo" ${mod === 'Por kilo' ? 'selected' : ''}>Por Kilo</option>
                    <option value="Por día" ${mod === 'Por día' ? 'selected' : ''}>Por Día</option>
                    <option value="A trato" ${mod === 'A trato' ? 'selected' : ''}>A Trato</option>
                </select>
            </td>
            <td class="text-end celda-produccion">
                <!-- Modo Kilos -->
                <div class="cont-prod-kilo ${mod === 'Por kilo' ? '' : 'd-none'}">
                    <div class="input-group input-group-sm">
                        <input type="number" 
                               step="0.01" 
                               name="pesajes[${idx}][kilos]" 
                               class="form-control form-control-sm text-end fw-bold text-primary input-kilos-masivo font-monospace" 
                               placeholder="0.0" 
                               data-idx="${idx}"
                               oninput="calcularTotalMasivo()" 
                               onkeydown="navegarTeclasMasivo(event, this)">
                        <span class="input-group-text px-1 text-muted" style="font-size: 0.7rem;">kg</span>
                    </div>
                </div>
                <!-- Modo Día -->
                <div class="cont-prod-dia ${mod === 'Por día' ? '' : 'd-none'}">
                    <div class="input-group input-group-sm">
                        <select name="pesajes[${idx}][dias_trabajados]" 
                                class="form-select form-select-sm text-end fw-bold text-info input-dias-masivo font-monospace" 
                                data-idx="${idx}"
                                onchange="calcularTotalMasivo()"
                                onkeydown="navegarTeclasMasivo(event, this)">
                            <option value="1.0" selected>1.0 d</option>
                            <option value="0.5">0.5 d</option>
                            <option value="1.5">1.5 d</option>
                            <option value="2.0">2.0 d</option>
                        </select>
                    </div>
                </div>
                <!-- Modo Trato -->
                <div class="cont-prod-trato ${mod === 'A trato' ? '' : 'd-none'}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text px-1 text-muted" style="font-size: 0.7rem;">$</span>
                        <input type="number" 
                               step="1" 
                               name="pesajes[${idx}][monto_trato]" 
                               class="form-control form-control-sm text-end fw-bold text-success input-trato-masivo font-monospace" 
                               placeholder="0" 
                               data-idx="${idx}"
                               oninput="calcularTotalMasivo()" 
                               onkeydown="navegarTeclasMasivo(event, this)">
                    </div>
                </div>
            </td>
            <td class="text-end">
                <span class="fw-bold font-monospace small subtotal-fila-masivo text-success">$0</span>
            </td>
        </tr>`;
}

function cambiarModalidadFila(idx) {
    const fila = document.querySelector(`tr.fila-masivo[data-idx="${idx}"]`);
    if (!fila) return;

    const mod = fila.querySelector('.select-modalidad-fila').value;
    const contKilo = fila.querySelector('.cont-prod-kilo');
    const contDia = fila.querySelector('.cont-prod-dia');
    const contTrato = fila.querySelector('.cont-prod-trato');
    const tarifaInput = fila.querySelector('.input-tarifa-fila');

    const tarifaKilo = parseFloat(document.getElementById('tarifaMasivoKilo')?.value) || 700;
    const tarifaDia = parseFloat(document.getElementById('tarifaMasivoDia')?.value) || 30000;

    contKilo.classList.add('d-none');
    contDia.classList.add('d-none');
    contTrato.classList.add('d-none');

    if (mod === 'Por kilo') {
        contKilo.classList.remove('d-none');
        if (tarifaInput) tarifaInput.value = tarifaKilo;
    } else if (mod === 'Por día') {
        contDia.classList.remove('d-none');
        if (tarifaInput) tarifaInput.value = tarifaDia;
    } else if (mod === 'A trato') {
        contTrato.classList.remove('d-none');
        if (tarifaInput) tarifaInput.value = 0;
    }

    calcularTotalMasivo();
}

function aplicarModalidadGeneralLote(modo) {
    document.querySelectorAll('.fila-masivo').forEach(fila => {
        const idx = fila.getAttribute('data-idx');
        const selMod = fila.querySelector('.select-modalidad-fila');
        if (!selMod) return;

        if (modo === 'auto') {
            const modHabitual = fila.getAttribute('data-modalidad-habitual') || 'Por kilo';
            selMod.value = modHabitual;
        } else {
            selMod.value = modo;
        }
        cambiarModalidadFila(idx);
    });
}

function actualizarTarifasEnTablaMasiva() {
    const tarifaKilo = parseFloat(document.getElementById('tarifaMasivoKilo')?.value) || 700;
    const tarifaDia = parseFloat(document.getElementById('tarifaMasivoDia')?.value) || 30000;
    const legacy = document.getElementById('tarifaMasivoLegacy');
    if (legacy) legacy.value = tarifaKilo;

    document.querySelectorAll('.fila-masivo').forEach(fila => {
        const mod = fila.querySelector('.select-modalidad-fila')?.value || 'Por kilo';
        const tarifaFila = fila.querySelector('.input-tarifa-fila');
        if (tarifaFila) {
            if (mod === 'Por kilo') tarifaFila.value = tarifaKilo;
            else if (mod === 'Por día') tarifaFila.value = tarifaDia;
            else tarifaFila.value = 0;
        }
    });

    calcularTotalMasivo();
}

function agregarCosechadorExtraAFurgon() {
    const select = document.getElementById('selectAgregarExtraFurgon');
    const trabajadorId = parseInt(select.value);
    if (!trabajadorId) return;

    const t = window.VB_TRABAJADORES.find(item => item.id === trabajadorId);
    if (!t) return;

    const tbody = document.getElementById('tbodyIntegrantesChofer');
    const yaExiste = tbody.querySelector(`tr[data-trabajador-id="${trabajadorId}"]`);
    if (yaExiste) {
        alert('Este cosechador ya se encuentra en la lista.');
        enfocarInputActivoFila(yaExiste);
        return;
    }

    if (tbody.querySelector('td[colspan]')) {
        tbody.innerHTML = '';
    }

    const idx = tbody.querySelectorAll('.fila-masivo').length;
    const tExtra = Object.assign({}, t, { es_extra: true });
    const modoGeneral = document.getElementById('selectModalidadLoteGeneral')?.value;
    const modForzada = (modoGeneral && modoGeneral !== 'auto') ? modoGeneral : null;

    const filaHtml = generarFilaMasivo(tExtra, idx, modForzada);
    tbody.insertAdjacentHTML('beforeend', filaHtml);

    select.value = '';
    calcularTotalMasivo();

    const nuevaFila = tbody.querySelector(`tr.fila-masivo[data-idx="${idx}"]`);
    enfocarInputActivoFila(nuevaFila);
}

function toggleAllMasivo(checked) {
    document.querySelectorAll('.check-incluido-masivo').forEach(chk => {
        chk.checked = checked;
    });
    calcularTotalMasivo();
}

function calcularTotalMasivo() {
    let totalKilos = 0;
    let totalDias = 0;
    let totalDinero = 0;
    let totalPesajes = 0;

    const tarifaKilo = parseFloat(document.getElementById('tarifaMasivoKilo')?.value) || 700;
    const tarifaDia = parseFloat(document.getElementById('tarifaMasivoDia')?.value) || 30000;

    document.querySelectorAll('.fila-masivo').forEach(fila => {
        const chk = fila.querySelector('.check-incluido-masivo');
        const mod = fila.querySelector('.select-modalidad-fila')?.value || 'Por kilo';
        const subtotalEl = fila.querySelector('.subtotal-fila-masivo');
        let subtotalFila = 0;
        let tieneDatoValido = false;

        if (chk && chk.checked) {
            if (mod === 'Por kilo') {
                const inputKg = fila.querySelector('.input-kilos-masivo');
                const kg = parseFloat(inputKg?.value) || 0;
                if (kg > 0) {
                    subtotalFila = Math.round(kg * tarifaKilo);
                    totalKilos += kg;
                    tieneDatoValido = true;
                }
            } else if (mod === 'Por día') {
                const selectDia = fila.querySelector('.input-dias-masivo');
                const dias = parseFloat(selectDia?.value) || 0;
                if (dias > 0) {
                    subtotalFila = Math.round(dias * tarifaDia);
                    totalDias += dias;
                    tieneDatoValido = true;
                }
            } else if (mod === 'A trato') {
                const inputTrato = fila.querySelector('.input-trato-masivo');
                const trato = parseFloat(inputTrato?.value) || 0;
                if (trato > 0) {
                    subtotalFila = Math.round(trato);
                    tieneDatoValido = true;
                }
            }

            if (tieneDatoValido) {
                totalPesajes++;
                totalDinero += subtotalFila;
            }
        }

        if (subtotalEl) {
            subtotalEl.innerText = '$' + subtotalFila.toLocaleString('es-CL');
            if (subtotalFila > 0) {
                subtotalEl.className = 'fw-bold font-monospace small subtotal-fila-masivo text-success';
            } else {
                subtotalEl.className = 'fw-bold font-monospace small subtotal-fila-masivo text-muted';
            }
        }
    });

    const txtKilos = document.getElementById('txtTotalKilosMasivo');
    const txtDias = document.getElementById('txtTotalDiasMasivo');
    const txtDinero = document.getElementById('txtTotalDineroMasivo');
    const badge = document.getElementById('badgePesajesMasivo');

    if (txtKilos) txtKilos.innerText = totalKilos.toLocaleString('es-CL', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' kg';
    if (txtDias) txtDias.innerText = totalDias.toLocaleString('es-CL', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' d';
    if (txtDinero) txtDinero.innerText = '$' + Math.round(totalDinero).toLocaleString('es-CL');
    if (badge) badge.innerText = `${totalPesajes} personas`;
}

function enfocarInputActivoFila(fila) {
    if (!fila) return;
    const mod = fila.querySelector('.select-modalidad-fila')?.value || 'Por kilo';
    let target = null;
    if (mod === 'Por kilo') target = fila.querySelector('.input-kilos-masivo');
    else if (mod === 'Por día') target = fila.querySelector('.input-dias-masivo');
    else if (mod === 'A trato') target = fila.querySelector('.input-trato-masivo');

    if (target) {
        target.focus();
        if (target.select) target.select();
    }
}

function navegarTeclasMasivo(e, currentInput) {
    if (e.key === 'Enter' || e.key === 'ArrowDown') {
        e.preventDefault();
        const filas = Array.from(document.querySelectorAll('.fila-masivo'));
        const filaActual = currentInput.closest('.fila-masivo');
        const currentIdx = filas.indexOf(filaActual);
        if (currentIdx !== -1 && currentIdx < filas.length - 1) {
            const siguienteFila = filas[currentIdx + 1];
            enfocarInputActivoFila(siguienteFila);
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const filas = Array.from(document.querySelectorAll('.fila-masivo'));
        const filaActual = currentInput.closest('.fila-masivo');
        const currentIdx = filas.indexOf(filaActual);
        if (currentIdx > 0) {
            const anteriorFila = filas[currentIdx - 1];
            enfocarInputActivoFila(anteriorFila);
        }
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

// =========================================================================
// GESTIÓN DE ELIMINACIÓN SEGURA (SOFT-DELETE INDIVIDUAL Y MASIVO)
// =========================================================================
function toggleAllRegistros(checked) {
    document.querySelectorAll('.chk-registro').forEach(chk => {
        chk.checked = checked;
    });
    actualizarBarraEliminacion();
}

function deseleccionarTodosRegistros() {
    const master = document.getElementById('masterCheckRegistros');
    if (master) master.checked = false;
    document.querySelectorAll('.chk-registro').forEach(chk => chk.checked = false);
    actualizarBarraEliminacion();
}

function actualizarBarraEliminacion() {
    const seleccionados = document.querySelectorAll('.chk-registro:checked');
    const barra = document.getElementById('barraAccionesMasivas');
    const txtCount = document.getElementById('txtSeleccionadosCount');
    const master = document.getElementById('masterCheckRegistros');
    const totalChk = document.querySelectorAll('.chk-registro').length;

    if (master && totalChk > 0) {
        master.checked = (seleccionados.length === totalChk);
        master.indeterminate = (seleccionados.length > 0 && seleccionados.length < totalChk);
    }

    if (seleccionados.length > 0) {
        if (barra) barra.classList.remove('d-none');
        if (txtCount) txtCount.textContent = `${seleccionados.length} registro(s) seleccionado(s)`;
    } else {
        if (barra) barra.classList.add('d-none');
    }
}

function eliminarPesajeIndividual(id, trabajadorNombre) {
    if (!confirm(`¿Está seguro de eliminar el registro de pesaje de "${trabajadorNombre}"?\n\nPor seguridad y auditoría, el registro se ocultará de la nómina pero permanecerá resguardado en la base de datos.`)) {
        return;
    }

    const form = document.getElementById('formEliminarIndividual');
    if (form) {
        form.action = `/cosecha/eliminar/` + id;
        form.submit();
    }
}

function confirmarEliminarMasivo() {
    const seleccionados = Array.from(document.querySelectorAll('.chk-registro:checked')).map(c => c.value);
    if (seleccionados.length === 0) {
        alert('Seleccione al menos un registro para eliminar.');
        return;
    }

    if (!confirm(`¿Está seguro de eliminar los ${seleccionados.length} registros de cosecha seleccionados?\n\nPor seguridad, los datos quedarán resguardados en la base de datos para auditoría, pero no aparecerán en la liquidación ni en los cálculos de faena.`)) {
        return;
    }

    const contenedor = document.getElementById('contenedorIdsEliminar');
    const form = document.getElementById('formEliminarMasivo');
    if (contenedor && form) {
        contenedor.innerHTML = '';
        seleccionados.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = id;
            contenedor.appendChild(inp);
        });
        form.submit();
    }
}
</script>
<?= $this->endSection() ?>
