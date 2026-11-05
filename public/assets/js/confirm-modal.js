/**
 * =====================================================================
 * SISTEMA ERP - POP UP PERSONALIZADO DE ELIMINACIÓN
 * =====================================================================
 * Reemplaza los diálogos 'confirm()' y 'alert()' nativos del navegador
 * por un modal emergente moderno, formal y corporativo con Bootstrap 5.
 */

class ErpConfirmModal {
    constructor() {
        this.modalEl = document.getElementById('vbModalConfirmarEliminar');
        if (!this.modalEl) return;

        this.bsModal = new bootstrap.Modal(this.modalEl);
        this.titleEl = document.getElementById('vbModalConfirmarTitulo');
        this.messageEl = document.getElementById('vbModalConfirmarMensaje');
        this.iconEl = document.getElementById('vbModalConfirmarIcono');
        this.btnConfirm = document.getElementById('vbBtnConfirmarAccion');
        this.pendingAction = null;

        this.attachEvents();
        this.interceptForms();
    }

    attachEvents() {
        if (this.btnConfirm) {
            this.btnConfirm.addEventListener('click', () => {
                if (typeof this.pendingAction === 'function') {
                    const action = this.pendingAction;
                    this.pendingAction = null;
                    this.bsModal.hide();
                    action();
                } else if (this.pendingAction instanceof HTMLFormElement) {
                    const form = this.pendingAction;
                    this.pendingAction = null;
                    this.bsModal.hide();
                    form._vbConfirmed = true;
                    form.submit();
                }
            });
        }

        this.modalEl.addEventListener('hidden.bs.modal', () => {
            this.pendingAction = null;
        });
    }

    /**
     * Muestra el pop up emergente personalizado.
     *
     * @param {Object} options
     * @param {string} options.title Título de la confirmación
     * @param {string} options.message Mensaje explicativo
     * @param {string} options.confirmText Texto del botón de confirmación
     * @param {string} options.type 'danger' | 'warning' | 'info' | 'success'
     * @param {Function|HTMLFormElement} options.onConfirm Acción al confirmar
     */
    show({ title = '¿Confirmar Eliminación?', message = '¿Está seguro de realizar esta acción?', confirmText = 'Sí, Eliminar', type = 'danger', onConfirm = null }) {
        if (this.titleEl) this.titleEl.textContent = title;
        if (this.messageEl) this.messageEl.innerHTML = message;
        if (this.btnConfirm) {
            this.btnConfirm.className = `btn btn-${type} px-4 py-2 fw-semibold shadow-sm`;
            const iconName = type === 'danger' ? 'trash-alt' : (type === 'warning' ? 'exclamation-triangle' : 'check');
            this.btnConfirm.innerHTML = `<i class="fas fa-${iconName} me-1"></i>${confirmText}`;
        }

        if (this.iconEl) {
            this.iconEl.className = `vb-modal-confirm__icon vb-modal-confirm__icon--${type}`;
            const iconName = type === 'danger' ? 'trash-alt' : (type === 'warning' ? 'exclamation-triangle' : 'info-circle');
            this.iconEl.innerHTML = `<i class="fas fa-${iconName}"></i>`;
        }

        this.pendingAction = onConfirm;
        this.bsModal.show();
    }

    /**
     * Intercepta automáticamente cualquier formulario o enlace que requiera confirmación,
     * reemplazando los confirm() nativos por el pop up corporativo.
     */
    interceptForms() {
        // 1. Interceptar envío de formularios
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form || form._vbConfirmed) return;

            let mensaje = form.dataset.confirm || form.dataset.confirmDelete;
            let titulo = form.dataset.confirmTitle || '¿Confirmar Eliminación?';
            let tipo = form.dataset.confirmType || 'danger';
            let btnTexto = form.dataset.confirmBtn || 'Sí, Eliminar';

            // Detectar onsubmit inline con confirm(...)
            if (!mensaje && form.hasAttribute('onsubmit')) {
                const onsubmitStr = form.getAttribute('onsubmit') || '';
                const match = onsubmitStr.match(/confirm\s*\(\s*['"`](.*?)['"`]\s*\)/s);
                if (match && match[1]) {
                    mensaje = match[1];
                    if (mensaje.toLowerCase().includes('contraseña') || mensaje.toLowerCase().includes('clave')) {
                        titulo = '¿Restablecer Contraseña?';
                        tipo = 'warning';
                        btnTexto = 'Restablecer Clave';
                    } else if (mensaje.toLowerCase().includes('anular')) {
                        titulo = '¿Confirmar Anulación?';
                        tipo = 'danger';
                        btnTexto = 'Sí, Anular';
                    }
                }
            }

            if (mensaje) {
                // Detener el confirm nativo inmediatamente
                e.preventDefault();
                e.stopImmediatePropagation();

                this.show({
                    title: titulo,
                    message: mensaje,
                    confirmText: btnTexto,
                    type: tipo,
                    onConfirm: () => {
                        form._vbConfirmed = true;
                        form.submit();
                    }
                });
            }
        }, true);

        // 2. Interceptar clics en enlaces o botones con data-confirm
        document.addEventListener('click', (e) => {
            const target = e.target.closest('a[data-confirm], a[data-confirm-delete], button[data-confirm]');
            if (!target) return;
            if (target.tagName === 'BUTTON' && target.type === 'submit') return; // Handled by form submit
            if (target._vbConfirmed) return;

            const mensaje = target.dataset.confirm || target.dataset.confirmDelete;
            if (!mensaje) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            const titulo = target.dataset.confirmTitle || '¿Confirmar Acción?';
            const tipo = target.dataset.confirmType || 'danger';
            const btnTexto = target.dataset.confirmBtn || 'Sí, Continuar';

            this.show({
                title: titulo,
                message: mensaje,
                confirmText: btnTexto,
                type: tipo,
                onConfirm: () => {
                    target._vbConfirmed = true;
                    if (target.tagName === 'A' && target.href) {
                        window.location.href = target.href;
                    } else {
                        target.click();
                    }
                }
            });
        }, true);
    }
}

// Helper global accesible desde cualquier script o vista
window.vbConfirm = function(options) {
    if (window.vbConfirmModal) {
        window.vbConfirmModal.show(options);
    } else if (confirm(options.message || '¿Confirmar acción?')) {
        if (typeof options.onConfirm === 'function') options.onConfirm();
    }
};

// Inicializar instancia en DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    window.vbConfirmModal = new ErpConfirmModal();
});
