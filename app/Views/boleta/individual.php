<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-2">
    <!-- Barra de acciones superiores (oculta al imprimir) -->
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="<?= base_url('/liquidacion?tipo_periodo=' . urlencode($tipoPeriodo) . '&fecha_ref=' . urlencode($fechaRef) . '&desde=' . urlencode($desde) . '&hasta=' . urlencode($hasta)) ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Volver a Liquidaciones
        </a>
        <div class="d-flex gap-2">
            <button onclick="compartirWhatsApp()" class="btn btn-success shadow-sm" id="btnCompartirWa" style="background-color: #25D366; border-color: #25D366; color: white;">
                <i class="fab fa-whatsapp me-1"></i>Enviar por WhatsApp
            </button>
            <button onclick="descargarPDF()" class="btn btn-vb-berry shadow-sm" id="btnDescargarDoc">
                <i class="fas fa-download me-1"></i>Descargar PDF
            </button>
            <button onclick="window.print()" class="btn btn-vb-primary shadow-sm">
                <i class="fas fa-print me-1"></i>Imprimir Boleta
            </button>
        </div>
    </div>

    <!-- DOCUMENTO OFICIAL DE LIQUIDACIÓN Y KILOS (OFICIO) -->
    <div id="boletaDocumento" class="vb-boleta-page bg-white p-4 shadow-sm rounded border">
        <!-- Marca de agua oficial centrada en toda la hoja (tamaño nítido y visible) -->
        <div class="vb-boleta-watermark" aria-hidden="true" style="width: 320px; max-width: 55%;">
            <img src="<?= base_url(brand_logo_boleta()) ?>" alt="Marca de Agua Oficial <?= esc(brand_company()) ?>" style="max-height: 280px; opacity: 0.12;">
        </div>

        <!-- Encabezado Institucional con Logo Esquinado (Tamaño Destacado y Claro) -->
        <div class="vb-boleta-header d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= base_url(brand_logo_boleta()) ?>" 
                     alt="Logo <?= esc(brand_company()) ?>" 
                     class="vb-boleta-header-logo"
                     style="height: 68px; width: 68px; max-width: 150px; object-fit: contain;">
                <div>
                    <h4 class="fw-bold mb-0" style="color: var(--vb-primary); font-size: 1.25rem;"><?= esc(brand_company()) ?></h4>
                    <div class="small fw-bold text-muted" style="font-size: 0.82rem;">R.U.T.: <?= esc(brand_rut()) ?></div>
                    <div class="small text-muted" style="font-size: 0.78rem;"><?= esc(brand_activity()) ?> · <?= esc(brand_location()) ?></div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-dark fs-6 px-3 py-1 text-uppercase">Liquidación de Cosecha</span>
                <div class="small text-muted mt-1">Período: <strong><?= esc($tipoPeriodo) ?></strong></div>
            </div>
        </div>

        <!-- Ficha de Identificación del Cosechador -->
        <div class="row g-2 mb-2 small bg-light p-2 rounded border">
            <div class="col-6">
                <div><strong>Trabajador:</strong> <?= esc($trabajador['nombre_completo']) ?></div>
                <div><strong>R.U.T.:</strong> <?= esc($trabajador['rut']) ?></div>
                <div><strong>Teléfono:</strong> <?= esc($trabajador['telefono'] ?? 'No registrado') ?></div>
            </div>
            <div class="col-6">
                <div><strong>Cuadrilla:</strong> <?= esc($trabajador['nombre_cuadrilla'] ?? 'Sin cuadrilla') ?></div>
                <div><strong>Chofer / Furgón:</strong> <?= esc($trabajador['chofer_nombre'] ?? 'Sin chofer') ?> (<?= esc($trabajador['furgon_patente'] ?? 'N/A') ?>)</div>
                <div><strong>Rango Pago:</strong> <?= esc(formato_fecha_cl($desde)) ?> al <?= esc(formato_fecha_cl($hasta)) ?></div>
            </div>
        </div>

        <!-- Cuadro Destacado Centralizado: Total a Pagar y Rendimiento -->
        <div class="p-3 mb-2 rounded border text-center" style="background: linear-gradient(135deg, #f0fdf4, #eaf1ea); border-color: #bbf7d0 !important;">
            <?php if ($totalKilos > 0): ?>
            <div class="row align-items-center">
                <div class="col-6 border-end">
                    <div class="text-uppercase small fw-bold text-muted mb-1">
                        <i class="fas fa-money-bill-wave me-1"></i>Total a Pagar (Líquido)
                    </div>
                    <div class="display-6 fw-bold text-success my-0" style="color: var(--vb-primary) !important;">
                        $<?= number_format($liquidoFinal, 0, ',', '.') ?>
                    </div>
                    <div class="small text-muted mt-1">
                        Total Ganado: <strong>$<?= number_format($totalBruto, 0, ',', '.') ?></strong><?= ($totalAdelantos > 0) ? ' · Anticipos: <strong class="text-danger">-$' . number_format($totalAdelantos, 0, ',', '.') . '</strong>' : '' ?>
                    </div>
                </div>
                <div class="col-6">
                    <div class="text-uppercase small fw-bold text-muted mb-1">
                        <i class="fas fa-balance-scale me-1"></i>Total Kilos Cosechados
                    </div>
                    <div class="display-6 fw-bold text-success my-0" style="color: var(--vb-primary) !important;">
                        <?= number_format($totalKilos, 1, ',', '.') ?> <span class="fs-4">kg</span>
                    </div>
                    <div class="small text-muted mt-1">
                        Jornadas: <strong><?= count($faenas) ?> días</strong> · Prom: <strong><?= (count($faenas) > 0) ? number_format(round($totalKilos / count($faenas), 1), 1, ',', '.') : '0,0' ?> kg/d</strong>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div>
                <div class="text-uppercase small fw-bold text-muted mb-1">
                    <i class="fas fa-money-bill-wave me-1"></i>Total a Pagar (Líquido)
                </div>
                <div class="display-6 fw-bold text-success my-0" style="color: var(--vb-primary) !important;">
                    $<?= number_format($liquidoFinal, 0, ',', '.') ?>
                </div>
                <div class="small text-muted mt-1">
                    Jornadas trabajadas: <strong><?= count($faenas) ?> días</strong> · Total Ganado: <strong>$<?= number_format($totalBruto, 0, ',', '.') ?></strong><?= ($totalAdelantos > 0) ? ' · Anticipos: <strong class="text-danger">-$' . number_format($totalAdelantos, 0, ',', '.') . '</strong>' : '' ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Detalle Cronológico Día a Día -->
        <div class="mb-2">
            <h6 class="fw-bold text-uppercase small text-muted border-bottom pb-1 mb-1">Detalle Diario de Labores y Producción</h6>
            <table class="table table-sm table-bordered mb-0 vb-boleta-table" data-no-paginate="true" style="font-size: 0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Fundo</th>
                        <th>Modalidad</th>
                        <th class="text-end">Rendimiento</th>
                        <th class="text-end">Pago Bruto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faenas)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-2">No se registran faenas trabajadas en este período.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($faenas as $f): ?>
                            <tr>
                                <td><?= esc(formato_fecha_cl($f['fecha'])) ?></td>
                                <td><?= esc($f['nombre_fundo']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($f['modalidad']) ?></span></td>
                                <td class="text-end fw-bold text-dark">
                                    <?php if ((float)$f['kilos'] > 0): ?>
                                        <?= number_format($f['kilos'], 1, ',', '.') ?> kg
                                    <?php else: ?>
                                        <?= $f['dias_trabajados'] ?> jornada(s)
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-bold text-success">
                                    $<?= number_format($f['pago_bruto'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="3" class="text-uppercase">Total Faenas Registradas (<?= count($faenas) ?> jornadas)</td>
                        <td class="text-end text-dark"><?= ($totalKilos > 0) ? number_format($totalKilos, 1, ',', '.') . ' kg' : count($faenas) . ' días' ?></td>
                        <td class="text-end text-success fs-6">$<?= number_format($totalBruto, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Adelantos del Período si existen -->
        <?php if (!empty($adelantos)): ?>
            <div class="mb-2">
                <h6 class="fw-bold text-uppercase small text-danger border-bottom pb-1 mb-1">Vales y Anticipos Deducidos</h6>
                <table class="table table-sm table-bordered mb-0 vb-boleta-table" data-no-paginate="true" style="font-size: 0.82rem;">
                    <tbody>
                        <?php foreach ($adelantos as $ad): ?>
                            <tr>
                                <td style="width: 15%;"><?= esc(formato_fecha_cl($ad['fecha'])) ?></td>
                                <td style="width: 25%;"><span class="badge bg-danger"><?= esc($ad['tipo']) ?></span></td>
                                <td><?= esc($ad['nota'] ?? 'Sin observación') ?></td>
                                <td class="text-end text-danger fw-bold" style="width: 20%;">-$<?= number_format($ad['monto'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Resumen de Validación y Código QR para Celular -->
        <div class="row g-2 align-items-center mb-3 mt-1">
            <div class="col-8">
                <div class="p-2 bg-light rounded border small">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Total a Pagar (Líquido):</span>
                        <strong class="text-success fs-6">$<?= number_format($liquidoFinal, 0, ',', '.') ?></strong>
                    </div>
                    <?php if ($totalKilos > 0): ?>
                    <div class="d-flex justify-content-between mb-1 text-muted">
                        <span>Total Kilos Cosechados:</span>
                        <strong><?= number_format($totalKilos, 1, ',', '.') ?> kg</strong>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-1 text-muted">
                        <span>Total Jornadas / Faenas:</span>
                        <strong><?= count($faenas) ?> días</strong>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                        <span>Total Ganado (Bruto):</span>
                        <strong>$<?= number_format($totalBruto, 0, ',', '.') ?></strong>
                    </div>
                    <div class="border-top mt-2 pt-1 small text-success fw-bold">
                        <i class="fas fa-check-circle me-1"></i>Liquidación oficial certificada
                    </div>
                </div>
            </div>

            <!-- Código QR Oficial para Celular -->
            <div class="col-4 text-center">
                <div class="p-2 border rounded bg-white d-inline-block shadow-sm">
                    <div id="qrcode" class="vb-boleta-qr"></div>
                    <div id="qrCaption" class="small fw-bold text-success mt-1" style="font-size: 0.65rem; max-width: 120px; line-height: 1.1;">
                        📲 Escanea con tu celular para descargar en PDF
                    </div>
                </div>
                <!-- Selector de modo QR (visible en pantalla, oculto en impresión) -->
                <div class="mt-1 no-print">
                    <div class="btn-group btn-group-sm shadow-xs" role="group" aria-label="Modo QR">
                        <button type="button" class="btn btn-xs btn-outline-success active py-0 px-1" id="btnQrWeb" onclick="cambiarModoQr('web')" title="Descarga Web (requiere Wi-Fi o red local)" style="font-size: 0.68rem;">
                            <i class="fas fa-wifi me-1"></i>Web Wi-Fi
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1" id="btnQrOffline" onclick="cambiarModoQr('offline')" title="Texto sin internet (funciona en cualquier celular sin red)" style="font-size: 0.68rem;">
                            <i class="fas fa-signal-slash me-1"></i>Sin Red
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cuadros de Firma Legal -->
        <div class="vb-boleta-signatures pt-2 mt-2 border-top">
            <div class="row text-center">
                <div class="col-6">
                    <div class="mx-auto" style="width: 190px; border-top: 1px solid #000; padding-top: 4px;">
                        <small class="fw-bold d-block" style="font-size: 0.8rem;">Firma del Cosechador</small>
                        <small class="text-muted" style="font-size: 0.72rem;">R.U.T. <?= esc($trabajador['rut']) ?></small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="mx-auto" style="width: 190px; border-top: 1px solid #000; padding-top: 4px;">
                        <small class="fw-bold d-block" style="font-size: 0.8rem;">Firma del Contratista</small>
                        <small class="text-muted" style="font-size: 0.72rem;"><?= esc(brand_company()) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- Librerías de QR y Descarga en PDF -->
<script src="<?= base_url('assets/js/qrcode.min.js') ?>"></script>
<script src="<?= base_url('assets/js/html2pdf.bundle.min.js') ?>"></script>
<script>
const qrUrl = "<?= esc($qrDownloadUrl ?? $qrString, 'js') ?>";
const qrOffline = "<?= esc($qrOfflineText ?? $qrString, 'js') ?>";
let qrObj = null;

function renderQr(texto) {
    const contenedor = document.getElementById("qrcode");
    if (!contenedor) return;
    contenedor.innerHTML = '';
    qrObj = new QRCode(contenedor, {
        text: texto,
        width: 90,
        height: 90,
        colorDark : "#13490b",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.M
    });
}

function cambiarModoQr(modo) {
    const btnWeb = document.getElementById('btnQrWeb');
    const btnOffline = document.getElementById('btnQrOffline');
    const caption = document.getElementById('qrCaption');

    if (modo === 'offline') {
        renderQr(qrOffline);
        if (btnOffline) { btnOffline.className = 'btn btn-xs btn-secondary active py-0 px-1'; }
        if (btnWeb) { btnWeb.className = 'btn btn-xs btn-outline-success py-0 px-1'; }
        if (caption) {
            caption.className = 'small fw-bold text-dark mt-1';
            caption.textContent = '📴 Modo Sin Red: Escanea con la cámara para ver liquidación';
        }
    } else {
        renderQr(qrUrl);
        if (btnWeb) { btnWeb.className = 'btn btn-xs btn-success active py-0 px-1'; }
        if (btnOffline) { btnOffline.className = 'btn btn-xs btn-outline-secondary py-0 px-1'; }
        if (caption) {
            caption.className = 'small fw-bold text-success mt-1';
            caption.textContent = '📲 Escanea con tu celular para descargar en PDF';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderQr(qrUrl);
});

function descargarPDF() {
    const btn = document.getElementById('btnDescargarDoc');
    if (btn) btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generando PDF...';

    const elemento = document.getElementById('boletaDocumento');
    const rut = "<?= esc($trabajador['rut'], 'js') ?>".replace(/[^0-9kK]/g, '');
    const opt = {
        margin:       [6, 6, 6, 6],
        filename:     'Liquidacion_Cosecha_' + rut + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true, logging: false },
        jsPDF:        { unit: 'mm', format: 'legal', orientation: 'portrait' }
    };

    return html2pdf().set(opt).from(elemento).save().then(() => {
        if (btn) btn.innerHTML = '<i class="fas fa-check me-1"></i>¡Descargado!';
        setTimeout(() => {
            if (btn) btn.innerHTML = '<i class="fas fa-download me-1"></i>Descargar PDF';
        }, 3000);
    }).catch(err => {
        console.error('Error al generar PDF:', err);
        window.print();
        if (btn) btn.innerHTML = '<i class="fas fa-download me-1"></i>Descargar PDF';
    });
}

function compartirWhatsApp() {
    // 1. Inicia la descarga automática del PDF en el equipo
    descargarPDF();

    // 2. Normalizar número telefónico si existe (+56 9 ...)
    let rawTel = "<?= esc($trabajador['telefono'] ?? '', 'js') ?>".replace(/[^0-9]/g, '');
    let numParam = '';
    if (rawTel.length === 8) {
        numParam = '&phone=569' + rawTel;
    } else if (rawTel.length === 9 && rawTel.startsWith('9')) {
        numParam = '&phone=56' + rawTel;
    } else if (rawTel.length >= 11 && rawTel.startsWith('56')) {
        numParam = '&phone=' + rawTel;
    }

    // 3. Formatear mensaje oficial para WhatsApp
    const nombreEmpresa = <?= json_encode(mb_strtoupper(brand_company())) ?>;
    const mensaje = encodeURIComponent(
        "🌿 *" + nombreEmpresa + "*\n" +
        "📄 *COMPROBANTE OFICIAL DE LIQUIDACIÓN DE COSECHA*\n\n" +
        "👤 *Trabajador:* <?= esc($trabajador['nombre_completo'], 'js') ?>\n" +
        "🆔 *RUT:* <?= esc($trabajador['rut'], 'js') ?>\n" +
        "📅 *Período:* <?= esc($desde, 'js') ?> al <?= esc($hasta, 'js') ?>\n" +
        "⚖️ *Kilos Cosechados:* <?= number_format($totalKilos, 1, ',', '.') ?> kg\n" +
        "💰 *Total Ganado (Bruto):* $<?= number_format($totalBruto, 0, ',', '.') ?>\n" +
        <?php if ($totalFurgon > 0): ?>"🚐 *Desc. Furgón:* -$<?= number_format($totalFurgon, 0, ',', '.') ?>\n" + <?php endif; ?>
        <?php if ($totalAdelantos > 0): ?>"💵 *Anticipos / Vales:* -$<?= number_format($totalAdelantos, 0, ',', '.') ?>\n" + <?php endif; ?>
        "----------------------------------------\n" +
        "💵 *TOTAL LÍQUIDO A PAGAR:* *$<?= number_format($liquidoFinal, 0, ',', '.') ?>*\n" +
        "----------------------------------------\n" +
        "📎 _(Te comparto tu archivo PDF con el detalle oficial de pesajes diarios para tu respaldo)._"
    );

    const waUrl = "https://api.whatsapp.com/send?" + (numParam ? numParam.substring(1) + "&" : "") + "text=" + mensaje;
    window.open(waUrl, '_blank');
}
</script>
<?= $this->endSection() ?>
