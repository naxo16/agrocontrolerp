<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? (brand_name() . ' | ' . brand_company())) ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- Sistema ERP Custom BEM CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/agricola-erp.css') ?>">
    <!-- Sidebar & Splash CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/sidebar.css') ?>">
    <!-- Interactive Tour CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/tour.css') ?>">
    
    <!-- CSRF Token Meta -->
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
</head>
<body>
    <!-- =====================================================================
         PANTALLA DE CARGA (SPLASH SCREEN) CON ANIMACIÓN FLUIDA DEL LOGO OFICIAL
         ===================================================================== -->
    <div id="vbAppSplashScreen" class="vb-splash-screen" role="dialog" aria-modal="true" aria-label="Pantalla de Carga Oficial">
        <div class="vb-splash-content">
            <div class="vb-splash-logo-wrapper">
                <div class="vb-splash-aura"></div>
                <img src="<?= base_url(brand_logo()) ?>" 
                     alt="<?= esc(brand_company()) ?>" 
                     class="vb-splash-logo">
            </div>
            <h3 class="vb-splash-title"><?= esc(brand_company()) ?></h3>
            <p class="vb-splash-subtitle"><?= esc(brand_name()) ?> · R.U.T.: <?= esc(brand_rut()) ?></p>
            <div class="vb-splash-progress-track">
                <div id="vbSplashProgressBar" class="vb-splash-progress-bar"></div>
            </div>
            <div id="vbSplashStatus" class="vb-splash-status">Iniciando sistema...</div>
            <button type="button" id="btnSkipSplash" class="vb-splash-skip-btn">
                Entrar al sistema &rarr;
            </button>
        </div>
    </div>

    <!-- Backdrop oscuro para versión móvil -->
    <div id="vbSidebarBackdrop" class="vb-sidebar-backdrop"></div>

    <!-- =====================================================================
         BARRA DE NAVEGACIÓN DE MANO IZQUIERDA (SIDEBAR RESPONSIVO)
         ===================================================================== -->
    <aside class="vb-sidebar" id="vbSidebar">
        <!-- Cabecera del Sidebar con Logo Oficial -->
        <div class="vb-sidebar__header" data-tour="nav-brand">
            <img src="<?= base_url(brand_logo()) ?>" 
                 alt="Logo <?= esc(brand_company()) ?>" 
                 class="vb-sidebar__logo">
            <div class="vb-sidebar__brand-info">
                <span class="vb-sidebar__brand-name"><?= esc(brand_name()) ?></span>
                <span class="vb-sidebar__brand-rut">R.U.T. <?= esc(brand_rut()) ?></span>
            </div>
        </div>

        <!-- Enlaces Verticales de Navegación -->
        <ul class="vb-sidebar__nav">
            <li class="vb-sidebar__section-title">Operación Agrícola</li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/') ?>" class="vb-sidebar__link <?= (current_url() == base_url('/')) ? 'active' : '' ?>">
                    <i class="fas fa-chart-line nav-icon"></i>
                    <span class="nav-text">Inicio</span>
                </a>
            </li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/cosecha/registro') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/cosecha/registro')) ? 'active' : '' ?>">
                    <i class="fas fa-weight-hanging nav-icon"></i>
                    <span class="nav-text">Registro Diario</span>
                </a>
            </li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/liquidacion') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/liquidacion')) ? 'active' : '' ?>">
                    <i class="fas fa-calculator nav-icon"></i>
                    <span class="nav-text">Liquidaciones</span>
                </a>
            </li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/matriz') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/matriz')) ? 'active' : '' ?>">
                    <i class="fas fa-th nav-icon"></i>
                    <span class="nav-text">Matriz Mensual</span>
                </a>
            </li>

            <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO'])): ?>
            <li class="vb-sidebar__item">
                <a href="<?= base_url('/cosecha/scan') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/cosecha/scan')) ? 'active' : '' ?>">
                    <i class="fas fa-camera nav-icon"></i>
                    <span class="nav-text">Scan Terreno</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="vb-sidebar__section-title">Configuración</li>

            <!-- Submenú de Maestros con Acordeón -->
            <li class="vb-sidebar__item" data-tour="nav-maestros">
                <a class="vb-sidebar__link vb-sidebar__submenu-toggle <?= (str_contains(current_url(), '/maestros')) ? 'active' : '' ?>" 
                   data-bs-toggle="collapse" 
                   href="#submenuMaestros" 
                   role="button" 
                   aria-expanded="<?= (str_contains(current_url(), '/maestros')) ? 'true' : 'false' ?>">
                    <i class="fas fa-database nav-icon"></i>
                    <span class="nav-text">Maestros</span>
                    <i class="fas fa-chevron-down vb-sidebar__arrow"></i>
                </a>
                <div class="collapse <?= (str_contains(current_url(), '/maestros')) ? 'show' : '' ?>" id="submenuMaestros">
                    <ul class="vb-sidebar__submenu">
                        <li>
                            <a href="<?= base_url('/maestros/trabajadores') ?>" class="vb-sidebar__sublink <?= (str_contains(current_url(), 'trabajadores')) ? 'active' : '' ?>">
                                <i class="fas fa-users me-2 text-success"></i>Trabajadores
                            </a>
                        </li>
                        <li>
                            <a href="<?= base_url('/maestros/choferes') ?>" class="vb-sidebar__sublink <?= (str_contains(current_url(), 'choferes')) ? 'active' : '' ?>">
                                <i class="fas fa-id-card me-2 text-primary"></i>Choferes / Jefes
                            </a>
                        </li>
                        <li>
                            <a href="<?= base_url('/maestros/cuadrillas') ?>" class="vb-sidebar__sublink <?= (str_contains(current_url(), 'cuadrillas')) ? 'active' : '' ?>">
                                <i class="fas fa-people-carry me-2 text-info"></i>Cuadrillas
                            </a>
                        </li>
                        <li>
                            <a href="<?= base_url('/maestros/furgones') ?>" class="vb-sidebar__sublink <?= (str_contains(current_url(), 'furgones')) ? 'active' : '' ?>">
                                <i class="fas fa-bus me-2 text-warning"></i>Furgones
                            </a>
                        </li>
                        <li>
                            <a href="<?= base_url('/maestros/adelantos') ?>" class="vb-sidebar__sublink <?= (str_contains(current_url(), 'adelantos')) ? 'active' : '' ?>">
                                <i class="fas fa-hand-holding-usd me-2 text-danger"></i>Adelantos y Vales
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
            <li class="vb-sidebar__section-title">Administración Técnica</li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/admin/usuarios') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/admin/usuarios')) ? 'active' : '' ?>">
                    <i class="fas fa-users-cog nav-icon text-danger"></i>
                    <span class="nav-text">Cuentas y Accesos</span>
                </a>
            </li>

            <li class="vb-sidebar__item">
                <a href="<?= base_url('/admin/auditoria') ?>" class="vb-sidebar__link <?= (str_contains(current_url(), '/admin/auditoria')) ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt nav-icon text-warning"></i>
                    <span class="nav-text">Auditoría y Logs</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="vb-sidebar__section-title">Soporte</li>

            <!-- Botón de Guía / Tutorial Reactivable -->
            <li class="vb-sidebar__item">
                <button type="button" class="vb-sidebar__link" id="vbBtnIniciarTour" title="Iniciar Guía y Tutorial Interactivo">
                    <i class="fas fa-graduation-cap nav-icon text-warning"></i>
                    <span class="nav-text">Guía / Tutorial</span>
                </button>
            </li>
        </ul>

        <!-- Pie del Sidebar -->
        <div class="vb-sidebar__footer">
            <div class="vb-sidebar__footer-badge">
                <i class="fas fa-seedling text-success"></i>
                <span>Temporada Activa 2026</span>
            </div>
        </div>
    </aside>

    <!-- =====================================================================
         BARRA SUPERIOR (TOPBAR CON BOTÓN HAMBURGUESA Y MENÚ DE USUARIO)
         ===================================================================== -->
    <header class="vb-topbar no-print">
        <div class="d-flex align-items-center gap-3">
            <!-- Botón Hamburguesa que repliega y despliega el sidebar -->
            <button type="button" class="vb-btn-hamburger" id="btnToggleSidebar" title="Retraer / Desplegar barra de navegación">
                <i class="fas fa-bars"></i>
            </button>
            <div class="d-none d-md-block">
                <h6 class="mb-0 fw-bold" style="color: var(--vb-primary);"><?= esc(brand_company()) ?></h6>
                <small class="text-muted"><?= esc(brand_name()) ?> · <?= esc(brand_location()) ?></small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border px-3 py-2 small d-none d-lg-inline-flex align-items-center gap-1">
                <i class="fas fa-shield-alt text-success"></i>Pasaje Liberado ($0)
            </span>
            <?php
                $dbLayout = \Config\Database::connect();
                $totalFurgonesHeader = $dbLayout->table('furgones')->where('is_active', true)->countAllResults();
                $totalCosechadoresHeader = $dbLayout->table('trabajadores')->where('is_active', true)->countAllResults();
                $txtFurgonesHeader = ($totalFurgonesHeader === 1) ? '1 Furgón' : "{$totalFurgonesHeader} Furgones";
                $txtCosechadoresHeader = ($totalCosechadoresHeader === 1) ? '1 Cosechador' : "{$totalCosechadoresHeader} Cosechadores";
            ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 small d-none d-md-inline-flex align-items-center gap-1" id="headerKpiBadge" title="Flota y Cosechadores Activos en Tiempo Real">
                <i class="fas fa-bus text-success"></i><?= esc($txtFurgonesHeader) ?> · <?= esc($txtCosechadoresHeader) ?>
            </span>

            <?php if (session()->get('usuario_logueado')): ?>
                <div class="dropdown ms-2">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" type="button" id="userMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle fa-lg text-primary"></i>
                        <span class="fw-semibold d-none d-sm-inline"><?= esc(session()->get('username') ?? session()->get('nombre') ?? 'Usuario') ?></span>
                        <?php 
                            $r = (string)session()->get('rol');
                            $badgeClass = in_array($r, ['ADMIN_TECNICO', 'admin']) ? 'bg-danger' : 'bg-primary';
                            $rolLabel = match($r) {
                                'ADMIN_TECNICO', 'admin' => 'Administrador Técnico',
                                'SUPERVISORA'            => 'Supervisora',
                                'SUPERVISOR'             => 'Supervisor',
                                'OPERARIO'               => 'Supervisora',
                                'GESTOR_OPERATIVO'       => 'Supervisor',
                                default                  => $r
                            };
                        ?>
                        <span class="badge <?= $badgeClass ?> small">
                            <?= esc($rolLabel) ?>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userMenuButton">
                        <li class="dropdown-header">
                            <strong><?= esc(session()->get('nombre')) ?></strong><br>
                            <small class="text-muted"><?= esc(session()->get('email')) ?></small>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('/cambiar-password') ?>">
                                <i class="fas fa-key me-2 text-warning"></i>Cambiar Contraseña
                            </a>
                        </li>
                        <?php if (in_array(session()->get('rol'), ['ADMIN_TECNICO', 'admin'])): ?>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('/admin/usuarios') ?>">
                                <i class="fas fa-users-cog me-2 text-danger"></i>Gestión de Cuentas
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('/admin/auditoria') ?>">
                                <i class="fas fa-shield-alt me-2 text-primary"></i>Logs de Auditoría
                            </a>
                        </li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= base_url('/logout') ?>">
                                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- =====================================================================
         CONTENIDO PRINCIPAL
         ===================================================================== -->
    <div class="vb-main-wrapper">
        <main class="py-4">
            <?= $this->renderSection('content') ?>
        </main>
    </div>

    <!-- =====================================================================
         MODAL POP UP GLOBAL DE CONFIRMACIÓN Y ELIMINACIÓN PERSONALIZADO
         ===================================================================== -->
    <div class="modal fade vb-modal-confirm" id="vbModalConfirmarEliminar" tabindex="-1" aria-labelledby="vbModalConfirmarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
            <div class="modal-content shadow border-0">
                <div class="modal-body p-4 text-center">
                    <div id="vbModalConfirmarIcono" class="vb-modal-confirm__icon vb-modal-confirm__icon--danger">
                        <i class="fas fa-trash-alt"></i>
                    </div>
                    <h5 class="vb-modal-confirm__title" id="vbModalConfirmarTitulo">
                        ¿Confirmar Eliminación?
                    </h5>
                    <div class="vb-modal-confirm__body" id="vbModalConfirmarMensaje">
                        Esta acción desactivará o eliminará el registro seleccionado del sistema.
                    </div>
                    <div class="vb-modal-confirm__actions">
                        <button type="button" class="btn btn-light border px-4 py-2" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="button" class="btn btn-danger px-4 py-2 shadow-sm" id="vbBtnConfirmarAccion">
                            <i class="fas fa-trash-alt me-1"></i>Sí, Eliminar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts Esenciales -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Script de Sidebar y Pantalla de Carga -->
    <script src="<?= base_url('assets/js/sidebar.js') ?>"></script>
    <!-- Script del Tour Guiado -->
    <script src="<?= base_url('assets/js/tour.js') ?>"></script>
    <!-- Script de Paginación y Control de Tablas -->
    <script src="<?= base_url('assets/js/table-pagination.js') ?>"></script>
    <!-- Script de Autocompletado y Búsqueda Reactiva en Vivo -->
    <script src="<?= base_url('assets/js/autocomplete-search.js') ?>"></script>
    <!-- Script de Pop Up Personalizado de Confirmación y Eliminación -->
    <script src="<?= base_url('assets/js/confirm-modal.js') ?>"></script>
    <!-- Script de Formateo Automático de RUT, Celular y Seguridad -->
    <script src="<?= base_url('assets/js/input-formatter.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
