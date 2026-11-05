/**
 * =====================================================================
 * SISTEMA ERP - MOTOR DE TOUR Y GUÍA GUIADA NATIVO
 * =====================================================================
 * Módulo seguro en JavaScript Vanilla moderno (ES2022+).
 * - Cero dependencias externas vulnerables.
 * - Manipulación de DOM segura mediante createElement y textContent.
 * - Activación automática única (localStorage) con reactivación manual libre.
 * - Soporte multi-apartado contextual (Dashboard, Pesaje, Liquidación, etc.).
 */

class ErpTour {
    constructor() {
        this.storageKey = 'erp_tour_seen';
        this.currentStepIndex = 0;
        this.steps = [];
        this.isActive = false;

        // Elementos del DOM
        this.backdrop = null;
        this.spotlight = null;
        this.popover = null;
        this.welcomeModal = null;

        // Event listener handlers (para removerlos limpiamente)
        this.boundKeyHandler = this.handleKeydown.bind(this);
        this.boundResizeHandler = this.handleReposition.bind(this);
    }

    /**
     * Inicializa el sistema de tutorial interactivo al cargar la página
     */
    init() {
        // Enlazar botón permanente de la barra de navegación para reactivación
        const btnReactivar = document.getElementById('vbBtnIniciarTour');
        if (btnReactivar) {
            btnReactivar.addEventListener('click', (e) => {
                e.preventDefault();
                this.start();
            });
        }

        // Determinar si es la primera visita del usuario al sistema
        const yaVisto = localStorage.getItem(this.storageKey);
        if (!yaVisto) {
            // Se activa 1 sola vez en la primera visita con pop-up de bienvenida
            setTimeout(() => {
                this.mostrarBienvenidaInicial();
            }, 600);
        }
    }

    /**
     * Muestra el modal de bienvenida inicial con opción de saltar o comenzar el tutorial
     */
    mostrarBienvenidaInicial() {
        if (this.welcomeModal) return;

        // Crear Backdrop
        this.crearBackdrop();
        this.backdrop.classList.add('vb-tour-active');

        // Crear Modal
        const modal = document.createElement('div');
        modal.className = 'vb-tour-welcome-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');

        // Icono
        const iconContainer = document.createElement('div');
        iconContainer.className = 'vb-tour-welcome-icon';
        const icon = document.createElement('i');
        icon.className = 'fas fa-seedling';
        iconContainer.appendChild(icon);

        // Título
        const title = document.createElement('h4');
        title.className = 'vb-tour-welcome-title';
        title.textContent = '¡Bienvenido al ERP de Cosecha & Gestión!';

        // Descripción
        const desc = document.createElement('p');
        desc.className = 'vb-tour-welcome-text';
        desc.textContent = 'Este sistema gestiona los pesajes diarios de cosecha, cálculo de nómina y liquidaciones con QR oficial, planillas de terreno y transporte de cuadrillas. ¿Deseas hacer un breve recorrido guiado por las funciones principales?';

        // Contenedor de Botones
        const actions = document.createElement('div');
        actions.className = 'vb-tour-welcome-actions';

        // Botón Saltar
        const btnSaltar = document.createElement('button');
        btnSaltar.type = 'button';
        btnSaltar.className = 'btn btn-outline-secondary';
        btnSaltar.innerHTML = '<i class="fas fa-times me-1"></i>Saltar tutorial';
        btnSaltar.addEventListener('click', () => {
            this.marcarComoVisto();
            this.cerrarBienvenida();
        });

        // Botón Comenzar
        const btnComenzar = document.createElement('button');
        btnComenzar.type = 'button';
        btnComenzar.className = 'btn btn-success text-white';
        btnComenzar.style.backgroundColor = 'var(--vb-primary, #13490b)';
        btnComenzar.innerHTML = '<i class="fas fa-graduation-cap me-1"></i>Comenzar Tutorial';
        btnComenzar.addEventListener('click', () => {
            this.marcarComoVisto();
            this.cerrarBienvenida();
            this.start();
        });

        actions.appendChild(btnSaltar);
        actions.appendChild(btnComenzar);

        modal.appendChild(iconContainer);
        modal.appendChild(title);
        modal.appendChild(desc);
        modal.appendChild(actions);

        document.body.appendChild(modal);
        this.welcomeModal = modal;
    }

    cerrarBienvenida() {
        if (this.welcomeModal && this.welcomeModal.parentNode) {
            this.welcomeModal.parentNode.removeChild(this.welcomeModal);
            this.welcomeModal = null;
        }
        if (this.backdrop && !this.isActive) {
            this.removerBackdrop();
        }
    }

    marcarComoVisto() {
        localStorage.setItem(this.storageKey, 'true');
    }

    /**
     * Construye la lista de pasos según la página / apartado actual
     */
    compilarPasos() {
        const path = window.location.pathname;
        const pasos = [];

        // 1. Pasos contextuales por apartado
        if (path.includes('/cosecha/registro')) {
            // Apartado: Registro Diario de Pesaje
            pasos.push({
                selector: '[data-tour="reg-fundo"]',
                fallbackSelector: '#inputNombreFundo',
                title: '1. Predio y Tarifa Libre',
                text: 'Indica opcionalmente el predio o lote de trabajo. La tarifa se define libremente al costado sin depender de catálogos preestablecidos.',
                tip: 'Puedes ingresar cualquier predio sobre la marcha o dejarlo en blanco.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="reg-trabajador"]',
                fallbackSelector: '#trabajador_id',
                title: '2. Selección del Cosechador',
                text: 'Selecciona al trabajador por su nombre o R.U.T. El sistema asocia de inmediato su cuadrilla y su chofer / furgón habitual.',
                tip: 'Los cosechadores se asignan a sus respectivos choferes y cuadrillas.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="reg-modalidad"]',
                fallbackSelector: '#modalidad',
                title: '3. Modalidad de Pago',
                text: 'Elige si el pesaje se calcula Por kilo (a trato), Por día (jornal fijo) o A trato directo pactado.',
                tip: 'Recuerda: El transporte en furgón está liberado y sin descuento al cosechador.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="reg-produccion"]',
                fallbackSelector: '#campoKilos',
                title: '4. Ingreso de Rendimiento',
                text: 'Escribe los kilos pesados en la báscula de terreno o las jornadas laboradas (día completo o medio día).',
                tip: 'Permite números decimales exactos con alta precisión.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="reg-calculo"]',
                fallbackSelector: '.vb-card form .p-3.bg-light',
                title: '5. Cálculo en Vivo del Líquido',
                text: 'El cuadro financiero proyecta el pago bruto y el líquido exacto que recibirá el cosechador en tiempo real.',
                tip: 'Cálculo auditado por el motor financiero PayrollEngine.',
                position: 'top'
            });

            pasos.push({
                selector: '[data-tour="reg-guardar"]',
                fallbackSelector: 'button[type="submit"]',
                title: '6. Asentar en la Nómina',
                text: 'Presiona "Guardar Pesaje" para consolidar la transacción. Quedará registrada inmediatamente en la auditoría del ERP.',
                tip: 'El formulario se reinicia listo para el siguiente cosechador.',
                position: 'top'
            });

            pasos.push({
                selector: '[data-tour="reg-tabla"]',
                fallbackSelector: '.vb-card .table-responsive',
                title: '7. Historial de Pesajes del Día',
                text: 'Revisa todos los pesajes ingresados hoy. Puedes verificar el total acumulado y auditar la producción por cuadrilla.',
                tip: 'Visualiza de inmediato quiénes ya registraron faena en la fecha.',
                position: 'left'
            });

        } else if (path.includes('/liquidacion')) {
            // Apartado: Consolidado de Liquidaciones
            pasos.push({
                selector: '[data-tour="liq-filtros"]',
                fallbackSelector: 'form[method="get"]',
                title: '1. Filtro Paramétrico de Período',
                text: 'Filtra las liquidaciones por período: Diario, Semanal (lunes a domingo ISO-8601), Quincenal o Mensual.',
                tip: 'Cambia la fecha de referencia para consultar semanas o meses anteriores.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="liq-tabla"]',
                fallbackSelector: '.vb-table',
                title: '2. Consolidado Financiero',
                text: 'Totalización de días, kilos acumulados, sueldo bruto, deducción de vales/adelantos y el Líquido Final a pagar.',
                tip: 'Detecta y alerta en rojo en caso de saldo negativo si los adelantos superan lo ganado.',
                position: 'top'
            });

            pasos.push({
                selector: '.vb-table tbody tr:first-child a',
                fallbackSelector: 'a[href*="/boleta/individual"]',
                title: '3. Boleta Oficial con Código QR',
                text: 'Haz clic en "Boleta" para emitir el comprobante individual de pago con el código QR canónico listo para imprimir o enviar.',
                tip: 'El formato QR incluye validación de R.U.T., período y monto líquido oficial.',
                position: 'left'
            });

        } else if (path.includes('/matriz')) {
            // Apartado: Matriz Mensual de Cosecha
            pasos.push({
                selector: '[data-tour="matriz-filtros"]',
                fallbackSelector: 'form[method="get"]',
                title: '1. Selector de Mes y Vista',
                text: 'Selecciona el mes que deseas analizar y alterna entre vista de Kilos cosechados o Monto Líquido ($) ganado.',
                tip: 'Ideal para supervisores y jefes de faena en reuniones de control.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="matriz-grid"]',
                fallbackSelector: '.table-responsive',
                title: '2. Cuadro de Mando Diario (1 al 31)',
                text: 'Cada fila representa a un cosechador y cada columna a un día del mes. Las celdas resaltadas en verde indican faenas registradas.',
                tip: 'La última columna calcula el total consolidado mensual del trabajador.',
                position: 'top'
            });

        } else if (path.includes('/cosecha/scan/subir')) {
            // Apartado: Bandeja de Validación y Conciliación
            pasos.push({
                selector: '#kpiDetectados',
                fallbackSelector: '.row.g-3.mb-4',
                title: '1. Resumen de Prevalidación',
                text: 'Muestra el resultado del análisis: total detectado, registros válidos (verde), con advertencias (amarillo) y errores bloqueantes (rojo).',
                tip: 'Los errores bloqueantes quedan automáticamente excluidos para proteger la nómina.',
                position: 'bottom'
            });

            pasos.push({
                selector: '#btnGroupFiltros',
                fallbackSelector: '#btnGroupFiltros',
                title: '2. Filtros por Nivel de Riesgo',
                text: 'Filtra la grilla para enfocarte en los casos que requieren revisión humana (advertencias de kilos o corrección de cosechador).',
                tip: 'Puedes asociar trabajadores no reconocidos usando el selector en cada fila.',
                position: 'bottom'
            });

            pasos.push({
                selector: '#badgeConciliacion',
                fallbackSelector: '#lblKilosAprobados',
                title: '3. Conciliación de Totales',
                text: 'Contrasta los kilos declarados en el documento original versus los kilos aprobados a asentar en nómina y los excluidos.',
                tip: 'Evita errores económicos y discrepancias en liquidaciones.',
                position: 'top'
            });

            pasos.push({
                selector: '#btnAprobarLote',
                fallbackSelector: 'button[type="submit"]',
                title: '4. Importación Transaccional Aprobada',
                text: 'Inserta únicamente los pesajes validados en la base de datos de cosecha, actualiza duplicados aprobados y guarda la trazabilidad en auditoría.',
                tip: 'El lote se asienta conservando el historial completo para auditoría.',
                position: 'top'
            });

        } else if (path.includes('/cosecha/scan')) {
            // Apartado: Captura de Planillas y Scan Terreno
            pasos.push({
                selector: '[data-tour="scan-archivo"]',
                fallbackSelector: 'input[name="foto_planilla"]',
                title: '1. Recepción Multi-Formato',
                text: 'Carga hojas de cálculo Excel (.xlsx), CSV, TSV, fotografías de báscula o documentos PDF. El sistema no asume datos a ciegas.',
                tip: 'El motor inspeccionará las columnas y el contenido antes de importar.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="scan-origen"]',
                fallbackSelector: 'form select[name="fundo_id"]',
                title: '2. Contexto Sugerido de Entrada',
                text: 'Indica opcionalmente el predio y fecha esperados. El sistema comprobará si el archivo menciona otro predio y alertará sobre discrepancias.',
                tip: 'Evita importar faenas en el fundo equivocado.',
                position: 'top'
            });

            pasos.push({
                selector: '[data-tour="scan-submit"]',
                fallbackSelector: 'button[type="submit"]',
                title: '3. Clasificación y Validación',
                text: 'Presiona aquí para clasificar el documento (cosecha, asistencia, liquidación), prevalidar reglas y abrir la bandeja de revisión humana.',
                tip: 'Subir un archivo no equivale a importar: siempre pasa por la bandeja de control.',
                position: 'top'
            });

        } else if (path.includes('/maestros/')) {
            // Apartado: Maestros del Sistema
            pasos.push({
                selector: '.vb-card',
                fallbackSelector: '.table-responsive',
                title: 'Gestión del Maestro',
                text: 'Administra la información canónica de cosechadores, choferes, furgones y vales/adelantos de la empresa.',
                tip: 'Todos los R.U.T. cuentan con validación algorítmica Módulo 11 en tiempo real.',
                position: 'top'
            });

        } else {
            // Apartado: Panel de Control / Inicio (Dashboard)
            pasos.push({
                selector: '[data-tour="nav-brand"]',
                fallbackSelector: '.vb-navbar__brand',
                title: 'Bienvenido al ERP de Cosecha & Gestión',
                text: 'Plataforma oficial de gestión operativa de cosecha, cuadrillas y liquidaciones.',
                tip: 'El sistema funciona en red local y permite operación segura en predios agrícolas.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="dash-actions"]',
                fallbackSelector: '.d-flex.gap-2',
                title: 'Acciones Rápidas',
                text: 'Accesos directos para registrar nuevos pesajes diarios en báscula o acceder directamente al cálculo de liquidaciones.',
                tip: 'Optimizado para operación ágil en terreno.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="dash-kpis"]',
                fallbackSelector: '.row.g-3.mb-4',
                title: 'Tarjetas de Indicadores KPI',
                text: 'Monitorea en tiempo real los cosechadores activos, choferes/furgones en ruta, total de kilos recolectados y saldo de adelantos.',
                tip: 'Monitorea la cantidad actualizada de furgones y cosechadores en tiempo real.',
                position: 'bottom'
            });

            pasos.push({
                selector: '[data-tour="dash-recientes"]',
                fallbackSelector: '.col-lg-8 .vb-card',
                title: 'Faenas y Pesajes Recientes',
                text: 'Visualiza los últimos registros de faena ingresados con el detalle del cosechador, modalidad y sueldo líquido del día.',
                tip: 'Recuerda que los pesajes ya no aplican retención de pasaje furgón.',
                position: 'top'
            });

            pasos.push({
                selector: '[data-tour="nav-maestros"]',
                fallbackSelector: '#dropMaestros',
                title: 'Módulo de Maestros',
                text: 'Accede a la administración de Trabajadores, Choferes, Furgones de transporte, Cuadrillas, Fundos y Registro de Vales/Adelantos.',
                tip: 'Permite registrar nuevos cosechadores y asignar personal a los furgones.',
                position: 'bottom'
            });
        }

        // Paso final común: Recordatorio de Reactivación
        pasos.push({
            selector: '#vbBtnIniciarTour',
            fallbackSelector: '.vb-navbar',
            title: '¿Necesitas repasar los pasos?',
            text: 'Si en algún momento tienes dudas sobre cómo se ocupa este apartado, simplemente haz clic en este botón para volver a activar el tutorial interactivo cuando quieras.',
            tip: '¡El tutorial siempre estará disponible para ayudarte!',
            position: 'bottom'
        });

        // Filtrar solo pasos cuyos selectores existan en el DOM actual
        return pasos.filter(p => {
            const el = document.querySelector(p.selector) || document.querySelector(p.fallbackSelector);
            return el !== null;
        });
    }

    /**
     * Inicia el tutorial interactivo paso a paso
     */
    start() {
        this.cerrarBienvenida();
        this.steps = this.compilarPasos();

        if (this.steps.length === 0) {
            console.warn('[ErpTour] No se encontraron elementos guiados en esta vista.');
            return;
        }

        this.currentStepIndex = 0;
        this.isActive = true;

        this.crearBackdrop();
        this.crearSpotlight();
        this.crearPopover();

        // Enlazar eventos de teclado y ventana
        window.addEventListener('keydown', this.boundKeyHandler);
        window.addEventListener('resize', this.boundResizeHandler, { passive: true });
        window.addEventListener('scroll', this.boundResizeHandler, { passive: true });

        this.mostrarPaso(0);
    }

    /**
     * Muestra el paso indicado por el índice
     */
    mostrarPaso(index) {
        if (index < 0 || index >= this.steps.length) {
            this.finalizar();
            return;
        }

        this.currentStepIndex = index;
        const paso = this.steps[index];
        const elemento = document.querySelector(paso.selector) || document.querySelector(paso.fallbackSelector);

        if (!elemento) {
            this.siguiente();
            return;
        }

        // Desplazar suavemente hacia el elemento objetivo
        elemento.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });

        // Posicionar el spotlight y el popover tras breve tiempo para permitir el scroll
        setTimeout(() => {
            this.actualizarPosiciones(elemento, paso);
            this.actualizarContenidoPopover(paso, index, this.steps.length);
        }, 120);
    }

    /**
     * Actualiza el contenido del popover informativo con safe DOM
     */
    actualizarContenidoPopover(paso, currentIndex, totalSteps) {
        if (!this.popover) return;

        // Limpiar contenido previo de forma segura
        this.popover.innerHTML = '';

        // 1. Header
        const header = document.createElement('div');
        header.className = 'vb-tour-popover__header';

        const title = document.createElement('div');
        title.className = 'vb-tour-popover__title';
        title.innerHTML = '<i class="fas fa-info-circle me-1"></i>';
        const titleText = document.createTextNode(paso.title);
        title.appendChild(titleText);

        const badge = document.createElement('span');
        badge.className = 'vb-tour-popover__badge';
        badge.textContent = `${currentIndex + 1} de ${totalSteps}`;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'vb-tour-popover__close';
        closeBtn.innerHTML = '&times;';
        closeBtn.setAttribute('aria-label', 'Cerrar');
        closeBtn.addEventListener('click', () => this.finalizar());

        header.appendChild(title);
        header.appendChild(badge);
        header.appendChild(closeBtn);

        // 2. Body
        const body = document.createElement('div');
        body.className = 'vb-tour-popover__body';

        const text = document.createElement('div');
        text.textContent = paso.text;
        body.appendChild(text);

        if (paso.tip) {
            const tipBox = document.createElement('div');
            tipBox.className = 'vb-tour-popover__tip';
            tipBox.innerHTML = '<i class="fas fa-lightbulb mt-1"></i>';
            const tipText = document.createElement('span');
            tipText.textContent = paso.tip;
            tipBox.appendChild(tipText);
            body.appendChild(tipBox);
        }

        // 3. Footer
        const footer = document.createElement('div');
        footer.className = 'vb-tour-popover__footer';

        // Dots indicadores
        const dots = document.createElement('div');
        dots.className = 'vb-tour-popover__dots';
        for (let i = 0; i < totalSteps; i++) {
            const dot = document.createElement('span');
            dot.className = `vb-tour-popover__dot ${i === currentIndex ? 'active' : ''}`;
            dots.appendChild(dot);
        }

        // Botones de navegación
        const buttons = document.createElement('div');
        buttons.className = 'vb-tour-popover__buttons';

        // Botón Saltar
        const btnSaltar = document.createElement('button');
        btnSaltar.type = 'button';
        btnSaltar.className = 'vb-tour-btn vb-tour-btn-skip';
        btnSaltar.textContent = 'Saltar';
        btnSaltar.title = 'Saltar este tutorial';
        btnSaltar.addEventListener('click', () => this.finalizar());
        buttons.appendChild(btnSaltar);

        // Botón Anterior (si no es el primer paso)
        if (currentIndex > 0) {
            const btnPrev = document.createElement('button');
            btnPrev.type = 'button';
            btnPrev.className = 'vb-tour-btn vb-tour-btn-prev';
            btnPrev.textContent = 'Anterior';
            btnPrev.addEventListener('click', () => this.anterior());
            buttons.appendChild(btnPrev);
        }

        // Botón Siguiente / Finalizar
        const isLast = (currentIndex === totalSteps - 1);
        const btnNext = document.createElement('button');
        btnNext.type = 'button';
        btnNext.className = 'vb-tour-btn vb-tour-btn-next';
        btnNext.textContent = isLast ? '¡Entendido!' : 'Siguiente';
        btnNext.addEventListener('click', () => isLast ? this.finalizar() : this.siguiente());
        buttons.appendChild(btnNext);

        footer.appendChild(dots);
        footer.appendChild(buttons);

        this.popover.appendChild(header);
        this.popover.appendChild(body);
        this.popover.appendChild(footer);
    }

    /**
     * Calcula y actualiza la posición del spotlight y popover respecto al elemento
     */
    actualizarPosiciones(elemento, paso) {
        if (!this.spotlight || !this.popover) return;

        const rect = elemento.getBoundingClientRect();
        const padding = 6;

        // Dimensionar y ubicar spotlight
        this.spotlight.style.top = `${Math.max(0, rect.top - padding)}px`;
        this.spotlight.style.left = `${Math.max(0, rect.left - padding)}px`;
        this.spotlight.style.width = `${rect.width + padding * 2}px`;
        this.spotlight.style.height = `${rect.height + padding * 2}px`;

        // Calcular posición del popover flotante
        const popoverWidth = 360;
        const popoverHeight = 220;
        const margin = 14;

        let top = 0;
        let left = 0;

        const preferredPos = paso.position || 'bottom';

        if (preferredPos === 'bottom' && (rect.bottom + popoverHeight + margin) < window.innerHeight) {
            top = rect.bottom + margin;
            left = Math.max(16, Math.min(rect.left + (rect.width / 2) - (popoverWidth / 2), window.innerWidth - popoverWidth - 16));
        } else if (preferredPos === 'top' && (rect.top - popoverHeight - margin) > 0) {
            top = rect.top - popoverHeight - margin;
            left = Math.max(16, Math.min(rect.left + (rect.width / 2) - (popoverWidth / 2), window.innerWidth - popoverWidth - 16));
        } else if (preferredPos === 'left' && (rect.left - popoverWidth - margin) > 0) {
            top = Math.max(16, Math.min(rect.top + (rect.height / 2) - (popoverHeight / 2), window.innerHeight - popoverHeight - 16));
            left = rect.left - popoverWidth - margin;
        } else if (preferredPos === 'right' && (rect.right + popoverWidth + margin) < window.innerWidth) {
            top = Math.max(16, Math.min(rect.top + (rect.height / 2) - (popoverHeight / 2), window.innerHeight - popoverHeight - 16));
            left = rect.right + margin;
        } else {
            // Fallback centrado
            top = Math.max(20, Math.min(rect.bottom + margin, window.innerHeight - popoverHeight - 20));
            left = Math.max(16, Math.min(rect.left, window.innerWidth - popoverWidth - 16));
        }

        this.popover.style.top = `${top}px`;
        this.popover.style.left = `${left}px`;
        this.popover.style.display = 'block';
    }

    siguiente() {
        this.mostrarPaso(this.currentStepIndex + 1);
    }

    anterior() {
        this.mostrarPaso(this.currentStepIndex - 1);
    }

    finalizar() {
        this.isActive = false;
        this.marcarComoVisto();

        window.removeEventListener('keydown', this.boundKeyHandler);
        window.removeEventListener('resize', this.boundResizeHandler);
        window.removeEventListener('scroll', this.boundResizeHandler);

        if (this.spotlight && this.spotlight.parentNode) {
            this.spotlight.parentNode.removeChild(this.spotlight);
            this.spotlight = null;
        }

        if (this.popover && this.popover.parentNode) {
            this.popover.parentNode.removeChild(this.popover);
            this.popover = null;
        }

        this.removerBackdrop();
    }

    crearBackdrop() {
        if (this.backdrop) return;
        const el = document.createElement('div');
        el.className = 'vb-tour-backdrop vb-tour-active';
        el.addEventListener('click', (e) => {
            // Si hace clic fuera del popover durante el tour, no cerrar bruscamente
            if (!this.isActive) this.cerrarBienvenida();
        });
        document.body.appendChild(el);
        this.backdrop = el;
    }

    removerBackdrop() {
        if (this.backdrop && this.backdrop.parentNode) {
            this.backdrop.parentNode.removeChild(this.backdrop);
            this.backdrop = null;
        }
    }

    crearSpotlight() {
        if (this.spotlight) return;
        const el = document.createElement('div');
        el.className = 'vb-tour-spotlight';
        document.body.appendChild(el);
        this.spotlight = el;
    }

    crearPopover() {
        if (this.popover) return;
        const el = document.createElement('div');
        el.className = 'vb-tour-popover';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        document.body.appendChild(el);
        this.popover = el;
    }

    handleKeydown(e) {
        if (!this.isActive) return;

        if (e.key === 'Escape') {
            this.finalizar();
        } else if (e.key === 'ArrowRight') {
            this.siguiente();
        } else if (e.key === 'ArrowLeft') {
            this.anterior();
        }
    }

    handleReposition() {
        if (!this.isActive || this.steps.length === 0) return;
        const paso = this.steps[this.currentStepIndex];
        if (!paso) return;
        const elemento = document.querySelector(paso.selector) || document.querySelector(paso.fallbackSelector);
        if (elemento) {
            this.actualizarPosiciones(elemento, paso);
        }
    }
}

// Instanciar e inicializar de forma segura al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
    window.vbTour = new ErpTour();
    window.vbTour.init();
});
