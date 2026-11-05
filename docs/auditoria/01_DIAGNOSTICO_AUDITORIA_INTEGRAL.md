# 🔍 Diagnóstico de Auditoría Integral y Control de Alcance
## Sistema ERP Web Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

**Fecha de Ejecución:** 22 de Octubre de 2026  
**Equipo Auditor:** Equipo Sénior de Arquitectura, Requerimientos, Desarrollo Full-Stack, QA y Seguridad  
**Fuentes Contractuales Evaluadas:**
1. `docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md` (Versión 1.0.0, 20-10-2026)
2. `docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md` (ADR-001 a ADR-007)
3. `docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md` (Modelo C4 y diagramas de flujo)
4. `docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md` (Modelo relacional 3FN y restricciones)

---

## A. Inventario Técnico

### 1. Stack Tecnológico y Entorno de Ejecución
- **Lenguaje Backend:** PHP 8.4.25 (CLI ZTS x64) en host local / PHP 8.4-FPM en contenedor Docker.
- **Framework Web:** CodeIgniter 4 (v4.5.x / appstarter), arquitectura MVC desacoplada.
- **Base de Datos Transaccional:** PostgreSQL 16 (en contenedor Docker `erp_db`) y PostgreSQL 18.x activo en entorno Windows host local (`agricola_erp`).
- **Web Server:** Nginx 1.25 Alpine (puerto 8080 expuesto para LAN) / PHP Built-in Server en desarrollo local.
- **Manejador de Dependencias:** Composer 2.x (`composer.json` delimitado a `codeigniter4/framework: ^4.0`, `phpunit/phpunit: ^10.5.16`, `fakerphp/faker`, `vfsstream`).
- **Frontend & Estilos:** CSS3 nativo bajo metodología BEM (`agricola-erp.css`, `sidebar.css`, `tour.css`), Bootstrap 5.3.2 (CDN), FontAwesome 6.4.0 (CDN), QRCode.js (CDN). Paleta cromática oficial: Verde Hoja de Vid (`#13490b`), Púrpura Berry (`#550e3a`), Rojo Frutilla alerta (`#d92027`).
- **Pruebas Automatizadas:** PHPUnit 10.5.66 integrado con `CIUnitTestCase`, `DatabaseTestTrait` y `FeatureTestTrait`.

### 2. Estructura de Directorios y Responsabilidades
```
agricola_erp/
├── app/
│   ├── Config/          # Configuración de rutas, base de datos, filtros, sesión y seguridad
│   ├── Controllers/     # Controladores Web: Cosecha, Liquidacion, Boleta, Scan, Matriz, Maestros, Home, Debug
│   │                    # [ANOMALÍA AUDITADA]: InsumoController, LaborController, PersonalController, SectorController, UsuarioController, ApiIntegration
│   ├── Database/        # Migraciones y Seeders (CuatroFurgonesSeeder)
│   ├── Filters/         # Filtros HTTP: CSRFFilter
│   ├── Libraries/       # Servicios de negocio: PayrollEngine (financiero), PlanillaParser (ingestión)
│   ├── Models/          # Modelos de persistencia 3FN: TrabajadorModel, ChoferJefeModel, CuadrillaModel,
│   │                    # FundoModel, FurgonModel, CosechaRegistroModel, AdelantoModel, AuditoriaLogModel
│   │                    # [ANOMALÍA AUDITADA]: InsumoModel, LaborInsumoModel, LaborModel, PersonalModel, RolModel, SectorModel, UsuarioModel (desalineado)
│   └── Views/           # Vistas SSR: dashboard, cosecha/, liquidacion/, boleta/, matriz/, maestros/, layouts/main.php
├── docker/
│   ├── app/             # Dockerfile PHP 8.4-FPM con extensiones pdo_pgsql, intl, gd, zip
│   ├── db/              # init.sql: Inicialización canónica de tablas, índices y datos iniciales MVP
│   └── nginx/           # Configuración de virtualhost Nginx en puerto 8080
├── docs/                # Documentación contractual y técnica oficial
│   └── auditoria/       # Diagnósticos, matrices y reportes de control de calidad
└── tests/               # 41 pruebas unitarias y de integración existentes
```

### 3. Persistencia y Esquema de Base de Datos
- **Base de datos canónica:** `agricola_erp`.
- **Tablas de negocio oficiales:**
  1. `usuarios`: Credenciales de operadores (admin, supervisor, digitador).
  2. `choferes_jefes`: Llave única operativa de transporte y líder de cuadrilla.
  3. `furgones`: Vehículos físicos (patente, capacidad).
  4. `cuadrillas`: Agrupaciones de cosechadores vinculadas al chofer.
  5. `fundos`: Predios agrícolas y tarifas base ($600/kg, $28.000/día).
  6. `trabajadores`: Cosechadores con RUT oficial, cuadrilla y chofer habitual.
  7. `cosecha_registros`: Libro diario transaccional de pesaje con tarifas históricas inmutables.
  8. `adelantos`: Vales de dinero y préstamos imputables a liquidación.
  9. `planillas_scan`: Registros de capturas de terreno e imágenes.
  10. `auditoria_logs`: Bitácora JSONB de operaciones INSERT, UPDATE, DELETE con usuario e IP.
- **Estado de Migraciones:** No existían archivos de migración PHP en `app/Database/Migrations/`; la base de datos se inicializaba exclusivamente mediante `docker/db/init.sql`.

---

## B. Matriz de Trazabilidad de Requerimientos

| ID Requisito | Requisito Documentado (ERS) | Implementación Existente | Prueba Asociada | Estado de Cumplimiento | Acción Requerida |
|---|---|---|---|---|---|
| **RF-01** | Autenticación por correo y contraseña Argon2id/Bcrypt | `Home::authenticate` / `UsuarioModel.php` | Faltante para esquema AgrÃ­cola ERP | ⚠️ **Incumple (Desalineado)** | Corregir `UsuarioModel` a campos reales (`email`, `password_hash`, `rol`) de tabla `usuarios`. |
| **RF-02** | RBAC: Administrador, Supervisor, Digitador | Campo `rol` en BD y sesión | `ErpRoutesFeatureTest` (parcial) | ⚠️ **Parcial** | Vincular roles del esquema canónico en la sesión del usuario. |
| **RF-03** | Cierre automático tras 30 min inactividad | `.env` (`session.expiration = 7200`) | Faltante | ⚠️ **Parcial** | Ajustar expiración a 1800 seg (30 min) en `.env` / `App/Config/Session.php`. |
| **RF-04** | CRUD Trabajadores (Cosechadores) con cuadrilla/chofer | `Maestros::trabajadores`, `guardarTrabajador`, `TrabajadorModel` | `PayrollEngineTest::testValidarRutChileno`, `ErpRoutesFeatureTest` | ✅ **Cumple** | Mantener validación Módulo 11 y trazabilidad. |
| **RF-05** | Gestión de Choferes / Cuadrillas (Llave única) | `Maestros::choferes`, `cuadrillas`, `ChoferJefeModel` | `DemoDataCheckTest`, `ErpRoutesFeatureTest` | ✅ **Cumple** | Mantener la persistencia y relación 3FN. |
| **RF-06** | Gestión de Furgones con control de capacidad | `Maestros::furgones`, `FurgonModel` | `DemoDataCheckTest`, `ErpRoutesFeatureTest` | ✅ **Cumple** | Muestra patente, capacidad y chofer asignado. |
| **RF-07** | Gestión de Fundos con tarifas base por kilo y día | `Maestros::fundos`, `FundoModel` | `ErpFlowTest`, `PayrollEngineTest` | ✅ **Cumple** | Tarifas base $600/kg y $28.000/día integradas. |
| **RF-08** | Gestión de Adelantos y Vales de dinero | `Maestros::adelantos`, `guardarAdelanto`, `AdelantoModel` | `ErpFlowTest` | ✅ **Cumple** | Imputación temporal automática por rango de fechas. |
| **RF-09** | Ingreso Rápido de Producción (pesaje en báscula) | `Cosecha::registro`, `Cosecha::guardar` | `PayrollEngineTest`, `ErpFlowTest`, `ErpRoutesFeatureTest` | ✅ **Cumple** | Cálculo en vivo de bruto y líquido. |
| **RF-10** | Sobreescritura de Tarifas extraordinarias | Campo `tarifa_aplicada` editable en formulario `registro.php` | `PayrollEngineTest::testCalculateDailyRecordPorKilo` | ✅ **Cumple** | Almacenamiento inmutable en `cosecha_registros`. |
| **RF-11** | Importación Excel/CSV atómica | `PlanillaParser::parseXlsx`, `parseCsv`, `Cosecha::guardarLoteScan` | `PlanillaParserTest` (4 tests), `IntelligentImportModuleTest` | ✅ **Cumple** | Parseo nativo OpenXML y CSV con detección de discrepancias. |
| **RF-12** | Scan Móvil Asistido y revisión Human-in-the-Loop | `Scan::index`, `Scan::subir`, `verificar_scan.php` | `ScanUploadFlowTest`, `PlanillaParserTest` | ✅ **Cumple** | Pantalla dividida con imagen vs grilla editable. |
| **RF-13** | Motor Liquidaciones Multiperíodo (Diaria, Semanal, Quincenal, Mensual, etc.) | `Liquidacion::index`, `PayrollEngine::resolvePeriodDates` | `PayrollEngineTest` (3 tests), `ErpFlowTest` | ✅ **Cumple** | Agrupación por cosechador, bruto, furgón, adelantos, neto. |
| **RF-14** | Matriz Mensual Pivote (Días 1 al 31, Kilos vs Montos) | `Matriz::index`, `app/Views/matriz/index.php` | `ErpRoutesFeatureTest` | ✅ **Cumple** | Conmutación dinámica reactiva Kilos / Monto Líquido. |
| **RF-15** | Emisión de Boleta A4 con QR Canónico Dinámico | `Boleta::individual`, `PayrollEngine::generateCanonicalQRString` | `PayrollEngineTest::testGenerateCanonicalQRString` | ✅ **Cumple** | Cadena `LIQ\|{RUT}\|...`, estilos `@media print`. |
| **RF-16** | Exportación Paramétrica (Excel .xlsx y CSV UTF-8 con BOM) | No implementado en `Liquidacion.php` | Faltante | ❌ **Incumple** | Implementar acción de descarga en CSV con BOM y Excel compatible. |
| **RN-01** | Chofer es jefe de cuadrilla y llave única | `ADR-002`, `choferes_jefes`, `cuadrillas` | `DemoDataCheckTest` | ✅ **Cumple** | El RUT del chofer persiste independientemente de la patente. |
| **RN-02** | Modalidades Por Kilo, Por Día (Jornal) y A Trato | `PayrollEngine::calculateDailyRecord` | `PayrollEngineTest`, `ErpFlowTest` | ✅ **Cumple** | Cobertura total de las 3 modalidades. |
| **RN-03** | Descuento Furgón condicional a producción | `PayrollEngine.php` línea 57 | `PayrollEngineTest`, `ErpFlowTest` | ⚠️ **Contradicción** | En `Cosecha.php` se forzó a 0.0 ("pasaje liberado"). Debe parametrizarse según BD. |
| **RN-04** | Imputación temporal de adelantos por rango | `Liquidacion.php` línea 73 (`WHERE fecha BETWEEN ? AND ?`) | `ErpFlowTest` | ✅ **Cumple** | Los adelantos se deducen si caen dentro del período. |
| **RN-05** | Alerta visual de saldo negativo (`#D92027`) | `Liquidacion.php`, clase CSS `.vb-alert-negative` | `ErpFlowTest::testAlertaSaldoNegativo` | ✅ **Cumple** | Alerta roja sin bloqueo del registro contable. |
| **RN-06** | Inmutabilidad Contable de tarifas | `cosecha_registros.tarifa_aplicada`, `descuento_furgon` | `ErpFlowTest` | ✅ **Cumple** | Copia estática en la fila transaccional (ADR-003). |
| **RN-07** | Validación Módulo 11 RUT Chileno | `TrabajadorModel::validarRutChileno` | `PayrollEngineTest::testValidarRutChileno` | ✅ **Cumple** | Validación matemática en servidor con módulo 11. |
| **RN-08** | Cadena QR Canónica | `PayrollEngine::generateCanonicalQRString` | `PayrollEngineTest`, `ErpFlowTest` | ✅ **Cumple** | Cadena exacta requerida por la administración. |
| **RNF-01** | Rendimiento liquidación < 800 ms | Consulta SQL agrupada indexada | Tiempo de suite PHPUnit: 468 ms | ✅ **Cumple** | Tiempos de respuesta sub-segundo con índices en fecha y cosechador. |
| **RNF-02** | Concurrencia Multi-PC en red local LAN | Nginx + PHP-FPM + Postgres Docker | Verificado por diseño ADR-004 | ✅ **Cumple** | Acceso simultáneo desde cualquier estación en red. |
| **RNF-03** | Consistencia ACID en PostgreSQL | `init.sql`, FKs, UNIQUE, Transacciones CI4 | `ErpFlowTest`, `init.sql` | ✅ **Cumple** | Restricciones relacionales y transacciones manuales. |
| **RNF-04** | Usabilidad y Diseño BEM Responsivo | CSS BEM + Paleta AgrÃ­cola ERP | `SidebarAndSplashTest` | ✅ **Cumple** | Paleta Verde Hoja de Vid, Púrpura Berry y Frutilla. |
| **RNF-05** | Despliegue con comando único `docker compose` | `docker-compose.yml`, `docker/` | Docker config existente | ✅ **Cumple** | 3 servicios interconectados bajo `erp_net`. |
| **RNF-06** | Auditoría integral en `auditoria_logs` con JSONB | `AuditoriaLogModel::log` | Invocado en `Cosecha`, `Maestros` | ✅ **Cumple** | Registra tabla, id, acción, JSON datos, usuario e IP. |
| **RNF-07** | Impresión fiel A4 `@media print` | `app/Views/boleta/individual.php`, CSS `@media print` | `Boleta.php` render | ✅ **Cumple** | Formato A4 limpio sin cabeceras web. |

---

## C. Auditoría de Alcance

### 1. Funcionalidades Dentro del Alcance Aprobado (MVP AgrÃ­cola ERP)
- Registro y consulta de cosecheros con validación de RUT Módulo 11 (RF-04, RN-07).
- Registro diario de cosecha, pesaje por kilo, por día o a trato con tarifas inmutables (RF-09, RF-10, RN-02, RN-06).
- Digitalización e importación inteligente de planillas (Excel, CSV, Scan fotográfico con revisión asistida) (RF-11, RF-12, ADR-005).
- Motor de liquidaciones multiperíodo con cálculo de haberes, descuentos y alerta de saldo negativo (RF-13, RN-04, RN-05).
- Generación y emisión de boleta individual imprimible A4 con código QR canónico (RF-15, RN-08, RNF-07).
- Cuadro de mando / Matriz mensual pivote de producción días 1 al 31 en kilos y montos (RF-14).
- Catálogo maestro mínimo para operar: Choferes/Jefes (llave única), Cuadrillas, Furgones, Fundos y Vales/Adelantos (RF-05, RF-06, RF-07, RF-08, ADR-002).
- Trazabilidad y auditoría transaccional JSONB (RNF-06, ADR-007).

### 2. Dependencias Técnicas Indispensables
- Controlador `Home` (Dashboard gerencial con KPIs de cosechadores, furgones, kilos y adelantos).
- `PayrollEngine` y `PlanillaParser` como motores de cálculo y parseo.
- `AuditoriaLogModel` para cumplimiento de trazabilidad.
- Filtro de seguridad CSRF y cabeceras seguras.

### 3. Funcionalidades Pendientes Dentro del Alcance Aprobado
- **RF-16 (Exportación Paramétrica):** Falta la función de descarga en formato CSV UTF-8 con BOM y Excel compatible en el módulo de liquidaciones.
- **RF-01 / RF-02 (Autenticación y RBAC):** `UsuarioModel.php` está desconectado de la tabla `usuarios` canónica de AgrÃ­cola ERP. Requiere alineación inmediata.
- **Migración formal CI4:** Crear migración ejecutable `php spark migrate` para replicar el esquema de `init.sql` sin depender exclusivamente del inicio de Docker.

### 4. Funcionalidades Fuera del Alcance (Código Heredado Redundante de "SGI VGH")
En la inspección del repositorio se detectaron los siguientes artefactos heredados del commit inicial (`59691c0`), pertenecientes a un sistema vitivinícola ajeno ("SGI VGH - Viña Gran Hidalgo"):
- **Controladores fuera de alcance:** `InsumoController.php`, `LaborController.php`, `PersonalController.php`, `SectorController.php`, `UsuarioController.php`, `ApiIntegration.php`.
- **Modelos fuera de alcance:** `InsumoModel.php`, `LaborInsumoModel.php`, `LaborModel.php`, `PersonalModel.php`, `RolModel.php`, `SectorModel.php`.
- **Vistas fuera de alcance:** `app/Views/insumos/`, `app/Views/labores/`, `app/Views/personal/`, `app/Views/sectores/`, `app/Views/usuarios/`, `app/Views/menu.php`.
- **Documento contextual obsoleto:** `context.md` (describe cuarteles, insumos químicos, labores de poda y bodega).

**Evaluación de riesgo de regresión:** Ninguna de las rutas del MVP AgrÃ­cola ERP (`Routes.php`) utiliza estos controladores ni modelos. Sin embargo, su presencia confunde la arquitectura y contiene consultas a tablas inexistentes en `agricola_erp`.
**Directiva de manejo:** No eliminarlos destructivamente sin confirmación, pero aislarlos y asegurar que ninguna ruta activa del MVP dependa de ellos.

---

## D. Registro de Contradicciones y Discrepancias

### Contradicción 1: Tratamiento de la Tarifa de Pasaje en Furgón (RN-03)
- **Documento ERS (RN-03, 1.2, 1.3):** Define que el transporte en furgón aplica un descuento diario al trabajador (ej. $2.500) solo si registra producción.
- **Código Existente:** En `Cosecha.php` (líneas 72-73 y 184-185), se encuentra la asignación:
  ```php
  // Descuento de pasaje furgón eliminado a solicitud del negocio
  $furgonTarifa = 0.0;
  ```
  Y en `init.sql` los 4 choferes tienen `tarifa_transporte_defecto = 0.00` ("Pasaje liberado ($0)").
- **Impacto:** Si un usuario configura una tarifa de transporte en el chofer (ej. $2.500), el código de `Cosecha::guardar` la ignora y guarda 0.00 en la base de datos.
- **Alternativa Recomendada:** Respetar la tarifa del chofer asignado o del formulario. Si el chofer tiene tarifa 0.00 (como en la configuración actual de pasaje liberado de AgrÃ­cola ERP), el descuento será 0.00. Pero si tiene una tarifa configurada > 0, el motor `PayrollEngine` aplicará el descuento conforme a RN-03. Esto elimina el valor fijo hardcodeado y cumple la regla de negocio.

### Contradicción 2: Modelo de Usuarios y Autenticación (RF-01, RF-02 vs `UsuarioModel.php`)
- **Documento ERS & Diccionario de Datos:** Tabla `usuarios` con `id_usuario`, `nombre`, `email`, `password_hash`, `rol` (`admin`, `supervisor`, `digitador`), `is_active`.
- **Código Existente:** `UsuarioModel.php` consulta columnas `username`, `password`, `rol_id` y ejecuta `JOIN` contra tablas `roles` y `personal` (inexistentes en `agricola_erp`).
- **Impacto:** Cualquier intento de autenticación vía `Home::authenticate` falla con excepción de PostgreSQL por tabla o columna inexistente.
- **Alternativa Recomendada:** Refactorizar `UsuarioModel.php` para que apunte exactamente al esquema canónico 3FN de `usuarios` de AgrÃ­cola ERP, implementando `autenticarPorEmail(email, password)` con Argon2id/Bcrypt.

---

## E. Riesgos y Deuda Técnica Priorizada

| Riesgo / Deuda | Severidad | Probabilidad | Impacto Operativo | Mitigación Inmediata |
|---|---|---|---|---|
| **Fallo en autenticación de usuarios:** `UsuarioModel` desfasado respecto a la tabla `usuarios` | **Alta** | Alta | Bloqueo de acceso de supervisores y digitadores | Alinear `UsuarioModel` y método `autenticar` con `email` y `password_hash`. |
| **Protección CSRF inactiva:** Filtro CSRF comentado en `Filters.php` | **Alta** | Media | Vulnerabilidad de Cross-Site Request Forgery en peticiones POST | Habilitar filtro `csrf` nativo en `Config/Filters.php` para todas las rutas POST sensibles. |
| **Falta de exportación paramétrica (RF-16):** Liquidaciones solo imprimibles | **Media** | Alta | Dificultad para contabilidad y conciliación externa | Implementar exportación CSV UTF-8 con BOM en `Liquidacion::exportarCsv`. |
| **Falta de migraciones CI4:** Base de datos depende exclusivamente de `docker/init.sql` | **Media** | Media | Despliegue frágil en ambientes sin Docker | Crear archivo de migración `Createagricola_erpSchema` en `app/Database/Migrations/`. |
| **Código muerto de SGI VGH en el repositorio:** Controladores y vistas de insumos/labores | **Baja** | Nula | Confusión técnica para futuros desarrolladores | Mantener fuera de rutas activas y documentar en la auditoría. |

---

## F. Plan de Acción y Siguientes Pasos

1. **Alinear `UsuarioModel.php` y `Home::authenticate`** con la tabla canónica `usuarios` (`email`, `password_hash`, `rol`), garantizando compatibilidad con `init.sql` (usuario `admin@ejemplo.com`).
2. **Parametrizar la tarifa de transporte de furgón** en `Cosecha.php` para que lea la tarifa del chofer habitual (permitiendo tanto $0.00 como montos configurados según RN-03).
3. **Implementar Exportación CSV con BOM (RF-16)** en `Liquidacion.php` para descarga de nómina consolidada.
4. **Activar filtro CSRF** en `app/Config/Filters.php` para asegurar los formularios transaccionales.
5. **Crear migración CodeIgniter 4** en `app/Database/Migrations/` para el esquema canónico completo.
6. **Crear suite de pruebas automatizadas complementarias** que verifiquen:
   - Autenticación con credenciales válidas e inválidas.
   - Exportación de liquidaciones.
   - Cálculo con tarifa de furgón liberada y tarifa con descuento.
   - Seguridad CSRF.
7. **Documentar guías operativas** (despliegue, base de datos, pruebas y seguridad).
