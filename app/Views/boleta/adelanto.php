<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-2">
    <!-- Barra de acciones superiores (oculta al imprimir) -->
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="<?= base_url('/maestros/adelantos') ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Volver a Vales y Adelantos
        </a>
        <button onclick="window.print()" class="btn btn-vb-primary shadow-sm">
            <i class="fas fa-print me-1"></i>Imprimir Vale / Comprobante
        </button>
    </div>

    <!-- DOCUMENTO OFICIAL DE VALE DE ADELANTO -->
    <div class="vb-boleta-page bg-white p-4 shadow-sm rounded border">
        <!-- Marca de agua oficial centrada en toda la hoja -->
        <div class="vb-boleta-watermark" aria-hidden="true">
            <img src="<?= base_url(brand_logo_boleta()) ?>" alt="Marca de Agua Oficial <?= esc(brand_company()) ?>">
        </div>

        <!-- Encabezado Institucional con Logo Esquinado (Tamaño Mediano Formal) -->
        <div class="vb-boleta-header d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= base_url(brand_logo_boleta()) ?>" 
                     alt="Logo <?= esc(brand_company()) ?>" 
                     class="vb-boleta-header-logo">
                <div>
                    <h4 class="fw-bold mb-0" style="color: var(--vb-primary); font-size: 1.25rem;"><?= esc(brand_company()) ?></h4>
                    <div class="small fw-bold text-muted">R.U.T.: <?= esc(brand_rut()) ?></div>
                    <div class="small text-muted"><?= esc(brand_activity()) ?> · <?= esc(brand_location()) ?></div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-danger fs-6 px-3 py-1 text-uppercase">Comprobante de <?= esc($adelanto['tipo']) ?></span>
                <div class="small text-dark fw-bold mt-1">N° Vale: <span class="font-monospace text-primary">#VALE-<?= str_pad((string)$adelanto['id_adelanto'], 6, '0', STR_PAD_LEFT) ?></span></div>
                <div class="small text-muted">Fecha: <strong><?= date('d-m-Y', strtotime($adelanto['fecha'])) ?></strong></div>
            </div>
        </div>

        <!-- Cuadro Destacado de Monto -->
        <div class="p-3 mb-3 rounded border text-center" style="background-color: var(--vb-light); border-color: rgba(19, 73, 11, 0.2) !important;">
            <div class="text-muted small text-uppercase fw-bold letter-spacing-1">Monto Entregado en Anticipo</div>
            <div class="display-6 fw-bold text-danger my-1">
                $<?= number_format($adelanto['monto'], 0, ',', '.') ?>
            </div>
            <div class="small fw-bold text-dark font-monospace text-uppercase">
                Son: <?= esc($montoPalabras) ?>
            </div>
        </div>

        <!-- Ficha de Identificación del Cosechador Beneficiario -->
        <div class="row g-2 mb-3 small bg-light p-3 rounded border">
            <div class="col-6">
                <div><strong>Cosechador:</strong> <?= esc($adelanto['trabajador_nombre']) ?></div>
                <div><strong>R.U.T. Beneficiario:</strong> <span class="font-monospace fw-bold"><?= esc($adelanto['trabajador_rut']) ?></span></div>
                <div><strong>Teléfono:</strong> <?= esc($adelanto['trabajador_telefono'] ?? 'No registrado') ?></div>
            </div>
            <div class="col-6">
                <div><strong>Cuadrilla:</strong> <?= esc($adelanto['nombre_cuadrilla'] ?? 'Sin asignar') ?></div>
                <div><strong>Chofer / Furgón:</strong> <?= esc($adelanto['chofer_nombre'] ?? 'Sin chofer') ?> (<?= esc($adelanto['furgon_patente'] ?? 'N/A') ?>)</div>
                <div><strong>Modalidad de Faena:</strong> <?= esc($adelanto['modalidad_habitual'] ?? 'Por kilo') ?></div>
            </div>
        </div>

        <!-- Detalle u Observación del Vale -->
        <div class="mb-3 p-2 rounded border bg-white small">
            <div class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Concepto / Glosa del Anticipo:</div>
            <div class="text-dark fst-italic">
                <?= !empty($adelanto['nota']) ? esc($adelanto['nota']) : 'Anticipo de dinero entregado en terreno a cuenta de remuneraciones y liquidación periódica de faena de cosecha.' ?>
            </div>
        </div>

        <!-- Declaración de Recibo y Autorización de Descuento (Estándar Legal) -->
        <div class="p-2 mb-3 rounded border bg-light small text-muted" style="font-size: 0.78rem; text-align: justify; line-height: 1.35;">
            <strong>DECLARACIÓN DE RECIBO CONFORME:</strong> Por el presente instrumento, el(la) trabajador(a) individualizado(a) precedentemente declara haber recibido a su total conformidad y en dinero efectivo la cantidad indicada en este comprobante, en concepto de vale de dinero / anticipo de cosecha. Asimismo, autoriza expresa e irrevocablemente a su empleador <strong><?= esc(brand_company()) ?></strong> para que dicha suma sea deducida e imputada íntegramente en su liquidación periódica de faena de cosecha y/o finiquito correspondiente.
        </div>

        <!-- Bloque de Firmas y Huella Digital -->
        <div class="vb-boleta-signatures pt-3 mt-3 border-top">
            <div class="row text-center align-items-end">
                <div class="col-5">
                    <div class="mx-auto" style="width: 200px; border-top: 1px solid #000; padding-top: 5px;">
                        <small class="fw-bold d-block" style="font-size: 0.8rem;"><?= esc($adelanto['trabajador_nombre']) ?></small>
                        <small class="text-muted d-block" style="font-size: 0.74rem;">R.U.T. <?= esc($adelanto['trabajador_rut']) ?></small>
                        <small class="text-muted" style="font-size: 0.7rem;">Firma Cosechador Beneficiario</small>
                    </div>
                </div>
                <div class="col-2 text-center">
                    <div class="mx-auto d-flex flex-column align-items-center justify-content-center" style="width: 70px; height: 80px; border: 1px dashed #666; border-radius: 4px; padding: 2px;">
                        <small class="text-muted text-uppercase" style="font-size: 0.60rem; line-height: 1.1;">Huella Pulgar Derecho</small>
                    </div>
                </div>
                <div class="col-5">
                    <div class="mx-auto" style="width: 200px; border-top: 1px solid #000; padding-top: 5px;">
                        <small class="fw-bold d-block" style="font-size: 0.8rem;"><?= esc(brand_company()) ?></small>
                        <small class="text-muted d-block" style="font-size: 0.74rem;">R.U.T. <?= esc(brand_rut()) ?></small>
                        <small class="text-muted" style="font-size: 0.7rem;">Firma y Timbre Autorizado</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pie de Documento con QR y Trazabilidad Digital -->
        <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-3 small text-muted" style="font-size: 0.72rem;">
            <div class="d-flex align-items-center">
                <div id="qrcode" class="me-2" style="width: 55px; height: 55px;"></div>
                <div>
                    <div><?= esc(brand_footer()) ?></div>
                    <div>Emisor: <strong><?= esc($adelanto['emisor_nombre'] ?? ($adelanto['emisor_username'] ?? 'Administración')) ?></strong> · Registro #<?= (int)$adelanto['id_adelanto'] ?></div>
                    <div>Emitido el: <?= date('d/m/Y H:i') ?> · Copia de Control de Caja</div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-secondary-subtle text-dark border">DOCUMENTO LABORAL OFICIAL</span>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- Librería Ligera QRCode.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const qrText = "<?= esc($qrString, 'js') ?>";
    const qrContainer = document.getElementById("qrcode");
    if (qrContainer && typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, {
            text: qrText,
            width: 55,
            height: 55,
            colorDark : "#13490b",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.M
        });
    }
});
</script>
<?= $this->endSection() ?>
