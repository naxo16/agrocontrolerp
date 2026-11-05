<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Header Institucional -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-success mb-1" style="color: var(--vb-primary) !important;">
                <i class="fas fa-seedling me-2"></i>Panel General de Cosecha & Faenas
            </h2>
            <p class="text-muted mb-0"><?= esc(brand_company()) ?> · Temporada Activa</p>
        </div>
        <div class="d-flex gap-2" data-tour="dash-actions">
            <a href="<?= base_url('/cosecha/registro') ?>" class="btn btn-vb-primary shadow-sm">
                <i class="fas fa-plus me-1"></i>Nuevo Pesaje
            </a>
            <a href="<?= base_url('/liquidacion') ?>" class="btn btn-vb-berry shadow-sm">
                <i class="fas fa-calculator me-1"></i>Calcular Liquidaciones
            </a>
        </div>
    </div>

    <!-- Tarjetas KPI -->
    <div class="row g-3 mb-4" data-tour="dash-kpis">
        <div class="col-md-3">
            <a href="<?= base_url('/maestros/trabajadores') ?>" class="text-decoration-none text-reset">
                <div class="vb-card mb-0 border-start border-4 border-success h-100 shadow-sm" style="transition: transform 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Cosechadores Activos</div>
                            <h3 class="fw-bold mb-0 text-dark"><?= esc($totalTrabajadores) ?></h3>
                            <small class="text-success"><i class="fas fa-arrow-right me-1"></i>Ver nómina completa</small>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-success fs-3">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="<?= base_url('/maestros/choferes') ?>" class="text-decoration-none text-reset">
                <div class="vb-card mb-0 border-start border-4 border-primary h-100 shadow-sm" style="transition: transform 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Choferes / Furgones</div>
                            <h3 class="fw-bold mb-0 text-dark"><?= esc($totalChoferes) ?></h3>
                            <small class="text-primary"><i class="fas fa-arrow-right me-1"></i>Ver flota y choferes</small>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-primary fs-3">
                            <i class="fas fa-bus"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="<?= base_url('/liquidacion') ?>" class="text-decoration-none text-reset">
                <div class="vb-card mb-0 border-start border-4 border-info h-100 shadow-sm" style="transition: transform 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Kilos Acumulados</div>
                            <h3 class="fw-bold mb-0 text-dark"><?= number_format($totalKilos, 1, ',', '.') ?> kg</h3>
                            <small class="text-info"><i class="fas fa-arrow-right me-1"></i>Ver balance de faenas</small>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-info fs-3">
                            <i class="fas fa-weight-hanging"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="<?= base_url('/adelantos') ?>" class="text-decoration-none text-reset">
                <div class="vb-card mb-0 border-start border-4 border-danger h-100 shadow-sm" style="transition: transform 0.15s ease;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Vales y Adelantos</div>
                            <h3 class="fw-bold mb-0 text-danger">$<?= number_format($totalAdelantos, 0, ',', '.') ?></h3>
                            <small class="text-danger"><i class="fas fa-arrow-right me-1"></i>Ver anticipos</small>
                        </div>
                        <div class="p-3 bg-light rounded-circle text-danger fs-3">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Accesos Rápidos y Últimos Registros -->
    <div class="row g-4">
        <div class="col-lg-8" data-tour="dash-recientes">
            <div class="vb-card">
                <div class="vb-card__header">
                    <h5 class="vb-card__title">
                        <i class="fas fa-history text-success"></i>Faenas y Pesajes Recientes
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= base_url('/maestros/trabajadores') ?>" class="small text-decoration-none fw-bold text-success me-2">
                            <i class="fas fa-users me-1"></i>Ver Todos los Trabajadores
                        </a>
                        <span class="text-muted">|</span>
                        <a href="<?= base_url('/liquidacion') ?>" class="small text-decoration-none fw-bold" style="color: var(--vb-berry);">
                            <i class="fas fa-calculator me-1"></i>Ver Liquidaciones &rarr;
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="vb-table" data-no-paginate="true">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Cosechador</th>
                                <th>Fundo</th>
                                <th>Modalidad</th>
                                <th>Kilos / Jornada</th>
                                <th>Líquido Día</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimosRegistros)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle me-1"></i>No hay registros ingresados para este mes aún.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($ultimosRegistros, 0, 8) as $reg): ?>
                                    <tr>
                                        <td><?= esc(formato_fecha_cl($reg['fecha'])) ?></td>
                                        <td class="fw-bold"><?= esc($reg['trabajador_nombre']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= esc($reg['nombre_fundo']) ?></span></td>
                                        <td><?= esc($reg['modalidad']) ?></td>
                                        <td>
                                            <?php if ($reg['modalidad'] === 'Por kilo'): ?>
                                                <?= number_format($reg['kilos'], 1) ?> kg
                                            <?php elseif ($reg['modalidad'] === 'Por día'): ?>
                                                <?= $reg['dias_trabajados'] ?> día(s)
                                            <?php else: ?>
                                                A trato
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-success">$<?= number_format($reg['liquido_dia'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="vb-card">
                <div class="vb-card__header">
                    <h5 class="vb-card__title">
                        <i class="fas fa-bolt text-warning"></i>Accesos Operativos
                    </h5>
                </div>
                <div class="list-group list-group-flush">
                    <a href="<?= base_url('/cosecha/registro') ?>" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="p-2 bg-success text-white rounded me-3"><i class="fas fa-balance-scale"></i></div>
                        <div>
                            <div class="fw-bold">Ingreso Diario de Báscula</div>
                            <small class="text-muted">Captura rápida en terreno o teclado</small>
                        </div>
                    </a>
                    <a href="<?= base_url('/liquidacion?tipo_periodo=Semanal') ?>" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="p-2 bg-primary text-white rounded me-3"><i class="fas fa-file-invoice-dollar"></i></div>
                        <div>
                            <div class="fw-bold">Liquidación Semanal</div>
                            <small class="text-muted">Cálculo con furgón y vales</small>
                        </div>
                    </a>
                    <a href="<?= base_url('/matriz') ?>" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="p-2 bg-info text-white rounded me-3"><i class="fas fa-table"></i></div>
                        <div>
                            <div class="fw-bold">Matriz Mensual Pivote</div>
                            <small class="text-muted">Cuadro de mando días 1 al 31</small>
                        </div>
                    </a>
                    <a href="<?= base_url('/cosecha/scan') ?>" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                        <div class="p-2 bg-dark text-white rounded me-3"><i class="fas fa-camera"></i></div>
                        <div>
                            <div class="fw-bold">Scan Móvil de Planillas</div>
                            <small class="text-muted">Foto de terreno y revisión asistida</small>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
