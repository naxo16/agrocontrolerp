<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Encabezado de Sección -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-shield-alt text-primary me-2"></i>Auditoría Integral y Diagnóstico del Sistema
            </h3>
            <p class="text-muted small mb-0">Trazabilidad Inmutable JSONB & Monitor de Seguridad (ADR-007) · <?= esc(brand_company()) ?></p>
        </div>
        <div>
            <a href="<?= base_url('/admin/usuarios') ?>" class="btn btn-outline-primary">
                <i class="fas fa-users-cog me-1"></i>Gestión de Cuentas
            </a>
            <a href="<?= base_url('/') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-home me-1"></i>Panel Principal
            </a>
        </div>
    </div>

    <!-- Diagnóstico y Estado de Infraestructura -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success-subtle text-success p-3 me-3">
                        <i class="fas fa-database fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Motor de Base de Datos</div>
                        <h6 class="mb-0 fw-bold text-success">
                            <i class="fas fa-check-circle me-1"></i>PostgreSQL Conectado
                        </h6>
                        <small class="text-muted" style="font-size: 0.75rem;">
                            <?= esc(substr($dbVersion, 0, 35)) ?>...
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary-subtle text-primary p-3 me-3">
                        <i class="fas fa-clipboard-list fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Registros de Auditoría</div>
                        <h4 class="mb-0 fw-bold"><?= (int)$totalLogs ?></h4>
                        <small class="text-muted" style="font-size: 0.75rem;">Eventos históricos inmutables</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-info-subtle text-info p-3 me-3">
                        <i class="fas fa-user-lock fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Eventos de Autenticación</div>
                        <h4 class="mb-0 fw-bold"><?= (int)$eventosSeguridad ?></h4>
                        <small class="text-muted" style="font-size: 0.75rem;">Accesos, cierres y cambios</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle <?= $usuariosBloqueados > 0 ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' ?> p-3 me-3">
                        <i class="fas fa-ban fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Cuentas Bloqueadas</div>
                        <h4 class="mb-0 fw-bold <?= $usuariosBloqueados > 0 ? 'text-danger' : '' ?>">
                            <?= (int)$usuariosBloqueados ?>
                        </h4>
                        <small class="text-muted" style="font-size: 0.75rem;">Protección contra fuerza bruta</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barra de Filtros -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form action="<?= base_url('/admin/auditoria') ?>" method="get" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Filtrar por Acción</label>
                    <select name="accion" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Todas las acciones</option>
                        <option value="LOGIN" <?= $filtroAccion === 'LOGIN' ? 'selected' : '' ?>>LOGIN (Inicio de sesión)</option>
                        <option value="LOGOUT" <?= $filtroAccion === 'LOGOUT' ? 'selected' : '' ?>>LOGOUT (Cierre de sesión)</option>
                        <option value="AUTH_FAIL" <?= $filtroAccion === 'AUTH_FAIL' ? 'selected' : '' ?>>AUTH_FAIL (Intento fallido)</option>
                        <option value="AUTH_LOCK" <?= $filtroAccion === 'AUTH_LOCK' ? 'selected' : '' ?>>AUTH_LOCK (Bloqueo automático)</option>
                        <option value="PASSWORD_CHANGE" <?= $filtroAccion === 'PASSWORD_CHANGE' ? 'selected' : '' ?>>PASSWORD_CHANGE (Cambio usuario)</option>
                        <option value="PASSWORD_RESET" <?= $filtroAccion === 'PASSWORD_RESET' ? 'selected' : '' ?>>PASSWORD_RESET (Reinicio técnico)</option>
                        <option value="INSERT" <?= $filtroAccion === 'INSERT' ? 'selected' : '' ?>>INSERT (Nuevo registro)</option>
                        <option value="UPDATE" <?= $filtroAccion === 'UPDATE' ? 'selected' : '' ?>>UPDATE (Modificación)</option>
                        <option value="DELETE" <?= $filtroAccion === 'DELETE' ? 'selected' : '' ?>>DELETE (Eliminación)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Filtrar por Tabla Afectada</label>
                    <select name="tabla" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Todas las tablas</option>
                        <option value="usuarios" <?= $filtroTabla === 'usuarios' ? 'selected' : '' ?>>usuarios</option>
                        <option value="cosecha_registros" <?= $filtroTabla === 'cosecha_registros' ? 'selected' : '' ?>>cosecha_registros</option>
                        <option value="adelantos" <?= $filtroTabla === 'adelantos' ? 'selected' : '' ?>>adelantos</option>
                        <option value="trabajadores" <?= $filtroTabla === 'trabajadores' ? 'selected' : '' ?>>trabajadores</option>
                        <option value="choferes_jefes" <?= $filtroTabla === 'choferes_jefes' ? 'selected' : '' ?>>choferes_jefes</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-filter me-1"></i>Aplicar
                    </button>
                    <?php if ($filtroAccion !== '' || $filtroTabla !== ''): ?>
                        <a href="<?= base_url('/admin/auditoria') ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Limpiar
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de Logs de Auditoría -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="fas fa-history me-1"></i>Eventos Recientes del Sistema (Últimos 150)
            </h6>
            <span class="badge bg-light text-dark border">
                Mostrando <?= count($logs) ?> registros
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" data-paginate="true" data-page-size="25" data-search-placeholder="Buscar en logs por acción, usuario, entidad o IP..." style="font-size: 0.88rem;">
                <thead class="table-light">
                    <tr>
                        <th># ID</th>
                        <th>Fecha y Hora</th>
                        <th>Acción</th>
                        <th>Entidad / Reg.</th>
                        <th>Operador Responsable</th>
                        <th>IP Origen</th>
                        <th>Detalle Criptográfico (JSONB)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="font-monospace text-muted">#<?= (int)$log['id_log'] ?></td>
                                <td class="text-nowrap">
                                    <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <?php
                                    $accionColor = match($log['accion']) {
                                        'LOGIN'           => 'success',
                                        'LOGOUT'          => 'secondary',
                                        'AUTH_FAIL'       => 'danger',
                                        'AUTH_LOCK'       => 'danger',
                                        'PASSWORD_CHANGE' => 'info',
                                        'PASSWORD_RESET'  => 'warning',
                                        'INSERT'          => 'primary',
                                        'UPDATE'          => 'warning',
                                        'DELETE'          => 'danger',
                                        default           => 'dark'
                                    };
                                    ?>
                                    <span class="badge bg-<?= $accionColor ?>">
                                        <?= esc($log['accion']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="font-monospace small fw-semibold text-dark">
                                        <?= esc($log['tabla_afectada']) ?>
                                    </span>
                                    <small class="text-muted">(ID: <?= (int)$log['registro_id'] ?>)</small>
                                </td>
                                <td>
                                    <?php if (!empty($log['username'])): ?>
                                        <div class="fw-semibold text-dark"><?= esc($log['username']) ?></div>
                                        <small class="text-muted"><?= esc($log['nombre_usuario'] ?? '') ?></small>
                                    <?php elseif (!empty($log['usuario_id'])): ?>
                                        <span class="text-muted">ID: #<?= (int)$log['usuario_id'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Sistema / Desconocido</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="font-monospace text-muted"><?= esc($log['ip_origen'] ?? '127.0.0.1') ?></small>
                                </td>
                                <td>
                                    <?php 
                                    $payload = $log['datos_nuevos'] ?? $log['datos_anteriores'] ?? '—';
                                    ?>
                                    <button class="btn btn-link btn-sm p-0 text-decoration-none font-monospace small" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#jsonDetail_<?= $log['id_log'] ?>" 
                                            aria-expanded="false">
                                        <i class="fas fa-code me-1"></i>Ver Datos
                                    </button>
                                    <div class="collapse mt-1" id="jsonDetail_<?= $log['id_log'] ?>">
                                        <pre class="bg-light p-2 rounded small text-dark border mb-0" style="max-height: 150px; overflow-y: auto; font-size: 0.75rem;"><code><?= esc(json_encode(json_decode($payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></code></pre>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-info-circle me-1"></i>No se encontraron eventos de auditoría con los criterios seleccionados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
