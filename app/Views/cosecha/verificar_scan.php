<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <!-- Header del Módulo de Verificación -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h3 class="fw-bold mb-0" style="color: var(--vb-primary);">
                    <i class="fas fa-tasks me-2"></i>Bandeja de Validación y Conciliación
                </h3>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                    <i class="fas fa-tag me-1"></i><?= esc($nombreTipoDocumento) ?>
                </span>
                <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                    <?= strtoupper(esc($tipoArchivo)) ?>
                </span>
            </div>
            <span class="text-muted small">
                Archivo: <strong class="text-dark"><?= esc($nombreArchivo) ?></strong> · 
                Confianza de detección: <span class="badge <?= ($confianzaClasificacion === 'alta') ? 'bg-success' : 'bg-warning text-dark' ?>"><?= strtoupper(esc($confianzaClasificacion)) ?></span>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('/cosecha/scan') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-times me-1"></i>Descartar y Volver
            </a>
        </div>
    </div>

    <!-- Alertas de Discrepancia de Contexto (Fundo o Fecha) -->
    <?php if (!empty($discrepancias)): ?>
        <?php foreach ($discrepancias as $disc): ?>
            <div class="alert alert-warning alert-dismissible fade show d-flex justify-content-between align-items-center p-3 mb-3 shadow-sm border-warning" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-exclamation-triangle fs-4 text-warning"></i>
                    <div>
                        <strong>Inconsistencia de Contexto:</strong> <?= esc($disc['mensaje']) ?>
                    </div>
                </div>
                <?php if ($disc['campo'] === 'fundo' && !empty($disc['fundo_detectado_id'])): ?>
                    <button type="button" class="btn btn-sm btn-warning fw-bold ms-3" onclick="cambiarFundoEfectivo(<?= (int)$disc['fundo_detectado_id'] ?>, '<?= esc($disc['fundo_detectado_nombre']) ?>')">
                        <i class="fas fa-check me-1"></i>Usar <?= esc($disc['fundo_detectado_nombre']) ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- 4 Tarjetas KPI: Resultado de la Prevalidación -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="vb-card mb-0 p-3 border-start border-4 border-primary">
                <div class="text-muted small fw-bold text-uppercase">Registros Detectados</div>
                <h3 class="fw-bold mb-0 text-primary" id="kpiDetectados"><?= esc($resumen['total_detectados']) ?></h3>
                <small class="text-muted">Total filas en archivo</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="vb-card mb-0 p-3 border-start border-4 border-success">
                <div class="text-muted small fw-bold text-uppercase">Válidos para Nómina</div>
                <h3 class="fw-bold mb-0 text-success" id="kpiValidos"><?= esc($resumen['validos']) ?></h3>
                <small class="text-muted">Sin errores ni dudas</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="vb-card mb-0 p-3 border-start border-4 border-warning">
                <div class="text-muted small fw-bold text-uppercase">Con Advertencias</div>
                <h3 class="fw-bold mb-0 text-warning" id="kpiAdvertencias"><?= esc($resumen['con_advertencias']) ?></h3>
                <small class="text-muted">Requieren confirmación</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="vb-card mb-0 p-3 border-start border-4 border-danger">
                <div class="text-muted small fw-bold text-uppercase">Con Errores Bloqueantes</div>
                <h3 class="fw-bold mb-0 text-danger" id="kpiErrores"><?= esc($resumen['con_errores']) ?></h3>
                <small class="text-muted">Excluidos hasta corregir</small>
            </div>
        </div>
    </div>

    <!-- SECCIÓN: Aprobación Inicial de Estructura de Columnas (Simple y Minimalista) -->
    <div class="vb-card p-3 mb-4 shadow-sm border" id="cardAprobacionColumnas" style="background: #ffffff; border-left: 5px solid #2e7d32 !important;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-columns text-success fs-5"></i>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Aprobación Inicial de Estructura de Columnas
                    </h6>
                    <small class="text-muted">
                        <?= ($tipoArchivo === 'imagen' || $tipoArchivo === 'pdf') 
                            ? 'Scan de fotografía: estructura aproximada detectada para revisión manual.' 
                            : 'Archivo estructurado: confirme la correspondencia de columnas antes de la carga a la base de datos.' ?>
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" id="badgeEstadoColumnas">
                    <i class="fas fa-clock me-1"></i>Pendiente de Aprobación
                </span>
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold shadow-sm" id="btnReaplicarMapeo" onclick="aplicarMapeoManual()" title="Aplica el mapeo modificado a la tabla">
                    <i class="fas fa-sync-alt me-1"></i>Re-Mapear Columnas
                </button>
                <button type="button" class="btn btn-sm btn-success fw-bold shadow-sm" id="btnAprobarColumnas" onclick="aprobarEstructuraColumnas()">
                    <i class="fas fa-check me-1"></i>Aprobar Columnas y Continuar
                </button>
            </div>
        </div>

        <?php if (!empty($columnasDetectadas)): ?>
            <!-- Mapeo Minimalista de Columnas -->
            <div class="p-2 bg-light rounded border mt-2" id="contenedorMapeoColumnas">
                <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-2">
                    <?php foreach ($columnasDetectadas as $colIdx => $colInfo): ?>
                        <div class="col">
                            <div class="p-2 bg-white rounded border h-100 shadow-none col-mapeo-card" style="font-size: 0.8rem;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-secondary-subtle text-dark border px-1" style="font-size: 0.7rem;">
                                        <?= esc($colInfo['columna']) ?>
                                    </span>
                                    <i class="fas fa-arrow-right text-muted" style="font-size: 0.65rem;"></i>
                                    <?php 
                                        $isManualEntry = ($colInfo['estado'] ?? '') === 'requiere_digitacion_visual';
                                        $badgeClass = $isManualEntry ? 'bg-warning-subtle text-dark border border-warning' : 'bg-success-subtle text-success';
                                    ?>
                                    <span class="badge <?= $badgeClass ?> px-1 badge-campo-mapeado" style="font-size: 0.7rem;" id="badgeCampo_<?= $colIdx ?>">
                                        <?= $isManualEntry ? '<i class="fas fa-edit me-1 text-warning-emphasis"></i>' : '' ?><?= esc($colInfo['campo_mapeado']) ?>
                                    </span>
                                </div>
                                <div class="fw-bold text-truncate text-dark mb-1" title="<?= esc($colInfo['encabezado']) ?>">
                                    <?= esc($colInfo['encabezado']) ?>
                                </div>
                                <select class="form-select form-select-sm py-0 px-1 select-mapeo-columna" style="font-size: 0.75rem;" data-index="<?= $colIdx ?>" onchange="actualizarMapeoColumna(this)">
                                    <option value="rut" <?= ($colInfo['campo_mapeado'] === 'rut') ? 'selected' : '' ?>>R.U.T. Cosechador</option>
                                    <option value="nombre" <?= ($colInfo['campo_mapeado'] === 'nombre') ? 'selected' : '' ?>>Nombre Cosechador</option>
                                    <option value="kilos" <?= ($colInfo['campo_mapeado'] === 'kilos') ? 'selected' : '' ?>>Kilos Pesados (kg)</option>
                                    <option value="jornada_dia" <?= ($colInfo['campo_mapeado'] === 'jornada_dia') ? 'selected' : '' ?>>Jornadas / Días</option>
                                    <option value="cuadrilla" <?= ($colInfo['campo_mapeado'] === 'cuadrilla') ? 'selected' : '' ?>>Cuadrilla / Chofer</option>
                                    <option value="numero" <?= ($colInfo['campo_mapeado'] === 'numero') ? 'selected' : '' ?>>N° Correlativo</option>
                                    <option value="total_bruto" <?= ($colInfo['campo_mapeado'] === 'total_bruto') ? 'selected' : '' ?>>Total Liquidación ($)</option>
                                    <option value="cuartel" <?= ($colInfo['campo_mapeado'] === 'cuartel') ? 'selected' : '' ?>>Cuartel / Melga</option>
                                    <option value="observaciones" <?= ($colInfo['campo_mapeado'] === 'observaciones') ? 'selected' : '' ?>>Observaciones</option>
                                    <option value="ignorar" <?= ($colInfo['campo_mapeado'] === 'ignorar') ? 'selected' : '' ?>>Ignorar</option>
                                </select>
                                <?php if (!empty($colInfo['ejemplo'])): ?>
                                    <small class="text-muted d-block text-truncate mt-1" style="font-size: 0.7rem;" title="Ejemplo: <?= esc($colInfo['ejemplo']) ?>">
                                        Ej: <?= esc($colInfo['ejemplo']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Banner de Confirmación una vez Aprobado -->
        <div id="bannerColumnasAprobadas" class="d-none alert alert-success py-2 px-3 mb-0 mt-2 small d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-check-circle me-1"></i>
                <strong>Estructura de columnas aprobada:</strong> Los campos han sido confirmados. Proceda a revisar manualmente los registros y guardar directamente en la base de datos.
            </div>
            <button type="button" class="btn btn-link btn-sm text-success fw-bold p-0 text-decoration-none" onclick="reabrirMapeoColumnas()">
                <i class="fas fa-sliders-h me-1"></i>Reajustar Columnas
            </button>
        </div>
    </div>

    <div class="row g-4">
        <!-- Panel Izquierdo: Archivo Fuente y Datos de Auditoría -->
        <div class="col-lg-4">
            <div class="vb-card p-3" style="position: sticky; top: 80px;">
                <div class="vb-card__header p-2 d-flex justify-content-between align-items-center mb-2">
                    <h6 class="vb-card__title small mb-0">
                        <i class="fas <?= ($esDocumento) ? 'fa-file-excel text-success' : 'fa-image text-primary' ?> me-1"></i>
                        Documento Original
                    </h6>
                    <span class="badge bg-secondary"><?= strtoupper(esc($tipoArchivo)) ?></span>
                </div>

                <?php if ($tipoArchivo === 'excel' || $tipoArchivo === 'csv'): ?>
                    <div class="p-3 bg-light rounded border text-center my-2">
                        <i class="fas fa-file-spreadsheet text-success fa-3x mb-2"></i>
                        <h6 class="fw-bold text-truncate mb-1"><?= esc($nombreArchivo) ?></h6>
                        <span class="badge bg-light text-dark border small mb-2"><?= esc($nombreTipoDocumento) ?></span>
                        
                        <div class="row text-center g-2 pt-2 border-top mt-2 small">
                            <div class="col-6">
                                <span class="d-block text-muted">Filas Leídas</span>
                                <strong class="fs-6 text-dark"><?= count($filasExtraidas) ?></strong>
                            </div>
                            <div class="col-6">
                                <span class="d-block text-muted">Kilos Declarados</span>
                                <strong class="fs-6 text-success" id="sideKilosDeclarados"><?= number_format($totalKilos, 1, ',', '.') ?> kg</strong>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="max-height: 55vh; overflow: auto; border: 1px solid #ccc; border-radius: 6px;" class="my-2 text-center bg-dark">
                        <button type="button" class="btn p-0 border-0 bg-transparent w-100" aria-label="Acercar o alejar imagen escaneada" onclick="const img = this.querySelector('img'); if (img) { img.style.transform = (img.style.transform === 'scale(1.8)') ? 'scale(1)' : 'scale(1.8)'; img.style.transformOrigin = 'top left'; }">
                            <img src="<?= esc($rutaImagen) ?>" alt="Planilla Escaneada" class="img-fluid" style="cursor: zoom-in;">
                        </button>
                    </div>
                    <small class="text-muted d-block mt-1"><i class="fas fa-search-plus me-1"></i>Haga clic para acercar/alejar la fotografía de báscula</small>
                <?php endif; ?>

                <!-- Parámetros del Asentamiento -->
                <div class="bg-light p-3 rounded border mt-3 small">
                    <h6 class="fw-bold mb-2 text-dark"><i class="fas fa-cogs me-1 text-muted"></i>Parámetros de Importación</h6>

                    <?php if (!empty($hojasDisponibles) && count($hojasDisponibles) > 1): ?>
                    <div class="mb-3 p-2 bg-white rounded border border-success-subtle shadow-sm">
                        <label class="form-label mb-1 text-success fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-layer-group me-1"></i>Pestaña / Hoja del Libro Excel:</span>
                            <span class="badge bg-success-subtle text-success border border-success"><?= count($hojasDisponibles) ?> hojas</span>
                        </label>
                        <select id="selHojaExcel" class="form-select form-select-sm fw-bold border-success text-dark" onchange="cambiarHojaLibro(this.value)">
                            <?php foreach ($hojasDisponibles as $sh): ?>
                                <?php 
                                    $sId = is_array($sh) ? $sh['id'] : $sh;
                                    $sNom = is_array($sh) ? $sh['nombre'] : ('Hoja: ' . $sh);
                                    $isSel = ($sId === $hojaActiva);
                                ?>
                                <option value="<?= esc($sId) ?>" <?= $isSel ? 'selected' : '' ?>>
                                    <?= esc($sNom) ?><?= ($isSel && !str_contains($sNom, '⭐') && !str_contains($sNom, 'Activa')) ? ' (Activa)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-info-circle me-1"></i>Este archivo contiene <?= count($hojasDisponibles) ?> opciones de faena. Puede alternar entre el <strong>Consolidado General de todas las hojas</strong> o revisar individualmente cada período.
                        </small>
                    </div>
                    <?php endif; ?>

                    <div class="mb-2">
                        <label class="form-label mb-0 text-muted fw-bold">Fundo Destino:</label>
                        <select id="selFundoDestino" class="form-select form-select-sm mt-1" onchange="sincronizarFundo(this.value)">
                            <?php foreach ($fundosDisponibles as $fd): ?>
                                <option value="<?= $fd['id_fundo'] ?>" <?= ((int)$fd['id_fundo'] === (int)$fundoId) ? 'selected' : '' ?>>
                                    <?= esc($fd['nombre_fundo']) ?> ($<?= number_format($fd['tarifa_kilo_base'], 0) ?>/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label mb-0 text-muted fw-bold">Fecha de la Faena:</label>
                        <input type="date" id="inputFechaDestino" value="<?= esc($fecha) ?>" class="form-control form-control-sm mt-1" onchange="sincronizarFecha(this.value)">
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Derecho: Bandeja de Revisión, Filtros y Aprobación -->
        <div class="col-lg-8">
            <div class="vb-card shadow-sm">
                <!-- Header con Barra de Filtros por Severidad -->
                <div class="vb-card__header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" id="btnGroupFiltros">
                        <button type="button" class="btn btn-outline-dark active" onclick="filtrarFilas('todos', this)">
                            Todos (<?= count($filasExtraidas) ?>)
                        </button>
                        <button type="button" class="btn btn-outline-success" onclick="filtrarFilas('valido', this)">
                            <i class="fas fa-check-circle me-1"></i>Válidos (<?= $resumen['validos'] ?>)
                        </button>
                        <button type="button" class="btn btn-outline-warning" onclick="filtrarFilas('advertencia', this)">
                            <i class="fas fa-exclamation-triangle me-1"></i>Advertencias (<?= $resumen['con_advertencias'] ?>)
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="filtrarFilas('error', this)">
                            <i class="fas fa-times-circle me-1"></i>Errores (<?= $resumen['con_errores'] ?>)
                        </button>
                    </div>

                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="chkToggleTodosValidos" checked onchange="toggleSeleccionTodosValidos(this.checked)">
                        <label class="form-check-label small fw-bold" for="chkToggleTodosValidos">Aprobar válidos</label>
                    </div>
                </div>

                <?php $esMatriz = ($tipoDocumento === 'matriz_asistencia_cuadrilla'); ?>

                <?php if (!empty($transporteCuadrilla)): ?>
                    <div class="alert alert-info py-2 px-3 mx-3 mt-2 mb-0 small d-flex justify-content-between align-items-center shadow-sm">
                        <div>
                            <i class="fas fa-bus text-primary me-2"></i>
                            <strong><?= esc($transporteCuadrilla['nombre']) ?>:</strong>
                            <?= esc($transporteCuadrilla['dias']) ?> días a $<?= number_format($transporteCuadrilla['tarifa_dia'], 0, ',', '.') ?>/día
                        </div>
                        <strong class="text-dark fs-6">$<?= number_format($transporteCuadrilla['total'], 0, ',', '.') ?></strong>
                    </div>
                <?php endif; ?>

                <form action="<?= base_url('/cosecha/guardar_lote_scan') ?>" method="post" id="formLoteScan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="fundo_id" id="hiddenFundoId" value="<?= esc($fundoId) ?>">
                    <input type="hidden" name="fecha" id="hiddenFecha" value="<?= esc($fecha) ?>">
                    <input type="hidden" name="tipo_rango" value="<?= esc($tipoRango ?? 'unico') ?>">
                    <input type="hidden" name="fecha_desde" value="<?= esc($fechaDesde ?? $fecha) ?>">
                    <input type="hidden" name="fecha_hasta" value="<?= esc($fechaHasta ?? $fecha) ?>">
                    <input type="hidden" name="excluir_domingos" value="<?= !empty($excluirDomingos) ? '1' : '0' ?>">
                    <input type="hidden" name="distribucion_rango" value="<?= esc($distribucionRango ?? 'total_repartido') ?>">
                    <input type="hidden" name="tarifa_sugerida" value="<?= esc($tarifaSugerida ?? '0') ?>">
                    <input type="hidden" name="modalidad_sugerida" value="<?= esc($modalidadSugerida ?? 'auto') ?>">
                    <input type="hidden" name="nombre_destino" id="hiddenNombreDestino" value="<?= esc($nombreDestino ?? '') ?>">
                    <input type="hidden" name="columnas_aprobadas" id="hiddenColumnasAprobadas" value="0">
                    <?php if (!empty($transporteCuadrilla)): ?>
                        <input type="hidden" name="transporte_cuadrilla_json" value='<?= esc(json_encode($transporteCuadrilla)) ?>'>
                    <?php endif; ?>

                    <?php if (($tipoRango ?? 'unico') === 'rango' && !empty($fechaHasta) && $fechaHasta >= ($fechaDesde ?? $fecha)): ?>
                        <div class="alert alert-info py-2 px-3 mx-3 mt-2 mb-2 d-flex flex-wrap justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-calendar-week me-1"></i>
                                <strong>Registro por Período:</strong> <?= esc(formato_fecha_cl($fechaDesde ?? $fecha)) ?> al <?= esc(formato_fecha_cl($fechaHasta)) ?>
                                <?php if (!empty($excluirDomingos)): ?><span class="badge bg-secondary ms-1">Sin domingos</span><?php endif; ?>
                            </div>
                            <span class="small text-muted"><i class="fas fa-shield-alt text-success me-1"></i>Aprobación final manual activa</span>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive" style="max-height: 52vh; overflow-y: auto;">
                        <table class="table table-bordered table-hover align-middle mb-0" id="tablaBandeja">
                            <thead class="table-light sticky-top small text-uppercase">
                                <tr>
                                    <th style="width: 45px;" class="text-center" data-no-sort="true">Inc.</th>
                                    <th style="width: 50px;" class="text-center cursor-pointer" onclick="ordenarTablaBandeja(1, 'num')" title="Ordenar por N°"># <i class="fas fa-sort small opacity-50 ms-1"></i></th>
                                    <th style="width: 110px;" class="cursor-pointer" onclick="ordenarTablaBandeja(2, 'text')" title="Ordenar por Estado">Estado <i class="fas fa-sort small opacity-50 ms-1"></i></th>
                                    <th class="cursor-pointer" onclick="ordenarTablaBandeja(3, 'text')" title="Ordenar por Cosechador o RUT">Cosechador / RUT <i class="fas fa-sort small opacity-50 ms-1"></i></th>
                                    <th style="width: 175px;" class="text-end cursor-pointer" onclick="ordenarTablaBandeja(4, 'num')" title="Ordenar por Monto / Kilos"><?= $esMatriz ? 'Jornadas / Total Bruto' : 'Kilos Extraídos' ?> <i class="fas fa-sort small opacity-50 ms-1"></i></th>
                                    <th class="cursor-pointer" onclick="ordenarTablaBandeja(5, 'text')" title="Ordenar por Incidencia">Incidencias / Auditoría <i class="fas fa-sort small opacity-50 ms-1"></i></th>
                                </tr>
                                <tr class="bg-light-subtle no-print" id="filaFiltrosColumnas">
                                    <th class="text-center p-1" data-no-sort="true">
                                        <button type="button" class="btn btn-outline-secondary btn-sm p-0 px-1" onclick="limpiarFiltrosTablaBandeja()" title="Limpiar todos los filtros" style="font-size: 0.7rem;">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </th>
                                    <th class="text-center p-1" data-no-sort="true">
                                        <input type="text" id="filtroColNum" class="form-control form-control-sm p-1 text-center" placeholder="#" oninput="filtrarTablaBandeja()" style="font-size: 0.75rem;">
                                    </th>
                                    <th class="p-1" data-no-sort="true">
                                        <select id="filtroColEstado" class="form-select form-select-sm p-1" onchange="filtrarTablaBandeja()" style="font-size: 0.75rem;">
                                            <option value="">Todos</option>
                                            <option value="valido">Válidos</option>
                                            <option value="advertencia">Advertencias</option>
                                            <option value="error">Errores</option>
                                        </select>
                                    </th>
                                    <th class="p-1" data-no-sort="true">
                                        <input type="text" id="filtroColCosechador" class="form-control form-control-sm p-1" placeholder="🔍 Filtrar nombre o RUT..." oninput="filtrarTablaBandeja()" style="font-size: 0.75rem;">
                                    </th>
                                    <th class="p-1" data-no-sort="true">
                                        <input type="text" id="filtroColKilos" class="form-control form-control-sm p-1 text-end" placeholder="🔍 Mínimo..." oninput="filtrarTablaBandeja()" style="font-size: 0.75rem;">
                                    </th>
                                    <th class="p-1" data-no-sort="true">
                                        <input type="text" id="filtroColIncidencia" class="form-control form-control-sm p-1" placeholder="🔍 Filtrar incidencia..." oninput="filtrarTablaBandeja()" style="font-size: 0.75rem;">
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($filasExtraidas)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            No se detectaron filas de pesaje válidas en el archivo.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($filasExtraidas as $i => $row): ?>
                                        <?php 
                                            $estado = $row['estado_validacion'];
                                            $trClass = ($estado === 'error') ? 'table-danger' : (($estado === 'advertencia') ? 'table-warning' : '');
                                        ?>
                                        <tr class="fila-registro <?= $trClass ?>" data-estado="<?= $estado ?>">
                                            <!-- Checkbox de inclusión controlada -->
                                            <td class="text-center">
                                                <input type="checkbox" 
                                                       name="filas[<?= $i ?>][incluir]" 
                                                       value="1" 
                                                       class="form-check-input chk-incluir" 
                                                       data-index="<?= $i ?>"
                                                       <?= ($row['incluir']) ? 'checked' : '' ?> 
                                                       onchange="recalcularConciliacion()">
                                            </td>

                                            <td class="text-center text-muted small fw-bold"><?= $row['numero_fila'] ?? ($i + 1) ?></td>

                                            <!-- Estado con Semaforización -->
                                            <td>
                                                <?php if ($estado === 'valido'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                        <i class="fas fa-check me-1"></i>Válido
                                                    </span>
                                                <?php elseif ($estado === 'advertencia'): ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>Advertencia
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                        <i class="fas fa-ban me-1"></i>Bloqueante
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Cosechador (Permite edición asistida y corrección en dropdown) -->
                                            <td>
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <span class="fw-bold text-dark" id="txtNom_<?= $i ?>"><?= esc($row['nombre'] ?: ($row['nombre_original'] ?: 'Sin nombre')) ?></span>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1 border-0" onclick="toggleSelectorCosechador(<?= $i ?>)" title="Cambiar o corregir cosechador asignado" style="font-size: 0.72rem;">
                                                        <i class="fas fa-user-edit text-primary"></i>
                                                    </button>
                                                </div>
                                                <small class="font-monospace text-muted d-block" id="txtRut_<?= $i ?>"><?= esc($row['rut'] ?: ($row['rut_original'] ?: 'Sin RUT')) ?></small>

                                                <!-- Selector Desplegable para Modificar o Asignar Cosechador -->
                                                <div id="wrapperSelect_<?= $i ?>" class="<?= ($row['trabajador_id'] > 0 && $estado !== 'error') ? 'd-none' : '' ?> mt-1">
                                                    <select name="filas[<?= $i ?>][trabajador_id]" id="selectTrab_<?= $i ?>" class="form-select form-select-sm" onchange="alCambiarCosechadorFila(<?= $i ?>, this)" style="font-size: 0.78rem;">
                                                        <option value="">-- Seleccionar cosechador del maestro --</option>
                                                        <?php foreach ($trabajadoresCatalogo as $tc): ?>
                                                            <option value="<?= $tc['id_trabajador'] ?>" 
                                                                    data-nombre="<?= esc($tc['nombre_completo']) ?>" 
                                                                    data-rut="<?= esc($tc['rut']) ?>"
                                                                    <?= ($tc['id_trabajador'] == $row['trabajador_id']) ? 'selected' : '' ?>>
                                                                <?= esc($tc['nombre_completo']) ?> (<?= esc($tc['rut']) ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <input type="hidden" name="filas[<?= $i ?>][nombre]" id="inputNom_<?= $i ?>" value="<?= esc($row['nombre']) ?>">
                                                <input type="hidden" name="filas[<?= $i ?>][rut]" id="inputRut_<?= $i ?>" value="<?= esc($row['rut']) ?>">
                                            </td>

                                            <!-- Producción o Jornadas (Completamente editable) -->
                                            <td>
                                                <?php if ($esMatriz): ?>
                                                    <div class="d-flex flex-column gap-1">
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" 
                                                                   step="0.5" 
                                                                   min="0" 
                                                                   max="31" 
                                                                   name="filas[<?= $i ?>][dias_trabajados]" 
                                                                   id="dias_<?= $i ?>" 
                                                                   value="<?= esc($row['dias_trabajados']) ?>" 
                                                                   class="form-control form-control-sm text-end fw-bold input-dias-matriz" 
                                                                   oninput="recalcularFilaMatriz(<?= $i ?>)">
                                                            <span class="input-group-text p-1 small">días</span>
                                                        </div>
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text p-1 small">$</span>
                                                            <input type="number" 
                                                                   step="100" 
                                                                   min="0" 
                                                                   name="filas[<?= $i ?>][tarifa_aplicada]" 
                                                                   id="tarifa_<?= $i ?>" 
                                                                   value="<?= esc($row['tarifa_aplicada']) ?>" 
                                                                   class="form-control form-control-sm text-end input-tarifa-matriz" 
                                                                   oninput="recalcularFilaMatriz(<?= $i ?>)">
                                                        </div>
                                                        <div class="text-end fw-bold text-success small" id="txtBruto_<?= $i ?>">
                                                            $<?= number_format($row['pago_bruto'], 0, ',', '.') ?>
                                                        </div>
                                                    </div>
                                                    <input type="hidden" name="filas[<?= $i ?>][kilos]" value="0">
                                                    <input type="hidden" name="filas[<?= $i ?>][modalidad]" value="Por día">
                                                    <input type="hidden" name="filas[<?= $i ?>][pago_bruto]" id="pagoBruto_<?= $i ?>" value="<?= esc($row['pago_bruto']) ?>">
                                                    <input type="hidden" name="filas[<?= $i ?>][detalle_dias_json]" value="<?= esc(json_encode($row['detalle_dias'] ?? [])) ?>">
                                                <?php else: ?>
                                                    <div class="input-group input-group-sm">
                                                        <input type="number" 
                                                               step="0.1" 
                                                               min="0" 
                                                               max="999" 
                                                               name="filas[<?= $i ?>][kilos]" 
                                                               id="kilo_<?= $i ?>"
                                                               value="<?= $row['kilos'] ?>" 
                                                               class="form-control text-end fw-bold input-kilo <?= ($estado === 'valido') ? 'text-success' : 'text-dark' ?>" 
                                                               oninput="recalcularConciliacion()">
                                                        <span class="input-group-text">kg</span>
                                                    </div>
                                                    <input type="hidden" name="filas[<?= $i ?>][modalidad]" value="Por kilo">
                                                <?php endif; ?>
                                            </td>

                                            <!-- Detalle de Incidencias -->
                                            <td class="small">
                                                <?php if (!empty($row['motivo_duda'])): ?>
                                                    <div class="<?= ($estado === 'error') ? 'text-danger' : 'text-warning-emphasis' ?>">
                                                        <i class="fas fa-info-circle me-1"></i><?= esc($row['motivo_duda']) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted"><i class="fas fa-check text-success me-1"></i>Listo para nómina</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Cuadro de Conciliación de Totales -->
                    <div class="p-3 bg-light rounded border m-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <span class="fw-bold text-dark small text-uppercase">
                                <i class="fas fa-balance-scale me-1 text-success"></i>Conciliación de Totales del Lote
                            </span>
                            <span class="badge bg-success" id="badgeConciliacion">Conciliación Activa</span>
                        </div>
                        <?php if ($esMatriz): ?>
                            <div class="row text-center g-2 align-items-center">
                                <div class="col-4">
                                    <span class="text-muted small d-block">Cuadrilla / Período:</span>
                                    <strong class="fs-6 text-dark"><?= esc($cuadrillaDetectada ?? 'Cuadrilla') ?></strong>
                                </div>
                                <div class="col-4">
                                    <span class="text-muted small d-block">Jornadas Totales:</span>
                                    <strong class="fs-6 text-dark"><?= number_format($resumen['total_dias_validos'] ?? 0, 1, ',', '.') ?> días</strong>
                                </div>
                                <div class="col-4">
                                    <span class="text-muted small d-block">Total Cosechadores:</span>
                                    <strong class="fs-5 text-success">$<?= number_format($resumen['total_bruto_validos'] ?? $totalBruto, 0, ',', '.') ?></strong>
                                </div>
                            </div>
                            <?php if (!empty($transporteCuadrilla)): ?>
                                <div class="text-center mt-2 pt-2 border-top small text-muted">
                                    <i class="fas fa-bus text-primary me-1"></i>Transporte de furgón detectado en planilla: <strong>$<?= number_format($transporteCuadrilla['total'], 0, ',', '.') ?></strong> (<?= esc($transporteCuadrilla['dias'] ?? 0) ?> días · Traslado)
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="row text-center g-2">
                                <div class="col-4">
                                    <span class="text-muted small d-block">Total en Documento:</span>
                                    <strong class="fs-6 text-dark"><?= number_format($totalKilos, 1, ',', '.') ?> kg</strong>
                                </div>
                                <div class="col-4">
                                    <span class="text-muted small d-block">Aprobado para Nómina:</span>
                                    <strong class="fs-5 text-success" id="lblKilosAprobados"><?= number_format($resumen['total_kilos_validos'], 1, ',', '.') ?> kg</strong>
                                </div>
                                <div class="col-4">
                                    <span class="text-muted small d-block">Excluido / Retenido:</span>
                                    <strong class="fs-6 text-danger" id="lblKilosExcluidos"><?= number_format($resumen['total_kilos_excluidos'], 1, ',', '.') ?> kg</strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 pt-0">
                        <button type="submit" class="btn btn-vb-primary w-100 py-3 fs-5 shadow" id="btnAprobarLote" <?= empty($filasExtraidas) ? 'disabled' : '' ?>>
                            <i class="fas fa-check-double me-2"></i>Aprobar e Importar Registros Conciliados a la Nómina
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Aprobación inicial de estructura de columnas (Simple y Minimalista)
function aprobarEstructuraColumnas() {
    const badge = document.getElementById('badgeEstadoColumnas');
    const contenedor = document.getElementById('contenedorMapeoColumnas');
    const banner = document.getElementById('bannerColumnasAprobadas');
    const btnAprobar = document.getElementById('btnAprobarColumnas');
    const hidden = document.getElementById('hiddenColumnasAprobadas');

    if (badge) {
        badge.className = 'badge bg-success-subtle text-success border border-success-subtle px-2 py-1';
        badge.innerHTML = '<i class="fas fa-check-circle me-1"></i>Estructura Aprobada';
    }

    if (btnAprobar) {
        btnAprobar.style.display = 'none';
    }

    if (contenedor) {
        contenedor.classList.add('d-none');
    }

    if (banner) {
        banner.classList.remove('d-none');
    }

    if (hidden) {
        hidden.value = '1';
    }
}

function reabrirMapeoColumnas() {
    const contenedor = document.getElementById('contenedorMapeoColumnas');
    const banner = document.getElementById('bannerColumnasAprobadas');
    const btnAprobar = document.getElementById('btnAprobarColumnas');
    const badge = document.getElementById('badgeEstadoColumnas');
    const hidden = document.getElementById('hiddenColumnasAprobadas');

    if (contenedor) contenedor.classList.remove('d-none');
    if (banner) banner.classList.add('d-none');
    if (btnAprobar) {
        btnAprobar.style.display = '';
        btnAprobar.innerHTML = '<i class="fas fa-check me-1"></i>Reconfirmar Columnas';
    }
    if (badge) {
        badge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1';
        badge.innerHTML = '<i class="fas fa-clock me-1"></i>Edición de Mapeo';
    }
    if (hidden) {
        hidden.value = '0';
    }
}

function actualizarMapeoColumna(selectEl) {
    const idx = selectEl.getAttribute('data-index');
    const val = selectEl.value;
    const badge = document.getElementById('badgeCampo_' + idx);
    if (badge) {
        badge.textContent = val;
    }
    const btnRe = document.getElementById('btnReaplicarMapeo');
    if (btnRe) {
        btnRe.classList.remove('btn-outline-primary');
        btnRe.classList.add('btn-primary', 'shadow');
        btnRe.innerHTML = '<i class="fas fa-sync-alt me-1 fa-spin"></i>Aplicar Nuevo Mapeo a la Tabla';
    }
}

function aplicarMapeoManual() {
    let colRut = '';
    let colNombre = '';
    let colKilos = '';

    document.querySelectorAll('.select-mapeo-columna').forEach(sel => {
        const colLetra = sel.closest('.col-mapeo-card')?.querySelector('.badge.bg-secondary-subtle')?.textContent.trim();
        const campo = sel.value;
        if (colLetra) {
            if (campo === 'rut' && !colRut) colRut = colLetra;
            if (campo === 'nombre' && !colNombre) colNombre = colLetra;
            if (campo === 'kilos' && !colKilos) colKilos = colLetra;
        }
    });

    const inputArchivo = document.getElementById('hiddenNombreDestino');
    const archivo = (inputArchivo && inputArchivo.value) ? inputArchivo.value : "<?= esc($nombreDestino ?? '') ?>";
    const hoja = document.getElementById('selHojaExcel') ? document.getElementById('selHojaExcel').value : "<?= esc($hojaActiva ?? '') ?>";
    const fundoId = document.getElementById('hiddenFundoId') ? document.getElementById('hiddenFundoId').value : 0;
    const fecha = document.getElementById('hiddenFecha') ? document.getElementById('hiddenFecha').value : '';

    let url = `<?= base_url('/cosecha/scan/hoja') ?>?archivo=${encodeURIComponent(archivo)}&hoja=${encodeURIComponent(hoja)}&fundo_id=${fundoId}&fecha=${fecha}`;
    if (colRut) url += `&col_rut=${encodeURIComponent(colRut)}`;
    if (colNombre) url += `&col_nombre=${encodeURIComponent(colNombre)}`;
    if (colKilos) url += `&col_kilos=${encodeURIComponent(colKilos)}`;

    window.location.href = url;
}

// Sincronizar Fundo y Fecha en los inputs hidden del formulario
function sincronizarFundo(id) {
    document.getElementById('hiddenFundoId').value = id;
}

function sincronizarFecha(fecha) {
    document.getElementById('hiddenFecha').value = fecha;
}

function cambiarFundoEfectivo(id, nombre) {
    document.getElementById('hiddenFundoId').value = id;
    const sel = document.getElementById('selFundoDestino');
    if (sel) sel.value = id;
}

let filtroEstadoBandeja = 'todos';

// Filtro interactivo por encabezados de columna y severidad
function filtrarTablaBandeja() {
    const fNum = (document.getElementById('filtroColNum')?.value || '').trim().toLowerCase();
    const fEst = (document.getElementById('filtroColEstado')?.value || '').trim().toLowerCase();
    const fCos = (document.getElementById('filtroColCosechador')?.value || '').trim().toLowerCase();
    const fKil = parseFloat(document.getElementById('filtroColKilos')?.value || '') || null;
    const fInc = (document.getElementById('filtroColIncidencia')?.value || '').trim().toLowerCase();

    const filas = document.querySelectorAll('#tablaBandeja tbody tr.fila-registro');
    let visibles = 0;

    filas.forEach(f => {
        const est = (f.getAttribute('data-estado') || '').toLowerCase();
        const num = (f.querySelector('td:nth-child(2)')?.textContent || '').trim().toLowerCase();
        const cosechador = (f.querySelector('td:nth-child(4)')?.textContent || '').trim().toLowerCase();
        const inputKilo = f.querySelector('.input-kilo');
        const kilosText = inputKilo ? inputKilo.value : (f.querySelector('td:nth-child(5)')?.textContent || '0');
        const kilos = parseFloat(kilosText.replace(/[^\d.-]/g, '')) || 0;
        const incidencia = (f.querySelector('td:nth-child(6)')?.textContent || '').trim().toLowerCase();

        let matchSeveridad = (filtroEstadoBandeja === 'todos' || est === filtroEstadoBandeja);
        let matchNum = (!fNum || num.includes(fNum));
        let matchEst = (!fEst || est === fEst);
        let matchCos = (!fCos || cosechador.includes(fCos));
        let matchKil = (fKil === null || kilos >= fKil);
        let matchInc = (!fInc || incidencia.includes(fInc));

        if (matchSeveridad && matchNum && matchEst && matchCos && matchKil && matchInc) {
            f.style.display = '';
            visibles++;
        } else {
            f.style.display = 'none';
        }
    });

    const badge = document.getElementById('badgeConciliacion');
    if (badge) {
        badge.innerHTML = `<i class="fas fa-filter me-1"></i>${visibles} visibles`;
    }
}

function limpiarFiltrosTablaBandeja() {
    ['filtroColNum', 'filtroColEstado', 'filtroColCosechador', 'filtroColKilos', 'filtroColIncidencia'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    filtroEstadoBandeja = 'todos';
    document.querySelectorAll('#btnGroupFiltros button').forEach(b => b.classList.remove('active'));
    document.querySelector('#btnGroupFiltros button:first-child')?.classList.add('active');
    filtrarTablaBandeja();
}

// Filtro visual por botones de severidad (Todos, Válidos, Advertencias, Errores)
function filtrarFilas(estado, btn) {
    const botones = document.querySelectorAll('#btnGroupFiltros button');
    botones.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filtroEstadoBandeja = estado;

    const selCol = document.getElementById('filtroColEstado');
    if (selCol) {
        selCol.value = (estado === 'todos') ? '' : estado;
    }

    filtrarTablaBandeja();
}

// Ordenamiento de columnas interactivo al hacer clic en el encabezado (Soporta inputs numéricos y texto)
function ordenarTablaBandeja(colIdx, tipo = 'text') {
    const tbody = document.querySelector('#tablaBandeja tbody');
    if (!tbody) return;
    const filas = Array.from(tbody.querySelectorAll('tr.fila-registro'));
    if (filas.length <= 1) return;

    const ths = document.querySelectorAll('#tablaBandeja thead tr:first-child th');
    const th = ths[colIdx];
    const isAsc = th && th.classList.contains('sorted-asc');
    const sortAsc = !isAsc;

    ths.forEach(h => h.classList.remove('sorted-asc', 'sorted-desc'));
    if (th) th.classList.add(sortAsc ? 'sorted-asc' : 'sorted-desc');

    filas.sort((a, b) => {
        const getVal = (row) => {
            const cell = row.children[colIdx];
            if (!cell) return '';
            const inp = cell.querySelector('input[type="number"], input[type="text"], select');
            if (inp) return inp.value;
            return cell.textContent.trim();
        };

        const valA = getVal(a);
        const valB = getVal(b);

        if (tipo === 'num') {
            const numA = parseFloat(valA.replace(/[^\d.-]/g, '')) || 0;
            const numB = parseFloat(valB.replace(/[^\d.-]/g, '')) || 0;
            return sortAsc ? (numA - numB) : (numB - numA);
        }

        return sortAsc ? valA.localeCompare(valB, 'es', { numeric: true }) : valB.localeCompare(valA, 'es', { numeric: true });
    });

    filas.forEach(f => tbody.appendChild(f));
}

// Alternar visibilidad del selector de cosechador
function toggleSelectorCosechador(idx) {
    const wrapper = document.getElementById('wrapperSelect_' + idx);
    if (!wrapper) return;
    wrapper.classList.toggle('d-none');
    if (!wrapper.classList.contains('d-none')) {
        const sel = document.getElementById('selectTrab_' + idx);
        if (sel) sel.focus();
    }
}

// Al cambiar manualmente un cosechador en la fila
function alCambiarCosechadorFila(idx, selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    const nom = opt ? (opt.getAttribute('data-nombre') || '') : '';
    const rut = opt ? (opt.getAttribute('data-rut') || '') : '';
    const val = parseInt(selectEl.value, 10);

    const txtNom = document.getElementById('txtNom_' + idx);
    const txtRut = document.getElementById('txtRut_' + idx);
    const inpNom = document.getElementById('inputNom_' + idx);
    const inpRut = document.getElementById('inputRut_' + idx);

    if (txtNom && nom) txtNom.textContent = nom;
    if (txtRut && rut) txtRut.textContent = rut;
    if (inpNom && nom) inpNom.value = nom;
    if (inpRut && rut) inpRut.value = rut;

    const tr = selectEl.closest('tr');
    const chk = tr ? tr.querySelector('.chk-incluir') : null;

    if (val > 0) {
        if (tr) {
            tr.classList.remove('table-danger', 'table-warning');
            tr.classList.add('table-success');
            tr.setAttribute('data-estado', 'valido');
        }
        if (chk) chk.checked = true;
    }
    recalcularConciliacion();
}

// Recalcular producción y monto al editar días o tarifa en matriz
function recalcularFilaMatriz(idx) {
    const inputDias = document.getElementById('dias_' + idx);
    const inputTarifa = document.getElementById('tarifa_' + idx);
    const txtBruto = document.getElementById('txtBruto_' + idx);
    const hiddenBruto = document.getElementById('pagoBruto_' + idx);

    const dias = parseFloat(inputDias ? inputDias.value : 0) || 0;
    const tarifa = parseFloat(inputTarifa ? inputTarifa.value : 0) || 0;
    const bruto = Math.round(dias * tarifa);

    if (txtBruto) {
        txtBruto.textContent = '$' + bruto.toLocaleString('es-CL');
    }
    if (hiddenBruto) {
        hiddenBruto.value = bruto;
    }
    recalcularConciliacion();
}

// Toggle masivo de selección para filas válidas y advertencias
function toggleSeleccionTodosValidos(checked) {
    const checkboxes = document.querySelectorAll('.chk-incluir');
    checkboxes.forEach(chk => {
        const tr = chk.closest('tr');
        const estado = tr ? tr.getAttribute('data-estado') : '';
        // No auto-marcar filas con error bloqueante
        if (estado !== 'error') {
            chk.checked = checked;
        }
    });
    recalcularConciliacion();
}

// Resolver cosechador desconocido en línea
function resolverCosechador(index, selectEl) {
    const val = parseInt(selectEl.value, 10);
    const tr = selectEl.closest('tr');
    const chk = tr.querySelector('.chk-incluir');

    if (val > 0) {
        tr.classList.remove('table-danger');
        tr.classList.add('table-success');
        tr.setAttribute('data-estado', 'valido');
        selectEl.classList.remove('border-danger');
        selectEl.classList.add('border-success');
        if (chk) chk.checked = true;
    } else {
        tr.classList.add('table-danger');
        tr.setAttribute('data-estado', 'error');
        if (chk) chk.checked = false;
    }
    recalcularConciliacion();
}

// Recalcular conciliación de kilos aprobados vs excluidos
function recalcularConciliacion() {
    let kilosAprobados = 0;
    let kilosExcluidos = 0;
    let filasAprobadas = 0;
    let brutoAprobado = 0;
    let diasAprobados = 0;

    const filas = document.querySelectorAll('#tablaBandeja tbody tr.fila-registro');
    filas.forEach(f => {
        const chk = f.querySelector('.chk-incluir');
        const inputKilo = f.querySelector('.input-kilo');
        const inputDias = f.querySelector('.input-dias-matriz');
        const inputBruto = f.querySelector('[id^="pagoBruto_"]');

        const kilos = parseFloat(inputKilo ? inputKilo.value : 0) || 0;
        const dias  = parseFloat(inputDias ? inputDias.value : 0) || 0;
        const bruto = parseFloat(inputBruto ? inputBruto.value : 0) || 0;

        if (chk && chk.checked) {
            kilosAprobados += kilos;
            diasAprobados  += dias;
            brutoAprobado  += bruto;
            filasAprobadas++;
        } else {
            kilosExcluidos += kilos;
        }
    });

    const fmtAprobados = kilosAprobados.toLocaleString('es-CL', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' kg';
    const fmtExcluidos = kilosExcluidos.toLocaleString('es-CL', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' kg';

    const lblAprob = document.getElementById('lblKilosAprobados');
    if (lblAprob) lblAprob.textContent = fmtAprobados;
    const lblExcl = document.getElementById('lblKilosExcluidos');
    if (lblExcl) lblExcl.textContent = fmtExcluidos;

    const esMatriz = <?= $esMatriz ? 'true' : 'false' ?>;
    const btnAprobar = document.getElementById('btnAprobarLote');
    if (btnAprobar) {
        if (filasAprobadas > 0) {
            btnAprobar.disabled = false;
            if (esMatriz) {
                const fmtBruto = '$' + Math.round(brutoAprobado).toLocaleString('es-CL');
                btnAprobar.innerHTML = `<i class="fas fa-check-double me-2"></i>Aprobar e Importar ${filasAprobadas} Cosechadores (${fmtBruto})`;
            } else {
                btnAprobar.innerHTML = `<i class="fas fa-check-double me-2"></i>Aprobar e Importar ${filasAprobadas} Registros Conciliados (${fmtAprobados})`;
            }
        } else {
            btnAprobar.disabled = true;
            btnAprobar.innerHTML = '<i class="fas fa-ban me-2"></i>Ningún registro seleccionado para importar';
        }
    }
}

function cambiarHojaLibro(nuevaHoja) {
    if (!nuevaHoja) return;
    const inputArchivo = document.getElementById('hiddenNombreDestino');
    const archivo = (inputArchivo && inputArchivo.value) ? inputArchivo.value : "<?= esc($nombreDestino ?? '') ?>";
    const fundoId = document.getElementById('hiddenFundoId') ? document.getElementById('hiddenFundoId').value : 0;
    const fecha = document.getElementById('hiddenFecha') ? document.getElementById('hiddenFecha').value : '';
    window.location.href = `<?= base_url('/cosecha/scan/hoja') ?>?archivo=${encodeURIComponent(archivo)}&hoja=${encodeURIComponent(nuevaHoja)}&fundo_id=${fundoId}&fecha=${fecha}`;
}

// Ejecutar al cargar
document.addEventListener('DOMContentLoaded', () => {
    recalcularConciliacion();
    const form = document.getElementById('formLoteScan');
    if (form) {
        form.addEventListener('submit', () => {
            aprobarEstructuraColumnas();
        });
    }
});
</script>
<?= $this->endSection() ?>
