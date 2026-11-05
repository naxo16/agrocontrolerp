<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-id-card me-2"></i>Maestro de Choferes / Jefes de Cuadrilla
            </h3>
            <span class="text-muted">Llave única de transporte y supervisión en terreno</span>
        </div>
        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
        <button type="button" class="btn btn-vb-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoChofer">
            <i class="fas fa-plus-circle me-1"></i>Nuevo Chofer / Jefe
        </button>
        <?php else: ?>
        <span class="badge bg-secondary px-3 py-2"><i class="fas fa-eye me-1"></i>Modo Consulta</span>
        <?php endif; ?>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('info')): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle me-1"></i><?= session()->getFlashdata('info') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-1"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="vb-card">
        <div class="table-responsive">
            <table class="vb-table" data-paginate="true" data-page-size="10" data-search-placeholder="Buscar por chofer, RUT, cuadrilla o patente...">
                <thead>
                    <tr>
                        <th>R.U.T.</th>
                        <th>Chofer / Jefe</th>
                        <th>Teléfono</th>
                        <th>Cuadrilla a Cargo</th>
                        <th>Furgón Habitual</th>
                        <th>Pasajeros Activos</th>
                        <th>Estado</th>
                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                            <th class="text-end">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($choferes as $ch): ?>
                        <tr>
                            <td class="fw-bold font-monospace"><?= esc($ch['rut']) ?></td>
                            <td class="fw-bold"><?= esc($ch['nombre_completo']) ?></td>
                            <td><?= esc($ch['telefono'] ?? 'Sin teléfono') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($ch['nombre_cuadrilla'] ?? 'Sin cuadrilla') ?></span></td>
                            <td><span class="badge bg-dark"><?= esc($ch['patente_habitual'] ?? 'Sin furgón') ?></span></td>
                            <td class="fw-bold text-center"><?= esc($ch['total_pasajeros_activos']) ?></td>
                            <td>
                                <?php if ($ch['is_active']): ?>
                                    <span class="vb-badge-active"><i class="fas fa-check me-1"></i>Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fas fa-ban me-1"></i>Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" title="Editar Chofer" data-bs-toggle="modal" data-bs-target="#modalEditarChofer<?= (int)$ch['id_chofer'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                                        <form action="<?= base_url('/maestros/choferes/eliminar/' . $ch['id_chofer']) ?>" method="post" class="d-inline"
                                              data-confirm="¿Está seguro de que desea eliminar o desactivar al chofer <strong><?= esc($ch['nombre_completo']) ?></strong> (RUT: <?= esc($ch['rut']) ?>)? Si tiene furgón o faenas asignadas quedará desactivado para preservar la integridad operativa."
                                              data-confirm-title="Eliminar Chofer"
                                              data-confirm-btn="Sí, Eliminar">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar chofer">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
<!-- Modal Nuevo Chofer -->
<div class="modal fade" id="modalNuevoChofer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                    <i class="fas fa-plus-circle me-2"></i>Registrar Chofer / Jefe de Cuadrilla
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('/maestros/choferes/guardar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">R.U.T. Chileno</label>
                        <input type="text" name="rut" class="form-control font-monospace" placeholder="12.345.678-9" maxlength="12" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre Completo</label>
                        <input type="text" name="nombre_completo" class="form-control" placeholder="Nombre y Apellidos" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Teléfono de Contacto</label>
                        <input type="tel" name="telefono" class="form-control" placeholder="+56 9 1234 5678" maxlength="20">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-vb-primary">Guardar Chofer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin']) && !empty($choferes)): ?>
    <?php foreach ($choferes as $ch): ?>
    <!-- Modal Editar Chofer #<?= (int)$ch['id_chofer'] ?> -->
    <div class="modal fade" id="modalEditarChofer<?= (int)$ch['id_chofer'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                        <i class="fas fa-edit me-2"></i>Editar Chofer: <?= esc($ch['nombre_completo']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?= base_url('/maestros/choferes/editar/' . $ch['id_chofer']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">R.U.T. Chileno</label>
                            <input type="text" name="rut" class="form-control font-monospace" value="<?= esc($ch['rut']) ?>" maxlength="12" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre Completo</label>
                            <input type="text" name="nombre_completo" class="form-control" value="<?= esc($ch['nombre_completo']) ?>" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Teléfono de Contacto</label>
                            <input type="tel" name="telefono" class="form-control" value="<?= esc($ch['telefono'] ?? '') ?>" maxlength="20">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Estado</label>
                            <select name="is_active" class="form-select">
                                <option value="1" <?= $ch['is_active'] ? 'selected' : '' ?>>Activo</option>
                                <option value="0" <?= !$ch['is_active'] ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-vb-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>
