/**
 * ==============================================================================
 * SISTEMA ERP - CLIENTE API DESACOPLADO (FRONTEND DATA LAYER)
 * ==============================================================================
 * Módulo de comunicación asíncrona nativo en JavaScript moderno (ES2022+).
 * - Desacopla la vista de la navegación sincrónica tradicional (SSR).
 * - Inyección automática de token CSRF en peticiones mutantes (POST, PUT, DELETE).
 * - Manejo uniforme de errores de red y parseo tipado de respuestas JSON.
 */

(function (window) {
    'use strict';

    class ErpApiClient {
        constructor(baseUrl = '') {
            this.baseUrl = baseUrl.replace(/\/+$/, '');
        }

        /**
         * Obtiene el token CSRF activo desde el DOM (inputs ocultos o cookies)
         */
        getCsrfToken() {
            const inputCsrf = document.querySelector('input[name="csrf_token_erp"]');
            if (inputCsrf && inputCsrf.value) {
                return inputCsrf.value;
            }
            const metaCsrf = document.querySelector('meta[name="csrf-token"]');
            if (metaCsrf && metaCsrf.content) {
                return metaCsrf.content;
            }
            return '';
        }

        /**
         * Actualiza el valor del token CSRF en todos los inputs del documento
         */
        updateCsrfToken(newToken) {
            if (!newToken) return;
            document.querySelectorAll('input[name="csrf_token_erp"]').forEach(el => {
                el.value = newToken;
            });
        }

        /**
         * Petición HTTP base con soporte JSON y captura de CSRF
         */
        async request(endpoint, options = {}) {
            const url = this.baseUrl + (endpoint.startsWith('/') ? endpoint : '/' + endpoint);
            const method = (options.method || 'GET').toUpperCase();

            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.headers || {})
            };

            const csrfToken = this.getCsrfToken();
            if (csrfToken && method !== 'GET' && method !== 'HEAD') {
                headers['X-CSRF-TOKEN'] = csrfToken;
            }

            let body = options.body;
            if (body && typeof body === 'object' && !(body instanceof FormData) && !(body instanceof URLSearchParams)) {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(body);
            }

            try {
                const response = await fetch(url, {
                    method,
                    headers,
                    body,
                    credentials: 'same-origin'
                });

                // Detectar si el backend refrescó el token CSRF en cabeceras
                const newCsrfHeader = response.headers.get('X-CSRF-TOKEN');
                if (newCsrfHeader) {
                    this.updateCsrfToken(newCsrfHeader);
                }

                const contentType = response.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    data = await response.json();
                } else {
                    const text = await response.text();
                    data = { success: response.ok, rawText: text };
                }

                if (!response.ok) {
                    const errorMsg = (data && data.message) ? data.message : `Error HTTP ${response.status}: ${response.statusText}`;
                    const error = new Error(errorMsg);
                    error.status = response.status;
                    error.data = data;
                    throw error;
                }

                return data;
            } catch (err) {
                console.error(`[ApiClient Error] ${method} ${url}:`, err);
                throw err;
            }
        }

        // ======================================================================
        // DOMINIO: COSECHA Y BÁSCULA
        // ======================================================================
        get cosecha() {
            return {
                listar: (params = {}) => {
                    const qs = new URLSearchParams(params).toString();
                    return this.request(`/api/v1/cosecha${qs ? '?' + qs : ''}`, { method: 'GET' });
                },
                guardar: (payload) => {
                    return this.request('/api/v1/cosecha', {
                        method: 'POST',
                        body: payload
                    });
                },
                eliminar: (id) => {
                    return this.request(`/api/v1/cosecha/${id}`, {
                        method: 'DELETE'
                    });
                },
                eliminarMasivo: (ids) => {
                    return this.request('/api/v1/cosecha/eliminar-masivo', {
                        method: 'POST',
                        body: { ids }
                    });
                }
            };
        }

        // ======================================================================
        // DOMINIO: CHOFERES Y CUADRILLAS
        // ======================================================================
        get choferes() {
            return {
                obtenerIntegrantes: (choferId) => {
                    return this.request(`/api/v1/choferes/${choferId}/integrantes`, { method: 'GET' });
                }
            };
        }

        // ======================================================================
        // DOMINIO: LIQUIDACIONES Y NÓMINA
        // ======================================================================
        get liquidaciones() {
            return {
                calcular: (params = {}) => {
                    const qs = new URLSearchParams(params).toString();
                    return this.request(`/api/v1/liquidaciones${qs ? '?' + qs : ''}`, { method: 'GET' });
                }
            };
        }

        // ======================================================================
        // DOMINIO: TABLERO Y KPIS
        // ======================================================================
        get dashboard() {
            return {
                kpis: () => {
                    return this.request('/api/v1/dashboard/kpis', { method: 'GET' });
                }
            };
        }
    }

    // Instancia global disponible en window.vbApi
    window.ErpApiClient = ErpApiClient;
    window.vbApi = new ErpApiClient(window.location.origin);

})(window);
