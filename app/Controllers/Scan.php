<?php

namespace App\Controllers;

use App\Models\FundoModel;
use App\Models\ChoferJefeModel;
use App\Models\TrabajadorModel;
use App\Libraries\PlanillaParser;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de Digitalización y Scan Universal de Terreno
 *
 * Admite tanto planillas fotográficas tomadas en báscula (JPG, PNG, WEBP, PDF)
 * como archivos de hoja de cálculo estructurados (Excel .xlsx, CSV, TSV).
 * Reduce la brecha de compatibilidad al procesar nativamente sin dependencias pesadas.
 *
 * @package App\Controllers
 */
class Scan extends BaseController
{
    public const UPLOADS_PATH = 'uploads/scans/';
    public const ROUTE_SCAN   = '/cosecha/scan';

    /**
     * Muestra la interfaz de captura o subida de imagen/planilla.
     *
     * @return string Vista renderizada con el formulario de escaneo móvil.
     */
    public function index(): string
    {
        $fundoModel  = new FundoModel();
        $choferModel = new ChoferJefeModel();

        $data = [
            'titulo'   => 'Scan & Carga de Planillas de Terreno | ' . (function_exists('brand_name') ? brand_name() : 'ERP Agrícola'),
            'fundos'   => $fundoModel->where('is_active', true)->findAll(),
            'choferes' => $choferModel->where('is_active', true)->findAll()
        ];

        return view('cosecha/scan', $data);
    }

    /**
     * Procesa el archivo o fotografía subida con validación estricta de seguridad
     * y parseo de compatibilidad universal (Excel XLSX, CSV, JPG, PNG, WEBP, PDF).
     *
     * @return string|ResponseInterface Vista de verificación side-by-side o redirección de error.
     */
    public function subir()
    {
        $archivo = $this->request->getFile('foto_planilla');

        $isValid = $archivo && ($archivo->isValid() || (ENVIRONMENT === 'testing' && file_exists($archivo->getTempName())));
        if (! $isValid) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Por favor seleccione o capture un archivo de planilla válido.');
        }

        // Validación de extensión segura (reduce brecha de compatibilidad y bloquea scripts)
        $extension = strtolower($archivo->getClientExtension());
        $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'xlsx', 'csv', 'tsv', 'txt'];

        if (!in_array($extension, $extensionesPermitidas, true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Formato de archivo no permitido (.' . esc($extension) . '). Formatos aceptados: Excel (.xlsx), CSV (.csv), Imagen (.jpg, .png, .webp) o Documento (.pdf).');
        }

        // Límite de tamaño: 15MB
        if ($archivo->getSizeByUnit('mb') > 15) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El archivo supera el tamaño máximo permitido de 15 MB.');
        }

        $fundoId    = (int)($this->request->getPost('fundo_id') ?? 0);
        $choferId   = (int)($this->request->getPost('chofer_id') ?? 0);
        $fechaFaena = (string)($this->request->getPost('fecha') ?? date('Y-m-d'));
        $tipoRango  = (string)($this->request->getPost('tipo_rango') ?? 'unico');
        $fechaDesde = (string)($this->request->getPost('fecha_desde') ?? $fechaFaena);
        $fechaHasta = (string)($this->request->getPost('fecha_hasta') ?? $fechaFaena);
        $excluirDomingos   = $this->request->getPost('excluir_domingos') === '1' || $this->request->getPost('excluir_domingos') === 'true';
        $distribucionRango = (string)($this->request->getPost('distribucion_rango') ?? 'total_repartido');
        $tarifaSugerida    = (float)($this->request->getPost('tarifa_sugerida') ?? 0);
        $modalidadSugerida = (string)($this->request->getPost('modalidad_sugerida') ?? 'auto');

        if ($tipoRango === 'rango' && !empty($fechaDesde)) {
            $fechaFaena = $fechaDesde;
        }

        // Guardar archivo en uploads/scans con nombre aleatorio sanitizado
        $nombreDestino = $archivo->getRandomName();
        $rutaCompleta  = FCPATH . self::UPLOADS_PATH . $nombreDestino;

        if (ENVIRONMENT === 'testing') {
            copy($archivo->getTempName(), $rutaCompleta);
        } else {
            $archivo->move(FCPATH . 'uploads/scans', $nombreDestino);
        }

        // Obtener fundos y trabajadores para contexto y validación de reglas
        $fundoModel      = new FundoModel();
        $fundosDisponibles = $fundoModel->where('is_active', true)->findAll();

        $choferModel     = new ChoferJefeModel();
        $choferesDisponibles = $choferModel->where('is_active', true)->findAll();

        $trabajadorModel = new TrabajadorModel();
        $todosActivos    = $trabajadorModel->getActivosConRelaciones();

        // Si no se seleccionó fundo específico, usar el primero como default sugerido
        if ($fundoId <= 0 && !empty($fundosDisponibles)) {
            $fundoId = (int)$fundosDisponibles[0]['id_fundo'];
        }

        // Contexto para detección de discrepancias y reglas de negocio
        $contexto = [
            'fundo_id'           => $fundoId,
            'chofer_id'          => $choferId,
            'fecha'              => $fechaFaena,
            'tipo_rango'         => $tipoRango,
            'fecha_desde'        => $fechaDesde,
            'fecha_hasta'        => $fechaHasta,
            'excluir_domingos'   => $excluirDomingos,
            'distribucion_rango' => $distribucionRango,
            'tarifa_sugerida'    => $tarifaSugerida,
            'modalidad_sugerida' => $modalidadSugerida,
            'fundosDisponibles'  => $fundosDisponibles
        ];

        try {
            // Invocar el motor de digitalización, clasificación y validación
            $resultadoParse = PlanillaParser::parse($rutaCompleta, $extension, $todosActivos, $contexto);
        } catch (\Exception $e) {
            log_message('error', 'ERROR EN PARSE: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al procesar el archivo: ' . $e->getMessage());
        }

        $esDocumento = in_array($extension, ['xlsx', 'csv', 'tsv', 'txt', 'pdf'], true);

        // Si se detectó un fundo explícito en el documento, ofrecerlo como opción activa
        $fundoEfectivoId = ($resultadoParse['fundo_detectado']) ? (int)$resultadoParse['fundo_detectado']['id_fundo'] : $fundoId;
        $fechaEfectiva   = $resultadoParse['fecha_detectada'] ?: $fechaFaena;

        $data = [
            'titulo'                 => 'Bandeja de Validación y Conciliación · ' . esc($resultadoParse['nombre_tipo_documento']),
            'rutaImagen'             => base_url(self::UPLOADS_PATH . $nombreDestino),
            'nombreDestino'          => $nombreDestino,
            'nombreArchivo'          => $archivo->getClientName(),
            'tipoArchivo'            => $resultadoParse['tipo'],
            'tipoDocumento'          => $resultadoParse['tipo_documento'],
            'nombreTipoDocumento'    => $resultadoParse['nombre_tipo_documento'],
            'confianzaClasificacion' => $resultadoParse['confianza_clasificacion'] ?? 'alta',
            'esDocumento'            => $esDocumento,
            'fundoId'                => $fundoEfectivoId,
            'fundoSugeridoInicial'   => $fundoId,
            'choferId'               => $choferId,
            'fecha'                  => $fechaEfectiva,
            'tipoRango'              => $tipoRango,
            'fechaDesde'             => $fechaDesde,
            'fechaHasta'             => $fechaHasta,
            'excluirDomingos'        => $excluirDomingos,
            'distribucionRango'      => $distribucionRango,
            'tarifaSugerida'         => $tarifaSugerida,
            'modalidadSugerida'      => $modalidadSugerida,
            'fundoDetectado'         => $resultadoParse['fundo_detectado'],
            'fechaDetectada'         => $resultadoParse['fecha_detectada'],
            'discrepancias'          => $resultadoParse['discrepancias_contexto'],
            'filasExtraidas'         => $resultadoParse['filas'],
            'totalKilos'             => $resultadoParse['total_kilos'],
            'totalBruto'             => $resultadoParse['total_bruto'] ?? 0.0,
            'cuadrillaDetectada'     => $resultadoParse['cuadrilla_detectada'] ?? null,
            'rangoFechas'            => $resultadoParse['rango_fechas'] ?? null,
            'transporteCuadrilla'    => $resultadoParse['transporte_cuadrilla'] ?? null,
            'columnasDetectadas'     => $resultadoParse['columnas_detectadas'] ?? [],
            'nombreDestino'          => $nombreDestino,
            'hojasDisponibles'       => $resultadoParse['hojas_disponibles'] ?? [],
            'hojaActiva'             => $resultadoParse['hoja_activa'] ?? '',
            'resultadoParse'         => $resultadoParse,
            'resumen'                => $resultadoParse['resumen_validacion'],
            'mensajes'               => $resultadoParse['mensajes'] ?? [],
            'fundosDisponibles'      => $fundosDisponibles,
            'choferesDisponibles'    => $choferesDisponibles,
            'trabajadoresCatalogo'   => $todosActivos
        ];

        return view('cosecha/verificar_scan', $data);
    }

    /**
     * Re-procesa una hoja específica de un archivo Excel multi-hoja previamente cargado.
     */
    public function cambiarHoja()
    {
        $nombreDestino = basename((string)($this->request->getGet('archivo') ?? ''));
        $hojaSolicitada = (string)($this->request->getGet('hoja') ?? '');

        if (empty($nombreDestino)) {
            return redirect()->to(self::ROUTE_SCAN)->with('error', 'No se especificó ningún archivo para procesar.');
        }

        $rutaCompleta = FCPATH . self::UPLOADS_PATH . $nombreDestino;
        if (!file_exists($rutaCompleta)) {
            return redirect()->to(self::ROUTE_SCAN)->with('error', 'El archivo solicitado ya no está disponible en la sesión temporal.');
        }

        $extension = strtolower(pathinfo($rutaCompleta, PATHINFO_EXTENSION));

        $fundoId = (int)($this->request->getGet('fundo_id') ?? 0);
        $choferId = (int)($this->request->getGet('chofer_id') ?? 0);
        $fechaFaena = (string)($this->request->getGet('fecha') ?? date('Y-m-d'));
        $tipoRango  = (string)($this->request->getGet('tipo_rango') ?? 'unico');
        $fechaDesde = (string)($this->request->getGet('fecha_desde') ?? $fechaFaena);
        $fechaHasta = (string)($this->request->getGet('fecha_hasta') ?? $fechaFaena);
        $excluirDomingos   = $this->request->getGet('excluir_domingos') === '1' || $this->request->getGet('excluir_domingos') === 'true';
        $distribucionRango = (string)($this->request->getGet('distribucion_rango') ?? 'total_repartido');
        $tarifaSugerida    = (float)($this->request->getGet('tarifa_sugerida') ?? 0);
        $modalidadSugerida = (string)($this->request->getGet('modalidad_sugerida') ?? 'auto');

        if ($tipoRango === 'rango' && !empty($fechaDesde)) {
            $fechaFaena = $fechaDesde;
        }

        $fundoModel = new FundoModel();
        $fundosDisponibles = $fundoModel->where('is_active', true)->findAll();

        $choferModel = new ChoferJefeModel();
        $choferesDisponibles = $choferModel->where('is_active', true)->findAll();

        $trabajadorModel = new TrabajadorModel();
        $todosActivos = $trabajadorModel->getActivosConRelaciones();

        if ($fundoId <= 0 && !empty($fundosDisponibles)) {
            $fundoId = (int)$fundosDisponibles[0]['id_fundo'];
        }

        $mapeo = [];
        if ($this->request->getGet('col_rut')) $mapeo['rut'] = (string)$this->request->getGet('col_rut');
        if ($this->request->getGet('col_nombre')) $mapeo['nombre'] = (string)$this->request->getGet('col_nombre');
        if ($this->request->getGet('col_kilos')) $mapeo['kilos'] = (string)$this->request->getGet('col_kilos');

        $contexto = [
            'fundo_id'           => $fundoId,
            'chofer_id'          => $choferId,
            'fecha'              => $fechaFaena,
            'tipo_rango'         => $tipoRango,
            'fecha_desde'        => $fechaDesde,
            'fecha_hasta'        => $fechaHasta,
            'excluir_domingos'   => $excluirDomingos,
            'distribucion_rango' => $distribucionRango,
            'tarifa_sugerida'    => $tarifaSugerida,
            'modalidad_sugerida' => $modalidadSugerida,
            'fundosDisponibles'  => $fundosDisponibles,
            'hoja_seleccionada'  => $hojaSolicitada,
            'mapeo_columnas'     => $mapeo
        ];

        try {
            $resultadoParse = PlanillaParser::parse($rutaCompleta, $extension, $todosActivos, $contexto);
        } catch (\Exception $e) {
            log_message('error', 'ERROR EN CAMBIO DE HOJA: ' . $e->getMessage());
            return redirect()->to(self::ROUTE_SCAN)->with('error', 'Error al procesar la hoja seleccionada: ' . $e->getMessage());
        }

        $esDocumento = in_array($extension, ['xlsx', 'csv', 'tsv', 'txt', 'pdf'], true);
        $fundoEfectivoId = ($resultadoParse['fundo_detectado']) ? (int)$resultadoParse['fundo_detectado']['id_fundo'] : $fundoId;
        $fechaEfectiva   = $resultadoParse['fecha_detectada'] ?: $fechaFaena;

        $data = [
            'titulo'                 => 'Bandeja de Validación y Conciliación · ' . esc($resultadoParse['nombre_tipo_documento']),
            'rutaImagen'             => base_url(self::UPLOADS_PATH . $nombreDestino),
            'nombreDestino'          => $nombreDestino,
            'nombreArchivo'          => $nombreDestino,
            'tipoArchivo'            => $resultadoParse['tipo'],
            'tipoDocumento'          => $resultadoParse['tipo_documento'],
            'nombreTipoDocumento'    => $resultadoParse['nombre_tipo_documento'],
            'confianzaClasificacion' => $resultadoParse['confianza_clasificacion'] ?? 'alta',
            'esDocumento'            => $esDocumento,
            'fundoId'                => $fundoEfectivoId,
            'fundoSugeridoInicial'   => $fundoId,
            'choferId'               => $choferId,
            'fecha'                  => $fechaEfectiva,
            'tipoRango'              => $tipoRango,
            'fechaDesde'             => $fechaDesde,
            'fechaHasta'             => $fechaHasta,
            'excluirDomingos'        => $excluirDomingos,
            'distribucionRango'      => $distribucionRango,
            'tarifaSugerida'         => $tarifaSugerida,
            'modalidadSugerida'      => $modalidadSugerida,
            'fundoDetectado'         => $resultadoParse['fundo_detectado'],
            'fechaDetectada'         => $resultadoParse['fecha_detectada'],
            'discrepancias'          => $resultadoParse['discrepancias_contexto'],
            'filasExtraidas'         => $resultadoParse['filas'],
            'totalKilos'             => $resultadoParse['total_kilos'],
            'totalBruto'             => $resultadoParse['total_bruto'] ?? 0.0,
            'cuadrillaDetectada'     => $resultadoParse['cuadrilla_detectada'] ?? null,
            'rangoFechas'            => $resultadoParse['rango_fechas'] ?? null,
            'transporteCuadrilla'    => $resultadoParse['transporte_cuadrilla'] ?? null,
            'columnasDetectadas'     => $resultadoParse['columnas_detectadas'] ?? [],
            'hojasDisponibles'       => $resultadoParse['hojas_disponibles'] ?? [],
            'hojaActiva'             => $resultadoParse['hoja_activa'] ?? '',
            'resultadoParse'         => $resultadoParse,
            'resumen'                => $resultadoParse['resumen_validacion'],
            'mensajes'               => $resultadoParse['mensajes'] ?? [],
            'fundosDisponibles'      => $fundosDisponibles,
            'choferesDisponibles'    => $choferesDisponibles,
            'trabajadoresCatalogo'   => $todosActivos
        ];

        return view('cosecha/verificar_scan', $data);
    }
}
