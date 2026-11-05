/**
 * Sistema ERP Cosecha & Gestión
 * input-formatter.js - Formateo interactivo, validación Módulo 11 y sanitización contra vulnerabilidades
 */
(function() {
    'use strict';

    /**
     * Formatea un RUT chileno en vivo (XX.XXX.XXX-X)
     * @param {string} value 
     * @returns {string}
     */
    function formatRut(value) {
        if (!value) return '';
        // Eliminar todo lo que no sea dígito o k/K (evita caracteres especiales e inyecciones)
        const clean = value.replace(/[^0-9kK]/g, '').toUpperCase().slice(0, 9);
        if (clean.length === 0) return '';
        if (clean.length === 1) return clean;

        const cuerpo = clean.slice(0, -1);
        const dv = clean.slice(-1);
        return cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + dv;
    }

    /**
     * Valida RUT chileno mediante algoritmo Módulo 11
     * @param {string} rutFormateado 
     * @returns {{valido: boolean, dvEsperado: string}}
     */
    function validateRut(rutFormateado) {
        const clean = rutFormateado.replace(/[^0-9kK]/g, '').toUpperCase();
        if (clean.length < 8) return { valido: false, dvEsperado: '' };

        const cuerpo = clean.slice(0, -1);
        const dv = clean.slice(-1);

        let suma = 0;
        let mult = 2;
        for (let i = cuerpo.length - 1; i >= 0; i--) {
            suma += parseInt(cuerpo[i], 10) * mult;
            mult = (mult < 7) ? mult + 1 : 2;
        }

        const resto = 11 - (suma % 11);
        const dvEsperado = (resto === 11) ? '0' : ((resto === 10) ? 'K' : resto.toString());

        return {
            valido: dv === dvEsperado,
            dvEsperado: dvEsperado
        };
    }

    /**
     * Formatea un número telefónico chileno móvil (+56 9 XXXX XXXX)
     * @param {string} value 
     * @returns {string}
     */
    function formatTelefono(value) {
        if (!value) return '';
        // Solo dígitos
        let digits = value.replace(/\D/g, '');
        if (!digits) return '';

        // Si comienza con 56 (código país)
        if (digits.startsWith('56') && digits.length > 2) {
            digits = digits.slice(2);
        }
        if (digits.length > 9) {
            digits = digits.slice(0, 9);
        }

        // Si tiene 8 dígitos y no empieza con 9, anteponer el 9 móvil chileno
        if (digits.length === 8 && !digits.startsWith('9')) {
            digits = '9' + digits;
        }

        let out = '+56';
        if (digits.length > 0) {
            out += ' ' + digits.slice(0, 1);
        }
        if (digits.length > 1) {
            out += ' ' + digits.slice(1, Math.min(digits.length, 5));
        }
        if (digits.length > 5) {
            out += ' ' + digits.slice(5, 9);
        }
        return out;
    }

    /**
     * Formatea una patente de vehículo chilena (XXXX-99 o XX-9999)
     * @param {string} value 
     * @returns {string}
     */
    function formatPatente(value) {
        if (!value) return '';
        const clean = value.replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 6);
        if (clean.length <= 4) return clean;
        return clean.slice(0, 4) + '-' + clean.slice(4);
    }

    /**
     * Sanitiza cadenas de texto en vivo (evita <script>, comillas dobles, control chars)
     * @param {string} value 
     * @param {number} maxLen 
     * @returns {string}
     */
    function sanitizeText(value, maxLen = 100) {
        if (!value) return '';
        let clean = value.replace(/[<>"'`;]/g, '');
        if (clean.length > maxLen) {
            clean = clean.slice(0, maxLen);
        }
        return clean;
    }

    /**
     * Inicializa los listeners en los campos del DOM
     */
    function initFormatters() {
        // 1. Campos RUT
        const rutInputs = document.querySelectorAll('input[name="rut"], input#inputRut, input[data-format="rut"]');
        rutInputs.forEach(input => {
            input.setAttribute('maxlength', '12');
            input.setAttribute('autocomplete', 'off');
            input.classList.add('font-monospace');

            const feedback = document.getElementById(input.id + 'Feedback') || 
                             document.getElementById('rutFeedback') || 
                             input.parentElement.querySelector('.rut-feedback');

            // Filtrar teclas especiales en tiempo real
            input.addEventListener('keydown', (e) => {
                const allowedKeys = ['Backspace', 'Tab', 'ArrowLeft', 'ArrowRight', 'Delete', 'Enter', 'Home', 'End'];
                if (allowedKeys.includes(e.key) || e.ctrlKey || e.metaKey) return;
                if (!/^[0-9kK]$/.test(e.key)) {
                    e.preventDefault();
                }
            });

            const handleRutInput = () => {
                const prev = input.value;
                const formatted = formatRut(prev);
                if (prev !== formatted) {
                    input.value = formatted;
                }

                if (feedback) {
                    const clean = formatted.replace(/[^0-9kK]/g, '');
                    if (clean.length === 0) {
                        feedback.innerHTML = '';
                        input.classList.remove('is-valid', 'is-invalid');
                    } else if (clean.length < 8) {
                        feedback.innerHTML = '<span class="text-muted"><i class="fas fa-info-circle me-1"></i>Ingrese RUT completo (mínimo 8 dígitos)</span>';
                        input.classList.remove('is-valid', 'is-invalid');
                    } else {
                        const { valido, dvEsperado } = validateRut(formatted);
                        if (valido) {
                            feedback.innerHTML = '<span class="text-success fw-semibold"><i class="fas fa-check-circle me-1"></i>RUT Módulo 11 válido</span>';
                            input.classList.remove('is-invalid');
                            input.classList.add('is-valid');
                        } else {
                            feedback.innerHTML = '<span class="text-danger fw-semibold"><i class="fas fa-times-circle me-1"></i>RUT no válido (DV esperado: ' + dvEsperado + ')</span>';
                            input.classList.remove('is-valid');
                            input.classList.add('is-invalid');
                        }
                    }
                }
            };

            input.addEventListener('input', handleRutInput);
            input.addEventListener('blur', handleRutInput);
            if (input.value) handleRutInput();
        });

        // 2. Campos Teléfono
        const telInputs = document.querySelectorAll('input[name="telefono"], input#inputTelefono, input[type="tel"], input[data-format="telefono"]');
        telInputs.forEach(input => {
            input.setAttribute('maxlength', '15');
            input.setAttribute('autocomplete', 'off');
            input.classList.add('font-monospace');

            input.addEventListener('keydown', (e) => {
                const allowedKeys = ['Backspace', 'Tab', 'ArrowLeft', 'ArrowRight', 'Delete', 'Enter', 'Home', 'End'];
                if (allowedKeys.includes(e.key) || e.ctrlKey || e.metaKey) return;
                if (!/^[0-9+ ]$/.test(e.key)) {
                    e.preventDefault();
                }
            });

            const handleTelInput = () => {
                const prev = input.value;
                const formatted = formatTelefono(prev);
                if (prev !== formatted) {
                    input.value = formatted;
                }
            };

            input.addEventListener('input', handleTelInput);
            input.addEventListener('blur', handleTelInput);
            if (input.value) handleTelInput();
        });

        // 3. Campos Patente
        const patenteInputs = document.querySelectorAll('input[name="patente"], input[name="patente_furgon"], input#inputPatenteFurgon, input[data-format="patente"]');
        patenteInputs.forEach(input => {
            input.setAttribute('maxlength', '8');
            input.setAttribute('autocomplete', 'off');
            input.classList.add('text-uppercase', 'font-monospace');

            const handlePatenteInput = () => {
                const prev = input.value;
                const formatted = formatPatente(prev);
                if (prev !== formatted) {
                    input.value = formatted;
                }
            };

            input.addEventListener('input', handlePatenteInput);
            input.addEventListener('blur', handlePatenteInput);
            if (input.value) handlePatenteInput();
        });

        // 4. Campos Nombre Completo y Texto
        const nombreInputs = document.querySelectorAll('input[name="nombre_completo"], input#inputNombre');
        nombreInputs.forEach(input => {
            input.setAttribute('maxlength', '100');
            input.addEventListener('input', () => {
                const clean = sanitizeText(input.value, 100);
                if (clean !== input.value) {
                    input.value = clean;
                }
            });
        });
    }

    // Ejecutar al cargar el DOM y exponer función global si se renderizan modales dinámicos
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormatters);
    } else {
        initFormatters();
    }

    window.vbInitFormatters = initFormatters;
})();
