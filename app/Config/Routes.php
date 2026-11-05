<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================================================
// 1. RUTAS PÚBLICAS (AUTENTICACIÓN Y SESIÓN)
// ============================================================================
$routes->get('/login', 'Home::login');
$routes->post('/authenticate', 'Home::authenticate');
$routes->get('/logout', 'Home::logout');
$routes->get('/boleta/publica', 'Boleta::publica');
$routes->get('/boleta/publica/(:num)', 'Boleta::publica/$1');

// ============================================================================
// 2. ACTUALIZACIÓN DE CONTRASEÑA (PROTEGIDA POR AUTH)
// ============================================================================
$routes->group('', ['filter' => 'auth'], function($routes) {
    $routes->get('cambiar-password', 'Home::cambiarPassword');
    $routes->post('cambiar-password/guardar', 'Home::guardarPassword');
});

// ============================================================================
// 3. OPERACIÓN AGRÍCOLA GENERAL Y CONSULTAS
//    Accesible para todos los usuarios autenticados: OPERARIO, GESTOR_OPERATIVO, ADMIN_TECNICO
//    Permite: Agregar pesajes, sumar kilos, buscar trabajadores/registros e imprimir comprobantes
// ============================================================================
$routes->group('', ['filter' => 'auth'], function($routes) {
    // Tablero de Control y Búsqueda
    $routes->get('/', 'Home::index');
    $routes->get('/menu', 'Home::menu');

    // Registro Diario de Cosecha (Agregar y Sumar Kilos en Terreno)
    $routes->get('/cosecha/registro', 'Cosecha::registro');
    $routes->post('/cosecha/guardar', 'Cosecha::guardar');
    $routes->post('/cosecha/guardar_lote_chofer', 'Cosecha::guardarLoteChofer');
    $routes->post('/cosecha/guardar-lote-chofer', 'Cosecha::guardarLoteChofer');
    $routes->get('/cosecha/integrantes-chofer/(:num)', 'Cosecha::integrantesChofer/$1');
    $routes->post('/cosecha/eliminar/(:num)', 'Cosecha::eliminar/$1');
    $routes->post('/cosecha/eliminar-masivo', 'Cosecha::eliminarMasivo');

    // Consultas de Liquidaciones y Matriz Mensual (Buscar e Imprimir)
    $routes->get('/liquidacion', 'Liquidacion::index');
    $routes->get('/matriz', 'Matriz::index');

    // Boleta Individual Imprimible con QR Canónico y Vale de Adelanto
    $routes->get('/boleta/individual/(:num)', 'Boleta::individual/$1');
    $routes->get('/boleta/adelanto/(:num)', 'Boleta::adelanto/$1');

    // Consultas de Catálogos Maestros (Solo Lectura y Búsqueda para Operarios)
    $routes->get('/maestros/trabajadores', 'Maestros::trabajadores');
    $routes->get('/maestros/choferes', 'Maestros::choferes');
    $routes->get('/maestros/cuadrillas', 'Maestros::cuadrillas');
    $routes->get('/maestros/furgones', 'Maestros::furgones');
    $routes->get('/maestros/fundos', 'Maestros::fundos');
    $routes->get('/maestros/adelantos', 'Maestros::adelantos');
});

// ============================================================================
// 3.1 ALTA DE COSECHADORES EN TERRENO
//     Permitido a: ADMIN_TECNICO, admin, SUPERVISOR, SUPERVISORA, GESTOR_OPERATIVO, OPERARIO
// ============================================================================
$routes->group('', ['filter' => ['auth', 'role:ADMIN_TECNICO,admin,SUPERVISOR,SUPERVISORA,GESTOR_OPERATIVO,OPERARIO']], function($routes) {
    $routes->post('/maestros/trabajadores/guardar', 'Maestros::guardarTrabajador');
});

// ============================================================================
// 3.2 EDICIÓN/ELIMINACIÓN DE TRABAJADORES Y GESTIÓN OPERATIVA
//     Permitido a: ADMIN_TECNICO, admin, SUPERVISOR, SUPERVISORA, GESTOR_OPERATIVO, OPERARIO
// ============================================================================
$routes->group('', ['filter' => ['auth', 'role:ADMIN_TECNICO,admin,SUPERVISOR,SUPERVISORA,GESTOR_OPERATIVO,OPERARIO']], function($routes) {
    $routes->post('/maestros/trabajadores/editar/(:num)', 'Maestros::editarTrabajador/$1');
    $routes->post('/maestros/trabajadores/eliminar/(:num)', 'Maestros::eliminarTrabajador/$1');
    $routes->post('/maestros/trabajadores/eliminar-masivo', 'Maestros::eliminarTrabajadoresMasivo');
    $routes->post('/maestros/trabajadores/toggle-chofer/(:num)', 'Maestros::toggleChofer/$1');
    $routes->post('/maestros/trabajadores/asignar-chofer-masivo', 'Maestros::asignarChoferMasivo');

    // Exportación Paramétrica a Excel (.xlsx) y CSV Oficial (RF-16 / HU-11)
    $routes->get('/liquidacion/exportar_csv', 'Liquidacion::exportarCsv');
    $routes->get('/liquidacion/exportar_xlsx', 'Liquidacion::exportarXlsx');
    $routes->get('/liquidacion/exportar_chofer_xlsx', 'Liquidacion::exportarChoferXlsx');
    $routes->get('/liquidacion/exportar_fundo_xlsx', 'Liquidacion::exportarFundoXlsx');
    $routes->get('/cosecha/descargar_plantilla_fundo', 'Cosecha::descargarPlantillaFundo');

    // Escaneo y Digitalización Asistida de Terreno (Lotes)
    $routes->get('/cosecha/scan', 'Scan::index');
    $routes->post('/cosecha/scan/subir', 'Scan::subir');
    $routes->get('/cosecha/scan/hoja', 'Scan::cambiarHoja');
    $routes->post('/cosecha/guardar_lote_scan', 'Cosecha::guardarLoteScan');
});

// ============================================================================
// 3.3 CONTROL MAESTRO DE INFRAESTRUCTURA Y VALES (SOLO ADMIN_TECNICO / ADMIN)
//     Restringido estrictamente a: ADMIN_TECNICO y admin.
//     (Ni Julio ni Lucía pueden crear, editar o eliminar en estos módulos)
// ============================================================================
$routes->group('', ['filter' => ['auth', 'role:ADMIN_TECNICO,admin']], function($routes) {
    // Choferes / Jefes de Cuadrilla
    $routes->post('/maestros/choferes/guardar', 'Maestros::guardarChofer');
    $routes->post('/maestros/choferes/editar/(:num)', 'Maestros::editarChofer/$1');
    $routes->post('/maestros/choferes/eliminar/(:num)', 'Maestros::eliminarChofer/$1');

    // Cuadrillas Agrícolas
    $routes->post('/maestros/cuadrillas/guardar', 'Maestros::guardarCuadrilla');
    $routes->post('/maestros/cuadrillas/editar/(:num)', 'Maestros::editarCuadrilla/$1');
    $routes->post('/maestros/cuadrillas/eliminar/(:num)', 'Maestros::eliminarCuadrilla/$1');

    // Furgones de Transporte
    $routes->post('/maestros/furgones/guardar', 'Maestros::guardarFurgon');
    $routes->post('/maestros/furgones/editar/(:num)', 'Maestros::editarFurgon/$1');
    $routes->post('/maestros/furgones/eliminar/(:num)', 'Maestros::eliminarFurgon/$1');

    // Adelantos y Vales de Dinero
    $routes->post('/maestros/adelantos/guardar', 'Maestros::guardarAdelanto');
    $routes->post('/maestros/adelantos/eliminar/(:num)', 'Maestros::eliminarAdelanto/$1');
});

// ============================================================================
// 4. ADMINISTRACIÓN TÉCNICA Y AUDITORÍA DE SEGURIDAD (SOLO ADMIN_TECNICO)
//    Restringido estrictamente: emite HTTP 403 y registra AUTH_FAIL ante infracción
// ============================================================================
$routes->group('admin', ['filter' => ['auth', 'role:ADMIN_TECNICO,admin']], function($routes) {
    // Gestión y Control de Cuentas de Usuario
    $routes->get('usuarios', 'Admin::usuarios');
    $routes->post('usuarios/crear', 'Admin::crearUsuario');
    $routes->post('usuarios/editar/(:num)', 'Admin::editarUsuario/$1');
    $routes->post('usuarios/eliminar/(:num)', 'Admin::eliminarUsuario/$1');
    $routes->post('usuarios/toggle-activo/(:num)', 'Admin::toggleActivo/$1');
    $routes->post('usuarios/desbloquear/(:num)', 'Admin::desbloquear/$1');
    $routes->post('usuarios/reset-password/(:num)', 'Admin::resetPassword/$1');

    // Centro de Auditoría Integral y Diagnóstico del Sistema
    $routes->get('auditoria', 'Admin::auditoria');
});

// Redirección segura de rutas legacy de usuarios hacia la consola técnica
$routes->group('usuarios', ['filter' => ['auth', 'role:ADMIN_TECNICO,admin']], function($routes) {
    $routes->get('/', function() { return redirect()->to(base_url('/admin/usuarios')); });
    $routes->get('(:any)', function() { return redirect()->to(base_url('/admin/usuarios')); });
});


// ============================================================================
// 6. API RESTFUL DESACOPLADA (MONOLITO MODULAR Y REACTIVO)
//    Protegida por filtro de autenticacion de sesion
// ============================================================================
$routes->group('api/v1', ['filter' => 'auth', 'namespace' => 'App\Controllers\Api'], function($routes) {
    // Cosecha y Bascula
    $routes->get('cosecha', 'CosechaApiController::index');
    $routes->post('cosecha', 'CosechaApiController::store');
    $routes->delete('cosecha/(:num)', 'CosechaApiController::delete/$1');
    $routes->post('cosecha/eliminar-masivo', 'CosechaApiController::deleteBatch');

    // Choferes e Integrantes
    $routes->get('choferes/(:num)/integrantes', 'ChoferApiController::integrantes/$1');

    // Liquidaciones
    $routes->get('liquidaciones', 'LiquidacionApiController::index');

    // Dashboard y KPIs
    $routes->get('dashboard/kpis', 'DashboardApiController::kpis');
});
