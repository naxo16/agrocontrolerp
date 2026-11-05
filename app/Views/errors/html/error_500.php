<?php
$incidentId = 'VB-INC-' . strtoupper(substr(hash('sha256', (string)time() . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . uniqid()), 0, 10));
$isDev = (defined('ENVIRONMENT') && ENVIRONMENT !== 'production');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Error Interno del Servidor | <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?></title>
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
            max-width: 680px;
            width: 100%;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(88, 24, 69, 0.1);
            border: 1px solid #E5E7EB;
            overflow: hidden;
            text-align: center;
        }
        .vb-error-header {
            background: linear-gradient(135deg, #7B1113, var(--vb-primary));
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
        .vb-incident-box {
            background: #F9FAFB;
            border: 1px dashed #D1D5DB;
            padding: 0.85rem 1.2rem;
            border-radius: 8px;
            display: inline-block;
            margin-bottom: 1.8rem;
            font-size: 0.95rem;
            color: #374151;
        }
        .vb-incident-id {
            font-family: monospace;
            font-weight: 700;
            color: var(--vb-secondary);
            font-size: 1.05rem;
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
        .vb-dev-accordion {
            margin-top: 1.5rem;
            text-align: left;
            border: 1px solid #FCA5A5;
            background: #FEF2F2;
            border-radius: 8px;
            padding: 1rem;
            font-size: 0.85rem;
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
            <div class="vb-brand"><i class="fas fa-server me-1"></i> <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?></div>
            <div class="vb-error-code">500</div>
            <div class="vb-error-subtitle">Error Inesperado del Servidor (Internal Error)</div>
        </div>
        <div class="vb-error-body">
            <p class="vb-error-desc">
                Ha ocurrido una excepción temporal al procesar la operación. Los detalles técnicos han sido resguardados en la bitácora interna para proteger la seguridad de la información.
            </p>
            <div class="vb-incident-box">
                <i class="fas fa-ticket-alt me-1 text-muted"></i> Código de Incidencia: 
                <span class="vb-incident-id"><?= esc($incidentId) ?></span>
            </div>
            <div class="vb-btn-group">
                <a href="<?= base_url('/') ?>" class="vb-btn vb-btn-primary">
                    <i class="fas fa-home"></i> Volver al Inicio
                </a>
                <a href="javascript:location.reload()" class="vb-btn vb-btn-secondary">
                    <i class="fas fa-sync-alt"></i> Reintentar Operación
                </a>
            </div>

            <?php if ($isDev && isset($message)): ?>
                <details class="vb-dev-accordion">
                    <summary style="cursor: pointer; font-weight: 700; color: #991B1B;">
                        <i class="fas fa-bug me-1"></i> Información de Depuración (Solo en modo Development)
                    </summary>
                    <div style="margin-top: 0.5rem; font-family: monospace; white-space: pre-wrap; word-break: break-all; color: #7F1D1D;">
                        <?= esc($message) ?>
                    </div>
                </details>
            <?php endif; ?>
        </div>
        <div class="vb-error-footer">
            Aislamiento de Seguridad Transaccional · <?= function_exists('brand_company') ? esc(brand_company()) : 'Agrícola Genérica SpA' ?> · R.U.T. <?= function_exists('brand_rut') ? esc(brand_rut()) : '76.000.000-0' ?>
        </div>
    </div>
</body>
</html>
