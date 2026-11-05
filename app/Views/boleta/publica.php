<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo) ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --vb-primary: #13490b;
            --vb-primary-light: #eaf1ea;
            --vb-berry: #701c3e;
            --vb-dark: #1e293b;
            --vb-light: #f8fafc;
        }
        body {
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1e293b;
            padding: 12px;
        }
        .vb-mobile-sheet {
            max-width: 760px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            padding: 24px 20px;
            position: relative;
        }
        .vb-boleta-header-logo {
            height: 64px;
            max-width: 140px;
            object-fit: contain;
            display: block;
        }
        .vb-total-box {
            background: linear-gradient(135deg, #f0fdf4, #eaf1ea);
            border: 2px solid #bbf7d0;
            border-radius: 10px;
            padding: 16px;
            text-align: center;
            margin-bottom: 20px;
        }
        .vb-kilos-big {
            font-size: 2.4rem;
            font-weight: 800;
            color: var(--vb-primary);
            line-height: 1.1;
        }
        .vb-table-cosecha {
            font-size: 0.88rem;
        }
        .vb-table-cosecha th {
            background-color: #f8fafc;
            font-weight: 700;
            border-bottom: 2px solid #cbd5e1;
        }
        .vb-download-bar {
            position: sticky;
            top: 10px;
            z-index: 1000;
            margin-bottom: 15px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .vb-mobile-sheet {
                box-shadow: none !important;
                border: 1px solid #000000 !important;
                padding: 6mm 8mm !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid" style="max-width: 760px;">
    <!-- Barra superior de Descarga para Celular -->
    <div class="vb-download-bar no-print">
        <div class="d-grid gap-2 mb-2">
            <button id="btnDescargarPdf" onclick="descargarPDF()" class="btn btn-success btn-lg shadow fw-bold d-flex align-items-center justify-content-center gap-2">
                <i class="fas fa-file-pdf fa-lg"></i>
                <span id="btnDescargarTexto">Descargar PDF a mi Celular</span>
            </button>
        </div>
        <div class="d-flex justify-content-between align-items-center small text-muted px-1">
            <span><i class="fas fa-shield-alt text-success me-1"></i>Documento Oficial Certificado</span>
            <button onclick="window.print()" class="btn btn-sm btn-outline-dark"><i class="fas fa-print me-1"></i>Imprimir</button>
        </div>
        <div id="alertaDescarga" class="alert alert-info py-2 px-3 mt-2 small text-center d-none" role="alert">
            <i class="fas fa-spinner fa-spin me-2"></i>Generando y descargando PDF a tu celular...
        </div>
    </div>

    <!-- DOCUMENTO OFICIAL A IMPRIMIR / DESCARGAR EN PDF -->
    <div id="boletaDocumento" class="vb-mobile-sheet border">
        <!-- Encabezado Institucional con Logo Esquinado Mediano -->
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= base_url(brand_logo_boleta()) ?>" 
                     alt="Logo <?= esc(brand_company()) ?>" 
                     class="vb-boleta-header-logo">
                <div>
                    <h5 class="fw-bold mb-0" style="color: var(--vb-primary);"><?= esc(brand_company()) ?></h5>
                    <div class="small fw-bold text-muted">R.U.T.: <?= esc(brand_rut()) ?></div>
                    <div class="small text-muted" style="font-size: 0.78rem;"><?= esc(brand_activity()) ?> · <?= esc(brand_location()) ?></div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-dark px-2 py-1 text-uppercase" style="font-size: 0.72rem;">Comprobante de Cosecha</span>
                <div class="small text-muted mt-1" style="font-size: 0.75rem;">Período: <strong><?= esc($tipoPeriodo) ?></strong></div>
            </div>
        </div>

        <!-- Ficha de Identificación del Cosechador -->
        <div class="row g-2 mb-3 bg-light p-2 rounded border small">
            <div class="col-7">
                <div><strong>Cosechador:</strong> <?= esc($trabajador['nombre_completo']) ?></div>
                <div><strong>R.U.T.:</strong> <?= esc(mask_rut($trabajador['rut'])) ?></div>
                <div><strong>Teléfono:</strong> <?= esc(mask_phone($trabajador['telefono'] ?? null)) ?></div>
            </div>
            <div class="col-5">
                <div><strong>Cuadrilla:</strong> <?= esc($trabajador['nombre_cuadrilla'] ?? 'Sin cuadrilla') ?></div>
                <div><strong>Chofer:</strong> <?= esc($trabajador['chofer_nombre'] ?? 'Sin chofer') ?></div>
                <div><strong>Rango:</strong> <?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?></div>
            </div>
        </div>

        <!-- CUADRO DESTACADO: TOTAL GENERAL DE KILOS COSECHADOS -->
        <div class="vb-total-box">
            <div class="text-uppercase small fw-bold text-muted mb-1">
                <i class="fas fa-balance-scale me-1"></i>Total Acumulado de Kilos Cosechados
            </div>
            <div class="vb-kilos-big">
                <?= number_format($totalKilos, 1, ',', '.') ?> <span class="fs-4 fw-bold">kg</span>
            </div>
            <div class="small text-muted mt-1">
                <strong><?= count($faenas) ?></strong> días / jornadas trabajadas · Promedio: <strong><?= (count($faenas) > 0) ? number_format(round($totalKilos / count($faenas), 1), 1, ',', '.') : '0,0' ?> kg/día</strong>
            </div>
        </div>

        <!-- Detalle Diario de Pesajes en Terreno -->
        <div class="mb-3">
            <h6 class="fw-bold text-uppercase small text-muted border-bottom pb-1 mb-2">
                <i class="fas fa-calendar-check me-1"></i>Detalle Fecha a Fecha
            </h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-striped mb-0 vb-table-cosecha">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Fundo</th>
                            <th>Modalidad</th>
                            <th class="text-end">Kilos Cosechados</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($faenas)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">No se registran faenas para este cosechador en este rango.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($faenas as $f): ?>
                                <tr>
                                    <td><?= esc(formato_fecha_cl($f['fecha'])) ?></td>
                                    <td><?= esc($f['nombre_fundo']) ?></td>
                                    <td><?= esc($f['modalidad']) ?></td>
                                    <td class="text-end fw-bold text-success" style="font-size: 0.95rem;">
                                        <?= number_format($f['kilos'], 1, ',', '.') ?> kg
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-uppercase">Total General de Kilos</td>
                            <td class="text-end text-success fs-6"><?= number_format($totalKilos, 1, ',', '.') ?> kg</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Cuadros de Firma Legal y Conformidad -->
        <div class="pt-4 mt-3 border-top">
            <div class="row text-center">
                <div class="col-6">
                    <div class="mx-auto" style="width: 170px; border-top: 1px solid #000; padding-top: 4px;">
                        <small class="fw-bold d-block" style="font-size: 0.78rem;">Firma del Cosechador</small>
                        <small class="text-muted" style="font-size: 0.72rem;">R.U.T. <?= esc(mask_rut($trabajador['rut'])) ?></small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mx-auto" style="width: 170px; border-top: 1px solid #000; padding-top: 4px;">
                        <small class="fw-bold d-block" style="font-size: 0.78rem;">Firma del Contratista</small>
                        <small class="text-muted" style="font-size: 0.72rem;"><?= esc(brand_company()) ?></small>
                    </div>
                </div>
            </div>
            <div class="text-center text-muted mt-3" style="font-size: 0.68rem;">
                Documento emitido electrónicamente por <?= esc(brand_company()) ?> · <?= esc(brand_name()) ?>
            </div>
        </div>
    </div>

    <!-- Botón Inferior de Descarga Adicional -->
    <div class="d-grid gap-2 mt-3 mb-4 no-print">
        <button onclick="descargarPDF()" class="btn btn-outline-success fw-bold">
            <i class="fas fa-download me-1"></i>Volver a Descargar PDF
        </button>
        <button onclick="compartirWhatsAppPropio()" class="btn btn-outline-success fw-bold" style="color: #128C7E; border-color: #25D366;">
            <i class="fab fa-whatsapp me-1"></i>Reenviar o Guardar en WhatsApp
        </button>
    </div>
</div>

<!-- Scripts de Generación Directa de PDF -->
<script src="<?= base_url('assets/js/html2pdf.bundle.min.js') ?>"></script>
<script>
const nombreArchivo = "boleta_<?= (int)($trabajador['id_trabajador'] ?? 0) ?>_<?= esc(str_replace('-', '', (string)$desde), 'js') ?>_<?= esc(str_replace('-', '', (string)$hasta), 'js') ?>.pdf";

function descargarPDF() {
    const elBtn = document.getElementById('btnDescargarTexto');
    const elAlerta = document.getElementById('alertaDescarga');
    if (elBtn) elBtn.textContent = 'Generando documento Oficio...';
    if (elAlerta) {
        elAlerta.classList.remove('d-none');
        elAlerta.className = 'alert alert-info py-2 px-3 mt-2 small text-center';
        elAlerta.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generando tu liquidación en PDF tamaño Oficio...';
    }

    const elemento = document.getElementById('boletaDocumento');
    const opt = {
        margin:       [6, 6, 6, 6],
        filename:     nombreArchivo,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true, logging: false },
        jsPDF:        { unit: 'mm', format: 'legal', orientation: 'portrait' }
    };

    return html2pdf().set(opt).from(elemento).save().then(() => {
        if (elBtn) elBtn.textContent = '¡PDF Descargado con Éxito!';
        if (elAlerta) {
            elAlerta.className = 'alert alert-success py-2 px-3 mt-2 small text-center';
            elAlerta.innerHTML = '<i class="fas fa-check-circle me-1"></i>¡Liquidación guardada en tu celular con éxito en la carpeta Descargas!';
        }
        setTimeout(() => {
            if (elBtn) elBtn.textContent = 'Descargar PDF a mi Celular';
            if (elAlerta) elAlerta.classList.add('d-none');
        }, 5000);
    }).catch(err => {
        console.error('Error generando PDF:', err);
        window.print();
        if (elBtn) elBtn.textContent = 'Descargar PDF a mi Celular';
        if (elAlerta) elAlerta.classList.add('d-none');
    });
}

function compartirWhatsAppPropio() {
    descargarPDF();
    const nombreEmpresa = <?= json_encode(mb_strtoupper(brand_company())) ?>;
    const mensaje = encodeURIComponent(
        "🌿 *" + nombreEmpresa + "*\n" +
        "📄 *MI COMPROBANTE DE LIQUIDACIÓN*\n\n" +
        "👤 *Cosechador:* <?= esc($trabajador['nombre_completo'], 'js') ?>\n" +
        "🆔 *RUT:* <?= esc(mask_rut($trabajador['rut']), 'js') ?>\n" +
        "📅 *Período:* <?= esc($desde, 'js') ?> al <?= esc($hasta, 'js') ?>\n" +
        "⚖️ *Kilos:* <?= number_format($totalKilos, 1, ',', '.') ?> kg\n" +
        "💵 *TOTAL LÍQUIDO:* *$<?= number_format($liquidoFinal ?? $totalBruto ?? 0, 0, ',', '.') ?>*\n\n" +
        "📎 _(Comprobante oficial emitido por " + nombreEmpresa + ")_"
    );
    window.open("https://api.whatsapp.com/send?text=" + mensaje, '_blank');
}

// Auto-descarga si vino indicado desde el código QR (?descargar=1)
<?php if (!empty($autoDescargar)): ?>
window.addEventListener('DOMContentLoaded', () => {
    const elAlerta = document.getElementById('alertaDescarga');
    if (elAlerta) {
        elAlerta.classList.remove('d-none');
        elAlerta.innerHTML = '<i class="fas fa-info-circle me-1"></i>Si tu celular bloquea las descargas automáticas, presiona el botón verde de arriba.';
    }
    setTimeout(() => {
        try {
            descargarPDF();
        } catch (e) {
            console.log('Esperando toque de usuario para descargar.');
        }
    }, 600);
});
<?php endif; ?>
</script>
</body>
</html>
