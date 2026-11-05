<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-hand-holding-usd me-2"></i>Adelantos, Préstamos y Vales de Dinero
            </h3>
            <span class="text-muted">Deducción automática en las liquidaciones del período correspondiente</span>
        </div>
        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
        <button type="button" class="btn btn-vb-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAdelanto">
            <i class="fas fa-plus me-1"></i>Nuevo Vale / Adelanto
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
            <table class="vb-table" data-paginate="true" data-page-size="15" data-search-placeholder="Buscar adelanto por cosechador, RUT, tipo o nota...">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Cosechador</th>
                        <th>R.U.T.</th>
                        <th>Tipo</th>
                        <th>Monto Deducible ($)</th>
                        <th>Nota / Observación</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($adelantos)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No se registran adelantos en este intervalo.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($adelantos as $ad): ?>
                            <tr>
                                <td><?= esc(formato_fecha_cl($ad['fecha'])) ?></td>
                                <td class="fw-bold"><?= esc($ad['trabajador_nombre']) ?></td>
                                <td class="font-monospace text-muted"><?= esc($ad['trabajador_rut']) ?></td>
                                <td><span class="badge bg-danger"><?= esc($ad['tipo']) ?></span></td>
                                <td class="fw-bold text-danger fs-6">-$<?= number_format($ad['monto'], 0, ',', '.') ?></td>
                                <td><?= esc($ad['nota'] ?? 'Sin notas') ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= base_url('/boleta/adelanto/' . $ad['id_adelanto']) ?>" class="btn btn-outline-primary btn-sm" title="Imprimir Comprobante de Vale" target="_blank">
                                            <i class="fas fa-print me-1"></i>Imprimir
                                        </a>
                                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                                            <form action="<?= base_url('/maestros/adelantos/eliminar/' . $ad['id_adelanto']) ?>" method="post" class="d-inline"
                                                  data-confirm="¿Está seguro de que desea anular o eliminar el vale por <strong>$<?= number_format($ad['monto'], 0, ',', '.') ?></strong> de <strong><?= esc($ad['trabajador_nombre']) ?></strong>? El comprobante quedará revocado."
                                                  data-confirm-title="Anular Vale de Anticipo"
                                                  data-confirm-btn="Sí, Anular Vale">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Anular o eliminar adelanto">
                                                    <i class="fas fa-trash-alt"></i> Anular
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
<!-- Modal Nuevo Adelanto -->
<div class="modal fade" id="modalAdelanto" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                    <i class="fas fa-money-bill-wave me-2"></i>Emitir Vale de Adelanto
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('/maestros/adelantos/guardar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Fecha del Adelanto</label>
                        <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>

                    <div class="mb-3 position-relative">
                        <label class="form-label fw-bold">Cosechador Beneficiario</label>
                        <div class="input-group mb-1">
                            <span class="input-group-text bg-light text-muted"><i class="fas fa-search"></i></span>
                            <input type="text" 
                                   id="buscarTrabajadorAdelanto" 
                                   class="form-control" 
                                   placeholder="Buscar por nombre o RUT..." 
                                   autocomplete="off">
                            <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('buscarTrabajadorAdelanto').value=''; document.getElementById('selectTrabajadorAdelanto').selectedIndex=0;" title="Limpiar">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <select name="trabajador_id" id="selectTrabajadorAdelanto" class="form-select mt-1" required>
                            <option value="">-- Seleccionar Trabajador --</option>
                            <?php foreach ($trabajadores as $t): ?>
                                <option value="<?= $t['id_trabajador'] ?>"
                                        data-rut="<?= esc($t['rut']) ?>"
                                        data-nombre="<?= esc(mb_strtolower($t['nombre_completo'])) ?>"
                                        data-nombre-completo="<?= esc($t['nombre_completo']) ?>">
                                    <?= esc($t['nombre_completo']) ?> (<?= esc($t['rut']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Monto a Entregar ($)</label>
                        <input type="number" step="0.01" name="monto" class="form-control form-control-lg text-danger fw-bold" placeholder="Ej: 30000" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Tipo de Operación</label>
                        <select name="tipo" class="form-select">
                            <option value="Adelanto">Adelanto Semanal</option>
                            <option value="Préstamo">Préstamo Personal</option>
                            <option value="Descuento">Descuento Especial</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Glosa / Observación</label>
                        <textarea name="nota" rows="2" class="form-control" placeholder="Ej: Vale para colación o útiles escolares"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Registrar Vale</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const inputAdelanto = document.getElementById('buscarTrabajadorAdelanto');
    const selectAdelanto = document.getElementById('selectTrabajadorAdelanto');
    if (inputAdelanto && selectAdelanto && window.ErpLiveAutocomplete) {
        new ErpLiveAutocomplete(inputAdelanto, selectAdelanto, {
            autoFillFirst: true,
            nextFocus: 'input[name="monto"]'
        });
    }
});
</script>
<?= $this->endSection() ?>
