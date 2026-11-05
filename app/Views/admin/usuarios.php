<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Encabezado de Sección -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-users-cog text-danger me-2"></i>Gestión de Cuentas y Accesos
            </h3>
            <p class="text-muted small mb-0">Consola Técnica de Seguridad · <?= esc(brand_company()) ?></p>
        </div>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
                <i class="fas fa-user-plus me-1"></i>Crear Nueva Cuenta
            </button>
            <a href="<?= base_url('/admin/auditoria') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-shield-alt me-1"></i>Bitácora de Auditoría
            </a>
        </div>
    </div>

    <!-- Alertas Flash -->
    <?php if (session()->getFlashdata('temp_cred_success')): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <h5 class="alert-heading fw-bold"><i class="fas fa-key me-2"></i>Credencial Generada</h5>
            <p class="mb-0"><?= session()->getFlashdata('temp_cred_success') ?></p>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Tarjetas de Resumen de Cuentas -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-danger-subtle text-danger p-3 me-3">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Administración Técnica</div>
                        <h4 class="mb-0 fw-bold">
                            <?= count(array_filter($usuarios, fn($u) => $u['rol'] === 'ADMIN_TECNICO' || $u['rol'] === 'admin')) ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success-subtle text-success p-3 me-3">
                        <i class="fas fa-tractor fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Supervisores (Operaciones & Terreno)</div>
                        <h4 class="mb-0 fw-bold">
                            <?= count(array_filter($usuarios, fn($u) => in_array($u['rol'], ['SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO']))) ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 me-3">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Cuentas Activas</div>
                        <h4 class="mb-0 fw-bold">
                            <?= count(array_filter($usuarios, fn($u) => $u['is_active'])) ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla Principal de Cuentas -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="fas fa-list me-1"></i>Cuentas Individuales Registradas
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" data-paginate="true" data-page-size="10" data-search-placeholder="Buscar usuario por nombre, email o rol...">
                <thead class="table-light">
                    <tr>
                        <th>Usuario</th>
                        <th>Nombre y Apellido</th>
                        <th>Email Institucional</th>
                        <th>Rol Asignado</th>
                        <th>Estado Cuenta</th>
                        <th>Seguridad</th>
                        <th>Último Acceso</th>
                        <th class="text-end">Acciones Técnicas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($usuarios)): ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-primary font-monospace"><?= esc($u['username'] ?? '—') ?></div>
                                    <small class="text-muted">ID: #<?= (int)$u['id_usuario'] ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($u['nombre']) ?></div>
                                </td>
                                <td>
                                    <span class="text-secondary small"><?= esc($u['email']) ?></span>
                                </td>
                                <td>
                                    <?php if ($u['rol'] === 'ADMIN_TECNICO' || $u['rol'] === 'admin'): ?>
                                        <span class="badge bg-danger">ADMIN_TECNICO</span>
                                    <?php elseif ($u['rol'] === 'SUPERVISOR' || $u['rol'] === 'GESTOR_OPERATIVO'): ?>
                                        <span class="badge bg-primary">SUPERVISOR</span>
                                    <?php elseif ($u['rol'] === 'SUPERVISORA' || $u['rol'] === 'OPERARIO'): ?>
                                        <span class="badge bg-primary">SUPERVISORA</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= esc($u['rol']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['is_active']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="fas fa-check-circle me-1"></i>Activo
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            <i class="fas fa-ban me-1"></i>Inactivo
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    $bloqueado = !empty($u['bloqueado_hasta']) && strtotime($u['bloqueado_hasta']) > time();
                                    ?>
                                    <?php if ($bloqueado): ?>
                                        <span class="badge bg-danger" title="Bloqueado hasta: <?= esc($u['bloqueado_hasta']) ?>">
                                            <i class="fas fa-lock me-1"></i>Bloqueado (15 min)
                                        </span>
                                    <?php elseif (!empty($u['intentos_fallidos']) && $u['intentos_fallidos'] > 0): ?>
                                        <span class="badge bg-warning text-dark" title="<?= (int)$u['intentos_fallidos'] ?> de 5 intentos fallidos">
                                            <?= (int)$u['intentos_fallidos'] ?>/5 fallos
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($u['debe_cambiar_password'])): ?>
                                        <span class="badge bg-info text-dark" title="Debe cambiar clave en próximo inicio">
                                            <i class="fas fa-exclamation me-1"></i>Cambio Clave
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!$bloqueado && empty($u['intentos_fallidos']) && empty($u['debe_cambiar_password'])): ?>
                                        <span class="text-muted small"><i class="fas fa-check text-success me-1"></i>Normal</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= !empty($u['ultimo_login']) ? date('d/m/Y H:i', strtotime($u['ultimo_login'])) : 'Nunca' ?>
                                    </small>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Editar Usuario -->
                                        <button type="button" class="btn btn-outline-secondary" title="Editar cuenta" data-bs-toggle="modal" data-bs-target="#modalEditarUsuario<?= (int)$u['id_usuario'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <!-- Desbloquear si aplica -->
                                        <?php if ($bloqueado || (!empty($u['intentos_fallidos']) && $u['intentos_fallidos'] > 0)): ?>
                                            <form action="<?= base_url('/admin/usuarios/desbloquear/' . $u['id_usuario']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-warning" title="Desbloquear cuenta y resetear intentos">
                                                    <i class="fas fa-unlock"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Restablecer Contraseña -->
                                        <form action="<?= base_url('/admin/usuarios/reset-password/' . $u['id_usuario']) ?>" method="post" class="d-inline"
                                              data-confirm="¿Seguro que desea restablecer la contraseña del usuario <strong><?= esc($u['username']) ?></strong>? Se generará una clave temporal segura y se exigirá cambio obligatorio en su próximo inicio de sesión."
                                              data-confirm-title="Restablecer Contraseña"
                                              data-confirm-type="warning"
                                              data-confirm-btn="Restablecer Clave">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-primary" title="Restablecer a contraseña temporal segura">
                                                <i class="fas fa-key"></i> Clave
                                            </button>
                                        </form>

                                        <!-- Activar / Desactivar (excepto cuenta propia) -->
                                        <?php if ($u['id_usuario'] != session()->get('usuario_id')): ?>
                                            <form action="<?= base_url('/admin/usuarios/toggle-activo/' . $u['id_usuario']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn <?= $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= $u['is_active'] ? 'Desactivar cuenta' : 'Activar cuenta' ?>">
                                                    <i class="fas fa-<?= $u['is_active'] ? 'user-slash' : 'user-check' ?>"></i>
                                                </button>
                                            </form>

                                            <!-- Eliminar Usuario -->
                                            <form action="<?= base_url('/admin/usuarios/eliminar/' . $u['id_usuario']) ?>" method="post" class="d-inline"
                                                  data-confirm="¿Está seguro de que desea eliminar la cuenta del usuario <strong><?= esc($u['username']) ?></strong>? Si registra historial operativo quedará desactivada permanentemente para resguardar la trazabilidad de auditoría."
                                                  data-confirm-title="Eliminar Cuenta de Usuario"
                                                  data-confirm-type="danger"
                                                  data-confirm-btn="Sí, Eliminar Cuenta">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger" title="Eliminar cuenta">
                                                    <i class="fas fa-trash-alt"></i>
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

<?php if (!empty($usuarios)): ?>
    <?php foreach ($usuarios as $u): ?>
    <!-- Modal Editar Usuario #<?= (int)$u['id_usuario'] ?> -->
    <div class="modal fade" id="modalEditarUsuario<?= (int)$u['id_usuario'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-user-edit me-1 text-primary"></i>Editar Usuario: <?= esc($u['username']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?= base_url('/admin/usuarios/editar/' . $u['id_usuario']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nombre de Usuario (Username)</label>
                            <input type="text" class="form-control" value="<?= esc($u['username']) ?>" disabled readonly>
                            <div class="form-text small">El identificador de inicio de sesión no es modificable para resguardar la identidad.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" value="<?= esc($u['nombre']) ?>" maxlength="120" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Correo Institucional</label>
                            <input type="email" name="email" class="form-control" value="<?= esc($u['email']) ?>" maxlength="120" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Rol Operativo</label>
                            <select name="rol" class="form-select" required <?= ($u['id_usuario'] == session()->get('usuario_id')) ? 'disabled' : '' ?>>
                                <option value="ADMIN_TECNICO" <?= in_array($u['rol'], ['ADMIN_TECNICO', 'admin']) ? 'selected' : '' ?>>ADMIN_TECNICO (Control total y seguridad)</option>
                                <option value="SUPERVISOR" <?= in_array($u['rol'], ['SUPERVISOR', 'GESTOR_OPERATIVO']) ? 'selected' : '' ?>>SUPERVISOR (Faena, Cuadrillas, Nómina)</option>
                                <option value="SUPERVISORA" <?= in_array($u['rol'], ['SUPERVISORA', 'OPERARIO', 'digitador', 'PERSONAL']) ? 'selected' : '' ?>>SUPERVISORA (Faena, Cosecha, Báscula)</option>
                            </select>
                            <?php if ($u['id_usuario'] == session()->get('usuario_id')): ?>
                                <input type="hidden" name="rol" value="<?= esc($u['rol']) ?>">
                                <div class="form-text text-muted small">No puede cambiar el rol de su propia cuenta de administrador.</div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Estado de la Cuenta</label>
                            <select name="is_active" class="form-select" <?= ($u['id_usuario'] == session()->get('usuario_id')) ? 'disabled' : '' ?>>
                                <option value="1" <?= $u['is_active'] ? 'selected' : '' ?>>Activa (Habilitada para ingresar)</option>
                                <option value="0" <?= !$u['is_active'] ? 'selected' : '' ?>>Inactiva (Acceso bloqueado)</option>
                            </select>
                            <?php if ($u['id_usuario'] == session()->get('usuario_id')): ?>
                                <input type="hidden" name="is_active" value="1">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Modal para Crear Usuario -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-labelledby="modalCrearUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCrearUsuarioLabel">
                    <i class="fas fa-user-plus me-1 text-primary"></i>Crear Cuenta de Usuario
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('/admin/usuarios/crear') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small">Nombre de Usuario (Username)</label>
                        <input type="text" name="username" id="username" class="form-control" placeholder="ej: supervisor1" required>
                    </div>
                    <div class="mb-3">
                        <label for="nombre" class="form-label fw-semibold small">Nombre Completo</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" placeholder="ej: Juan Pérez" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">Correo Institucional</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="ej: usuario@ejemplo.com" required>
                    </div>
                    <div class="mb-3">
                        <label for="rol" class="form-label fw-semibold small">Rol Operativo</label>
                        <select name="rol" id="rol" class="form-select" required>
                            <option value="SUPERVISOR" selected>SUPERVISOR (Faena, Cosecha, Cuadrillas, Liquidaciones)</option>
                            <option value="SUPERVISORA">SUPERVISORA (Faena, Cosecha, Cuadrillas, Liquidaciones)</option>
                            <option value="ADMIN_TECNICO">ADMIN_TECNICO (Acceso técnico total y seguridad)</option>
                        </select>
                        <div class="form-text small">
                            Se generará automáticamente una contraseña temporal segura y se forzará su cambio en el primer inicio.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Crear Cuenta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
                            Se generará automáticamente una contraseña temporal segura y se forzará su cambio en el primer inicio.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Crear Cuenta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
