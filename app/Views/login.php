<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Acceso al Sistema · <?= esc(brand_name()) ?> · <?= esc(brand_company()) ?></title>
  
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
    .vb-login-card {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 12px 35px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 440px;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .vb-login-header {
      background: #fafbfa;
      padding: 2.2rem 2rem 1.5rem;
      text-align: center;
      border-bottom: 1px solid #e9ecef;
    }
    .vb-login-logo {
      height: 85px;
      width: auto;
      border-radius: 8px;
      margin-bottom: 1rem;
      box-shadow: 0 4px 12px rgba(19, 73, 11, 0.15);
    }
    .vb-login-body {
      padding: 2rem;
    }
    .form-control:focus {
      border-color: #206d15;
      box-shadow: 0 0 0 0.25rem rgba(32, 109, 21, 0.25);
    }
    .vb-btn-login {
      background: linear-gradient(135deg, #13490b 0%, #206d15 100%);
      color: #fff;
      font-weight: 600;
      padding: 0.75rem 1.5rem;
      border: none;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    .vb-btn-login:hover {
      background: linear-gradient(135deg, #0d3507 0%, #17520e 100%);
      color: #fff;
      transform: translateY(-1px);
    }
    .vb-login-footer {
      background: #f8f9fa;
      padding: 1rem;
      text-align: center;
      font-size: 0.82rem;
      color: #6c757d;
      border-top: 1px solid #e9ecef;
    }
  </style>
</head>
<body>

  <div class="vb-login-card">
    <div class="vb-login-header">
      <img src="<?= base_url(brand_logo()) ?>" 
           alt="<?= esc(brand_company()) ?>" 
           class="vb-login-logo">
      <h4 class="fw-bold mb-1" style="color: var(--vb-primary);"><?= esc(brand_company()) ?></h4>
      <p class="text-muted small mb-0">R.U.T.: <?= esc(brand_rut()) ?> · Acceso a Operaciones</p>
    </div>

    <div class="vb-login-body">
      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
          <i class="fas fa-exclamation-circle me-1"></i><?= session()->getFlashdata('error') ?>
        </div>
      <?php endif; ?>

      <form action="/authenticate" method="post" id="loginForm">
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="login" class="form-label fw-bold small text-muted text-uppercase">Usuario o Correo Institucional</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0 text-muted">
              <i class="fas fa-user-circle"></i>
            </span>
            <input type="text" 
                   name="login" 
                   id="login" 
                   class="form-control border-start-0" 
                   placeholder="Ingrese usuario o correo institucional" 
                   maxlength="100"
                   required 
                   autocomplete="username"
                   autofocus>
          </div>
        </div>

        <div class="mb-4">
          <label for="clave" class="form-label fw-bold small text-muted text-uppercase">Contraseña</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0 text-muted">
              <i class="fas fa-lock"></i>
            </span>
            <input type="password" 
                   name="clave" 
                   id="clave" 
                   class="form-control border-start-0" 
                   placeholder="Ingrese su contraseña" 
                   maxlength="100"
                   required 
                   autocomplete="current-password">
          </div>
        </div>

        <button type="submit" class="btn vb-btn-login w-100 shadow-sm" id="btnLogin">
          <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
        </button>
      </form>
    </div>

    <div class="vb-login-footer">
      <div class="fw-bold text-dark"><?= esc(brand_name()) ?></div>
      <span>&copy; <?= date('Y') ?> <?= esc(brand_company()) ?> · Todos los derechos reservados</span>
    </div>
  </div>

</body>
</html>
