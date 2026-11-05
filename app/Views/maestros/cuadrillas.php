<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-people-carry me-2"></i>Maestro de Cuadrillas Agrícolas
            </h3>
            <span class="text-muted">Equipos de trabajo articulados por el Chofer / Jefe de Cuadrilla</span>
        </div>
        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
        <button type="button" class="btn btn-vb-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaCuadrilla">
            <i class="fas fa-plus-circle me-1"></i>Nueva Cuadrilla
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
            <table class="vb-table" data-paginate="true" data-page-size="10" data-search-placeholder="Buscar cuadrilla, jefe de cuadrilla o RUT...">
                <thead>
                    <tr>
                        <th>Cuadrilla</th>
                        <th>Jefe de Cuadrilla (Chofer)</th>
                        <th>R.U.T. Jefe</th>
                        <th>Teléfono</th>
                        <th class="text-center">Cosechadores Integrantes</th>
                        <th>Estado</th>
                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                            <th class="text-end">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cuadrillas as $c): ?>
                        <tr>
                            <td class="fw-bold text-dark fs-6"><?= esc($c['nombre_cuadrilla']) ?></td>
                            <td class="fw-bold"><?= esc($c['jefe_nombre']) ?></td>
                            <td class="font-monospace text-muted"><?= esc($c['jefe_rut']) ?></td>
                            <td><?= esc($c['jefe_telefono'] ?? 'Sin teléfono') ?></td>
                            <td class="text-center fw-bold fs-6"><?= esc($c['total_cosechadores']) ?></td>
                            <td>
                                <?php if ($c['is_active']): ?>
                                    <span class="vb-badge-active"><i class="fas fa-check me-1"></i>Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="fas fa-ban me-1"></i>Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" title="Editar Cuadrilla" data-bs-toggle="modal" data-bs-target="#modalEditarCuadrilla<?= (int)$c['id_cuadrilla'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="<?= base_url('/maestros/cuadrillas/eliminar/' . $c['id_cuadrilla']) ?>" method="post" class="d-inline"
                                              data-confirm="¿Está seguro de que desea eliminar o desactivar la cuadrilla <strong><?= esc($c['nombre_cuadrilla']) ?></strong>? Los cosechadores vinculados quedarán disponibles para reasignación."
                                              data-confirm-title="Eliminar Cuadrilla"
                                              data-confirm-btn="Sí, Eliminar">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar cuadrilla">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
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
<!-- Modal Nueva Cuadrilla -->
<div class="modal fade" id="modalNuevaCuadrilla" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                    <i class="fas fa-plus-circle me-2"></i>Crear Cuadrilla Agrícola
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('/maestros/cuadrillas/guardar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre de la Cuadrilla</label>
                        <input type="text" name="nombre_cuadrilla" class="form-control" placeholder="Ej: Cuadrilla Los Aromos" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jefe de Cuadrilla (Chofer a Cargo)</label>
                        <select name="jefe_chofer_id" class="form-select" required>
                            <option value="">-- Seleccionar Jefe de Cuadrilla --</option>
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
                    <button type="submit" class="btn btn-vb-primary">Guardar Cuadrilla</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin']) && !empty($cuadrillas)): ?>
    <?php foreach ($cuadrillas as $c): ?>
    <!-- Modal Editar Cuadrilla #<?= (int)$c['id_cuadrilla'] ?> -->
    <div class="modal fade" id="modalEditarCuadrilla<?= (int)$c['id_cuadrilla'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                        <i class="fas fa-edit me-2"></i>Editar Cuadrilla: <?= esc($c['nombre_cuadrilla']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?= base_url('/maestros/cuadrillas/editar/' . $c['id_cuadrilla']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre de la Cuadrilla</label>
                            <input type="text" name="nombre_cuadrilla" class="form-control" value="<?= esc($c['nombre_cuadrilla']) ?>" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Jefe de Cuadrilla (Chofer a Cargo)</label>
                            <select name="jefe_chofer_id" class="form-select" required>
                                <option value="">-- Seleccionar Jefe de Cuadrilla --</option>
                                <?php if (!empty($choferes)): ?>
                                    <?php foreach ($choferes as $ch): ?>
                                        <option value="<?= $ch['id_chofer'] ?>" <?= ($c['jefe_chofer_id'] == $ch['id_chofer']) ? 'selected' : '' ?>>
                                            <?= esc($ch['nombre_completo']) ?> (<?= esc($ch['rut']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Estado</label>
                            <select name="is_active" class="form-select">
                                <option value="1" <?= $c['is_active'] ? 'selected' : '' ?>>Activa</option>
                                <option value="0" <?= !$c['is_active'] ? 'selected' : '' ?>>Inactiva</option>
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
