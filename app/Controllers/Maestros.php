<?php

namespace App\Controllers;

use App\Models\TrabajadorModel;
use App\Models\ChoferJefeModel;
use App\Models\CuadrillaModel;
use App\Models\FundoModel;
use App\Models\FurgonModel;
use App\Models\AdelantoModel;
use App\Models\AuditoriaLogModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de Maestros y Parámetros del Sistema
 *
 * Administra los catálogos y entidades maestras del ERP:
 * - Cosechadores / Trabajadores con validación de RUT Módulo 11.
 * - Choferes y Jefes de Cuadrilla (Llave única operativa).
 * - Cuadrillas agrícolas de terreno.
 * - Furgones y capacidad de transporte físico.
 * - Fundos / Predios y tarifas de faena.
 * - Registro y control de anticipos y vales de dinero.
 *
 * @package App\Controllers
 */
class Maestros extends BaseController
{
    public const ROUTE_TRABAJADORES = '/maestros/trabajadores';
    public const ROUTE_CHOFERES     = '/maestros/choferes';
    public const ROUTE_CUADRILLAS   = '/maestros/cuadrillas';
    public const ROUTE_FURGONES     = '/maestros/furgones';
    public const ROUTE_ADELANTOS    = '/maestros/adelantos';
    public const MODALIDAD_KILO     = 'Por kilo';

    // =========================================================================
    // SECCIÓN: TRABAJADORES (COSECHADORES)
    // =========================================================================

    /**
     * Muestra el catálogo de trabajadores y formulario de registro.
     *
     * @return string Vista renderizada con listado de trabajadores activos.
     */
    public function trabajadores(): string
    {
        $model = new TrabajadorModel();
        $cuadrillaModel = new CuadrillaModel();
        $choferModel = new ChoferJefeModel();

        $data = [
            'titulo'       => 'Maestro de Trabajadores (Cosechadores) | ' . (function_exists('brand_name') ? brand_name() : 'ERP Agrícola'),
            'trabajadores' => $model->getActivosConRelaciones(),
            'cuadrillas'   => $cuadrillaModel->where('is_active', true)->findAll(),
            'choferes'     => $choferModel->getChoferesConResumen()
        ];

        return view('maestros/trabajadores', $data);
    }

    /**
     * Valida y almacena un nuevo trabajador cosechador o alta rápida de Chofer/Cuadrilla (Opción C).
     * Aplica la regla de negocio crítica: algoritmo oficial Módulo 11 para RUT chileno.
     *
     * @return ResponseInterface Redirección con mensaje de éxito o retorno con error.
     */
    public function guardarTrabajador(): ResponseInterface
    {
        $rutRaw = (string)$this->request->getPost('rut');
        $nombreRaw = (string)$this->request->getPost('nombre_completo');
        $telefonoRaw = (string)$this->request->getPost('telefono');
        $esChofer = (bool)$this->request->getPost('es_chofer');

        // Sanitización estricta de nombre (evita inyecciones y caracteres de control)
        $nombre = TrabajadorModel::sanitizarCadena($nombreRaw, 100);
        if ($nombre === '') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El nombre completo del cosechador no puede estar vacío.');
        }

        // Validación estricta de RUT chileno (Módulo 11)
        if (!TrabajadorModel::validarRutChileno($rutRaw)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El RUT ingresado (' . esc($rutRaw) . ') no es válido según el algoritmo oficial Módulo 11.');
        }

        // Normalización canónica estandarizada (XX.XXX.XXX-X y +56 9 XXXX XXXX)
        $rut = TrabajadorModel::formatearRutChileno($rutRaw);
        $telefono = TrabajadorModel::formatearTelefonoChileno($telefonoRaw);

        $db = \Config\Database::connect();
        $db->transStart();

        $choferModel = new ChoferJefeModel();
        $cuadrillaModel = new CuadrillaModel();
        $furgonModel = new FurgonModel();
        $trabajadorModel = new TrabajadorModel();

        // FLUJO ELEVADO: Si se indica que es Chofer / Jefe de Cuadrilla (Opción C)
        if ($esChofer) {
            $rolActual = (string)session()->get('rol');
            if (!in_array($rolActual, ['ADMIN_TECNICO', 'admin'], true)) {
                $db->transRollback();
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Acceso denegado: Solo el Administrador Técnico posee permisos para crear Choferes, Cuadrillas o Furgones.');
            }

            // 1. Crear o recuperar Chofer / Jefe de Cuadrilla (transporte liberado, tarifa 0.0)
            $choferExistente = $choferModel->where('rut', $rut)->orWhere('rut', $rutRaw)->first();
            $tarifa = 0.0;

            if ($choferExistente) {
                $choferId = (int)$choferExistente['id_chofer'];
                $choferModel->update($choferId, [
                    'rut'      => $rut,
                    'telefono' => $telefono ?: $choferExistente['telefono']
                ]);
            } else {
                $choferModel->insert([
                    'rut'                       => $rut,
                    'nombre_completo'           => $nombre,
                    'telefono'                  => $telefono ?: null,
                    'tarifa_transporte_defecto' => $tarifa,
                    'is_active'                 => true
                ]);
                $choferId = (int)$choferModel->getInsertID();
                AuditoriaLogModel::log('choferes_jefes', $choferId, 'INSERT', null, [
                    'rut' => $rut, 'nombre' => $nombre, 'origen' => 'alta_rapida_cosechador'
                ]);
            }

            // 2. Crear Cuadrilla automática asignada a este chofer
            $cuadrillaExistente = $cuadrillaModel->where('jefe_chofer_id', $choferId)->first();
            if ($cuadrillaExistente) {
                $cuadrillaId = (int)$cuadrillaExistente['id_cuadrilla'];
            } else {
                $nombreCuadrilla = 'Cuadrilla ' . $nombre;
                $cuadrillaModel->insert([
                    'nombre_cuadrilla' => $nombreCuadrilla,
                    'jefe_chofer_id'   => $choferId,
                    'is_active'        => true
                ]);
                $cuadrillaId = (int)$cuadrillaModel->getInsertID();
                AuditoriaLogModel::log('cuadrillas', $cuadrillaId, 'INSERT', null, [
                    'nombre_cuadrilla' => $nombreCuadrilla, 'jefe_chofer_id' => $choferId
                ]);
            }

            // 3. Crear Furgón si se indicó patente
            $patente = strtoupper(trim((string)$this->request->getPost('patente_furgon')));
            if ($patente !== '') {
                $furgonExistente = $furgonModel->where('patente', $patente)->first();
                if ($furgonExistente) {
                    $furgonModel->update($furgonExistente['id_furgon'], [
                        'chofer_habitual_id' => $choferId
                    ]);
                } else {
                    $furgonModel->insert([
                        'patente'             => $patente,
                        'marca_modelo'        => 'Furgón ' . $patente,
                        'capacidad_pasajeros' => 15,
                        'chofer_habitual_id'  => $choferId,
                        'is_active'           => true
                    ]);
                    $newFurgonId = (int)$furgonModel->getInsertID();
                    AuditoriaLogModel::log('furgones', $newFurgonId, 'INSERT', null, [
                        'patente' => $patente, 'chofer_habitual_id' => $choferId
                    ]);
                }
            }

            // 4. Determinar si este chofer también cosecha en terreno
            $tambienCosecha = ($this->request->getPost('tambien_cosecha') === '1');
            if ($tambienCosecha) {
                $trabajadorExistente = $trabajadorModel->where('rut', $rut)->orWhere('rut', $rutRaw)->first();
                $payload = [
                    'rut'                   => $rut,
                    'nombre_completo'       => $nombre,
                    'telefono'              => $telefono ?: null,
                    'cuadrilla_habitual_id' => $cuadrillaId,
                    'chofer_habitual_id'    => $choferId,
                    'modalidad_habitual'    => $this->request->getPost('modalidad_habitual') ?? self::MODALIDAD_KILO,
                    'is_active'             => true
                ];

                if ($trabajadorExistente) {
                    $trabajadorModel->update($trabajadorExistente['id_trabajador'], $payload);
                    $newId = (int)$trabajadorExistente['id_trabajador'];
                } else {
                    $trabajadorModel->insert($payload);
                    $newId = (int)$trabajadorModel->getInsertID();
                }

                AuditoriaLogModel::log('trabajadores', $newId, 'INSERT', null, $payload);
                $db->transComplete();

                if ($db->transStatus() === false) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Error al registrar el chofer y cosechador en la base de datos.');
                }

                return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
                    ->with('success', "Se registró a {$nombre} como Chofer/Jefe de su cuadrilla y furgón, y quedó activo como Cosechador para registrar sus pesajes.");
            } else {
                $db->transComplete();

                if ($db->transStatus() === false) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Error al registrar el chofer y su cuadrilla en la base de datos.');
                }

                return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
                    ->with('success', "Se registró a {$nombre} exitosamente como Chofer y Jefe de Cuadrilla. Ya está disponible en la lista para asignarle cosechadores.");
            }
        }

        // FLUJO TRADICIONAL: Cosechador habitual
        $cuadrillaId = $this->request->getPost('cuadrilla_habitual_id') ?: null;
        $choferId = $this->request->getPost('chofer_habitual_id') ?: null;

        // Auto-sincronización: si seleccionó cuadrilla pero no chofer, heredar chofer de la cuadrilla
        if ($cuadrillaId && !$choferId) {
            $cuad = $cuadrillaModel->find($cuadrillaId);
            if ($cuad && !empty($cuad['jefe_chofer_id'])) {
                $choferId = $cuad['jefe_chofer_id'];
            }
        }

        // Auto-sincronización: si seleccionó chofer pero no cuadrilla, heredar cuadrilla del chofer
        if ($choferId && !$cuadrillaId) {
            $cuad = $cuadrillaModel->where('jefe_chofer_id', $choferId)->first();
            if ($cuad) {
                $cuadrillaId = $cuad['id_cuadrilla'];
            } else {
                $chData = $choferModel->find($choferId);
                if ($chData) {
                    $nombreCuad = 'Cuadrilla ' . $chData['nombre_completo'];
                    $cuadrillaModel->insert([
                        'nombre_cuadrilla' => $nombreCuad,
                        'jefe_chofer_id'   => $choferId,
                        'is_active'        => true
                    ]);
                    $cuadrillaId = (int)$cuadrillaModel->getInsertID();
                }
            }
        }

        $payload = [
            'rut'                   => $rut,
            'nombre_completo'       => $nombre,
            'telefono'              => $telefono ?: null,
            'cuadrilla_habitual_id' => $cuadrillaId,
            'chofer_habitual_id'    => $choferId,
            'modalidad_habitual'    => $this->request->getPost('modalidad_habitual') ?? self::MODALIDAD_KILO,
            'is_active'             => true
        ];

        $trabajadorExistente = $trabajadorModel->where('rut', $rut)->orWhere('rut', $rutRaw)->first();
        if ($trabajadorExistente) {
            $trabajadorModel->update($trabajadorExistente['id_trabajador'], $payload);
            $newId = (int)$trabajadorExistente['id_trabajador'];
            AuditoriaLogModel::log('trabajadores', $newId, 'UPDATE', null, $payload);
            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Error al actualizar los datos del cosechador en la base de datos.');
            }

            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
                ->with('success', "Datos del cosechador {$nombre} actualizados exitosamente.");
        }

        $trabajadorModel->insert($payload);
        $newId = (int)$trabajadorModel->getInsertID();

        AuditoriaLogModel::log('trabajadores', $newId, 'INSERT', null, $payload);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al registrar el cosechador en la base de datos.');
        }

        return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
            ->with('success', "Cosechador {$nombre} registrado exitosamente.");
    }

    /**
     * Actualiza los datos de un cosechador/trabajador existente.
     *
     * @param int $id Identificador del trabajador
     * @return ResponseInterface
     */
    public function editarTrabajador(int $id): ResponseInterface
    {
        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->find($id);
        if (!$trabajador) {
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('error', 'Cosechador no encontrado.');
        }

        $rutRaw = (string)$this->request->getPost('rut');
        $nombreRaw = (string)$this->request->getPost('nombre_completo');
        $telefonoRaw = (string)$this->request->getPost('telefono');
        $cuadrillaId = $this->request->getPost('cuadrilla_habitual_id') ?: null;
        $choferId = $this->request->getPost('chofer_habitual_id') ?: null;
        $modalidad = (string)($this->request->getPost('modalidad_habitual') ?? self::MODALIDAD_KILO);
        $isActive = ($this->request->getPost('is_active') === '1' || $this->request->getPost('is_active') === 'true');

        $nombre = TrabajadorModel::sanitizarCadena($nombreRaw, 100);
        if ($nombre === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre completo no puede estar vacío.');
        }

        if (!TrabajadorModel::validarRutChileno($rutRaw)) {
            return redirect()->back()->withInput()->with('error', 'El RUT ingresado (' . esc($rutRaw) . ') no es válido según Módulo 11.');
        }

        $rut = TrabajadorModel::formatearRutChileno($rutRaw);
        $telefono = TrabajadorModel::formatearTelefonoChileno($telefonoRaw);

        // Verificar que el RUT no pertenezca a otro trabajador
        $existente = $trabajadorModel->where('rut', $rut)->where('id_trabajador !=', $id)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "El RUT {$rut} ya está registrado en otro cosechador.");
        }

        // Auto-sincronización Cuadrilla <-> Chofer
        $cuadrillaModel = new CuadrillaModel();
        if ($cuadrillaId && !$choferId) {
            $cuad = $cuadrillaModel->find($cuadrillaId);
            if ($cuad && !empty($cuad['jefe_chofer_id'])) {
                $choferId = $cuad['jefe_chofer_id'];
            }
        }
        if ($choferId && !$cuadrillaId) {
            $cuad = $cuadrillaModel->where('jefe_chofer_id', $choferId)->first();
            if ($cuad) {
                $cuadrillaId = $cuad['id_cuadrilla'];
            } else {
                $chData = (new ChoferJefeModel())->find($choferId);
                if ($chData) {
                    $nombreCuad = 'Cuadrilla ' . $chData['nombre_completo'];
                    $cuadrillaModel->insert([
                        'nombre_cuadrilla' => $nombreCuad,
                        'jefe_chofer_id'   => $choferId,
                        'is_active'        => true
                    ]);
                    $cuadrillaId = (int)$cuadrillaModel->getInsertID();
                }
            }
        }

        $payload = [
            'rut'                   => $rut,
            'nombre_completo'       => $nombre,
            'telefono'              => $telefono ?: null,
            'cuadrilla_habitual_id' => $cuadrillaId ? (int)$cuadrillaId : null,
            'chofer_habitual_id'    => $choferId ? (int)$choferId : null,
            'modalidad_habitual'    => $modalidad,
            'is_active'             => $isActive
        ];

        $trabajadorModel->update($id, $payload);
        AuditoriaLogModel::log('trabajadores', $id, 'UPDATE', $trabajador, $payload);

        return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('success', "Cosechador {$nombre} actualizado exitosamente.");
    }

    /**
     * Elimina físicamente o desactiva a un trabajador según su historial operativo.
     *
     * @param int $id Identificador del trabajador
     * @return ResponseInterface
     */
    public function eliminarTrabajador(int $id): ResponseInterface
    {
        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->find($id);
        if (!$trabajador) {
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('error', 'Cosechador no encontrado.');
        }

        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;

        // Soft Delete: marcar como inactivo en la base de datos sin borrar físicamente
        $trabajadorModel->update($id, ['is_active' => false]);
        AuditoriaLogModel::log(
            'trabajadores',
            $id,
            'DEACTIVATE',
            $trabajador,
            ['is_active' => false],
            $usuarioId
        );

        return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
            ->with('success', "Cosechador '{$trabajador['nombre_completo']}' eliminado correctamente (resguardado en base de datos para trazabilidad y auditoría).");
    }

    /**
     * Alterna de forma ágil el rol de Chofer / Conductor de un cosechador desde la tabla maestra.
     *
     * @param int $id Identificador del trabajador
     * @return ResponseInterface Redirección con mensaje flash
     */
    public function toggleChofer(int $id): ResponseInterface
    {
        $trabajadorModel = new TrabajadorModel();
        try {
            $resultado = $trabajadorModel->toggleEstadoChofer($id);
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('success', $resultado['mensaje']);
        } catch (\Throwable $e) {
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('error', 'Error al cambiar estado de chofer: ' . $e->getMessage());
        }
    }

    /**
     * Asigna masivamente un grupo de cosechadores a un Chofer y su Cuadrilla.
     *
     * @return ResponseInterface Redirección con mensaje flash
     */
    public function asignarChoferMasivo(): ResponseInterface
    {
        $trabajadorIds = (array)$this->request->getPost('trabajador_ids');
        $choferId = (int)$this->request->getPost('chofer_id');

        if (empty($trabajadorIds)) {
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('error', 'Debe seleccionar al menos un cosechador para asignar.');
        }

        $trabajadorModel = new TrabajadorModel();
        $afectados = $trabajadorModel->asignarChoferMasivo($trabajadorIds, $choferId);

        $choferModel = new ChoferJefeModel();
        $nombreChofer = 'Sin chofer / Desvinculados';
        if ($choferId > 0) {
            $ch = $choferModel->find($choferId);
            $nombreChofer = $ch ? $ch['nombre_completo'] : 'Chofer #' . $choferId;
        }

        AuditoriaLogModel::log('trabajadores', 0, 'UPDATE', null, [
            'accion_detalle'     => 'asignar_chofer_masivo',
            'chofer_id'          => $choferId,
            'nombre_chofer'      => $nombreChofer,
            'total_actualizados' => $afectados
        ]);

        return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
            ->with('success', "Se asignaron {$afectados} cosechadores exitosamente a {$nombreChofer}.");
    }

    /**
     * Eliminación masiva de cosechadores seleccionados mediante Soft Delete.
     * Permite seleccionar múltiples trabajadores y desactivarlos en lote sin destruir la integridad contable.
     *
     * @return ResponseInterface Redirección con mensaje flash
     */
    public function eliminarTrabajadoresMasivo(): ResponseInterface
    {
        $usuarioId = session()->get('usuario_id') ? (int)session()->get('usuario_id') : null;
        $trabajadorIds = (array)$this->request->getPost('trabajador_ids');

        if (empty($trabajadorIds)) {
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))->with('error', 'Debe seleccionar al menos un cosechador para eliminar.');
        }

        $trabajadorModel = new TrabajadorModel();
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $totalEliminados = 0;
            foreach ($trabajadorIds as $idStr) {
                $id = (int)$idStr;
                if ($id <= 0) continue;

                $trabajador = $trabajadorModel->find($id);
                if (!$trabajador) continue;

                // Desactivar mediante soft-delete para no romper integridad histórica
                $trabajadorModel->update($id, ['is_active' => false]);
                AuditoriaLogModel::log(
                    'trabajadores',
                    $id,
                    'DEACTIVATE',
                    $trabajador,
                    ['is_active' => false],
                    $usuarioId
                );
                $totalEliminados++;
            }

            $db->transCommit();

            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
                ->with('success', "Se eliminaron {$totalEliminados} cosechadores exitosamente (resguardados en base de datos para trazabilidad y auditoría).");

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(base_url(self::ROUTE_TRABAJADORES))
                ->with('error', 'Error al procesar la eliminación masiva de cosechadores: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // SECCIÓN: CHOFERES / JEFES DE CUADRILLA
    // =========================================================================

    /**
     * Muestra el catálogo de Choferes / Jefes de Cuadrilla.
     * Representa la llave única operativa (traslado, furgón y supervisión).
     *
     * @return string Vista renderizada con choferes y conteo de pasajeros.
     */
    public function choferes(): string
    {
        $model = new ChoferJefeModel();
        $data = [
            'titulo'   => 'Maestro de Choferes / Jefes de Cuadrilla (Llave Única)',
            'choferes' => $model->getChoferesConResumen()
        ];

        return view('maestros/choferes', $data);
    }

    /**
     * Registra un nuevo Chofer / Jefe de Cuadrilla independiente.
     */
    public function guardarChofer(): ResponseInterface
    {
        $rutRaw = (string)$this->request->getPost('rut');
        $nombreRaw = (string)$this->request->getPost('nombre_completo');
        $telefonoRaw = (string)$this->request->getPost('telefono');
        $nombre = TrabajadorModel::sanitizarCadena($nombreRaw, 100);
        if ($nombre === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre completo del chofer es obligatorio.');
        }

        if (!TrabajadorModel::validarRutChileno($rutRaw)) {
            return redirect()->back()->withInput()->with('error', 'El RUT ingresado (' . esc($rutRaw) . ') no es válido según Módulo 11.');
        }

        $rut = TrabajadorModel::formatearRutChileno($rutRaw);
        $telefono = TrabajadorModel::formatearTelefonoChileno($telefonoRaw);

        $choferModel = new ChoferJefeModel();
        $existente = $choferModel->where('rut', $rut)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "El chofer con RUT {$rut} ya se encuentra registrado.");
        }

        $payload = [
            'rut'                       => $rut,
            'nombre_completo'           => $nombre,
            'telefono'                  => $telefono ?: null,
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => true
        ];

        $choferModel->insert($payload);
        $newId = (int)$choferModel->getInsertID();
        AuditoriaLogModel::log('choferes_jefes', $newId, 'INSERT', null, $payload);

        return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('success', "Chofer {$nombre} registrado exitosamente.");
    }

    /**
     * Actualiza un Chofer / Jefe de Cuadrilla existente.
     */
    public function editarChofer(int $id): ResponseInterface
    {
        $choferModel = new ChoferJefeModel();
        $chofer = $choferModel->find($id);
        if (!$chofer) {
            return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('error', 'Chofer no encontrado.');
        }

        $rutRaw = (string)$this->request->getPost('rut');
        $nombreRaw = (string)$this->request->getPost('nombre_completo');
        $telefonoRaw = (string)$this->request->getPost('telefono');
        $tarifa = (float)($this->request->getPost('tarifa_transporte_defecto') ?? 0);
        $isActive = ($this->request->getPost('is_active') === '1' || $this->request->getPost('is_active') === 'true');

        $nombre = TrabajadorModel::sanitizarCadena($nombreRaw, 100);
        if ($nombre === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre completo del chofer es obligatorio.');
        }

        if (!TrabajadorModel::validarRutChileno($rutRaw)) {
            return redirect()->back()->withInput()->with('error', 'El RUT ingresado (' . esc($rutRaw) . ') no es válido según Módulo 11.');
        }

        $rut = TrabajadorModel::formatearRutChileno($rutRaw);
        $telefono = TrabajadorModel::formatearTelefonoChileno($telefonoRaw);

        $existente = $choferModel->where('rut', $rut)->where('id_chofer !=', $id)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "El RUT {$rut} ya está registrado en otro chofer.");
        }

        $payload = [
            'rut'                       => $rut,
            'nombre_completo'           => $nombre,
            'telefono'                  => $telefono ?: null,
            'tarifa_transporte_defecto' => 0.0,
            'is_active'                 => $isActive
        ];

        $choferModel->update($id, $payload);
        AuditoriaLogModel::log('choferes_jefes', $id, 'UPDATE', $chofer, $payload);

        return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('success', "Chofer {$nombre} actualizado exitosamente.");
    }

    /**
     * Elimina físicamente o desactiva a un chofer protegiendo integridad referencial.
     */
    public function eliminarChofer(int $id): ResponseInterface
    {
        $choferModel = new ChoferJefeModel();
        $chofer = $choferModel->find($id);
        if (!$chofer) {
            return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('error', 'Chofer no encontrado.');
        }

        $db = \Config\Database::connect();
        $tieneCuadrillas   = $db->table('cuadrillas')->where('jefe_chofer_id', $id)->countAllResults();
        $tieneFurgones     = $db->table('furgones')->where('chofer_habitual_id', $id)->countAllResults();
        $tieneTrabajadores = $db->table('trabajadores')->where('chofer_habitual_id', $id)->countAllResults();
        $tieneCosechas     = $db->table('cosecha_registros')->where('chofer_id', $id)->countAllResults();

        if ($tieneCuadrillas > 0 || $tieneFurgones > 0 || $tieneTrabajadores > 0 || $tieneCosechas > 0) {
            $choferModel->update($id, ['is_active' => false]);
            AuditoriaLogModel::log('choferes_jefes', $id, 'DEACTIVATE', ['is_active' => $chofer['is_active']], ['is_active' => false, 'motivo' => 'Eliminación con dependencias']);

            return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('info', "El chofer registra dependencias operativas ({$tieneCuadrillas} cuadrillas, {$tieneTrabajadores} cosechadores, {$tieneCosechas} pesajes). Se desactivó para resguardar la consistencia.");
        }

        $choferModel->delete($id);
        AuditoriaLogModel::log('choferes_jefes', $id, 'DELETE', $chofer, null);

        return redirect()->to(base_url(self::ROUTE_CHOFERES))->with('success', "Chofer '{$chofer['nombre_completo']}' eliminado exitosamente.");
    }

    // =========================================================================
    // SECCIÓN: CUADRILLAS AGRÍCOLAS
    // =========================================================================

    /**
     * Muestra las cuadrillas y su jefe a cargo.
     *
     * @return string Vista renderizada con cuadrillas y cantidad de cosechadores.
     */
    public function cuadrillas(): string
    {
        $model = new CuadrillaModel();
        $choferModel = new ChoferJefeModel();

        $data = [
            'titulo'     => 'Maestro de Cuadrillas Agrícolas',
            'cuadrillas' => $model->getCuadrillasConJefe(),
            'choferes'   => $choferModel->where('is_active', true)->orderBy('nombre_completo', 'ASC')->findAll()
        ];

        return view('maestros/cuadrillas', $data);
    }

    /**
     * Registra una nueva Cuadrilla agrícola.
     */
    public function guardarCuadrilla(): ResponseInterface
    {
        $nombreCuadrilla = TrabajadorModel::sanitizarCadena((string)$this->request->getPost('nombre_cuadrilla'), 100);
        $jefeChoferId = (int)$this->request->getPost('jefe_chofer_id');

        if ($nombreCuadrilla === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre de la cuadrilla es obligatorio.');
        }

        if ($jefeChoferId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Debe asignar un Jefe de Cuadrilla (Chofer).');
        }

        $cuadrillaModel = new CuadrillaModel();
        $payload = [
            'nombre_cuadrilla' => $nombreCuadrilla,
            'jefe_chofer_id'   => $jefeChoferId,
            'is_active'        => true
        ];

        $cuadrillaModel->insert($payload);
        $newId = (int)$cuadrillaModel->getInsertID();
        AuditoriaLogModel::log('cuadrillas', $newId, 'INSERT', null, $payload);

        return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('success', "Cuadrilla {$nombreCuadrilla} creada exitosamente.");
    }

    /**
     * Actualiza una cuadrilla existente.
     */
    public function editarCuadrilla(int $id): ResponseInterface
    {
        $cuadrillaModel = new CuadrillaModel();
        $cuadrilla = $cuadrillaModel->find($id);
        if (!$cuadrilla) {
            return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('error', 'Cuadrilla no encontrada.');
        }

        $nombreCuadrilla = TrabajadorModel::sanitizarCadena((string)$this->request->getPost('nombre_cuadrilla'), 100);
        $jefeChoferId = (int)$this->request->getPost('jefe_chofer_id');
        $isActive = ($this->request->getPost('is_active') === '1' || $this->request->getPost('is_active') === 'true');

        if ($nombreCuadrilla === '') {
            return redirect()->back()->withInput()->with('error', 'El nombre de la cuadrilla es obligatorio.');
        }

        if ($jefeChoferId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Debe asignar un Jefe de Cuadrilla (Chofer).');
        }

        $payload = [
            'nombre_cuadrilla' => $nombreCuadrilla,
            'jefe_chofer_id'   => $jefeChoferId,
            'is_active'        => $isActive
        ];

        $cuadrillaModel->update($id, $payload);
        AuditoriaLogModel::log('cuadrillas', $id, 'UPDATE', $cuadrilla, $payload);

        return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('success', "Cuadrilla {$nombreCuadrilla} actualizada exitosamente.");
    }

    /**
     * Elimina físicamente o desactiva una cuadrilla.
     */
    public function eliminarCuadrilla(int $id): ResponseInterface
    {
        $cuadrillaModel = new CuadrillaModel();
        $cuadrilla = $cuadrillaModel->find($id);
        if (!$cuadrilla) {
            return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('error', 'Cuadrilla no encontrada.');
        }

        $db = \Config\Database::connect();
        $tieneTrabajadores = $db->table('trabajadores')->where('cuadrilla_habitual_id', $id)->countAllResults();
        $tieneCosechas     = $db->table('cosecha_registros')->where('cuadrilla_id', $id)->countAllResults();

        if ($tieneTrabajadores > 0 || $tieneCosechas > 0) {
            $cuadrillaModel->update($id, ['is_active' => false]);
            AuditoriaLogModel::log('cuadrillas', $id, 'DEACTIVATE', ['is_active' => $cuadrilla['is_active']], ['is_active' => false]);

            return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('info', "La cuadrilla tiene cosechadores o cosechas asociadas. Se desactivó para preservar el historial.");
        }

        $cuadrillaModel->delete($id);
        AuditoriaLogModel::log('cuadrillas', $id, 'DELETE', $cuadrilla, null);

        return redirect()->to(base_url(self::ROUTE_CUADRILLAS))->with('success', "Cuadrilla '{$cuadrilla['nombre_cuadrilla']}' eliminada exitosamente.");
    }

    // =========================================================================
    // SECCIÓN: FURGONES DE TRANSPORTE
    // =========================================================================

    /**
     * Muestra el catálogo de vehículos físicos y su asignación a choferes.
     *
     * @return string Vista renderizada con listado de furgones y capacidades.
     */
    public function furgones(): string
    {
        $model = new FurgonModel();
        $choferModel = new ChoferJefeModel();

        $data = [
            'titulo'   => 'Maestro de Furgones de Transporte | ' . (function_exists('brand_name') ? brand_name() : 'ERP Agrícola'),
            'furgones' => $model->getFurgonesConChofer(),
            'choferes' => $choferModel->where('is_active', true)->orderBy('nombre_completo', 'ASC')->findAll()
        ];

        return view('maestros/furgones', $data);
    }

    /**
     * Registra un nuevo vehículo / furgón de transporte.
     */
    public function guardarFurgon(): ResponseInterface
    {
        $patente = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$this->request->getPost('patente')));
        $modelo = TrabajadorModel::sanitizarCadena((string)$this->request->getPost('marca_modelo'), 100);
        $capacidad = (int)($this->request->getPost('capacidad_pasajeros') ?: 999);
        $choferId = $this->request->getPost('chofer_habitual_id') ?: null;

        if ($patente === '') {
            return redirect()->back()->withInput()->with('error', 'La patente del furgón es obligatoria.');
        }

        $furgonModel = new FurgonModel();
        $existente = $furgonModel->where('patente', $patente)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "La patente {$patente} ya se encuentra registrada.");
        }

        $payload = [
            'patente'             => $patente,
            'marca_modelo'        => $modelo ?: 'Furgón ' . $patente,
            'capacidad_pasajeros' => $capacidad > 0 ? $capacidad : 999,
            'chofer_habitual_id'  => $choferId ? (int)$choferId : null,
            'is_active'           => true
        ];

        $furgonModel->insert($payload);
        $newId = (int)$furgonModel->getInsertID();
        AuditoriaLogModel::log('furgones', $newId, 'INSERT', null, $payload);

        return redirect()->to(base_url(self::ROUTE_FURGONES))->with('success', "Furgón patente {$patente} registrado exitosamente.");
    }

    /**
     * Actualiza un furgón existente.
     */
    public function editarFurgon(int $id): ResponseInterface
    {
        $furgonModel = new FurgonModel();
        $furgon = $furgonModel->find($id);
        if (!$furgon) {
            return redirect()->to(base_url(self::ROUTE_FURGONES))->with('error', 'Furgón no encontrado.');
        }

        $patente = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$this->request->getPost('patente')));
        $modelo = TrabajadorModel::sanitizarCadena((string)$this->request->getPost('marca_modelo'), 100);
        $capacidad = (int)($this->request->getPost('capacidad_pasajeros') ?: 999);
        $choferId = $this->request->getPost('chofer_habitual_id') ?: null;
        $isActive = ($this->request->getPost('is_active') === '1' || $this->request->getPost('is_active') === 'true');

        if ($patente === '') {
            return redirect()->back()->withInput()->with('error', 'La patente del furgón es obligatoria.');
        }

        $existente = $furgonModel->where('patente', $patente)->where('id_furgon !=', $id)->first();
        if ($existente) {
            return redirect()->back()->withInput()->with('error', "La patente {$patente} ya está registrada en otro furgón.");
        }

        $payload = [
            'patente'             => $patente,
            'marca_modelo'        => $modelo ?: 'Furgón ' . $patente,
            'capacidad_pasajeros' => $capacidad > 0 ? $capacidad : 999,
            'chofer_habitual_id'  => $choferId ? (int)$choferId : null,
            'is_active'           => $isActive
        ];

        $furgonModel->update($id, $payload);
        AuditoriaLogModel::log('furgones', $id, 'UPDATE', $furgon, $payload);

        return redirect()->to(base_url(self::ROUTE_FURGONES))->with('success', "Furgón patente {$patente} actualizado exitosamente.");
    }

    /**
     * Elimina físicamente o desactiva un furgón.
     */
    public function eliminarFurgon(int $id): ResponseInterface
    {
        $furgonModel = new FurgonModel();
        $furgon = $furgonModel->find($id);
        if (!$furgon) {
            return redirect()->to(base_url(self::ROUTE_FURGONES))->with('error', 'Furgón no encontrado.');
        }

        $db = \Config\Database::connect();
        $tieneCosechas = $db->table('cosecha_registros')->where('furgon_id', $id)->countAllResults();

        if ($tieneCosechas > 0) {
            $furgonModel->update($id, ['is_active' => false]);
            AuditoriaLogModel::log('furgones', $id, 'DEACTIVATE', ['is_active' => $furgon['is_active']], ['is_active' => false]);

            return redirect()->to(base_url(self::ROUTE_FURGONES))->with('info', "El furgón registra pesajes asociados ({$tieneCosechas} registros). Se desactivó para resguardar la trazabilidad.");
        }

        $furgonModel->delete($id);
        AuditoriaLogModel::log('furgones', $id, 'DELETE', $furgon, null);

        return redirect()->to(base_url(self::ROUTE_FURGONES))->with('success', "Furgón '{$furgon['patente']}' eliminado exitosamente.");
    }

    // =========================================================================
    // SECCIÓN: FUNDOS Y TARIFAS BASE
    // =========================================================================

    /**
     * Redirige al registro diario ya que el catálogo maestro de fundos fue descontinuado
     * para permitir el ingreso libre de predios y tarifas directamente en terreno.
     *
     * @return ResponseInterface
     */
    public function fundos(): ResponseInterface
    {
        return redirect()->to(base_url('/cosecha/registro'))
            ->with('info', 'El maestro de fundos fue descontinuado. Ahora los predios y tarifas se indican libremente al momento de registrar el pesaje.');
    }

    // =========================================================================
    // SECCIÓN: ADELANTOS Y VALES DE DINERO
    // =========================================================================

    /**
     * Muestra el registro histórico y reciente de anticipos y vales otorgados.
     *
     * @return string Vista renderizada con adelantos y selector de trabajadores.
     */
    public function adelantos(): string
    {
        $model = new AdelantoModel();
        $trabajadorModel = new TrabajadorModel();

        $data = [
            'titulo'       => 'Registro de Adelantos y Vales de Dinero',
            'adelantos'    => $model->getAdelantosConTrabajador('2025-01-01', '2026-12-31'),
            'trabajadores' => $trabajadorModel->where('is_active', true)->orderBy('nombre_completo', 'ASC')->findAll()
        ];

        return view('maestros/adelantos', $data);
    }

    /**
     * Registra un nuevo vale de dinero o anticipo para un cosechador.
     * Se audita en `auditoria_logs` para control contable estricto.
     *
     * @return ResponseInterface Redirección con mensaje de confirmación.
     */
    public function guardarAdelanto(): ResponseInterface
    {
        $model = new AdelantoModel();
        $payload = [
            'fecha'         => $this->request->getPost('fecha') ?? date('Y-m-d'),
            'trabajador_id' => (int)$this->request->getPost('trabajador_id'),
            'monto'         => (float)$this->request->getPost('monto'),
            'tipo'          => $this->request->getPost('tipo') ?? 'Adelanto',
            'nota'          => $this->request->getPost('nota')
        ];

        $model->insert($payload);
        $newId = $model->getInsertID();

        AuditoriaLogModel::log('adelantos', (int)$newId, 'INSERT', null, $payload);

        return redirect()->to(base_url(self::ROUTE_ADELANTOS))
            ->with('success', 'Adelanto ingresado correctamente.');
    }

    /**
     * Elimina físicamente o anula un adelanto / vale de dinero.
     *
     * @param int $id Identificador del vale
     * @return ResponseInterface
     */
    public function eliminarAdelanto(int $id): ResponseInterface
    {
        $model = new AdelantoModel();
        $adelanto = $model->find($id);
        if (!$adelanto) {
            return redirect()->to(base_url(self::ROUTE_ADELANTOS))->with('error', 'Adelanto no encontrado.');
        }

        $model->delete($id);
        AuditoriaLogModel::log('adelantos', $id, 'DELETE', $adelanto, null);

        return redirect()->to(base_url(self::ROUTE_ADELANTOS))->with('success', 'Vale de adelanto eliminado/anulado exitosamente.');
    }
}
