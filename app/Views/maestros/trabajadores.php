<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                <i class="fas fa-users me-2"></i>Maestro de Trabajadores (Cosechadores)
            </h3>
            <span class="text-muted">Registro oficial de personal con validación Módulo 11</span>
        </div>
        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'])): ?>
        <button type="button" class="btn btn-vb-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTrabajador" data-tour="mae-trab-btn">
            <i class="fas fa-user-plus me-1"></i>Nuevo Cosechador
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

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-1"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="vb-card" data-tour="mae-trab-tabla">
        <!-- Barra de Acciones Masivas -->
        <div id="barraAccionesTrabajadores" class="d-none bg-light p-2 mb-3 rounded border d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-xs">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary" id="contadorSeleccionadosTrabajadores">0 seleccionados</span>
                <span class="text-muted small">Cosechadores seleccionados en la tabla</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Asignación de Chofer / Furgón Masivo -->
                <div class="input-group input-group-sm" style="width: auto;">
                    <select id="selectChoferMasivo" class="form-select form-select-sm">
                        <option value="">-- Asignar Furgón / Chofer --</option>
                        <?php foreach ($choferes as $ch): ?>
                            <option value="<?= $ch['id_chofer'] ?>">
                                <?= esc($ch['nombre_completo']) ?><?= !empty($ch['patente_habitual']) ? ' · ' . esc($ch['patente_habitual']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="ejecutarAsignarChoferMasivo()">
                        <i class="fas fa-bus me-1"></i>Asignar
                    </button>
                </div>

                <!-- Botón Eliminar Seleccionados (Soft-Delete) -->
                <button type="button" class="btn btn-outline-danger btn-sm text-nowrap fw-bold shadow-xs" onclick="confirmarEliminarTrabajadoresMasivo()">
                    <i class="fas fa-trash-alt me-1"></i>Eliminar Seleccionados
                </button>
                <button type="button" class="btn btn-sm btn-link text-secondary text-decoration-none" onclick="deseleccionarTodosTrabajadores()">
                    Cancelar
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="vb-table" data-paginate="true" data-page-size="25" data-search-placeholder="Buscar cosechador por nombre, RUT, cuadrilla o chofer...">
                <thead>
                    <tr>
                        <th style="width: 40px;" class="text-center" data-no-sort="true">
                            <input type="checkbox" id="checkTodosTrabajadores" class="form-check-input" onclick="toggleSeleccionarTodosTrabajadores(this)" title="Seleccionar todos">
                        </th>
                        <th>R.U.T.</th>
                        <th>Nombre Completo</th>
                        <th>Teléfono</th>
                        <th>Cuadrilla</th>
                        <th>Chofer Asignado</th>
                        <th>Modalidad Habitual</th>
                        <th>Estado</th>
                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'])): ?>
                            <th class="text-end">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trabajadores)): ?>
                        <tr>
                            <td colspan="<?= in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO']) ? '9' : '8' ?>" class="text-center text-muted py-4">
                                <i class="fas fa-users fa-2x mb-2 text-secondary opacity-50"></i><br>
                                No hay cosechadores registrados aún. Haga clic en <strong>Nuevo Cosechador</strong> para registrar uno.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($trabajadores as $t): ?>
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="check-trabajador-item form-check-input" value="<?= (int)$t['id_trabajador'] ?>" onchange="actualizarBarraAccionesTrabajadores()">
                                </td>
                                <td class="fw-bold text-dark font-monospace"><?= esc($t['rut']) ?></td>
                                <td class="fw-bold">
                                    <?= esc($t['nombre_completo']) ?>
                                    <?php if (!empty($t['es_chofer_propio'])): ?>
                                        <span class="badge bg-warning text-dark ms-1" title="Esta persona es Chofer / Jefe de Cuadrilla"><i class="fas fa-id-card me-1"></i>Chofer</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc($t['telefono'] ?? 'Sin teléfono') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($t['nombre_cuadrilla'] ?? 'Sin asignar') ?></span></td>
                                <td>
                                    <?php if (!empty($t['es_chofer_propio'])): ?>
                                        <span class="badge bg-light text-primary border"><i class="fas fa-bus me-1"></i>Conductor</span>
                                    <?php else: ?>
                                        <i class="fas fa-bus text-muted me-1"></i><?= esc($t['chofer_nombre'] ?? 'Sin chofer') ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= ($t['modalidad_habitual'] === 'Por kilo') ? 'bg-success' : (($t['modalidad_habitual'] === 'Por día') ? 'bg-primary' : 'bg-secondary') ?>">
                                        <?= esc($t['modalidad_habitual']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="vb-badge-active"><i class="fas fa-check me-1"></i>Activo</span>
                                </td>
                                <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'])): ?>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" title="Editar Cosechador" data-bs-toggle="modal" data-bs-target="#modalEditarTrabajador<?= (int)$t['id_trabajador'] ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="<?= base_url('/maestros/trabajadores/eliminar/' . $t['id_trabajador']) ?>" method="post" class="d-inline" onsubmit="return confirm('¿Confirmar eliminación o desactivación del cosechador <?= esc($t['nombre_completo']) ?>?\n\nEl cosechador quedará resguardado en la base de datos para trazabilidad y auditoría.');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Eliminar cosechador (Soft-Delete)">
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

<!-- Modal Nuevo Cosechador -->
<div class="modal fade" id="modalTrabajador" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                    <i class="fas fa-user-plus me-2"></i>Registrar Cosechador
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('/maestros/trabajadores/guardar') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">R.U.T. Chileno</label>
                        <input type="text" name="rut" id="inputRut" class="form-control font-monospace" placeholder="12.345.678-9" maxlength="12" required autocomplete="off">
                        <div id="rutFeedback" class="small mt-1"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre Completo</label>
                        <input type="text" name="nombre_completo" id="inputNombre" class="form-control" placeholder="Nombre y Apellidos" maxlength="100" required autocomplete="off">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Teléfono de Contacto</label>
                        <input type="text" name="telefono" id="inputTelefono" class="form-control font-monospace" placeholder="+56 9 1234 5678" maxlength="15" autocomplete="off">
                        <div class="small text-muted mt-1"><i class="fas fa-info-circle me-1"></i>Formato automático: +56 9 XXXX XXXX</div>
                    </div>

                    <!-- Clasificación Inmediata: ¿Es Chofer de Furgón / Conductor? -->
                    <div class="card p-3 mb-3 bg-light border shadow-sm">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold mb-0 text-dark" for="checkEsChofer" style="cursor: pointer;">
                                    <i class="fas fa-id-card me-2 text-primary"></i>¿Es Chofer / Conductor del Furgón?
                                </label>
                                <div class="small text-muted">
                                    Marque si conduce el furgón. Se creará su cuadrilla y furgón para asignarle a sus cosechadores.
                                </div>
                            </div>
                            <div class="form-check form-switch ms-3 mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="checkEsChofer" name="es_chofer" value="1" style="width: 2.6em; height: 1.4em; cursor: pointer;">
                            </div>
                        </div>

                        <!-- Sección desplegable si ES Chofer -->
                        <div id="seccionDatosChofer" class="mt-3 pt-3 border-top d-none">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-dark mb-1">¿Este Chofer también cosecha en terreno?</label>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tambien_cosecha" id="cosechaSi" value="1" checked>
                                        <label class="form-check-label small" for="cosechaSi">
                                            <strong>Sí, también cosecha</strong> (registra pesajes de fruta)
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tambien_cosecha" id="cosechaNo" value="0">
                                        <label class="form-check-label small" for="cosechaNo">
                                            <strong>No, solo transporta</strong> (chofer/flete exclusivo)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fw-bold small text-dark mb-1">Patente del Furgón</label>
                                <input type="text" name="patente_furgon" id="inputPatenteFurgon" class="form-control form-control-sm text-uppercase font-monospace" placeholder="Ej: HRTV-48" maxlength="15">
                                <div class="small text-muted mt-1"><i class="fas fa-info-circle me-1"></i>El transporte es liberado ($0 costo de pasaje para cosechadores).</div>
                            </div>
                            <div class="small text-muted mt-2">
                                <i class="fas fa-check-circle text-success me-1"></i>Se creará automáticamente la <em>"Cuadrilla [Nombre]"</em> y el furgón para poder integrarle cosechadores.
                            </div>
                        </div>
                    </div>

                    <!-- Si NO es Chofer: Opción unificada de Furgón / Chofer Asignado (asigna Chofer y Cuadrilla automáticamente) -->
                    <div class="mb-3" id="filaAsignacionHabitual">
                        <label class="form-label fw-bold">
                            <i class="fas fa-bus text-primary me-1"></i>Furgón / Chofer Asignado
                        </label>
                        <select name="chofer_habitual_id" id="selectChofer" class="form-select">
                            <option value="">-- Sin furgón / Sin chofer asignado --</option>
                            <?php foreach ($choferes as $ch): ?>
                                <option value="<?= $ch['id_chofer'] ?>" data-cuadrilla-id="<?= $ch['id_cuadrilla'] ?? '' ?>">
                                    <?= esc($ch['nombre_completo']) ?><?= !empty($ch['patente_habitual']) ? ' · Furgón ' . esc($ch['patente_habitual']) : '' ?><?= !empty($ch['nombre_cuadrilla']) ? ' (' . esc($ch['nombre_cuadrilla']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="cuadrilla_habitual_id" id="inputCuadrillaHidden" value="">
                        <div class="small text-muted mt-1">
                            <i class="fas fa-info-circle me-1"></i>Al asignar el chofer, se vincula automáticamente al cosechador con su furgón y cuadrilla.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Modalidad Habitual</label>
                        <select name="modalidad_habitual" class="form-select">
                            <option value="Por kilo">Por kilo</option>
                            <option value="Por día">Por día (Jornal)</option>
                            <option value="A trato">A trato</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-vb-primary">Guardar Cosechador</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO']) && !empty($trabajadores)): ?>
    <?php foreach ($trabajadores as $t): ?>
    <!-- Modal Editar Cosechador #<?= (int)$t['id_trabajador'] ?> -->
    <div class="modal fade" id="modalEditarTrabajador<?= (int)$t['id_trabajador'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" style="color: var(--vb-primary);">
                        <i class="fas fa-user-edit me-2"></i>Editar Cosechador #<?= (int)$t['id_trabajador'] ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?= base_url('/maestros/trabajadores/editar/' . $t['id_trabajador']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">R.U.T. Chileno</label>
                            <input type="text" name="rut" class="form-control font-monospace" value="<?= esc($t['rut']) ?>" maxlength="12" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre Completo</label>
                            <input type="text" name="nombre_completo" class="form-control" value="<?= esc($t['nombre_completo']) ?>" maxlength="100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Teléfono de Contacto</label>
                            <input type="tel" name="telefono" class="form-control" value="<?= esc($t['telefono'] ?? '') ?>" maxlength="20">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="fas fa-bus text-primary me-1"></i>Furgón / Chofer Asignado
                            </label>
                            <select name="chofer_habitual_id" class="form-select select-chofer-edit" data-target="cuadrillaHidden<?= (int)$t['id_trabajador'] ?>">
                                <option value="">-- Sin furgón / Sin chofer asignado --</option>
                                <?php foreach ($choferes as $ch): ?>
                                    <option value="<?= $ch['id_chofer'] ?>" data-cuadrilla-id="<?= $ch['id_cuadrilla'] ?? '' ?>" <?= ($t['chofer_habitual_id'] == $ch['id_chofer']) ? 'selected' : '' ?>>
                                        <?= esc($ch['nombre_completo']) ?><?= !empty($ch['patente_habitual']) ? ' · Furgón ' . esc($ch['patente_habitual']) : '' ?><?= !empty($ch['nombre_cuadrilla']) ? ' (' . esc($ch['nombre_cuadrilla']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="cuadrilla_habitual_id" id="cuadrillaHidden<?= (int)$t['id_trabajador'] ?>" value="<?= esc($t['cuadrilla_habitual_id'] ?? '') ?>">
                            <div class="small text-muted mt-1">
                                <i class="fas fa-info-circle me-1"></i>Al asignar el chofer, se vincula automáticamente su furgón y cuadrilla.
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold">Modalidad Habitual</label>
                                <select name="modalidad_habitual" class="form-select">
                                    <option value="Por kilo" <?= ($t['modalidad_habitual'] === 'Por kilo') ? 'selected' : '' ?>>Por kilo</option>
                                    <option value="Por día" <?= ($t['modalidad_habitual'] === 'Por día') ? 'selected' : '' ?>>Por día (Jornal)</option>
                                    <option value="A trato" <?= ($t['modalidad_habitual'] === 'A trato') ? 'selected' : '' ?>>A trato</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Estado</label>
                                <select name="is_active" class="form-select">
                                    <option value="1" <?= $t['is_active'] ? 'selected' : '' ?>>Activo</option>
                                    <option value="0" <?= !$t['is_active'] ? 'selected' : '' ?>>Inactivo</option>
                                </select>
                            </div>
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

<script>
document.addEventListener('DOMContentLoaded', () => {
    const checkEsChofer = document.getElementById('checkEsChofer');
    const seccionDatosChofer = document.getElementById('seccionDatosChofer');
    const filaAsignacionHabitual = document.getElementById('filaAsignacionHabitual');

    if (checkEsChofer && seccionDatosChofer && filaAsignacionHabitual) {
        checkEsChofer.addEventListener('change', () => {
            if (checkEsChofer.checked) {
                seccionDatosChofer.classList.remove('d-none');
                filaAsignacionHabitual.classList.add('d-none');
            } else {
                seccionDatosChofer.classList.add('d-none');
                filaAsignacionHabitual.classList.remove('d-none');
            }
        });
    }

    // Mapeo Chofer -> Cuadrilla para auto-asignación garantizada
    const choferToCuadrilla = {
        <?php if (!empty($cuadrillas)): ?>
            <?php foreach ($cuadrillas as $c): ?>
                <?php if (!empty($c['jefe_chofer_id'])): ?>
                    <?= (int)$c['jefe_chofer_id'] ?>: <?= (int)$c['id_cuadrilla'] ?>,
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    };

    // Actualizar Cuadrilla oculta al seleccionar Furgón / Chofer
    document.addEventListener('change', (e) => {
        // Modal de Creación
        if (e.target && e.target.id === 'selectChofer') {
            const opt = e.target.options[e.target.selectedIndex];
            const hiddenInput = document.getElementById('inputCuadrillaHidden');
            const dataCuad = opt ? opt.getAttribute('data-cuadrilla-id') : null;
            const choferId = e.target.value;
            if (hiddenInput) {
                hiddenInput.value = dataCuad || (choferId ? (choferToCuadrilla[choferId] || '') : '');
            }
        }

        // Modal de Edición
        if (e.target && e.target.matches('.select-chofer-edit')) {
            const targetId = e.target.getAttribute('data-target');
            const hiddenInput = document.getElementById(targetId);
            const opt = e.target.options[e.target.selectedIndex];
            const dataCuad = opt ? opt.getAttribute('data-cuadrilla-id') : null;
            const choferId = e.target.value;
            if (hiddenInput) {
                hiddenInput.value = dataCuad || (choferId ? (choferToCuadrilla[choferId] || '') : '');
            }
        }
    });
});

function toggleSeleccionarTodosTrabajadores(master) {
    const checks = document.querySelectorAll('.check-trabajador-item');
    checks.forEach(c => c.checked = master.checked);
    actualizarBarraAccionesTrabajadores();
}

function deseleccionarTodosTrabajadores() {
    const master = document.getElementById('checkTodosTrabajadores');
    if (master) master.checked = false;
    const checks = document.querySelectorAll('.check-trabajador-item');
    checks.forEach(c => c.checked = false);
    actualizarBarraAccionesTrabajadores();
}

function actualizarBarraAccionesTrabajadores() {
    const seleccionados = document.querySelectorAll('.check-trabajador-item:checked');
    const barra = document.getElementById('barraAccionesTrabajadores');
    const contador = document.getElementById('contadorSeleccionadosTrabajadores');
    const master = document.getElementById('checkTodosTrabajadores');

    if (barra && contador) {
        if (seleccionados.length > 0) {
            barra.classList.remove('d-none');
            contador.textContent = `${seleccionados.length} seleccionado${seleccionados.length > 1 ? 's' : ''}`;
        } else {
            barra.classList.add('d-none');
            if (master) master.checked = false;
        }
    }
}

function confirmarEliminarTrabajadoresMasivo() {
    const seleccionados = Array.from(document.querySelectorAll('.check-trabajador-item:checked')).map(c => c.value);
    if (seleccionados.length === 0) {
        alert('Debe seleccionar al menos un cosechador para eliminar.');
        return;
    }

    if (!confirm(`¿Está seguro de eliminar o desactivar los ${seleccionados.length} cosechadores seleccionados?\n\nPor seguridad y trazabilidad contable, los cosechadores quedarán archivados en la base de datos (Soft-Delete) y no se perderá su historial previo.`)) {
        return;
    }

    const form = document.getElementById('formEliminarTrabajadoresMasivo');
    const contenedor = document.getElementById('contenedorIdsEliminarTrabajadores');
    if (form && contenedor) {
        contenedor.innerHTML = '';
        seleccionados.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'trabajador_ids[]';
            inp.value = id;
            contenedor.appendChild(inp);
        });
        form.submit();
    }
}

function ejecutarAsignarChoferMasivo() {
    const choferId = document.getElementById('selectChoferMasivo').value;
    if (!choferId) {
        alert('Seleccione un chofer / furgón de la lista.');
        return;
    }

    const seleccionados = Array.from(document.querySelectorAll('.check-trabajador-item:checked')).map(c => c.value);
    if (seleccionados.length === 0) {
        alert('Debe seleccionar al menos un cosechador.');
        return;
    }

    const form = document.getElementById('formAsignarChoferMasivo');
    const inpChofer = document.getElementById('inpChoferIdMasivo');
    const contenedor = document.getElementById('contenedorIdsAsignarChofer');

    if (form && inpChofer && contenedor) {
        inpChofer.value = choferId;
        contenedor.innerHTML = '';
        seleccionados.forEach(id => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'trabajador_ids[]';
            inp.value = id;
            contenedor.appendChild(inp);
        });
        form.submit();
    }
}
</script>

<!-- Formularios Ocultos para Acciones Masivas de Cosechadores -->
<form id="formEliminarTrabajadoresMasivo" action="<?= base_url('/maestros/trabajadores/eliminar-masivo') ?>" method="post" style="display: none;">
    <?= csrf_field() ?>
    <div id="contenedorIdsEliminarTrabajadores"></div>
</form>

<form id="formAsignarChoferMasivo" action="<?= base_url('/maestros/trabajadores/asignar-chofer-masivo') ?>" method="post" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="chofer_id" id="inpChoferIdMasivo" value="">
    <div id="contenedorIdsAsignarChofer"></div>
</form>
<?= $this->endSection() ?>
