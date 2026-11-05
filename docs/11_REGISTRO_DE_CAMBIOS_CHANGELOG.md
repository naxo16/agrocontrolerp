# 📝 Registro de Cambios (Changelog)
## ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola Demo SpA (RUT: 76.000.000-0)

Todas las modificaciones notables de este proyecto están documentadas bajo el estándar [Keep a Changelog](https://keepachangelog.com/es-ES/1.0.0/) y versionamiento semántico.

---

## [3.0.1] - 2026-11-12 (Preparación de Distribución a Clientes, Cero Defectos, Playwright E2E y JMeter SLA)

### Contenedorización & Distribución Limpia
- **Sintaxis de Variables en Docker Compose:**
  - En `docker-compose.yml`, entrecomillado seguro de las variables de entorno interpoladas `${DB_PASSWORD:?...}` en los servicios `app` y `db`, resolviendo el error del parser YAML al clonar en entornos limpios.
- **Entrypoint Automatizado para Contenedor PHP (`docker/php/entrypoint.sh`):**
  - Implementación de script de arranque que verifica automáticamente la presencia de dependencias de Composer (`vendor/autoload.php`) e instala con `--optimize-autoloader` en la primera ejecución si no existen.
  - Creación automática y aseguramiento de permisos para usuario `www-data` en directorios de escritura (`writable/cache`, `writable/logs`, `writable/session`, `writable/debugbar`, `writable/uploads`).

### Interfaz de Usuario y Corrección de Recursos
- **Normalización de Carga CDN en Boleta Pública (`app/Views/boleta/publica.php`):**
  - Eliminación de atributo de integridad SRI no coincidente en Font Awesome 6 que provocaba bloqueo de recurso por el navegador en la vista móvil de boletas QR.

### Pruebas de Calidad, Carga y Auditoría
- **Suite Automatizada Playwright E2E (`tests/e2e/erp_e2e_full_audit.spec.js`):**
  - Verificación de flujos completos: autenticación RBAC, pesajes, maestros de cuadrillas/choferes/furgones, liquidaciones, boleta con QR/HMAC, auditoría administrativa y responsividad multi-dispositivo sin desbordamientos (100% éxito).
- **Suite de Carga y Rendimiento Apache JMeter (`tests/jmeter/erp_performance_plan.jmx`):**
  - Evaluación de concurrencia y estrés en endpoints clave: 0.00% tasa de error, tiempo de respuesta promedio de 337 ms ($p95 < 683\text{ ms}$).
- **Regresión PHPUnit (REGLA-04):**
  - 144 tests aprobados, 1108 aserciones (100% éxito).

---

## [3.0.0] - 2026-11-05 (Productización Marca Blanca Reutilizable, Desacoplamiento de Marca, Purga de Datos y Suite 100%)

### Identidad Corporativa & Marca Blanca (White-Label)
- **Capa Centralizada de Configuración de Marca (`app/Config/Brand.php`):**
  - Nueva clase de configuración desacoplada que gestiona la razón social, nombre de fantasía, RUT corporativo, actividad, ubicación, correos de contacto, teléfonos, rutas de logotipos y pies de página.
  - Soporte completo de variables de entorno (`brand.companyName`, `brand.companyRut`, `brand.logoUrl`, etc.) desde `.env` con valores neutros y seguros por defecto.
- **Helpers Globales de Marca (`app/Common.php`):**
  - Funciones procedurales de acceso global: `brand_config()`, `brand_name()`, `brand_company()`, `brand_rut()`, `brand_activity()`, `brand_location()`, `brand_email()`, `brand_phone()`, `brand_logo()`, `brand_logo_boleta()`, `brand_footer()`.
- **Desacoplamiento Total de Vistas y Plantillas:**
  - Sustitución de nombres, RUT y logos quemados en todas las vistas del sistema: `layouts/main.php`, `login.php`, `auth/cambiar_password.php`, `dashboard.php`, `boleta/individual.php`, `boleta/adelanto.php`, `boleta/publica.php`, `cosecha/registro.php`, `maestros/adelantos.php` y en las 9 plantillas de error HTTP (`errors/html/` y `errors/cli/`).
  - Nombre de archivo PDF dinámico y neutro (`boleta_{id}_{desde}_{hasta}.pdf`) eliminando cualquier exposición de PII en nombres de descarga.
- **Parametrización de Motores de Exportación & Reportes:**
  - En `app/Libraries/ExcelExportEngine.php`, membretes dinámicos en los encabezados y pies de página OpenXML.
  - En `app/Libraries/PayrollEngine.php` y `app/Libraries/PlanillaParser.php`, eliminación de constantes de marca y adopción de la configuración centralizada.
- **Assets Gráficos y Hojas de Estilo Neutras:**
  - Creación de logotipo corporativo vectorial neutro `public/assets/img/logo-default.svg` y versión rasterizada `public/assets/img/logo-default.png`.
  - Eliminación definitiva con `git rm` de archivos con logotipos del cliente original.
  - Renombrado de la hoja de estilos de identidad a `public/assets/css/agricola-erp.css`.

### Datos de Demostración, Migraciones & Aprovisionamiento Seguro
- **Comando de Flota Demo Reproducible (`app/Commands/SeedDemoData.php`):**
  - Implementación del comando spark `php spark db:seed-demo [group]` que puebla la base de datos limpia con 30 furgones, 30 choferes, 30 cuadrillas, 4 fundos, 360 cosechadores y pesajes transaccionales 100% ficticios, con RUTs válidos generados bajo algoritmo Módulo 11 y explícitamente etiquetados como DEMO.
  - Sincronización automática de secuencias PostgreSQL (`pg_get_serial_sequence`) para prevenir conflictos de llaves primarias duplicadas.
- **Neutralización de Migraciones y Scripts:**
  - Renombrada la migración principal a `2026-10-22-140000_CreateAgricolaSchema.php` (clase `CreateAgricolaSchema`).
  - Eliminación de cualquier hash bcrypt o dato estático remanente en `docker/db/init.sql` y migraciones.
  - Neutralización de scripts de despliegue, firewall y respaldos en `scripts/` (`backup_postgresql_seguro.ps1`, `restaurar_postgresql_seguro.ps1`, `iniciar_servidor_pc1.bat`, `configurar_firewall_pc1.bat`, `desplegar_produccion_pc1.bat`, `desplegar_produccion_pc1.ps1`, `generar_datos_prueba_excel.py`).
- **Erradicación Total de PII y Marca en Repositorio:**
  - Verificación estricta con `git grep`: 0 ocurrencias de nombre legal o RUT del cliente fuera del archivo legal `LICENSE` (protegido por mandato expreso del titular).

### Calidad Continua & Suite de Pruebas al 100%
- **Cero Tests Omitidos (100% Cobertura Activa):**
  - Resueltos 3 tests de parser en `tests/PlanillaParserTest.php` y `tests/ScanUploadFlowTest.php` mediante resolución dinámica de archivos de prueba con `WRITEPATH`.
  - Resuelto `tests/DemoDataCheckTest.php` con validación dinámica y no acoplada de cuadrillas y flota completa.
- **Pruebas de Red y Reverse Proxy:**
  - Añadida prueba en `tests/ApiDecoupledArchitectureTest.php` (`testProxyIPsConfigurationLoadsFromEnvironment`) verificando la carga dinámica de `App::$proxyIPs`.
- **Resultado Oficial de la Suite:**
  - **142 tests ejecutados, 1114 aserciones verificadas, 0 omitidos, 0 errores, 0 fallos (100% éxito).**

---

## [2.2.2] - 2026-11-04 (Remediación de Segunda Contrarrevisión: Fail-Closed en Clave HMAC, Enmascaramiento PII Real, Purga de Migración y Licencia de Autor)

### Seguridad Criptográfica & Anti-IDOR (Hallazgos 3.1 y 3.2)
- **Eliminación Definitiva de Secreto HMAC por Defecto (Fail-Closed):**
  - En `app/Controllers/Boleta.php` (`getHmacSecret`), removido el texto estático de contingencia (`agricola_erp_canonical_hmac_secret_key_v2`). Si `encryption.key` no está configurada, el sistema ahora lanza una excepción `\RuntimeException` inmediata y rechaza la firma (`verifySignedAccess` falla cerrado devolviendo `null` / 403 Forbidden).
  - Incorporada la variable `encryption.key` a `.env.example` con instrucciones de generación (`php spark key:generate --show`) y añadida clave de prueba segura a `phpunit.xml.dist` y `phpunit.xml`.
- **Implementación Verificada y Universal de Enmascaramiento PII:**
  - Nuevas funciones procedurales globales `mask_rut(?string $rut): string` y `mask_phone(?string $phone): string` en `app/Common.php`, disponibles en todo el framework.
  - En `app/Views/boleta/publica.php`, aplicadas llamadas explícitas a `mask_rut()` y `mask_phone()` en la cabecera del cosechador (líneas 129-130), en la casilla de firma física (línea 201) y en el mensaje de exportación a WhatsApp (línea 277).
  - Incorporada prueba automatizada en `tests/BoletaSecurityTest.php` (`testRenderBoletaPublicaOfuscaRutYTelefonoRealEnHtml`) que verifica exhaustivamente que el HTML generado contiene el RUT enmascarado y jamás expone el RUT ni el teléfono real en texto claro.

### Saneamiento de Base de Datos & Privacidad (Hallazgo 3.3)
- **Purga de Hashes en Migración:**
  - En `app/Database/Migrations/2026-10-22-170000_AddOperarioRoleAndJulioUser.php`, eliminadas las variables y sentencias SQL con hashes bcrypt fijos (`$hashAdmin`, `$hashJulio`, `$hashLucia`). La migración conserva únicamente la actualización estructural de restricciones de roles y normalización de usuarios sin alterar contraseñas.
  - Con esta modificación, el árbol de código queda con **0 hashes de contraseñas** almacenados en el repositorio.

### Licencia Comercial y Propiedad Intelectual para Productización (Hallazgo 3.4)
- **Preservación de Derechos de Autor:**
  - Se reestructuró `LICENSE` y `README.md` estableciendo una licencia comercial propietaria donde los derechos de autor corresponden al Autor / Equipo de Desarrollo creador (Copyright © 2026), otorgando a Agrícola Demo SpA una licencia de uso interno empresarial bajo contrato. Esto resguarda formalmente la capacidad de comercializar, reutilizar y licenciar el software a múltiples clientes agrícolas.

### Redes, Rate Limiting & Cobertura de Pruebas (Hallazgos 3.7)
- **Resolución de IP Real tras Proxies Nginx:**
  - En `app/Config/App.php`, añadido soporte dinámico para `$proxyIPs` mediante la variable de entorno `app.proxyIPs`, asegurando que el rate limiting identifique la IP fidedigna de los clientes móviles y no la IP de la pasarela Docker.
- **Suite de Pruebas Automatizadas:**
  - Pruebas adicionales en `tests/ApiDecoupledArchitectureTest.php` (401 en peticiones no autenticadas con JSON y 400 en payload inválido).
  - Pruebas adicionales en `tests/BoletaSecurityTest.php` (falla cerrado ante clave vacía y validación de enmascaramiento).
  - Total verificado: 141 tests, 930 aserciones, 4 omitidos justificados, 0 fallos, 0 errores (100% éxito).

---

## [2.2.1] - 2026-11-04 (Remediación de Contrarrevisión: Erradicación de IDOR en Boletas, Hardening Criptográfico HMAC y Purga de Credenciales)

### Seguridad Defensiva & Criptografía (OWASP Top 10)
- **Erradicación de IDOR en Boleta Pública (`/boleta/publica`):**
  - Implementación de firma criptográfica obligatoria HMAC-SHA256 con ventana de expiración temporal (`ttl = 30 días`) para la emisión de comprobantes digitales accesibles vía código QR.
  - Bloqueo total (HTTP 403 Forbidden) ante cualquier solicitud sin firma, con token alterado, manipulado o expirado. Queda formalmente erradicada la posibilidad de enumeración secuencial de identificadores de cosechadores.
  - Incorporación de Throttling defensivo mediante `Services::throttler()` limitando a 30 peticiones por minuto por dirección IP (prevención de scraping o fuerza bruta).
  - Enmascaramiento preventivo de Identidad y Datos Personales Sensibles (PII): en la vista pública de celular, el RUT se ofusca automáticamente a formato parcial (`12.***.***-9`) y el teléfono se enmascara (`+56 9 **** 5678`), protegiendo a los cosechadores ante descuidos o pantallas expuestas.
- **Purga Absoluta de Secretos y Hashes en Repositorio:**
  - En `docker/db/init.sql`, eliminación definitiva de las inserciones estáticas de usuarios reales y hashes bcrypt (`admin`, `julio`, `lucia`), delegando la generación segura e idempotente al comando de instalación `php spark auth:bootstrap`.
  - En `docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md`, sustitución de literales de contraseñas y claves de integración históricas por identificadores redactados (`[REDACTED_...]`).
  - Actualización de `app/Commands/ExportInitSql.php` para prohibir la exportación de hashes de usuarios al generar esquemas canónicos.
- **Resolución de Inconsistencia Legal de Licencia:**
  - Sustitución del archivo `LICENSE` (previamente con texto open source genérico de CodeIgniter MIT) por una declaración legal explícita de software propietario confidencial ("PROPRIETARY AND CONFIDENTIAL / Todos los derechos reservados") alineada con el `README.md`.

### Calidad Estática, SonarQube & Human-in-the-Loop (ADR-005)
- **Acotamiento Riguroso de Reglas SonarQube:**
  - En `sonar-project.properties`, sustitución de comodines globales `resourceKey=**` por ámbitos rigurosamente acotados: reglas de maquetación Web a `app/Views/**`, reglas de scripts frontend a `public/assets/js/**`, complejidad cognitiva exclusivamente a motores de cálculo (`PlanillaParser.php`, `PayrollEngine.php`), y exclusiones de cobertura estrictamente restringidas a librerías externas y archivos temporales.
- **Claridad de Ingesta Asistida en Escaneo:**
  - En `app/Libraries/PlanillaParser.php`, ajuste del estado de columnas de peso en imágenes de `aprobado_auto` a `requiere_digitacion_visual`, con leyenda explícita "0.0 kg (Digitar valor real)" para evitar cualquier malentendido visual en el operador.
  - En `app/Views/cosecha/verificar_scan.php`, estilización de insignia con alerta y advertencia en amarillo para columnas que exigen transcripción manual.
- **Verificación Transaccional de Cosecha:**
  - Nueva prueba automatizada en `tests/ScanUploadFlowTest.php` certificando que `Cosecha::guardarLoteScan` excluye rigurosamente filas con `incluir = 0` o registros en 0 kg bajo modalidad 'Por kilo'.
  - Nueva suite especializada `tests/BoletaSecurityTest.php` validando generación, expiración, resistencia a manipulación, enmascaramiento de PII y rechazo 403.
- **Suite PHPUnit:** 137 tests ejecutados, 918 aserciones, 4 tests omitidos por aislamiento de datos limpios, 0 errores, 0 fallos (100% éxito).

---

## [2.2.0] - 2026-11-04 (Remediación de Auditoría Técnica: Erradicación de Mocks OCR, Purga de Vistas Muertas y Hardening de Seguridad)

### Seguridad & Hardening Defensivo
- **Eliminación de Rutas de Depuración y DebugController:** Remoción definitiva de `app/Controllers/DebugController.php`, eliminación del grupo de rutas `/debug/*` en `app/Config/Routes.php` y supresión de la excepción CSRF en `app/Config/Filters.php` (protección CSRF al 100% sin exclusiones).
- **Eliminación de ApiIntegration.php:** Purgado el controlador huérfano con secretos estáticos hardcodeados heredado de VGH (`[REDACTED_API_SECRET]`).
- **Limpieza de Logs de Depuración en Producción:** Removido `log_message` con volcado de `$archivo` en `app/Controllers/Scan.php`.
- **Parametrización Estricta de Contraseña PostgreSQL en Docker:** En `docker-compose.yml`, eliminada la contraseña por defecto en texto plano `${DB_PASSWORD:-[REDACTED_DB_PASSWORD]}` sustituyéndola por variable requerida `${DB_PASSWORD:?Error: DB_PASSWORD debe estar definida en .env}`.
- **Saneamiento de phpunit.xml.dist:** Eliminada la contraseña quemada en la configuración de tests.

### Erradicación de Mocks (REGLA-02) & Human-in-the-Loop (ADR-005)
- **Eliminación de Kilos Inventados en parseImageOrPdf:** En `app/Libraries/PlanillaParser.php`, eliminado el valor estático `$kilosSugeridos = 50.0;`. Las planillas fotográficas y PDFs inician con `0.0 kg`, estado `advertencia`, fila excluida por defecto (`incluir = false`) y flag `dudoso = true` con motivo explícito, forzando la digitación visual manual del operador contra la imagen original (ADR-005 HITL).
- **Pruebas Automatizadas de Cero Mocks:** Nuevas pruebas en `tests/PlanillaParserTest.php` y `tests/ScanUploadFlowTest.php` validando que la ingesta fotográfica nunca asigne kilos ficticios.

### Purga de Código Muerto (~7.280 líneas de vistas y assets)
- **Eliminación de Directorios Huérfanos de Vistas:** Purgadas completamente las carpetas `app/Views/insumos/`, `app/Views/labores/`, `app/Views/sectores/`, `app/Views/personal/`, `app/Views/usuarios/` y las plantillas `registro-labores.php`, `registro-trabajadores.php` y `welcome_message.php`.
- **Eliminación de Assets Huérfanos:** Eliminados los estilos y scripts `registro-labores.css`, `registro-trabajadores.css`, `registro-labores.js`, `registro-trabajadores.js` en `public/assets/`.

### Calidad & Testing
- **Suite PHPUnit:** 131 tests pasando al 100% (896 aserciones, 0 errores, 0 fallos).
- **SonarQube:** Conexión validada con SonarCloud (`agricola-erp`), Quality Gate PASSED, 0 secretos en código fuente modificado.
---

## [2.1.0] - 2026-11-04 (Optimización Operativa Power-User: Capacidad Flexible Furgones, Rediseño UI Cosecha y Boleta Unificada Rango Libre)

### Añadido / Experiencia de Usuario & Historias de Usuario (HU)
- **HU-11 (Maestro de Furgones - Capacidad Flexible Sin Trabas):**
  - Remoción de la columna restrictiva y campo de formulario Capacidad en app/Views/maestros/furgones.php.
  - Eliminación de alertas falsas de sobrecupo (permite cuadrillas de 25+ cosechadores sin bloqueo en vehículos tipo autobús o furgón grande).
  - Modificación en app/Controllers/Maestros.php asignando 999 por defecto ante omisión en payload.
- **HU-12 (Registro Diario de Cosecha - Modo Pesaje Rápido & Lote):**
  - Rediseño integral de app/Views/cosecha/registro.php, subsanando el renderizado defectuoso de tags HTML rotos y eliminando el asistente de 4 pasos por un diseño ágil en un solo golpe de vista.
  - Soporte nativo para alternancia de fechas (Día único vs Rango libre de días) con cálculo automático en vivo de kilos, tarifa y total a pagar.
  - Modal masivo rápido por cuadrilla / furgón.
- **HU-13 (Consolidado de Liquidaciones & Boletas - Rango Continuo Multimensual):**
  - Incorporación en app/Views/liquidacion/index.php del filtro Personalizado (Rango Libre) con selectores de fecha desde y hasta.
  - Propagación de parámetros desde y hasta en enlaces de Boletas individuales (app/Controllers/Boleta.php), permitiendo emitir una sola boleta consolidada que cruce meses (ej. 26 de octubre al 4 de noviembre).
  - Actualización de exportaciones masivas Excel y CSV para respetar el rango personalizado seleccionado.
- **HU-14 (Matriz Pivote Versátil y Corrección de Métrica Líquido / Pagos al Día):**
  - Corrección de bug crítico en `app/Views/matriz/index.php` donde el span de resumen mostraba erróneamente 'Total Cosechado: X kg' cuando la métrica activa era 'Líquido ($)' y/o los registros correspondían a jornadas 'Por Día' (sin kilos).
  - Implementación en `app/Controllers/Matriz.php` de cálculo segregado de kilos cosechados, líquido real acumulado y jornadas trabajadas.
  - Transformación de la matriz rígida mensual a matriz versátil multidimensional con soporte de 'Rango Libre' continuo (ej. 26 Oct a 04 Nov) y navegación de mes calendario completo.
- **HU-15 (Estandarización de Fechas a Norma Chilena dd-mm-yyyy):**
  - Creación de helpers globales `formato_fecha_cl()` y `formato_rango_cl()` en `app/Common.php`.
  - Reemplazo de formatos invertidos anglosajones `yyyy-mm-dd` por el estándar chileno `dd-mm-yyyy` en todas las vistas del ERP (Dashboard, Registro Diario, Matriz, Liquidaciones, Boletas Individuales y Vales de Adelanto).
- **Orquestación de Entorno de Desarrollo (package.json):**
  - Incorporación de comandos npm para desarrolladores: npm run dev, npm run serve, npm run test, npm run start, npm run stop.

### Calidad & Testing
- **Suite PHPUnit:** 130 tests pasando al 100% (956 aserciones, 0 errores, 0 fallos).
- **Control de Versiones:** Cambios mantenidos estrictamente en rama develop sin merge a main ni push al repositorio remoto.

---

## [1.8.0] - 2026-10-29 (Marco SDLC Corporativo, Reglas de Orquestación, Sanitización de Datos y Servidor MCP SonarQube)

### Añadido / Ciclo de Vida del Software (SDLC) & Reglas de Orquestación
- **Marco de Ciclo de Vida Seguro (SSDLC) en `docs/lifecycle/`:**
  - [`docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md`](docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md): Marco de 7 fases con diagramas Mermaid, estándares PSR-12 para PHP 8.4, política de cero datos estáticos, atomicidad transaccional, testing con aislamiento y compuertas de calidad (Quality Gates).
  - [`docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md`](docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md): 10 reglas inmutables de orquestación técnica para agentes de IA y desarrolladores (aislamiento DB, zero-defect gate, tipado estricto, OWASP Top 10, SonarQube Quality Gate, Conventional Commits y trazabilidad documental).
  - [`AGENTS.md`](AGENTS.md): Archivo raíz de orquestación de agente con enlace imperativo al marco de `docs/lifecycle/`.
- **Integración de Servidor MCP SonarQube:**
  - Configuración del servidor MCP oficial `sonarsource/sonarqube-mcp` en `~/.gemini/config/mcp_config.json` conectado al SonarQube local (`http://localhost:9000` vía `http://host.docker.internal:9000`).
  - Habilitación de 29 herramientas de inspección estática, detección de vulnerabilidades y verificación de Quality Gates.

### Corregido & Refactorización
- **Sanitización de Datos Estáticos y Mocks en Producción:**
  - Eliminación de cadenas fijas de prueba (`"FRANCO MORAGA"`, `"Juan Pérez"`, RUTs simulados, montos de $830.000 / $25.000) en [`app/Libraries/PlanillaParser.php`](app/Libraries/PlanillaParser.php).
  - Eliminación de la fórmula simulada de kilos (`100.0 + ($index % 5) * 5.5`) en la importación asistida.
  - Reemplazo de datos fijos en [`app/Views/cosecha/verificar_scan.php`](app/Views/cosecha/verificar_scan.php) por valores dinámicos provenientes de la faena.
  - Removido el `<select name="distribucion_rango">` en [`app/Views/cosecha/scan.php`](app/Views/cosecha/scan.php) a solicitud del usuario para soportar selección personalizada posterior.
- **Aislamiento de Base de Datos de Pruebas:**
  - Creación de base de datos dedicada `agricola_erp_tests` en PostgreSQL para ejecución de PHPUnit vía [`phpunit.xml.dist`](phpunit.xml.dist).
  - Purga completa de registros dummy y datos de prueba en la base de datos operativa `agricola_erp`.

### Pruebas & Calidad (SDLC)
- **Suite Total:** **121 pruebas automatizadas**, **920 aserciones**, 0 errores, 0 fallos (100% pasando).

---

## [1.7.0] - 2026-10-28 (Resolución VB-INC-4BBEEFDAD8 y Consolidación Multi-Hoja de Libros Excel)

### Corregido / Incidencias
- **Resolución de Error 500 `VB-INC-4BBEEFDAD8` en Guardado de Lotes Escaneados:**
  - *Causa raíz:* En faenas multidía procesadas mediante matrices de asistencia (ej. Cuadrilla Franco Moraga), el controlador [`Cosecha::guardarLoteScan`](app/Controllers/Cosecha.php) asignaba `'origen_ingreso' => 'excel_matriz'`, valor no contemplado originalmente en la restricción CHECK de PostgreSQL (`cosecha_registros_origen_ingreso_check`), provocando la abortación de la transacción en la base de datos y un fallo no controlado en auditoría.
  - *Solución implementada:*
    1. Actualizada la restricción CHECK en PostgreSQL y migraciones para aceptar de forma nativa `'excel_matriz'`.
    2. Homologado el guardado en [`Cosecha.php`](app/Controllers/Cosecha.php) con `'excel_import'` y captura estricta `\Throwable $e` con rollback transaccional y registro en log de excepciones para blindar cualquier posible fallo futuro.
    3. Asegurada la propagación del `usuario_id` de la sesión en los registros de auditoría.
- **Corrección de Conteo Parcial ("Solo contó 1 millón"):**
  - El archivo Excel multi-pestaña `FRANCO Septiembre 2026.xlsx` contenía períodos independientes en distintas hojas (como `septiembre 2` y `octubre 2`, cada una por exactamente $1.000.000). Al leer por defecto una sola pestaña o fallar el selector de hojas por falta de `nombreDestino` en la vista, se visualizaba solo la fracción de $1.000.000.

### Añadido / Experiencia de Usuario & Scan Multi-Hoja
- **Motor de Consolidación Automática Multi-Hoja (`PlanillaParser::consolidarTodasLasHojas`):**
  - Al subir un archivo Excel con múltiples pestañas (ej. 7 hojas con 34 fechas de faena entre Agosto y Octubre), el sistema ahora activa automáticamente por defecto la opción **⭐ Todas las hojas (Consolidado general · 7 hojas)**.
  - Consolida la totalidad de fechas operativas (34 días), sumando los 20 trabajadores únicos ($7.340.000) y el rubro de Transporte de cuadrilla ($640.000), totalizando el gran total de faena de **$7.980.000**.
  - Evita duplicación de pagos en fechas que coincidan entre pestañas mediante indexación cronológica única `(fecha, trabajador_id)`.
- **Selector Dinámico de Hojas con Información de Período y Monto:**
  - En la vista [`app/Views/cosecha/verificar_scan.php`](app/Views/cosecha/verificar_scan.php), el selector de pestañas ahora permite conmutar instantáneamente entre el consolidado completo y cualquiera de las hojas individuales (ej. `octubre 3: $2.215.000`, `septiembre 2: $1.000.000`, etc.), recalculando los totales al instante.
  - Soporte para preservar y asentar el concepto de **Transporte de Cuadrilla** en los formularios y logs de auditoría.

### Pruebas & Calidad (SDLC)
- **Suite Total Actualizada:** **103 pruebas unitarias y de integración**, **759 aserciones**, 0 errores, 0 fallos (100% pasando).

---

## [1.6.0] - 2026-10-27 (Buscador Cosechadores, Matriz Cuadrilla Multi-Hoja, Rango Personalizado y Respaldos)

### Añadido / Experiencia de Usuario & Operación en Terreno
- **Unificación de Permisos RBAC y Nombres de Roles (Supervisores vs Admin Técnico):**
  - **`SUPERVISOR` (Julio Hernández)** y **`SUPERVISORA` (Lucía Rodríguez)**: Pasan a compartir de forma simétrica exactamente los mismos permisos operativos en el ERP. Tienen control total sobre el ciclo de cosechadores (crear, editar, eliminar), captura de cosecha diaria, digitalización asistida de fotos y planillas con aprobación de columnas, cálculo de nóminas y exportaciones oficiales.
  - Para los módulos de flota/infraestructura (`Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`), operan en **Modo Consulta** protegiendo los módulos a integrar.
  - **`ADMIN_TECNICO`**: Mantiene en exclusiva el control total del sistema, administración de cuentas de usuario, reseteo de claves, bitácora de auditoría y gestión directa de infraestructura.
- **Plantilla Oficial de Cosecha Vacía para Fundos y Báscula (.xlsx):**
  - Rediseño de [`ExcelExportEngine::generarPlantillaCapturaFundo()`](app/Libraries/ExcelExportEngine.php): se eliminó la precarga automática de trabajadores desde la base de datos para entregar una plantilla 100% limpia, vacía y formalmente estructurada.
  - Formato entablado moderno formal con encabezados corporativos, metadatos de predio y fecha, 40 filas limpias con cuadrícula y formato contable, fórmula de suma viva de kilos y recuadros de firmas formales para Báscula, Cuadrilla y Administración.
- **Aprobación Inicial de Estructura de Columnas (Simple y Minimalista):**
  - En [`app/Views/cosecha/verificar_scan.php`](app/Views/cosecha/verificar_scan.php), incorporación de un componente de aprobación inicial de columnas previo a la carga a la base de datos.
  - Aplica de forma unificada tanto para formatos estructurados (Excel .xlsx, CSV, TSV) como para escaneos fotográficos de báscula (JPG, PNG, WEBP, PDF) con datos aproximados.
  - Diseño visualmente minimalista: muestra las columnas detectadas con su mapeo sugerido (`RUT`, `Nombre`, `Kilos`, `Jornadas`, etc.), permite reajustes en un clic y confirma la aprobación con una transición limpia antes de la revisión manual o asentamiento directo en PostgreSQL.
- **Motor Global de Autocompletado Reactivo y Auto-Rellenado en Vivo (`autocomplete-search.js` & `table-pagination.js`):**
  - Implementación de [`ErpLiveAutocomplete`](public/assets/js/autocomplete-search.js): apenas el usuario ingresa **una sola letra** en cualquier buscador o selector del sistema, se despliega una lista flotante de sugerencias con caracteres coincidentes resaltados (`<mark class="vb-match-highlight">`), seleccionando automáticamente el primer resultado y **rellenando en tiempo real** todos los campos vinculados (modalidad, tarifa pactada, furgón, chofer asignado, cuadrilla y proyección de haberes líquidos).
  - Soporte de navegación fluida por teclado: flechas `Arriba`/`Abajo` (van alternando y rellenando los campos en vivo con cada cambio de selección), tecla `Enter` o `Tab` para confirmar y auto-enfocar el siguiente campo editable (ej: Kilos o Monto), y tecla `Escape` o clic externo para cerrar el menú.
  - Integrado de forma nativa en:
    - **Registro Diario de Cosecha ([`cosecha/registro.php`](app/Views/cosecha/registro.php)):** Buscador de Cosechadores (`#buscarTrabajador`) y Predio/Fundo (`#inputNombreFundo`).
    - **Emisión de Vales de Adelanto ([`maestros/adelantos.php`](app/Views/maestros/adelantos.php)):** Buscador reactivo de trabajadores (`#buscarTrabajadorAdelanto`) que auto-rellena el beneficiario en el modal.
    - **Registro y Edición de Cosechadores ([`maestros/trabajadores.php`](app/Views/maestros/trabajadores.php)):** Buscador reactivo de Chofer / Furgón (`#buscarChoferModal`) que vincula instantáneamente la cuadrilla y chofer asignado.
  - **Buscadores de Tablas en Todo el ERP ([`table-pagination.js`](public/assets/js/table-pagination.js)):** Eliminado el retardo de debounce a 0ms (filtrado instantáneo al primer carácter), conexión dinámica con `<datalist>` autogenerado a partir de los datos de la tabla para sugerencias nativas del navegador, y resaltado visual animado (`.vb-table-single-match`) cuando la búsqueda converge en un único registro, permitiendo enfocarlo de inmediato con `Enter`.
- **Acumulación Incremental de Registros Diarios:**
  - En [`Cosecha::guardar()`](app/Controllers/Cosecha.php), se reemplazó el bloqueo por duplicado: ahora los registros en la misma fecha y trabajador acumulan kilos (*Por kilo*), suman días trabajados (*Por día*, ej: medias jornadas o dobles turnos) o incrementan montos acordados (*A trato*).
- **Rango de Fechas Personalizado ("Desde" - "Hasta") en Liquidaciones:**
  - Incorporación de la opción `Personalizado` con selectores `desde` y `hasta` en [`Liquidacion.php`](app/Controllers/Liquidacion.php) y [`PayrollEngine.php`](app/Libraries/PayrollEngine.php).
  - Los exportadores en [`ExcelExportEngine.php`](app/Libraries/ExcelExportEngine.php) (Consolidado XLSX, Planilla Chofer XLSX, Planilla Fundo XLSX y CSV) operan de forma consistente bajo el rango personalizado seleccionado.
- **Navegación Directa e Intuitiva en Dashboard:**
  - Las 4 tarjetas KPI principales (`Trabajadores`, `Furgones`, `Liquidaciones`, `Adelantos`) ahora son enlaces directos a sus respectivos módulos.
  - El botón "Ver Todo" en faenas recientes dirige directamente al catálogo maestro de cosechadores y cuadrillas (`/maestros/trabajadores`).
- **Motor OpenXML Multi-Hoja y Selector Dinámico de Pestañas en Terreno:**
  - En [`PlanillaParser.php`](app/Libraries/PlanillaParser.php), soporte nativo y completo para libros de trabajo Excel con múltiples pestañas/hojas. Detección automática de la pestaña activa (`activeTab`), listado completo de hojas (`hojas_disponibles`) y escaneo cruzado de hojas accesorias (ej: `Hoja2`) para resolver RUTs de trabajadores sin intervención manual.
  - En [`Scan::cambiarHoja()`](app/Controllers/Scan.php) y [`verificar_scan.php`](app/Views/cosecha/verificar_scan.php): incorporación de un selector interactivo de pestañas en el panel de parámetros. Si el usuario sube un archivo como `FRANCO Septiembre 2026.xlsx` (que contiene 7 hojas: `Hoja1`, `Hoja2`, `septiembre 2`, `septiembre 3`, `Hoja5`, `octubre 2`, `octubre 3`), puede cambiar de hoja en un solo clic y revisar o importar cada período/quincena por separado sin volver a cargar el archivo.
  - Conversión de números seriales de fecha de Excel (`excelSerialToDate`, ej: `46308` -> `2026-10-13`).
  - Detección y procesamiento especializado de planillas de cuadrilla de contratistas (`matriz_asistencia_cuadrilla`, formato `GRUPO FRANCO MORAGA`), discriminando días laborados ($25.000/día), ausencias (`-`) y segregando el rubro `TRANSPORTE` ($80.000/día * 8 = $640.000) con balance financiero exacto de $2.215.000.
  - En [`Cosecha::guardarLoteScan()`](app/Controllers/Cosecha.php), desempaque de días individuales, auto-alta de cosechadores con RUT Módulo 11 y redirección automática al resumen de liquidación del rango escaneado.
- **Acceso al Módulo de Scan en Sidebar:**
  - Habilitada la visibilidad del módulo de Scan para roles `OPERARIO` (Lucía) y `GESTOR_OPERATIVO` (Julio) en la barra de navegación principal.
- **Respaldo Automático Diario y Corrección Integral de Scripts por Lotes Windows (.bat):**
  - Script [`scripts/programar_respaldo_automatico.bat`](scripts/programar_respaldo_automatico.bat) para crear la tarea programada `AgricolaERP_Respaldo_Diario` en el Programador de Tareas de Windows, ejecutando volcados diarios a las 20:00 horas.
  - Corrección de fin de línea a formato binario estricto **CRLF (`\r\n`)** en todos los scripts de la carpeta `scripts/` (`respaldo_base_datos.bat`, `restaurar_base_datos.bat`, `iniciar_servidor_pc1.bat`, `configurar_firewall_pc1.bat`, `crear_acceso_directo_pc1.bat`, `crear_acceso_directo_pc2.bat`, `programar_respaldo_automatico.bat`). Esto elimina el desalineamiento de punteros de `cmd.exe` que provocaba truncamientos de comandos (`o.`, `/d`, `Crear`, `not`, etc.).
  - Reemplazo de etiquetas `:LABEL` dentro de bloques condicionales `if (...)` por saltos estructurados `goto`, escape de ampersands en comandos `title`, y soporte del argumento desatendido `/auto` para respaldos automáticos en segundo plano sin pausas interactivas.

### Pruebas & Calidad (SDLC)
- **101 pruebas unitarias y de integración**, **746 aserciones verificadas**, 0 errores, 0 fallos.
- Nuevas pruebas especializadas en `PlanillaParserTest.php` para extracción de columnas en CSV/Excel/Foto y validación de plantilla vacía en `ExcelExportsTest.php`.

---

## [1.4.0] - 2026-10-26 (Matriz de Permisos Granulares RBAC Estricta: Lucía vs Julio vs Admin)

### Añadido / Seguridad RBAC
- **Matriz de Permisos Granulares Estricta:**
  - **`OPERARIO` (Lucía):** Habilitada para ver (`GET /maestros/trabajadores`) y registrar (`POST /maestros/trabajadores/guardar`) nuevos cosechadores en terreno. Restringida estrictamente con HTTP 403 de modificar (`editar`) o eliminar (`eliminar`) cosechadores. Restringida con HTTP 403 de toda creación, edición o eliminación en otros catálogos maestros.
  - **`GESTOR_OPERATIVO` (Julio):** Autorizado para el ciclo completo de trabajadores (`/maestros/trabajadores`): crear, editar y eliminar/desactivar. Restringido estrictamente con HTTP 403 para crear, editar o eliminar en los módulos de `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos`. Para cualquier cambio de flota o infraestructura, Julio debe contactar al Administrador Técnico.
  - **`ADMIN_TECNICO` / `admin`:** Conserva el control total y exclusivo para el ciclo CRUD de `Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`, `Usuarios` y `Auditoría`.
- **Protección de Alta Rápida de Chofer/Cuadrilla (Opción C):**
  - En [`Maestros::guardarTrabajador`](app/Controllers/Maestros.php#L94-L105), el interruptor `es_chofer=1` valida privilegios técnicos de administración. Si un Operario o Gestor Operativo intenta enviar dicho parámetro, se rechaza y previene la creación no autorizada de infraestructura.
  - El switch visual en [`trabajadores.php`](app/Views/maestros/trabajadores.php) ahora se muestra exclusivamente al rol `ADMIN_TECNICO`.
- **Adaptación Visual de Vistas según Rol:**
  - [`choferes.php`](app/Views/maestros/choferes.php), [`cuadrillas.php`](app/Views/maestros/cuadrillas.php), [`furgones.php`](app/Views/maestros/furgones.php), [`adelantos.php`](app/Views/maestros/adelantos.php): Botones de creación, edición y eliminación ocultos para usuarios no administradores, mostrando la etiqueta *Modo Consulta*.

### Pruebas & Calidad (SDLC)
- **4 Nuevas Pruebas de Autorización Granular en `ComprehensiveAuditMvpTest.php`:**
  - `testLuciaOperarioPuedeCrearTrabajadorPeroNoModificarNiEliminar`: Valida que Lucía crea cosechadores pero es rechazada con HTTP 403 al intentar editar o eliminar.
  - `testLuciaOperarioNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Lucía en choferes, cuadrillas, furgones y adelantos.
  - `testJulioGestorOperativoPuedeCrearModificarYEliminarTrabajadores`: Valida ciclo completo de creación, edición y eliminación de cosechadores por Julio.
  - `testJulioGestorOperativoNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Julio al intentar crear, editar o eliminar en choferes, cuadrillas, furgones o adelantos.
- **Suite Total Actualizada:** **96 pruebas unitarias y de integración**, **830 aserciones**, 0 errores, 0 fallos (100% pasando).

---

## [1.3.1] - 2026-10-26 (CRUD Completo de Maestros, Cuentas y Accesos & Ajuste Plantilla Excel Báscula)

### Añadido
- **CRUD Completo de Maestros del Sistema:**
  - **Trabajadores / Cosechadores (`/maestros/trabajadores`):** Métodos `editarTrabajador` y `eliminarTrabajador` con modal de edición, validación estricta Módulo 11 de RUT chileno, formateo canónico y desactivación protegida cuando existen pesajes históricos.
  - **Choferes / Jefes de Cuadrilla (`/maestros/choferes`):** Métodos `guardarChofer`, `editarChofer` y `eliminarChofer` con modal de creación, modal de edición, validación M11, gestión de tarifa de transporte y control de dependencias.
  - **Cuadrillas Agrícolas (`/maestros/cuadrillas`):** Métodos `guardarCuadrilla`, `editarCuadrilla` y `eliminarCuadrilla` con asignación obligatoria de Chofer/Jefe de cuadrilla.
  - **Furgones de Transporte (`/maestros/furgones`):** Métodos `guardarFurgon`, `editarFurgon` y `eliminarFurgon` con gestión de patente en mayúsculas, capacidad de asientos y asignación a chofer.
  - **Vales de Adelanto (`/maestros/adelantos`):** Endpoint `eliminarAdelanto` para anulación segura de vales con registro en auditoría. Incorporado botón de impresión de comprobante oficial de caja para cada vale.
  - **Auto-relleno Reactivo Cuadrilla <-> Chofer (`/maestros/trabajadores`):** Sincronización bidireccional automática en los modales de nuevo cosechador y edición. Seleccionar una cuadrilla asigna automáticamente su chofer a cargo, y seleccionar un chofer asigna automáticamente su cuadrilla.
  - **Boleta Oficial de Vale de Adelanto (`/boleta/adelanto/(:num)`):** Nueva vista imprimible en formato A4/Oficio de 1 página con marca de agua centrada, monto en números y palabras en pesos chilenos (`PayrollEngine::convertirNumeroAPalabras`), datos del cosechador, declaración laboral de recibo, recuadro de huella digital y firmas formales.
- **CRUD Completo de Cuentas y Accesos (`/admin/usuarios`):**
  - Soporte para creación de rol `OPERARIO` en adición a `ADMIN_TECNICO` y `GESTOR_OPERATIVO`.
  - Endpoint `editarUsuario`: actualización segura de nombre, email, rol y estado activo, con protección contra auto-degradación o auto-bloqueo del administrador en sesión.
  - Endpoint `eliminarUsuario`: protección contra auto-eliminación, y desactivación permanente de seguridad si el usuario posee registros en `cosecha_registros`, `adelantos` o `auditoria_logs`.
- **Nuevas Pruebas Automatizadas en `ComprehensiveAuditMvpTest.php`:**
  - `testPlantillaExcelFundoFormatoEnteroSinComasEnColumnaNumero`
  - `testAdminCrudUsuariosCompleto`
  - `testMaestrosTrabajadoresCrudCompleto`
  - `testMaestrosChoferesCrudCompleto`
  - `testMaestrosCuadrillasCrudCompleto`
  - `testMaestrosFurgonesCrudCompleto`
  - `testMaestrosAdelantoEliminar`
  - `testImprimirComprobanteValeAdelanto`
  - `testConvertirNumeroAPalabras`
  - Suite total: **92 pruebas unitarias y de integración**, **792 aserciones**, 100% exitosas.

### Corregido
- **Plantilla Oficial de Cosecha para Fundos y Báscula (`.xlsx`):**
  - En `ExcelExportEngine::buildStylesXml()`, se corrigió el formato numérico `numFmtId="166"` de `#,##0.0` a `0`.
  - La columna correlativa **N°** ahora se renderiza en Excel como un entero puro (`1`, `2`, `3`...), sin comas ni decimales.
  - La columna de **Kilos Cosechados** conserva sus decimales institucionales mediante `numFmtId="165"` (`#,##0.00 "kg"`).

---

## [1.4.0] - 2026-10-26 (Matriz de Permisos Granulares RBAC Estricta: Lucía vs Julio vs Admin)

### Añadido / Seguridad RBAC
- **Matriz de Permisos Granulares Estricta:**
  - **`OPERARIO` (Lucía):** Habilitada para ver (`GET /maestros/trabajadores`) y registrar (`POST /maestros/trabajadores/guardar`) nuevos cosechadores en terreno. Restringida estrictamente con HTTP 403 de modificar (`editar`) o eliminar (`eliminar`) cosechadores. Restringida con HTTP 403 de toda creación, edición o eliminación en otros catálogos maestros.
  - **`GESTOR_OPERATIVO` (Julio):** Autorizado para el ciclo completo de trabajadores (`/maestros/trabajadores`): crear, editar y eliminar/desactivar. Restringido estrictamente con HTTP 403 para crear, editar o eliminar en los módulos de `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos`. Para cualquier cambio de flota o infraestructura, Julio debe contactar al Administrador Técnico.
  - **`ADMIN_TECNICO` / `admin`:** Conserva el control total y exclusivo para el ciclo CRUD de `Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`, `Usuarios` y `Auditoría`.
- **Protección de Alta Rápida de Chofer/Cuadrilla (Opción C):**
  - En [`Maestros::guardarTrabajador`](app/Controllers/Maestros.php#L94-L105), el interruptor `es_chofer=1` valida privilegios técnicos de administración. Si un Operario o Gestor Operativo intenta enviar dicho parámetro, se rechaza y previene la creación no autorizada de infraestructura.
  - El switch visual en [`trabajadores.php`](app/Views/maestros/trabajadores.php) ahora se muestra exclusivamente al rol `ADMIN_TECNICO`.
- **Adaptación Visual de Vistas según Rol:**
  - [`choferes.php`](app/Views/maestros/choferes.php), [`cuadrillas.php`](app/Views/maestros/cuadrillas.php), [`furgones.php`](app/Views/maestros/furgones.php), [`adelantos.php`](app/Views/maestros/adelantos.php): Botones de creación, edición y eliminación ocultos para usuarios no administradores, mostrando la etiqueta *Modo Consulta*.

### Pruebas & Calidad (SDLC)
- **4 Nuevas Pruebas de Autorización Granular en `ComprehensiveAuditMvpTest.php`:**
  - `testLuciaOperarioPuedeCrearTrabajadorPeroNoModificarNiEliminar`: Valida que Lucía crea cosechadores pero es rechazada con HTTP 403 al intentar editar o eliminar.
  - `testLuciaOperarioNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Lucía en choferes, cuadrillas, furgones y adelantos.
  - `testJulioGestorOperativoPuedeCrearModificarYEliminarTrabajadores`: Valida ciclo completo de creación, edición y eliminación de cosechadores por Julio.
  - `testJulioGestorOperativoNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Julio al intentar crear, editar o eliminar en choferes, cuadrillas, furgones o adelantos.
- **Suite Total Actualizada:** **96 pruebas unitarias y de integración**, **830 aserciones**, 0 errores, 0 fallos (100% pasando).

---

## [1.3.0] - 2026-10-26 (Flexibilidad Operativa de Terreno & Desacoplamiento de Fundos)

### Modificado / Evolución de Negocio
- **Desacoplamiento del Maestro de Fundos (Evolución RF-07):** Se eliminó la dependencia rígida de un catálogo maestro preestablecido de fundos y tarifas fijas. En terreno agrícola, los operadores desconocen de antemano el nombre exacto de los predios o las tarifas que se pactarán diariamente.
- **Registro Diario Libre y Dinámico (`/cosecha/registro`):** El formulario de captura diaria ahora permite ingresar libremente cualquier nombre de predio/lote mediante un campo abierto con datalist de sugerencias, o dejarlo en blanco (asignándose automáticamente a *"Predio General"*).
- **Tarifa Base al Vuelo:** Se permite definir e ingresar la tarifa pactada directamente al momento del pesaje sin depender de valores estáticos preconfigurados.
- **Resolución Transparente en Backend (`FundoModel::resolverOCrearFundo`):** El sistema busca o genera automáticamente el registro del predio en segundo plano, manteniendo 100% compatibles todas las relaciones y reportes históricos (`JOIN fundos`) sin alterar la integridad referencial.
- **Redirección Amigable de Ruta:** Se descontinuó `/maestros/fundos`, redirigiendo automáticamente a `/cosecha/registro` con mensaje informativo para no romper accesos directos.

### Eliminado
- Eliminada la vista [`app/Views/maestros/fundos.php`](app/Views/maestros/fundos.php) y el enlace correspondiente del menú lateral en [`app/Views/layouts/main.php`](app/Views/layouts/main.php).

### Pruebas & Calidad (SDLC)
- **3 Nuevas Pruebas Automatizadas en `ComprehensiveAuditMvpTest.php`:**
  - `testResolverOCrearFundoAlVuelo`: Validación de resolución case-insensitive, fallback 'Predio General' y creación de nuevos predios.
  - `testRegistroDiarioSinFundoPreestablecido`: Validación end-to-end de captura en terreno con predio y tarifa libres.
  - `testRutaMaestroFundosRedirigeARegistro`: Verificación de redirección limpia sin errores 404 ni excepciones.
- **Suite Total Actualizada:** 83 pruebas unitarias y de integración, 716 aserciones, 0 errores, 0 fallos.

---

## [1.4.0] - 2026-10-26 (Matriz de Permisos Granulares RBAC Estricta: Lucía vs Julio vs Admin)

### Añadido / Seguridad RBAC
- **Matriz de Permisos Granulares Estricta:**
  - **`OPERARIO` (Lucía):** Habilitada para ver (`GET /maestros/trabajadores`) y registrar (`POST /maestros/trabajadores/guardar`) nuevos cosechadores en terreno. Restringida estrictamente con HTTP 403 de modificar (`editar`) o eliminar (`eliminar`) cosechadores. Restringida con HTTP 403 de toda creación, edición o eliminación en otros catálogos maestros.
  - **`GESTOR_OPERATIVO` (Julio):** Autorizado para el ciclo completo de trabajadores (`/maestros/trabajadores`): crear, editar y eliminar/desactivar. Restringido estrictamente con HTTP 403 para crear, editar o eliminar en los módulos de `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos`. Para cualquier cambio de flota o infraestructura, Julio debe contactar al Administrador Técnico.
  - **`ADMIN_TECNICO` / `admin`:** Conserva el control total y exclusivo para el ciclo CRUD de `Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`, `Usuarios` y `Auditoría`.
- **Protección de Alta Rápida de Chofer/Cuadrilla (Opción C):**
  - En [`Maestros::guardarTrabajador`](app/Controllers/Maestros.php#L94-L105), el interruptor `es_chofer=1` valida privilegios técnicos de administración. Si un Operario o Gestor Operativo intenta enviar dicho parámetro, se rechaza y previene la creación no autorizada de infraestructura.
  - El switch visual en [`trabajadores.php`](app/Views/maestros/trabajadores.php) ahora se muestra exclusivamente al rol `ADMIN_TECNICO`.
- **Adaptación Visual de Vistas según Rol:**
  - [`choferes.php`](app/Views/maestros/choferes.php), [`cuadrillas.php`](app/Views/maestros/cuadrillas.php), [`furgones.php`](app/Views/maestros/furgones.php), [`adelantos.php`](app/Views/maestros/adelantos.php): Botones de creación, edición y eliminación ocultos para usuarios no administradores, mostrando la etiqueta *Modo Consulta*.

### Pruebas & Calidad (SDLC)
- **4 Nuevas Pruebas de Autorización Granular en `ComprehensiveAuditMvpTest.php`:**
  - `testLuciaOperarioPuedeCrearTrabajadorPeroNoModificarNiEliminar`: Valida que Lucía crea cosechadores pero es rechazada con HTTP 403 al intentar editar o eliminar.
  - `testLuciaOperarioNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Lucía en choferes, cuadrillas, furgones y adelantos.
  - `testJulioGestorOperativoPuedeCrearModificarYEliminarTrabajadores`: Valida ciclo completo de creación, edición y eliminación de cosechadores por Julio.
  - `testJulioGestorOperativoNoPuedeCrearNiEliminarOtrosMaestros`: Valida rechazo 403 a Julio al intentar crear, editar o eliminar en choferes, cuadrillas, furgones o adelantos.
- **Suite Total Actualizada:** **96 pruebas unitarias y de integración**, **830 aserciones**, 0 errores, 0 fallos (100% pasando).

---

## [1.0.0] - 2026-10-22 (Auditoría Integral y Cierre de MVP)

### Añadido
- **Exportación Paramétrica CSV (RF-16):** Implementado endpoint `/liquidacion/exportar_csv` en `Liquidacion.php` con codificación UTF-8 con BOM y separador punto y coma (`;`), permitiendo la apertura nativa directa en Microsoft Excel sin deformación tipográfica.
- **Migración Canónica CI4:** Creada migración formal `2026-10-22-140000_CreateAgricolaSchema.php` en `app/Database/Migrations/` para despliegues reproducibles con `php spark migrate`.
- **Suite de Pruebas de Auditoría (`tests/ComprehensiveAuditMvpTest.php`):** 8 nuevas pruebas automatizadas que cubren autenticación segura, exportación paramétrica con BOM, condicionalidad de furgón según RN-03, alertas de saldo negativo, validación de RUT en casos límite y prevención de inyecciones.
- **Guía de Seguridad y Desarrollo Seguro (`docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md`):** Detalle de controles OWASP Top 10 y ASVS adaptados al entorno agrícola.
- **Guía de Base de Datos y Backups (`docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md`):** Instrucciones de migración, índices de rendimiento y comandos de respaldo/recuperación.
- **Informe de Diagnóstico y Auditoría Integral (`docs/auditoria/01_DIAGNOSTICO_AUDITORIA_INTEGRAL.md` y `02_INFORME_FINAL_AUDITORIA_MVP.md`).**

### Corregido
- **Autenticación y UsuarioModel (RF-01, RF-02):** Refactorizado completamente `UsuarioModel.php` para apuntar a la tabla canónica `usuarios` (`email`, `password_hash`, `rol`, `is_active`), erradicando dependencias rotas hacia tablas inexistentes (`roles`, `personal`).
- **Hash de Contraseña de Administrador:** Corregido el hash de contraseña en `docker/db/init.sql` y base de datos para habilitar el acceso oficial del usuario `admin@ejemplo.com`.
- **Vista de Inicio de Sesión (`app/Views/login.php`):** Sustituida la interfaz antigua de viña por el branding corporativo de *Agrícola Demo SpA* con paleta oficial, logo institucional y token CSRF.
- **Parametrización de Tarifa de Furgón (RN-03):** En `Cosecha::guardar` y `Cosecha::guardarLoteScan`, eliminada la tarifa fija estática `0.0` y en su lugar se lee la tarifa de transporte configurada en el chofer habitual o en el formulario, respetando pasaje liberado ($0.0) y cobro condicional a producción.
- **Protección CSRF:** Activado el filtro `csrf` en `app/Config/Filters.php` para todas las peticiones `POST` transaccionales.
- **Vulnerabilidad de Expiración de Sesión (RF-03):** Ajustada la expiración de sesión a 1800 segundos (30 minutos) en `.env`.
- **Manejo Robusto de Fechas:** Añadida protección try/catch ante cadenas de fecha malformadas en `PayrollEngine::resolvePeriodDates`.

### Eliminado / Aislado
- Aisladas las dependencias y llamadas a tablas inexistentes de SGI VGH en `Home::menu()`, redirigiendo transparentemente al dashboard oficial del ERP ERP Agrícola.
- Desconectados controladores y modelos fuera de alcance (`InsumoController`, `LaborController`, etc.) de las rutas operativas del MVP.
