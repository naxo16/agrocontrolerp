/**
 * =====================================================================
 * SISTEMA ERP - CONTROL DE SIDEBAR & PANTALLA DE CARGA
 * =====================================================================
 * Módulo nativo JavaScript (ES2022+):
 * - Animación fluida de la pantalla de carga con el logo oficial exclusivo.
 * - Repliegue y despliegue del sidebar lateral izquierdo con persistencia.
 * - Adaptabilidad responsiva para escritorio, tablets y móviles.
 */

class ErpNavigation {
    constructor() {
        this.storageKey = 'erp_sidebar_collapsed';
        this.splashStorageKey = 'erp_splash_viewed';
    }

    init() {
        this.iniciarPantallaDeCarga();
        this.iniciarSidebar();
    }

    /**
     * 1. PANTALLA DE CARGA CON ANIMACIÓN FLUIDA DEL LOGO OFICIAL
     */
    iniciarPantallaDeCarga() {
        const splashEl = document.getElementById('vbAppSplashScreen');
        if (!splashEl) return;

        const progressBar = document.getElementById('vbSplashProgressBar');
        const statusEl    = document.getElementById('vbSplashStatus');
        const skipBtn     = document.getElementById('btnSkipSplash');

        const forceSplash = window.location.search.includes('splash=1');
        const yaVisto     = sessionStorage.getItem(this.splashStorageKey);

        // Si ya se vio en esta sesión de navegación y no es forzada, ocultar rápidamente
        if (yaVisto && !forceSplash) {
            splashEl.classList.add('vb-splash--hidden');
            setTimeout(() => {
                if (splashEl.parentNode) splashEl.parentNode.removeChild(splashEl);
            }, 600);
            return;
        }

        // Función para cerrar suavemente la pantalla de carga y revelar el sistema
        const cerrarSplash = () => {
            if (splashEl.classList.contains('vb-splash--hidden')) return;
            sessionStorage.setItem(this.splashStorageKey, 'true');
            splashEl.classList.add('vb-splash--hidden');
            setTimeout(() => {
                if (splashEl.parentNode) splashEl.parentNode.removeChild(splashEl);
            }, 650);
        };

        if (skipBtn) {
            skipBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                cerrarSplash();
            });
        }

        // Permitir clic para saltar animación
        splashEl.addEventListener('click', cerrarSplash);

        // Animación progresiva fluida de carga
        const estados = [
            { pct: 25, texto: 'Conectando con predios agrícolas...' },
            { pct: 60, texto: 'Sincronizando flota y cosechadores activos...' },
            { pct: 85, texto: 'Inicializando motor de liquidaciones...' },
            { pct: 100, texto: '¡Bienvenido! Entrando al sistema...' }
        ];

        let index = 0;
        const ejecutarPaso = () => {
            if (index < estados.length) {
                const paso = estados[index];
                if (progressBar) progressBar.style.width = paso.pct + '%';
                if (statusEl) statusEl.textContent = paso.texto;
                index++;
                setTimeout(ejecutarPaso, 360);
            } else {
                setTimeout(cerrarSplash, 450);
            }
        };

        // Iniciar secuencia fluida
        setTimeout(ejecutarPaso, 150);
    }

    /**
     * 2. REPLIEGUE Y DESPLIEGUE RESPONSIVO DE LA BARRA LATERAL (SIDEBAR)
     */
    iniciarSidebar() {
        const btnToggle = document.getElementById('btnToggleSidebar');
        const backdrop  = document.getElementById('vbSidebarBackdrop');

        // Restaurar estado guardado en escritorio
        if (window.innerWidth >= 992) {
            const isCollapsed = localStorage.getItem(this.storageKey) === 'true';
            if (isCollapsed) {
                document.body.classList.add('vb-sidebar--collapsed');
            }
        }

        // Evento botón hamburguesa
        if (btnToggle) {
            btnToggle.addEventListener('click', (e) => {
                e.preventDefault();
                if (window.innerWidth < 992) {
                    // Modo móvil: abre/cierra drawer lateral
                    document.body.classList.toggle('vb-sidebar--mobile-open');
                } else {
                    // Modo escritorio: repliega/despliega con animación fluida
                    document.body.classList.toggle('vb-sidebar--collapsed');
                    const colapsado = document.body.classList.contains('vb-sidebar--collapsed');
                    localStorage.setItem(this.storageKey, colapsado ? 'true' : 'false');
                }
            });
        }

        // Cerrar al hacer clic en el backdrop oscuro móvil
        if (backdrop) {
            backdrop.addEventListener('click', () => {
                document.body.classList.remove('vb-sidebar--mobile-open');
            });
        }

        // Cerrar al navegar en enlaces en versión móvil
        const links = document.querySelectorAll('.vb-sidebar__link:not(.vb-sidebar__submenu-toggle)');
        links.forEach(l => {
            l.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    document.body.classList.remove('vb-sidebar--mobile-open');
                }
            });
        });

        // Manejo automático de resize
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                document.body.classList.remove('vb-sidebar--mobile-open');
                const isCollapsed = localStorage.getItem(this.storageKey) === 'true';
                if (isCollapsed) {
                    document.body.classList.add('vb-sidebar--collapsed');
                } else {
                    document.body.classList.remove('vb-sidebar--collapsed');
                }
            }
        }, { passive: true });
    }
}

// Inicializar de inmediato al cargar el documento
document.addEventListener('DOMContentLoaded', () => {
    window.vbNavigation = new ErpNavigation();
    window.vbNavigation.init();
});
