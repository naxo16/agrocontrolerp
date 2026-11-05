<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= esc($titulo ?? ('Actualizar Contraseña · ' . brand_company())) ?></title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@300;400;600;700&display=swap" rel="stylesheet">
  <!-- Estilos del ERP -->
  <link rel="stylesheet" href="<?= base_url('assets/css/agricola-erp.css') ?>">
  
  <style>
    body {
      background: linear-gradient(135deg, #0d3507 0%, #13490b 50%, #550e3a 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Source Sans Pro', sans-serif;
      margin: 0;
      padding: 20px;
    }
    .vb-auth-card {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 480px;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .vb-auth-header {
      background: #fafbfa;
      padding: 2rem 2rem 1.2rem;
      text-align: center;
      border-bottom: 1px solid #e9ecef;
    }
    .vb-auth-logo {
      height: 70px;
      width: auto;
      border-radius: 8px;
      margin-bottom: 0.8rem;
    }
    .vb-auth-body {
      padding: 2rem;
    }
    .vb-req-list {
      font-size: 0.82rem;
      color: #555;
      margin-bottom: 1.25rem;
      padding-left: 1.2rem;
    }
    .vb-btn-action {
      background: linear-gradient(135deg, #13490b 0%, #206d15 100%);
      color: #fff;
      font-weight: 600;
      padding: 0.75rem 1.5rem;
      border: none;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    .vb-btn-action:hover {
      background: linear-gradient(135deg, #0d3507 0%, #17520e 100%);
      color: #fff;
      transform: translateY(-1px);
    }
    .vb-auth-footer {
      background: #f8f9fa;
      padding: 0.9rem;
      text-align: center;
      font-size: 0.82rem;
      color: #6c757d;
      border-top: 1px solid #e9ecef;
    }
  </style>
</head>
<body>

  <div class="vb-auth-card">
    <div class="vb-auth-header">
      <img src="<?= base_url(brand_logo()) ?>" 
           alt="<?= esc(brand_company()) ?>" 
           class="vb-auth-logo">
      <h5 class="fw-bold mb-1" style="color: var(--vb-primary);">Cambio de Contraseña</h5>
      <p class="text-muted small mb-0">Usuario: <strong><?= esc($username ?? 'Operador') ?></strong> (<?= esc($nombre ?? '') ?>)</p>
    </div>

    <div class="vb-auth-body">
      <?php if (!empty($esCambioObligatorio)): ?>
        <div class="alert alert-warning py-2 px-3 small mb-3" role="alert">
          <i class="fas fa-shield-alt me-1"></i>
          <strong>Cambio Obligatorio:</strong> Está utilizando una contraseña temporal de primer acceso. Por política de seguridad debe establecer una contraseña personal para habilitar las operaciones.
        </div>
      <?php endif; ?>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
          <i class="fas fa-exclamation-circle me-1"></i><?= session()->getFlashdata('error') ?>
        </div>
      <?php endif; ?>

      <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-info py-2 px-3 small mb-3" role="alert">
          <i class="fas fa-info-circle me-1"></i><?= session()->getFlashdata('warning') ?>
        </div>
      <?php endif; ?>

      <form action="/cambiar-password/guardar" method="post" id="formCambiarPassword">
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="password_actual" class="form-label fw-bold small text-muted text-uppercase">Contraseña Actual / Temporal</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0 text-muted">
              <i class="fas fa-key"></i>
            </span>
            <input type="password" 
                   name="password_actual" 
                   id="password_actual" 
                   class="form-control border-start-0" 
                   placeholder="Ingrese su contraseña actual o temporal" 
                   required 
                   autocomplete="current-password"
                   autofocus>
          </div>
        </div>

        <div class="mb-3">
          <label for="nueva_password" class="form-label fw-bold small text-muted text-uppercase">Nueva Contraseña</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0 text-muted">
              <i class="fas fa-lock"></i>
            </span>
            <input type="password" 
                   name="nueva_password" 
                   id="nueva_password" 
                   class="form-control border-start-0" 
                   placeholder="Mínimo 8 caracteres" 
                   required 
                   autocomplete="new-password">
          </div>
        </div>

        <div class="mb-3">
          <label for="confirmar_password" class="form-label fw-bold small text-muted text-uppercase">Confirmar Nueva Contraseña</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0 text-muted">
              <i class="fas fa-check-double"></i>
            </span>
            <input type="password" 
                   name="confirmar_password" 
                   id="confirmar_password" 
                   class="form-control border-start-0" 
                   placeholder="Repita la nueva contraseña" 
                   required 
                   autocomplete="new-password">
          </div>
        </div>

        <div class="card bg-light border-0 mb-3 p-2">
          <span class="fw-bold small text-secondary mb-1">Requisitos de Seguridad (OWASP):</span>
          <ul class="vb-req-list mb-0">
            <li>Al menos 8 caracteres de longitud.</li>
            <li>Al menos una letra mayúscula (A-Z).</li>
            <li>Al menos una letra minúscula (a-z).</li>
            <li>Al menos un número (0-9).</li>
          </ul>
        </div>

        <button type="submit" class="btn vb-btn-action w-100 shadow-sm mb-2" id="btnGuardarClave">
          <i class="fas fa-save me-2"></i>Guardar Nueva Contraseña
        </button>

        <a href="<?= base_url('/logout') ?>" class="btn btn-outline-secondary w-100 btn-sm">
          <i class="fas fa-sign-out-alt me-1"></i>Cerrar Sesión
        </a>
      </form>
    </div>

    <div class="vb-auth-footer">
      <div class="fw-bold text-dark"><?= esc(brand_company()) ?></div>
      <span>R.U.T.: <?= esc(brand_rut()) ?> · Seguridad Corporativa</span>
    </div>
  </div>

</body>
</html>
