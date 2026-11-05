<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Página No Encontrada | <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --vb-primary: #581845;
            --vb-secondary: #900C3F;
            --vb-accent: #2E7D32;
            --vb-dark: #1F2937;
            --vb-bg: #F8F9FA;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--vb-bg);
            color: var(--vb-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .vb-error-box {
            max-width: 620px;
            width: 100%;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(88, 24, 69, 0.1);
            border: 1px solid #E5E7EB;
            overflow: hidden;
            text-align: center;
        }
        .vb-error-header {
            background: linear-gradient(135deg, var(--vb-primary), var(--vb-secondary));
            color: white;
            padding: 2.2rem 1.5rem;
        }
        .vb-brand {
            font-size: 0.95rem;
            letter-spacing: 0.5px;
            opacity: 0.9;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }
        .vb-error-code {
            font-size: 4.5rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        .vb-error-subtitle {
            font-size: 1.25rem;
            font-weight: 600;
        }
        .vb-error-body {
            padding: 2.2rem 2rem;
        }
        .vb-error-desc {
            font-size: 1.05rem;
            line-height: 1.6;
            color: #4B5563;
            margin-bottom: 1.5rem;
        }
        .vb-quick-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1.8rem;
            text-align: left;
        }
        .vb-link-card {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.7rem 0.9rem;
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            color: var(--vb-dark);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .vb-link-card:hover {
            background: #F3E8EE;
            border-color: var(--vb-primary);
            color: var(--vb-primary);
        }
        .vb-btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .vb-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }
        .vb-btn-primary {
            background-color: var(--vb-primary);
            color: white;
        }
        .vb-btn-primary:hover {
            background-color: var(--vb-secondary);
            color: white;
        }
        .vb-btn-secondary {
            background-color: #E5E7EB;
            color: var(--vb-dark);
        }
        .vb-btn-secondary:hover {
            background-color: #D1D5DB;
        }
        .vb-error-footer {
            background-color: #F3F4F6;
            padding: 0.9rem;
            font-size: 0.85rem;
            color: #6B7280;
            border-top: 1px solid #E5E7EB;
        }
    </style>
</head>
<body>
    <div class="vb-error-box">
        <div class="vb-error-header">
            <div class="vb-brand"><i class="fas fa-search me-1"></i> <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?></div>
            <div class="vb-error-code">404</div>
            <div class="vb-error-subtitle">Página No Encontrada (Not Found)</div>
        </div>
        <div class="vb-error-body">
            <p class="vb-error-desc">
                La dirección o recurso que intentas consultar no existe o fue movido dentro de la plataforma. Puedes dirigirte directamente a las secciones principales del ERP:
            </p>
            <div class="vb-quick-links">
                <a href="<?= base_url('/cosecha/registro') ?>" class="vb-link-card">
                    <i class="fas fa-weight-hanging text-primary"></i>
                    <span>Registro Cosecha</span>
                </a>
                <a href="<?= base_url('/liquidacion') ?>" class="vb-link-card">
                    <i class="fas fa-calculator text-success"></i>
                    <span>Liquidaciones</span>
                </a>
                <a href="<?= base_url('/matriz') ?>" class="vb-link-card">
                    <i class="fas fa-th text-info"></i>
                    <span>Matriz Mensual</span>
                </a>
                <a href="<?= base_url('/maestros/trabajadores') ?>" class="vb-link-card">
                    <i class="fas fa-users text-warning"></i>
                    <span>Trabajadores</span>
                </a>
            </div>
            <div class="vb-btn-group">
                <a href="<?= base_url('/') ?>" class="vb-btn vb-btn-primary">
                    <i class="fas fa-home"></i> Ir al Panel de Control
                </a>
                <a href="javascript:history.back()" class="vb-btn vb-btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver Atrás
                </a>
            </div>
        </div>
        <div class="vb-error-footer">
            ERP Cosecha & Liquidaciones · <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?> · R.U.T. <?= function_exists('brand_rut') ? esc(brand_rut()) : '76.000.000-0' ?>
        </div>
    </div>
</body>
</html>
