/**
 * =====================================================================
 * SISTEMA ERP - MOTOR DE AUTOCOMPLETADO Y BÚSQUEDA REACTIVA
 * =====================================================================
 * Módulo nativo en Vanilla JavaScript (ES2022+).
 * - Cero dependencias externas (compatible con Docker LAN sin internet).
 * - Auto-rellenado inmediato: apenas se ingresa 1 letra, selecciona el
 *   primer resultado y sincroniza en vivo los campos vinculados.
 * - Navegación fluida con flechas (Arriba/Abajo), Enter, Tab y Escape.
 * - Resaltado visual de caracteres coincidentes (<mark>).
 */

(function(window) {
    'use strict';

    function normalizeText(str) {
        return (str || '')
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[\.\-]/g, '')
            .trim();
    }

    function escapeHtml(str) {
        return (str || '')
            .toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function highlightMatch(text, query) {
        if (!query || !text) return escapeHtml(text);
        const normText = normalizeText(text);
        const normQuery = normalizeText(query);
        const idx = normText.indexOf(normQuery);
        if (idx === -1) return escapeHtml(text);

        // Encontrar inicio y fin en el texto original preservando mayúsculas y acentos
        const before = escapeHtml(text.substring(0, idx));
        const match = escapeHtml(text.substring(idx, idx + query.length));
        const after = escapeHtml(text.substring(idx + query.length));

        return `${before}<mark class="vb-match-highlight">${match}</mark>${after}`;
    }

    class ErpLiveAutocomplete {
        constructor(inputEl, selectEl, options = {}) {
            if (!inputEl || !selectEl) return;

            this.input = typeof inputEl === 'string' ? document.querySelector(inputEl) : inputEl;
            this.select = typeof selectEl === 'string' ? document.querySelector(selectEl) : selectEl;
            if (!this.input || !this.select) return;

            this.options = {
                autoFillFirst: true,
                nextFocus: options.nextFocus || null,
                dropdownClass: options.dropdownClass || 'vb-autocomplete-menu',
                onSelect: options.onSelect || null,
                onClear: options.onClear || null,
                formatItem: options.formatItem || null,
                ...options
            };

            this.activeIndex = -1;
            this.visibleOptions = [];
            this.isOpen = false;

            this.buildDropdown();
            this.bindEvents();
        }

        buildDropdown() {
            // Contenedor flotante de sugerencias
            this.dropdown = document.createElement('div');
            this.dropdown.className = `${this.options.dropdownClass} d-none shadow`;
            this.dropdown.setAttribute('role', 'listbox');

            // Asegurar que el contenedor padre tenga position: relative
            const parent = this.input.closest('.position-relative') || this.input.parentElement;
            if (parent && !parent.classList.contains('position-relative')) {
                parent.classList.add('position-relative');
            }

            // Insertar después del input group o del input
            const insertRef = this.input.closest('.input-group') || this.input;
            insertRef.insertAdjacentElement('afterend', this.dropdown);
        }

        bindEvents() {
            // Evento input: reacciona en tiempo real apenas se ingresa 1 letra
            this.input.addEventListener('input', (e) => {
                const query = e.target.value;
                this.filter(query);
            });

            // Teclas de navegación y confirmación
            this.input.addEventListener('keydown', (e) => {
                if (!this.isOpen && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                    this.filter(this.input.value);
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.moveActive(1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.moveActive(-1);
                } else if (e.key === 'Enter') {
                    if (this.visibleOptions.length > 0) {
                        e.preventDefault();
                        const targetIdx = this.activeIndex >= 0 ? this.activeIndex : 0;
                        this.commitSelection(this.visibleOptions[targetIdx]);
                    }
                } else if (e.key === 'Tab') {
                    if (this.isOpen && this.visibleOptions.length > 0) {
                        // Si está abierto y hay sugerencia, auto-rellenar con Tab
                        const targetIdx = this.activeIndex >= 0 ? this.activeIndex : 0;
                        this.commitSelection(this.visibleOptions[targetIdx]);
                    }
                } else if (e.key === 'Escape') {
                    this.close();
                }
            });

            this.input.addEventListener('focus', () => {
                if (this.input.value.trim().length > 0) {
                    this.filter(this.input.value);
                }
            });

            // Cerrar al hacer clic fuera
            document.addEventListener('click', (e) => {
                if (!this.input.contains(e.target) && !this.dropdown.contains(e.target)) {
                    this.close();
                }
            });
        }

        filter(rawQuery) {
            const query = (rawQuery || '').trim();
            const normQuery = normalizeText(query);

            if (normQuery.length === 0) {
                this.close();
                if (this.options.onClear) {
                    this.options.onClear();
                } else {
                    this.select.selectedIndex = 0;
                    this.select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }

            // Filtrar las opciones del select original
            const allOpts = Array.from(this.select.options).slice(1); // Omitir el placeholder "-- Seleccionar --"
            this.visibleOptions = allOpts.filter(opt => {
                const nombre = normalizeText(opt.dataset.nombre || opt.text);
                const rut = normalizeText(opt.dataset.rut || '');
                const meta = normalizeText(opt.dataset.chofer || opt.dataset.cuadrilla || opt.dataset.patente || '');
                return nombre.includes(normQuery) || rut.includes(normQuery) || meta.includes(normQuery);
            });

            if (this.visibleOptions.length === 0) {
                this.dropdown.innerHTML = `
                    <div class="vb-autocomplete-item text-muted small py-2 text-center">
                        <i class="fas fa-search me-1 text-secondary"></i>No se encontraron coincidencias para "<strong>${escapeHtml(query)}</strong>"
                    </div>
                `;
                this.dropdown.classList.remove('d-none');
                this.isOpen = true;
                this.activeIndex = -1;
                return;
            }

            // AUTO-RELLENADO INMEDIATO:
            // Apenas se ingresa 1 letra, se pre-selecciona el primer resultado y se van rellenando los campos
            if (this.options.autoFillFirst && this.visibleOptions.length > 0) {
                const primerCoincidente = this.visibleOptions[0];
                if (this.select.value !== primerCoincidente.value) {
                    this.select.value = primerCoincidente.value;
                    this.select.dispatchEvent(new Event('change', { bubbles: true }));
                    if (typeof this.options.onSelect === 'function') {
                        this.options.onSelect(primerCoincidente, false); // false = prefill en vivo, no commit final
                    }
                }
            }

            // Renderizar la lista de sugerencias con resaltado
            this.renderList(query);
            this.activeIndex = 0;
            this.updateActiveItemVisual();
            this.dropdown.classList.remove('d-none');
            this.isOpen = true;
        }

        renderList(query) {
            this.dropdown.innerHTML = '';
            const maxItems = 15;
            const itemsToShow = this.visibleOptions.slice(0, maxItems);

            itemsToShow.forEach((opt, idx) => {
                const itemEl = document.createElement('div');
                itemEl.className = 'vb-autocomplete-item';
                itemEl.dataset.index = idx;
                itemEl.setAttribute('role', 'option');

                if (typeof this.options.formatItem === 'function') {
                    itemEl.innerHTML = this.options.formatItem(opt, query);
                } else {
                    const text = opt.text.split('(')[0].trim();
                    const rut = opt.dataset.rut || (opt.text.includes('(') ? opt.text.split('(')[1].replace(')', '').trim() : '');
                    const chofer = opt.dataset.chofer || '';
                    const cuadrilla = opt.dataset.cuadrilla || '';
                    const modalidad = opt.dataset.modalidad || '';

                    const hlName = highlightMatch(text, query);
                    const hlRut = rut ? highlightMatch(rut, query) : '';

                    itemEl.innerHTML = `
                        <div class="vb-autocomplete-main">
                            <span class="vb-autocomplete-name">${hlName}</span>
                            <span class="vb-autocomplete-meta">
                                ${hlRut ? `<i class="fas fa-id-card me-1"></i>${hlRut}` : ''}
                                ${chofer ? ` · <i class="fas fa-bus me-1"></i>${escapeHtml(chofer)}` : ''}
                                ${cuadrilla ? ` · ${escapeHtml(cuadrilla)}` : ''}
                            </span>
                        </div>
                        ${modalidad ? `<span class="vb-autocomplete-badge">${escapeHtml(modalidad)}</span>` : ''}
                    `;
                }

                itemEl.addEventListener('mouseenter', () => {
                    this.activeIndex = idx;
                    this.updateActiveItemVisual();
                    // Al posar el mouse o mover teclado, rellenar en vivo
                    this.select.value = opt.value;
                    this.select.dispatchEvent(new Event('change', { bubbles: true }));
                    if (typeof this.options.onSelect === 'function') {
                        this.options.onSelect(opt, false);
                    }
                });

                itemEl.addEventListener('mousedown', (e) => {
                    e.preventDefault(); // Prevenir que el input pierda foco antes de confirmar
                    this.commitSelection(opt);
                });

                this.dropdown.appendChild(itemEl);
            });

            if (this.visibleOptions.length > maxItems) {
                const extra = document.createElement('div');
                extra.className = 'vb-autocomplete-item text-muted small text-center py-1 bg-light';
                extra.innerHTML = `<em>+ ${this.visibleOptions.length - maxItems} coincidencias más... refine su búsqueda</em>`;
                this.dropdown.appendChild(extra);
            }
        }

        moveActive(delta) {
            if (this.visibleOptions.length === 0) return;
            this.activeIndex += delta;
            if (this.activeIndex < 0) {
                this.activeIndex = this.visibleOptions.length - 1;
            } else if (this.activeIndex >= this.visibleOptions.length) {
                this.activeIndex = 0;
            }

            this.updateActiveItemVisual();

            // Re-llenar campos en vivo con la opción actualmente seleccionada con flechas
            const currentOpt = this.visibleOptions[this.activeIndex];
            if (currentOpt) {
                this.select.value = currentOpt.value;
                this.select.dispatchEvent(new Event('change', { bubbles: true }));
                if (typeof this.options.onSelect === 'function') {
                    this.options.onSelect(currentOpt, false);
                }
            }
        }

        updateActiveItemVisual() {
            const items = this.dropdown.querySelectorAll('.vb-autocomplete-item[data-index]');
            items.forEach((item, idx) => {
                if (idx === this.activeIndex) {
                    item.classList.add('is-active');
                    item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } else {
                    item.classList.remove('is-active');
                }
            });
        }

        commitSelection(opt) {
            if (!opt) return;

            // Rellenar el texto principal en el input
            const cleanText = opt.dataset.nombreCompleto || opt.text.split('(')[0].trim();
            this.input.value = cleanText;

            // Asignar al select subyacente y disparar cambio
            this.select.value = opt.value;
            this.select.dispatchEvent(new Event('change', { bubbles: true }));

            if (typeof this.options.onSelect === 'function') {
                this.options.onSelect(opt, true); // true = selección confirmada
            }

            this.close();

            // Mover foco automáticamente al siguiente campo relevante
            if (this.options.nextFocus) {
                const nextEl = (typeof this.options.nextFocus === 'function')
                    ? this.options.nextFocus(opt)
                    : (typeof this.options.nextFocus === 'string' ? document.querySelector(this.options.nextFocus) : this.options.nextFocus);

                if (nextEl) {
                    setTimeout(() => {
                        nextEl.focus();
                        if (typeof nextEl.select === 'function') {
                            nextEl.select();
                        }
                    }, 50);
                }
            }
        }

        close() {
            this.dropdown.classList.add('d-none');
            this.isOpen = false;
            this.activeIndex = -1;
        }
    }

    // Auto-inicialización declarativa vía data-attributes: data-autocomplete-select="#miSelect"
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-autocomplete-select]').forEach(input => {
            const selectTarget = input.getAttribute('data-autocomplete-select');
            const nextFocus = input.getAttribute('data-autocomplete-next');
            const selectEl = document.querySelector(selectTarget);
            if (selectEl) {
                new ErpLiveAutocomplete(input, selectEl, {
                    autoFillFirst: true,
                    nextFocus: nextFocus || null
                });
            }
        });
    });

    // Exponer globalmente
    window.ErpLiveAutocomplete = ErpLiveAutocomplete;

})(window);
