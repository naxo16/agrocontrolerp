<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-bus me-2"></i>Maestro de Furgones de Transporte
            </h3>
            <span class="text-muted">Vehículos físicos asignados a choferes para el traslado de cuadrillas (sin restricciones de capacidad)</span>
        </div>
        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
        <button type="button" class="btn btn-vb-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoFurgon">
            <i class="fas fa-plus-circle me-1"></i>Nuevo Furgón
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
            <table class="vb-table" data-paginate="true" data-page-size="10" data-search-placeholder="Buscar por patente, modelo, chofer o RUT...">
                <thead>
                    <tr>
                        <th>Patente</th>
                        <th>Marca / Modelo</th>
                        <th>Chofer Habitual</th>
                        <th>R.U.T. Chofer</th>
                        <th>Teléfono</th>
                        <th class="text-center">Cosechadores Asignados</th>
                        <th>Estado</th>
                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                            <th class="text-end">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($furgones)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No hay furgones registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($furgones as $f): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><span class="badge bg-dark fs-6"><?= esc($f['patente']) ?></span></td>
                                <td class="fw-bold"><?= esc($f['marca_modelo']) ?></td>
                                <td class="fw-bold"><?= esc($f['chofer_nombre'] ?? 'Sin chofer asignado') ?></td>
                                <td class="font-monospace small"><?= esc($f['chofer_rut'] ?? '-') ?></td>
                                <td><?= esc($f['chofer_telefono'] ?? '-') ?></td>
                                <td class="fw-bold text-center">
                                    <span class="badge bg-primary px-3 py-2 fs-6">
                                        <i class="fas fa-users me-1"></i><?= esc($f['pasajeros_asignados']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($f['is_active']): ?>
                                        <span class="vb-badge-active"><i class="fas fa-check me-1"></i>Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fas fa-ban me-1"></i>Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" title="Editar Furgón" data-bs-toggle="modal" data-bs-target="#modalEditarFurgon<?= (int)$f['id_furgon'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="<?= base_url('/maestros/furgones/eliminar/' . $f['id_furgon']) ?>" method="post" class="d-inline"
                                                  data-confirm="¿Está seguro de que desea eliminar o desactivar el vehículo patente <strong><?= esc($f['patente']) ?></strong>? Quedará fuera de servicio para nuevas faenas."
                                                  data-confirm-title="Eliminar Furgón de Transporte"
                                                  data-confirm-btn="Sí, Eliminar">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar furgón">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
<!-- Modal Nuevo Furgón -->
<div class="modal fade" id="modalNuevoFurgon" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                    <i class="fas fa-plus-circle me-2"></i>Registrar Furgón de Transporte
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('/maestros/furgones/guardar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Patente del Vehículo</label>
                        <input type="text" name="patente" class="form-control font-monospace text-uppercase" placeholder="Ej: ABCD12" maxlength="10" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Marca / Modelo</label>
                        <input type="text" name="marca_modelo" class="form-control" placeholder="Ej: Mercedes-Benz Sprinter / Autobús" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Chofer Habitual Asignado</label>
                        <select name="chofer_habitual_id" class="form-select">
                            <option value="">-- Sin chofer asignado --</option>
                            <?php if (!empty($choferes)): ?>
                                <?php foreach ($choferes as $ch): ?>
                                    <option value="<?= $ch['id_chofer'] ?>"><?= esc($ch['nombre_completo']) ?> (<?= esc($ch['rut']) ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-vb-primary">Guardar Furgón</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin']) && !empty($furgones)): ?>
    <?php foreach ($furgones as $f): ?>
    <!-- Modal Editar Furgón #<?= (int)$f['id_furgon'] ?> -->
    <div class="modal fade" id="modalEditarFurgon<?= (int)$f['id_furgon'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                        <i class="fas fa-edit me-2"></i>Editar Furgón: <?= esc($f['patente']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?= base_url('/maestros/furgones/editar/' . $f['id_furgon']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Patente</label>
                            <input type="text" name="patente" class="form-control font-monospace text-uppercase" value="<?= esc($f['patente']) ?>" maxlength="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Marca / Modelo</label>
                            <input type="text" name="marca_modelo" class="form-control" value="<?= esc($f['marca_modelo']) ?>" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Estado</label>
                            <select name="is_active" class="form-select">
                                <option value="1" <?= $f['is_active'] ? 'selected' : '' ?>>Activo</option>
                                <option value="0" <?= !$f['is_active'] ? 'selected' : '' ?>>Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Chofer Habitual Asignado</label>
                            <select name="chofer_habitual_id" class="form-select">
                                <option value="">-- Sin chofer asignado --</option>
                                <?php if (!empty($choferes)): ?>
                                    <?php foreach ($choferes as $ch): ?>
                                        <option value="<?= $ch['id_chofer'] ?>" <?= ($f['chofer_habitual_id'] == $ch['id_chofer']) ? 'selected' : '' ?>>
                                            <?= esc($ch['nombre_completo']) ?> (<?= esc($ch['rut']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
