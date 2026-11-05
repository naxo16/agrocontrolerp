/**
 * =====================================================================
 * SISTEMA ERP - MOTOR DE PAGINACIÓN Y CONTROL DE TABLAS
 * =====================================================================
 * Módulo nativo en Vanilla JavaScript (ES2022+).
 * - Cero dependencias externas (compatible con Docker LAN sin internet).
 * - Búsqueda en tiempo real con normalización de tildes (acentos).
 * - Selector de registros por página (10, 25, 50, 100 o Todos).
 * - Paginación inteligente con elipses (...).
 * - Restauración completa y automática durante la impresión (window.print).
 * - Preservación de totales (tfoot) y compatibilidad con BEM y Bootstrap 5.
 */

class ErpTablePagination {
    constructor(table, options = {}) {
        if (!table || table.dataset.vbPaginated === 'true') {
            return;
        }

        this.table = table;
        this.tbody = table.querySelector('tbody');
        if (!this.tbody) return;

        // Extraer opciones desde data-attributes o parámetros
        const defaultPageSize = parseInt(table.dataset.pageSize || options.pageSize || 15, 10);
        this.options = {
            pageSize: defaultPageSize,
            pageSizeOptions: options.pageSizeOptions || [10, 15, 25, 50, 100, -1],
            showSearch: table.dataset.showSearch !== 'false' && (options.showSearch !== false),
            searchPlaceholder: table.dataset.searchPlaceholder || options.searchPlaceholder || 'Buscar en la tabla...',
            ...options
        };

        this.currentPage = 1;
        this.pageSize = this.options.pageSize;
        this.searchQuery = '';
        this.columnFilters = {};
        this.tableId = table.id || 'vb-table-' + Math.random().toString(36).substring(2, 9);
        table.id = this.tableId;

        // Identificar filas de datos válidas (excluir mensajes de 'sin datos' con colspan grande)
        this.allRows = Array.from(this.tbody.querySelectorAll('tr')).filter(tr => {
            const firstTd = tr.querySelector('td');
            if (firstTd && firstTd.hasAttribute('colspan') && parseInt(firstTd.getAttribute('colspan'), 10) > 3) {
                return false;
            }
            return !tr.classList.contains('vb-table-total') && !tr.classList.contains('vb-ignore-paginate');
        });

        // Si la tabla no tiene filas de datos reales, no inicializar
        if (this.allRows.length === 0) {
            return;
        }

        this.filteredRows = [...this.allRows];
        this.table.dataset.vbPaginated = 'true';
        this.table._vbPagination = this;

        this.buildDom();
        this.attachEvents();
        this.render();

        // Registrar instancia globalmente para integraciones externas
        if (!window._vbPaginationInstances) {
            window._vbPaginationInstances = [];
        }
        window._vbPaginationInstances.push(this);
    }

    /**
     * Normaliza un string para búsqueda insensible a mayúsculas y acentos
     */
    static normalizeString(str) {
        return (str || '')
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    /**
     * Construye las barras de control superior e inferior
     */
    buildDom() {
        // Envoltura o contenedor
        const wrapper = this.table.closest('.table-responsive') || this.table;

        // 1. Barra de controles superiores (Buscador y Cantidad por página)
        this.topControls = document.createElement('div');
        this.topControls.className = 'vb-table-controls no-print';

        const sizeWrapper = document.createElement('div');
        sizeWrapper.className = 'vb-table-controls__pagesize';
        sizeWrapper.innerHTML = `
            <label for="size-${this.tableId}" class="mb-0">Mostrar</label>
            <select id="size-${this.tableId}" class="form-select form-select-sm" style="width: auto; display: inline-block;">
                ${this.options.pageSizeOptions.map(size => `
                    <option value="${size}" ${size === this.pageSize ? 'selected' : ''}>
                        ${size === -1 ? 'Todos' : size}
                    </option>
                `).join('')}
            </select>
            <span class="text-muted">registros</span>
        `;

        const searchWrapper = document.createElement('div');
        searchWrapper.className = 'vb-table-controls__search';
        if (this.options.showSearch) {
            searchWrapper.innerHTML = `
                <i class="fas fa-search"></i>
                <input type="text" id="search-${this.tableId}" class="form-control form-control-sm" 
                       placeholder="${this.escapeHtml(this.options.searchPlaceholder)}" 
                       aria-label="Buscar en la tabla">
                <button type="button" class="btn-clear-search" style="display: none;" title="Limpiar búsqueda">&times;</button>
            `;
        }

        this.topControls.appendChild(sizeWrapper);
        if (this.options.showSearch) {
            this.topControls.appendChild(searchWrapper);
        }

        wrapper.parentNode.insertBefore(this.topControls, wrapper);

        // 2. Barra de controles inferiores (Información y Paginador)
        this.bottomControls = document.createElement('div');
        this.bottomControls.className = 'vb-table-pagination-wrapper no-print';
        this.bottomControls.innerHTML = `
            <div class="vb-table-pagination-info" id="info-${this.tableId}">
                Mostrando 0 registros
            </div>
            <nav aria-label="Navegación de registros" class="ms-auto">
                <ul class="vb-pagination pagination pagination-sm mb-0" id="pager-${this.tableId}"></ul>
            </nav>
        `;

        wrapper.parentNode.insertBefore(this.bottomControls, wrapper.nextSibling);

        // Elemento para mensaje de 'sin resultados'
        this.noResultsRow = document.createElement('tr');
        this.noResultsRow.className = 'vb-no-results-row';
        const colCount = Math.max(1, this.table.querySelectorAll('thead th').length || 6);
        this.noResultsRow.innerHTML = `
            <td colspan="${colCount}" class="text-center text-muted py-4">
                <i class="fas fa-search me-1 fa-lg text-secondary"></i><br>
                <span>No se encontraron registros que coincidan con la búsqueda.</span>
            </td>
        `;
    }

    /**
     * Enlaza los eventos de usuario
     */
    attachEvents() {
        // Selector de tamaño de página
        const selectSize = this.topControls.querySelector(`#size-${this.tableId}`);
        if (selectSize) {
            selectSize.addEventListener('change', (e) => {
                this.pageSize = parseInt(e.target.value, 10);
                this.currentPage = 1;
                this.render();
            });
        }

        // Campo de búsqueda en vivo reactivo e instantáneo con auto-rellenado (Datalist)
        if (this.options.showSearch) {
            const searchInput = this.topControls.querySelector(`#search-${this.tableId}`);
            const btnClear = this.topControls.querySelector('.btn-clear-search');

            // Generar datalist reactivo para autocompletado en el input apenas se teclea
            const datalistId = `dl-${this.tableId}`;
            let datalist = document.getElementById(datalistId);
            if (!datalist) {
                datalist = document.createElement('datalist');
                datalist.id = datalistId;
                document.body.appendChild(datalist);
            }
            const terms = new Set();
            this.allRows.forEach(row => {
                Array.from(row.querySelectorAll('td')).slice(0, 4).forEach(td => {
                    if (td.querySelector('button, form, .btn-group, select, input')) return;
                    const txt = td.textContent.trim().replace(/\s+/g, ' ');
                    if (txt.length >= 2 && txt.length <= 45 && !txt.startsWith('$') && !/^\d+$/.test(txt)) {
                        terms.add(txt);
                        const parts = txt.split(' ');
                        if (parts.length >= 2) {
                            terms.add(parts[0] + ' ' + parts[1]);
                        }
                    }
                });
            });
            datalist.innerHTML = Array.from(terms).slice(0, 80).map(t => `<option value="${this.escapeHtml(t)}">`).join('');
            searchInput.setAttribute('list', datalistId);
            searchInput.setAttribute('autocomplete', 'on');

            // Filtrado reactivo en vivo: respuesta inmediata sin lag (0ms)
            searchInput.addEventListener('input', (e) => {
                this.searchQuery = ErpTablePagination.normalizeString(e.target.value);
                if (btnClear) {
                    btnClear.style.display = this.searchQuery ? 'block' : 'none';
                }
                this.applyFilter();
                this.currentPage = 1;
                this.render();
            });

            // Enter auto-selecciona o enfoca el único resultado coincidente
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    if (this.filteredRows.length === 1) {
                        e.preventDefault();
                        const row = this.filteredRows[0];
                        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const actionBtn = row.querySelector('button, a.btn');
                        if (actionBtn) actionBtn.focus();
                    }
                } else if (e.key === 'Escape') {
                    searchInput.value = '';
                    this.searchQuery = '';
                    if (btnClear) btnClear.style.display = 'none';
                    this.applyFilter();
                    this.currentPage = 1;
                    this.render();
                }
            });

            if (btnClear) {
                btnClear.addEventListener('click', () => {
                    searchInput.value = '';
                    this.searchQuery = '';
                    btnClear.style.display = 'none';
                    this.applyFilter();
                    this.currentPage = 1;
                    this.render();
                    searchInput.focus();
                });
            }
        }

        // Ordenamiento interactivo por columnas (solo en la primera fila de encabezado thead tr:first-child)
        const thList = this.table.querySelectorAll('thead tr:first-child th');
        thList.forEach((th, colIndex) => {
            if (th.dataset.noSort === 'true' || th.classList.contains('no-sort')) {
                return;
            }

            th.classList.add('sortable');
            if (!th.querySelector('.sort-icon')) {
                const icon = document.createElement('i');
                icon.className = 'fas fa-sort sort-icon';
                th.appendChild(icon);
            }

            th.addEventListener('click', (e) => {
                // Si el clic fue en un input, checkbox, select o botón dentro del th, no ordenar
                if (e.target.closest('input, select, button, a, label, textarea')) {
                    return;
                }

                const isCurrentAsc = th.classList.contains('sorted-asc');
                const isCurrentDesc = th.classList.contains('sorted-desc');

                thList.forEach(otherTh => {
                    otherTh.classList.remove('sorted-asc', 'sorted-desc');
                    const otherIcon = otherTh.querySelector('.sort-icon');
                    if (otherIcon) otherIcon.className = 'fas fa-sort sort-icon';
                });

                // Si no estaba ordenado o estaba en asc, pasar a desc (para ver mayores primero en montos/kilos) o según columna
                const sortAsc = isCurrentDesc;
                th.classList.add(sortAsc ? 'sorted-asc' : 'sorted-desc');
                const icon = th.querySelector('.sort-icon');
                if (icon) icon.className = `fas fa-sort-${sortAsc ? 'up' : 'down'} sort-icon`;

                this.sortByColumn(colIndex, sortAsc);
            });
        });

        // Enlace de filtros de encabezados de columna individuales (inputs o selects en thead)
        const filterElements = this.table.querySelectorAll('thead input.vb-col-filter, thead select.vb-col-filter, thead tr.vb-filters-row input, thead tr.vb-filters-row select, thead .col-filter');
        filterElements.forEach(el => {
            const handleFilterChange = () => {
                const colIdx = parseInt(el.dataset.col ?? el.closest('th').cellIndex, 10);
                this.columnFilters[colIdx] = ErpTablePagination.normalizeString(el.value);
                this.currentPage = 1;
                this.applyFilter();
                this.render();
            };
            el.addEventListener('input', handleFilterChange);
            el.addEventListener('change', handleFilterChange);
        });

        // Compatibilidad con Impresión física (mostrar todo al imprimir, restaurar después)
        window.addEventListener('beforeprint', () => {
            this.allRows.forEach(r => r.style.display = '');
            if (this.noResultsRow.parentNode) {
                this.noResultsRow.remove();
            }
        });

        window.addEventListener('afterprint', () => {
            this.render();
        });
    }

    /**
     * Filtra las filas según la búsqueda ingresada y filtros personalizados
     */
    applyFilter() {
        this.filteredRows = this.allRows.filter(row => {
            // Si un filtro externo lo ocultó deliberadamente
            if (row.dataset.customHidden === 'true') {
                return false;
            }

            // Filtros individuales por columna de encabezado
            if (this.columnFilters && Object.keys(this.columnFilters).length > 0) {
                for (const [colIdxStr, filterVal] of Object.entries(this.columnFilters)) {
                    if (!filterVal) continue;
                    const colIdx = parseInt(colIdxStr, 10);
                    const cell = row.children[colIdx];
                    if (!cell) return false;
                    const cellText = ErpTablePagination.normalizeString(cell.textContent);
                    if (!cellText.includes(filterVal)) {
                        return false;
                    }
                }
            }

            if (!this.searchQuery) {
                return true;
            }

            // Indexamos el texto de la fila completa
            if (!row._normalizedText) {
                row._normalizedText = ErpTablePagination.normalizeString(row.textContent);
            }
            return row._normalizedText.includes(this.searchQuery);
        });
    }

    /**
     * Permite re-evaluar los filtros y renderizar desde la página 1
     */
    refilter() {
        this.applyFilter();
        this.currentPage = 1;
        this.render();
    }

    /**
     * Ordena las filas de la tabla por una columna dada
     */
    sortByColumn(colIndex, asc) {
        this.allRows.sort((a, b) => {
            const cellA = a.children[colIndex];
            const cellB = b.children[colIndex];
            if (!cellA || !cellB) return 0;

            const valA = (cellA.dataset.sortValue !== undefined) ? cellA.dataset.sortValue : cellA.textContent.trim();
            const valB = (cellB.dataset.sortValue !== undefined) ? cellB.dataset.sortValue : cellB.textContent.trim();

            // Detectar si es número o moneda chilena ($ y . como miles)
            const cleanA = valA.replace(/[$ ]/g, '').replace(/\./g, '').replace(/,/g, '.').replace(/kg/i, '').trim();
            const cleanB = valB.replace(/[$ ]/g, '').replace(/\./g, '').replace(/,/g, '.').replace(/kg/i, '').trim();

            const numA = parseFloat(cleanA);
            const numB = parseFloat(cleanB);

            if (!isNaN(numA) && !isNaN(numB) && cleanA !== '' && cleanB !== '') {
                return asc ? (numA - numB) : (numB - numA);
            }

            return asc ? valA.localeCompare(valB, 'es', { numeric: true, sensitivity: 'base' })
                       : valB.localeCompare(valA, 'es', { numeric: true, sensitivity: 'base' });
        });

        this.applyFilter();
        this.currentPage = 1;
        this.render();
    }

    /**
     * Renderiza la vista actual (filas visibles, texto informativo y botones)
     */
    render() {
        const totalFiltered = this.filteredRows.length;
        const totalAll = this.allRows.length;

        // Manejo de caso vacío por filtro
        if (totalFiltered === 0) {
            this.allRows.forEach(r => r.style.display = 'none');
            if (!this.noResultsRow.parentNode) {
                this.tbody.appendChild(this.noResultsRow);
            }
            this.updateInfo(0, 0, 0, totalAll);
            this.renderPaginationButtons(0);
            return;
        }

        if (this.noResultsRow.parentNode) {
            this.noResultsRow.remove();
        }

        // Cálculo de páginas
        const totalPages = (this.pageSize === -1) ? 1 : Math.ceil(totalFiltered / this.pageSize);
        if (this.currentPage > totalPages) {
            this.currentPage = totalPages;
        }
        if (this.currentPage < 1) {
            this.currentPage = 1;
        }

        const startIndex = (this.pageSize === -1) ? 0 : (this.currentPage - 1) * this.pageSize;
        const endIndex = (this.pageSize === -1) ? totalFiltered : Math.min(startIndex + this.pageSize, totalFiltered);

        // Ocultar todas las filas y mostrar solo las de la página actual
        const visibleSet = new Set(this.filteredRows.slice(startIndex, endIndex));
        this.allRows.forEach(row => {
            const isVisible = visibleSet.has(row);
            row.style.display = isVisible ? '' : 'none';
            if (this.searchQuery && totalFiltered === 1 && isVisible) {
                row.classList.add('vb-table-single-match');
            } else {
                row.classList.remove('vb-table-single-match');
            }
        });

        // Actualizar etiqueta informativa
        this.updateInfo(startIndex + 1, endIndex, totalFiltered, totalAll);

        // Actualizar botones de paginación
        this.renderPaginationButtons(totalPages);
    }

    /**
     * Actualiza el texto de resumen de conteo
     */
    updateInfo(start, end, filtered, total) {
        const infoEl = this.bottomControls.querySelector(`#info-${this.tableId}`);
        if (!infoEl) return;

        if (filtered === total) {
            infoEl.innerHTML = `Mostrando <strong>${start}</strong> a <strong>${end}</strong> de <strong>${total}</strong> registros`;
        } else {
            infoEl.innerHTML = `Mostrando <strong>${start}</strong> a <strong>${end}</strong> de <strong>${filtered}</strong> registros <span class="badge bg-light text-muted border ms-1">(filtrados de ${total} totales)</span>`;
        }
    }

    /**
     * Construye los botones de paginación con elipses (...)
     */
    renderPaginationButtons(totalPages) {
        const pagerUl = this.bottomControls.querySelector(`#pager-${this.tableId}`);
        if (!pagerUl) return;

        pagerUl.innerHTML = '';

        if (totalPages <= 1) {
            return;
        }

        // Botón Anterior
        const liPrev = document.createElement('li');
        liPrev.className = `page-item ${this.currentPage === 1 ? 'disabled' : ''}`;
        liPrev.innerHTML = `<button type="button" class="page-link" aria-label="Anterior">&lsaquo;</button>`;
        liPrev.addEventListener('click', (e) => {
            e.preventDefault();
            if (this.currentPage > 1) {
                this.currentPage--;
                this.render();
            }
        });
        pagerUl.appendChild(liPrev);

        // Algoritmo de números de página con elipses
        const pages = this.generatePageNumbers(this.currentPage, totalPages);

        pages.forEach(p => {
            const li = document.createElement('li');
            if (p === '...') {
                li.className = 'page-item disabled';
                li.innerHTML = '<span class="page-link">&hellip;</span>';
            } else {
                li.className = `page-item ${p === this.currentPage ? 'active' : ''}`;
                li.innerHTML = `<button type="button" class="page-link">${p}</button>`;
                li.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (this.currentPage !== p) {
                        this.currentPage = p;
                        this.render();
                    }
                });
            }
            pagerUl.appendChild(li);
        });

        // Botón Siguiente
        const liNext = document.createElement('li');
        liNext.className = `page-item ${this.currentPage === totalPages ? 'disabled' : ''}`;
        liNext.innerHTML = `<button type="button" class="page-link" aria-label="Siguiente">&rsaquo;</button>`;
        liNext.addEventListener('click', (e) => {
            e.preventDefault();
            if (this.currentPage < totalPages) {
                this.currentPage++;
                this.render();
            }
        });
        pagerUl.appendChild(liNext);
    }

    /**
     * Genera la lista de números a desplegar con elipses
     */
    generatePageNumbers(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        if (current <= 4) {
            return [1, 2, 3, 4, 5, '...', total];
        }

        if (current >= total - 3) {
            return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
        }

        return [1, '...', current - 1, current, current + 1, '...', total];
    }

    escapeHtml(str) {
        return (str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
}

// Inicializador Global y Auto-descubrimiento
window.ErpPagination = {
    instances: new WeakMap(),
    init: function(selectorOrElement, options = {}) {
        if (typeof selectorOrElement === 'string') {
            document.querySelectorAll(selectorOrElement).forEach(el => new ErpTablePagination(el, options));
        } else if (selectorOrElement instanceof HTMLElement) {
            return new ErpTablePagination(selectorOrElement, options);
        }
    },
    autoInit: function() {
        // Tablas que explícitamente solicitan paginación
        document.querySelectorAll('table[data-paginate="true"], table.vb-table-paginated').forEach(tbl => {
            const instance = new ErpTablePagination(tbl);
            this.instances.set(tbl, instance);
        });

        // Tablas estándar del ERP con más de 3 registros que no tengan data-no-paginate
        document.querySelectorAll('table.vb-table:not([data-no-paginate="true"]), .table-responsive > table.table:not([data-no-paginate="true"])').forEach(tbl => {
            if (tbl.dataset.vbPaginated === 'true') return;
            const tbody = tbl.querySelector('tbody');
            if (tbody) {
                const rowCount = tbody.querySelectorAll('tr').length;
                // Auto-activar si tiene más de 3 filas y no es un modal o widget pequeño
                if (rowCount > 3 && !tbl.closest('.modal')) {
                    const instance = new ErpTablePagination(tbl);
                    this.instances.set(tbl, instance);
                }
            }
        });
    }
};

// Disparar en DOMContentLoaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.ErpPagination.autoInit());
} else {
    window.ErpPagination.autoInit();
}
