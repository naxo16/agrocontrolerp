<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Header Institucional -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1" style="color: var(--vb-primary);">
                <i class="fas fa-file-import me-2"></i>Recepción y Conciliación Inteligente de Planillas
            </h3>
            <span class="text-muted">Detección automática de formato, clasificación documental, validación de reglas de negocio y conciliación</span>
        </div>
        <div>
            <span class="badge bg-success-subtle text-success border border-success-subtle py-2 px-3 fs-6">
                <i class="fas fa-shield-alt me-1"></i>Importación Segura con Trazabilidad
            </span>
        </div>
    </div>

    <!-- Barra de Flujo Inteligente de 5 Pasos -->
    <div class="vb-card p-3 mb-4">
        <div class="row text-center g-2 small">
            <div class="col">
                <div class="p-2 rounded bg-success text-white fw-bold">
                    <i class="fas fa-upload d-block mb-1"></i>1. Recepción
                </div>
            </div>
            <div class="col">
                <div class="p-2 rounded bg-light border text-muted">
                    <i class="fas fa-search d-block mb-1"></i>2. Detección & Tipo
                </div>
            </div>
            <div class="col">
                <div class="p-2 rounded bg-light border text-muted">
                    <i class="fas fa-check-circle d-block mb-1"></i>3. Reglas de Negocio
                </div>
            </div>
            <div class="col">
                <div class="p-2 rounded bg-light border text-muted">
                    <i class="fas fa-tasks d-block mb-1"></i>4. Bandeja de Revisión
                </div>
            </div>
            <div class="col">
                <div class="p-2 rounded bg-light border text-muted">
                    <i class="fas fa-balance-scale d-block mb-1"></i>5. Conciliación
                </div>
            </div>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="vb-card shadow-sm">
                <div class="vb-card__header d-flex justify-content-between align-items-center">
                    <h5 class="vb-card__title mb-0">
                        <i class="fas fa-cloud-upload-alt text-success me-2"></i>Subir Documento o Fotografía de Faena
                    </h5>
                    <span class="badge bg-dark"><i class="fas fa-microchip me-1"></i>Auto-Clasificación</span>
                </div>

                <form action="<?= base_url('/cosecha/scan/subir') ?>" method="post" enctype="multipart/form-data" class="p-4">
                    <?= csrf_field() ?>

                    <!-- Banner de Descarga de Plantilla Oficial para Fundos -->
                    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center mb-4 border-success-subtle shadow-sm p-3 rounded" style="background-color: #f1f8f0; border-left: 5px solid var(--vb-primary);">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-file-excel fa-2x" style="color: var(--vb-primary);"></i>
                            <div>
                                <h6 class="fw-bold mb-1" style="color: var(--vb-primary);">
                                    Plantilla Oficial de Cosecha para Fundos y Báscula (.xlsx)
                                </h6>
                                <p class="mb-0 small text-muted">
                                    Plantilla oficial vacía con estructura formal y moderna, sin datos precargados. Diseñada con columnas estándar, fórmulas de totalización vivas y validación Módulo 11 para su llenado en terreno o báscula.
                                </p>
                            </div>
                        </div>
                        <div class="mt-2 mt-md-0">
                            <a href="<?= base_url('/cosecha/descargar_plantilla_fundo') ?>" class="btn btn-vb-primary btn-sm fw-bold shadow-sm">
                                <i class="fas fa-download me-1"></i>Descargar Plantilla Excel
                            </a>
                        </div>
                    </div>

                    <!-- Alerta informativa -->
                    <div class="alert alert-info d-flex align-items-start gap-2 mb-4 py-2">
                        <i class="fas fa-info-circle mt-1 fs-5"></i>
                        <div class="small">
                            <strong>Importación inteligente:</strong> No se asumen datos a ciegas. El motor inspeccionará las columnas, encabezados y contenido del archivo para clasificar si corresponde a <em>Registro de Cosecha (kilos)</em>, <em>Asistencia</em>, <em>Liquidación</em> o <em>Matriz</em>. Cualquier discrepancia con el fundo será reportada en la bandeja de prevalidación.
                        </div>
                    </div>

                    <!-- Zona de Carga de Archivo -->
                    <div class="mb-4" data-tour="scan-archivo">
                        <label class="form-label fw-bold fs-5 mb-2">
                            <i class="fas fa-paperclip me-1 text-success"></i>Seleccionar o Arrastrar Archivo
                        </label>
                        <div class="p-4 border-2 border-dashed rounded text-center bg-light" style="border: 2px dashed #b5c7b3;">
                            <i class="fas fa-file-excel text-success fa-3x mb-2 d-inline-block"></i>
                            <i class="fas fa-file-csv text-primary fa-3x mb-2 d-inline-block ms-2"></i>
                            <i class="fas fa-camera text-secondary fa-3x mb-2 d-inline-block ms-2"></i>
                            <h6 class="fw-bold mt-2">Hojas de cálculo Excel, archivos CSV o Fotografías de Báscula</h6>
                            <p class="text-muted small mb-3">Formatos admitidos: .xlsx, .csv, .tsv, .txt, .pdf, .jpg, .png, .webp (Hasta 15 MB)</p>
                            <input type="file" name="foto_planilla" id="foto_planilla" class="form-control form-control-lg" accept=".xlsx,.csv,.tsv,.txt,image/*,.pdf" capture="environment" required>
                        </div>
                    </div>

                    <!-- Contexto Sugerido / Predeterminado Versátil para Faenas Reales -->
                    <div class="border rounded p-3 mb-4 bg-white shadow-xs" data-tour="scan-origen">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0 text-dark small text-uppercase">
                                <i class="fas fa-sliders-h me-1 text-primary"></i>Opciones y Contexto de Faena (Versatilidad Terreno)
                            </label>
                            <span class="badge bg-light text-muted border small">El sistema contrastará con el contenido</span>
                        </div>

                        <!-- Selector de Modo de Fecha: Día Único vs Rango de Fechas -->
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-6">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="tipo_rango" id="scanTipoUnico" value="unico" checked onchange="toggleScanRango()">
                                    <label class="form-check-label fw-bold small" for="scanTipoUnico">
                                        <i class="fas fa-calendar-day text-primary me-1"></i>Faena de 1 Solo Día
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="tipo_rango" id="scanTipoRango" value="rango" onchange="toggleScanRango()">
                                    <label class="form-check-label fw-bold small" for="scanTipoRango">
                                        <i class="fas fa-calendar-week text-success me-1"></i>Período / Rango de Fechas (Semana o Quincena)
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 text-md-end text-muted small">
                                <i class="fas fa-info-circle me-1"></i>Permite cualquier año o fecha pasada (ej: 2024, 2025, 2026).
                            </div>
                        </div>

                        <!-- Contenedor Fecha Única -->
                        <div id="scanContenedorFechaUnica" class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark mb-1">Fecha de Faena:</label>
                                <input type="date" name="fecha" id="scanFecha" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm fw-bold">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-muted mb-1">Aviso:</label>
                                <div class="small text-muted pt-1">Si la planilla trae una fecha impresa en su encabezado, el sistema te avisará en la bandeja si no coincide.</div>
                            </div>
                        </div>

                        <!-- Contenedor Rango de Fechas -->
                        <div id="scanContenedorFechaRango" class="p-3 bg-light rounded border mb-3 d-none">
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">Fecha Inicial (Desde):</label>
                                    <input type="date" name="fecha_desde" id="scanFechaDesde" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm fw-bold">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">Fecha Final (Hasta):</label>
                                    <input type="date" name="fecha_hasta" id="scanFechaHasta" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm fw-bold">
                                </div>
                            </div>
                            <div class="row g-2 align-items-center">
                                <div class="col-12">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="excluir_domingos" id="scanExcluirDomingos" value="1" checked>
                                        <label class="form-check-label small" for="scanExcluirDomingos">Excluir domingos (faena Lunes a Sábado)</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fundo, Chofer, Tarifa y Modalidad -->
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Fundo Sugerido</label>
                                <select name="fundo_id" class="form-select form-select-sm">
                                    <option value="0">-- Autodetectar desde planilla --</option>
                                    <?php foreach ($fundos as $f): ?>
                                        <option value="<?= $f['id_fundo'] ?>">
                                            <?= esc($f['nombre_fundo']) ?> ($<?= number_format($f['tarifa_kilo_base'], 0) ?>/kg)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Chofer / Furgón</label>
                                <select name="chofer_id" class="form-select form-select-sm">
                                    <option value="0">-- Cuadrilla General --</option>
                                    <?php foreach ($choferes as $ch): ?>
                                        <option value="<?= $ch['id_chofer'] ?>">
                                            <?= esc($ch['nombre_completo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold" title="Tarifa por kilo o jornal sugerida">Tarifa Base Sugerida ($)</label>
                                <input type="number" step="0.01" name="tarifa_sugerida" id="scanTarifaSugerida" class="form-control form-control-sm text-success fw-bold" placeholder="Ej: 700 o 30000">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Modalidad Sugerida</label>
                                <select name="modalidad_sugerida" class="form-select form-select-sm">
                                    <option value="auto" selected>-- Autodetectar --</option>
                                    <option value="Por kilo">Por Kilo</option>
                                    <option value="Por día">Por Día (Jornal)</option>
                                    <option value="A trato">A Trato</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-vb-primary w-100 py-3 fs-5 shadow" data-tour="scan-submit">
                        <i class="fas fa-microscope me-2"></i>Clasificar, Validar y Abrir Bandeja de Revisión &rarr;
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleScanRango() {
    const esRango = document.getElementById('scanTipoRango')?.checked;
    const cUnico = document.getElementById('scanContenedorFechaUnica');
    const cRango = document.getElementById('scanContenedorFechaRango');
    if (esRango) {
        if (cUnico) cUnico.classList.add('d-none');
        if (cRango) cRango.classList.remove('d-none');
    } else {
        if (cUnico) cUnico.classList.remove('d-none');
        if (cRango) cRango.classList.add('d-none');
    }
}
</script>
<?= $this->endSection() ?>
