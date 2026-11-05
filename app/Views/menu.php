<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Dashboard Container -->
<div class="dashboard-content p-0">
  <!-- KPI Cards Grid -->
  <div class="kpi-grid fade-in">
    <div class="kpi-card workers">
      <div class="kpi-header">
        <div class="kpi-icon">
          <i class="fas fa-users"></i>
        </div>
      </div>
      <div class="kpi-value"><?= number_format($totalTrabajadores ?? 0) ?></div>
      <div class="kpi-label">Trabajadores Activos</div>
      <div class="kpi-change positive">
        <i class="fas fa-check-circle"></i>
        Dotación en terreno
      </div>
    </div>

    <div class="kpi-card labors">
      <div class="kpi-header">
        <div class="kpi-icon">
          <i class="fas fa-seedling"></i>
        </div>
      </div>
      <div class="kpi-value"><?= number_format($totalLabores ?? 0) ?></div>
      <div class="kpi-label">Labores Registradas</div>
      <div class="kpi-change positive">
        <i class="fas fa-arrow-up"></i>
        Trazabilidad histórica
      </div>
    </div>

    <div class="kpi-card supplies">
      <div class="kpi-header">
        <div class="kpi-icon">
          <i class="fas fa-boxes"></i>
        </div>
      </div>
      <div class="kpi-value">$<?= number_format(($totalConsumo ?? 0) / 1000000, 1) ?>M</div>
      <div class="kpi-label">Insumos Consumidos</div>
      <div class="kpi-change positive">
        <i class="fas fa-cubes"></i>
        <?= number_format($totalInsumos ?? 0) ?> insumos en stock
      </div>
    </div>

    <div class="kpi-card sectors">
      <div class="kpi-header">
        <div class="kpi-icon">
          <i class="fas fa-map-marked-alt"></i>
        </div>
      </div>
      <div class="kpi-value"><?= number_format($totalSectores ?? 0) ?></div>
      <div class="kpi-label">Sectores Activos</div>
      <div class="kpi-change positive">
        <i class="fas fa-check-circle"></i>
        100% operativos
      </div>
    </div>
  </div>

  <!-- Charts Grid -->
  <div class="charts-grid fade-in">
    <div class="chart-card">
      <h3 class="chart-title">
        <i class="fas fa-chart-line"></i>
        Labores Agrícolas por Período
      </h3>
      <div class="chart-container">
        <canvas id="laboresChart"></canvas>
      </div>
    </div>

    <div class="chart-card">
      <h3 class="chart-title">
        <i class="fas fa-chart-pie"></i>
        Distribución de Personal por Contrato
      </h3>
      <div class="chart-container">
        <canvas id="workersChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Recent Activity Section -->
  <div class="activity-section fade-in">
    <h3 class="chart-title">
      <i class="fas fa-clock"></i>
      Actividad Reciente en Terreno
    </h3>
    
    <?php if (!empty($actividadesRecientes)): ?>
      <?php foreach ($actividadesRecientes as $act): ?>
        <div class="activity-item">
          <div class="activity-icon labor">
            <i class="fas fa-seedling"></i>
          </div>
          <div class="activity-content">
            <div class="activity-title"><?= esc($act['tipo_labor']) ?> &mdash; <?= esc($act['nombre_sector'] ?? 'Sector General') ?></div>
            <div class="activity-time"><?= date('d/m/Y', strtotime($act['fecha_labor'])) ?> &middot; <?= esc($act['nombre_completo'] ?? 'Personal asignado') ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-muted p-3">No hay actividades recientes registradas en la base de datos.</p>
    <?php endif; ?>
  </div>

  <!-- Module Cards Grid -->
  <div class="modules-grid fade-in">
    <a href="<?= base_url('/personal') ?>" class="module-card workers">
      <div class="module-header">
        <div class="module-icon">
          <i class="fas fa-users"></i>
        </div>
        <h3 class="module-title">Gestión de Trabajadores</h3>
      </div>
      <p class="module-description">
        Administra el personal de campo y bodega de la viña con fichas y contratos laborales.
      </p>
      <ul class="module-features">
        <li>Registrar nuevos trabajadores</li>
        <li>Control de contratos y sueldos</li>
        <li>Historial laboral y cargos</li>
      </ul>
    </a>

    <a href="<?= base_url('/labores') ?>" class="module-card labors">
      <div class="module-header">
        <div class="module-icon">
          <i class="fas fa-seedling"></i>
        </div>
        <h3 class="module-title">Cuaderno de Campo</h3>
      </div>
      <p class="module-description">
        Bitácora agronómica de poda, riego, fitosanitarios, cosecha y labores diarias.
      </p>
      <ul class="module-features">
        <li>Registrar labores por cuartel</li>
        <li>Asignar personal ejecutor</li>
        <li>Relacionar insumos utilizados</li>
      </ul>
    </a>

    <a href="<?= base_url('/sectores') ?>" class="module-card sectors">
      <div class="module-header">
        <div class="module-icon">
          <i class="fas fa-map-marked-alt"></i>
        </div>
        <h3 class="module-title">Sectores y Cuarteles</h3>
      </div>
      <p class="module-description">
        Mapeo de cuarteles por cepas (Cabernet, Carmenere, Syrah) y módulos de bodega.
      </p>
      <ul class="module-features">
        <li>Gestión de cuarteles vitícolas</li>
        <li>Zonificación de viñedos</li>
        <li>Módulos de bodega e instalaciones</li>
      </ul>
    </a>

    <a href="<?= base_url('/insumos') ?>" class="module-card supplies">
      <div class="module-header">
        <div class="module-icon">
          <i class="fas fa-boxes"></i>
        </div>
        <h3 class="module-title">Insumos y Bodega</h3>
      </div>
      <p class="module-description">
        Control de existencias de fertilizantes, agroquímicos, botellas y barricas.
      </p>
      <ul class="module-features">
        <li>Control de stock por unidad</li>
        <li>Precios unitarios y valorización</li>
        <li>Categorías agrícolas y de empaque</li>
      </ul>
    </a>

    <a href="<?= base_url('/usuarios') ?>" class="module-card users">
      <div class="module-header">
        <div class="module-icon">
          <i class="fas fa-user-shield"></i>
        </div>
        <h3 class="module-title">Roles y Usuarios</h3>
      </div>
      <p class="module-description">
        Seguridad, control de perfiles y permisos de acceso para el equipo.
      </p>
      <ul class="module-features">
        <li>Crear usuarios con BCRYPT</li>
        <li>Asignar roles y privilegios</li>
        <li>Auditoría y activación de cuentas</li>
      </ul>
    </a>
  </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  window.dashboardData = {
    laboresLabels: <?= json_encode($chartLaboresLabels ?? []) ?>,
    laboresData: <?= json_encode($chartLaboresData ?? []) ?>,
    workersLabels: <?= json_encode($chartWorkersLabels ?? []) ?>,
    workersData: <?= json_encode($chartWorkersData ?? []) ?>
  };
</script>
<?= $this->endSection() ?>