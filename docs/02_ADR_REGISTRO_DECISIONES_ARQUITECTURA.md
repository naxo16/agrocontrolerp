# 🏛️ Registro de Decisiones de Arquitectura (ADR)
## Proyecto: Web ERP Cosecha & Liquidaciones Agrícolas
### Empresa: Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## Índice de ADRs
* [ADR-001: Selección de PostgreSQL 16 como Motor de Base de Datos Transaccional](#adr-001-selección-de-postgresql-16-como-motor-de-base-de-datos-transaccional)
* [ADR-002: El Chofer / Capataz como Llave de Negocio Única en Cuadrillas y Transporte](#adr-002-el-chofer--capataz-como-llave-de-negocio-única-en-cuadrillas-y-transporte)
* [ADR-003: Almacenamiento Estático de Tarifas Aplicadas (Inmutabilidad Financiera)](#adr-003-almacenamiento-estático-de-tarifas-aplicadas-inmutabilidad-financiera)
* [ADR-004: Containerización con Docker Compose para Despliegue Multi-PC en Red Local](#adr-004-containerización-con-docker-compose-para-despliegue-multi-pc-en-red-local)
* [ADR-005: Flujo de Doble Verificación Humana para Ingestión de Planillas Manuscritas](#adr-005-flujo-de-doble-verificación-humana-para-ingestión-de-planillas-manuscritas)
* [ADR-006: Arquitectura CSS3 BEM y Paleta Institucional Guiada por Isotipo Oficial](#adr-006-arquitectura-css3-bem-y-paleta-institucional-guiada-por-isotipo-oficial)
* [ADR-007: Auditoría Transaccional Centralizada con Cargas JSONB](#adr-007-auditoría-transaccional-centralizada-con-cargas-jsonb)
* [ADR-008: Evolución a Monolito Desacoplado y Modular con Capa de Servicios y API RESTful](#adr-008-evolución-a-monolito-desacoplado-y-modular-con-capa-de-servicios-y-api-restful)
* [ADR-009: Automatización de Integración Continua (CI) con GitHub Actions y Certificación Estricta SonarQube](#adr-009-automatización-de-integración-continua-ci-con-github-actions-y-certificación-estricta-sonarqube)
* [ADR-010: Motor de Ingestión Heurístico Tolerante a Formatos Heterogéneos en Planillas Excel](#adr-010-motor-de-ingestión-heurístico-tolerante-a-formatos-heterogéneos-en-planillas-excel)

---

## ADR-001: Selección de PostgreSQL 16 como Motor de Base de Datos Transaccional
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026
* **Decisores:** Equipo de Arquitectura de Software & Analista Programador

### Contexto
El sistema gestiona nómina agrícola en tiempo real, pesajes por kilo, cálculos acumulados de tarifas, retenciones de transporte y préstamos personales. Se requiere precisión monetaria absoluta (`NUMERIC(12,2)`), soporte nativo de transacciones ACID para importaciones masivas de 5.000+ filas y capacidades para almacenar logs en JSONB.

### Alternativas Consideradas
1. **PostgreSQL 16:** Motor relacional robusto con soporte avanzado de tipos numéricos exactos, JSONB indexable (GIN), integridad referencial estricta y aislamiento transaccional probado.
2. **MySQL 8 / MariaDB:** Relacional estándar, pero con menor flexibilidad en tipos JSON estructurados y mayor propensión a conversiones de tipo implícitas riesgosas en cálculos de nómina.
3. **MongoDB:** Base de datos documental NoSQL; carece de joins relacionales eficientes para nómina compleja y no asegura consistencia financiera estricta ante operaciones masivas concurrentes.

### Decisión
Se elige **PostgreSQL 16** como el motor estándar del ERP. Las consultas de consolidación de liquidación (`BETWEEN`, `SUM`, `GROUP BY`) se benefician de sus planes de ejecución optimizados y del bloqueo por fila (`SELECT FOR UPDATE`).

### Consecuencias
* **Positivas:** Cero inconsistencias en centavos o redondeos; transacciones atómicas que abortan completamente si una fila de una planilla Excel tiene un error; soporte para triggers de auditoría.
* **Negativas:** Mayor consumo de memoria RAM base comparado con SQLite, justificado plenamente por el volumen y criticidad financiera del negocio.

---

## ADR-002: El Chofer / Capataz como Llave de Negocio Única en Cuadrillas y Transporte
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
En la toma de requerimientos inicial se identificó que en la faena agrícola real, los vehículos (furgones) sufren fallas mecánicas frecuentes, pasan a revisión técnica o son reemplazados temporalmente por camionetas de arriendo. Sin embargo, el **chofer/dueño del servicio** es quien congrega y traslada a los mismos trabajadores (su cuadrilla) día a día. Usar la patente del furgón como clave principal rompería la continuidad histórica del personal cuando el chofer conduce otro vehículo.

### Alternativas Consideradas
1. **Patente del Furgón como Clave:** Obligaría a reasignar decenas de trabajadores en la base de datos cada vez que un vehículo ingresa a taller mecánico.
2. **Chofer/Jefe de Cuadrilla (por RUT) como Clave Central:** El chofer es la entidad persistente. El furgón pasa a ser un activo asignado al chofer.

### Decisión
Se adopta el **Chofer/Capataz (RUT)** como la llave de negocio para la agrupación de cuadrillas y el cobro de pasajes. En la base de datos, la tabla `choferes_jefes` es el pivote, mientras que `furgones` mantiene una relación foránea opcional hacia su chofer habitual.

### Consecuencias
* **Positivas:** Estabilidad absoluta de las cuadrillas; reportes históricos coherentes de producción por capataz; flexibilidad operativa en terreno.
* **Negativas:** Se debe concientizar a los supervisores de que al cambiar de chofer se produce un traspaso de cuadrilla.

---

## ADR-003: Almacenamiento Estático de Tarifas Aplicadas (Inmutabilidad Financiera)
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
En una arquitectura puramente normalizada, la tarifa por kilo o por día se consultaría mediante un `JOIN` dinámico a la tabla `fundos`. No obstante, si a mediados de temporada el fundo sube la tarifa de $600 a $650, calcular una liquidación de un mes anterior provocaría un recálculo retroactivo erróneo, alterando balances ya pagados a los cosechadores.

### Alternativas Consideradas
1. **Cálculo siempre dinámico vía JOIN:** Riesgo crítico de alteración de pagos históricos ante cualquier actualización en el maestro de predios.
2. **Tabla de Historial de Tarifas con Rangos de Fechas:** Complejidad innecesaria en consultas de agregación y joins temporales (`fundo_id AND fecha BETWEEN desde AND hasta`).
3. **Desnormalización Controlada en la Fila Transaccional:** Cada registro en `cosecha_registros` almacena `tarifa_aplicada`, `descuento_furgon` y `pago_bruto`.

### Decisión
Se implementa la **desnormalización controlada**. Al crear el pesaje diario, el sistema consulta el valor por defecto del fundo y lo copia en la columna `tarifa_aplicada` de esa fila puntual. Si el supervisor pactó una tarifa especial para ese día, se guarda dicho valor estático.

### Consecuencias
* **Positivas:** Inmutabilidad contable total; las liquidaciones pasadas son 100% reproducibles y reproducen con fidelidad los comprobantes físicos emitidos.
* **Negativas:** Leve incremento en bytes por registro, insignificante frente a la seguridad jurídica y contable obtenida.

---

## ADR-004: Containerización con Docker Compose para Despliegue Multi-PC en Red Local
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
El software debe operar en las oficinas de *Agrícola AgrÃ­cola Demo SpA* donde existen dos o más computadores trabajando en red local (LAN) y supervisores ingresando datos. Instalar individualmente PHP, Composer, extensiones nativas, Nginx y PostgreSQL en cada máquina genera fricción por versiones de Windows, permisos y dependencias rotas.

### Alternativas Consideradas
1. **Instalación Manual (XAMPP / WAMP / Postgres Local):** Frágil, propensa a desincronización de configuraciones y difícil de replicar en computadores de respaldo.
2. **Arquitectura Docker Compose Multi-Contenedor:**
   - Contenedor 1: PHP 8.4-FPM con extensiones optimizadas (`pdo_pgsql`, `intl`, `gd`, `zip`).
   - Contenedor 2: Nginx Alpine ligero exponiendo el puerto `8080`.
   - Contenedor 3: PostgreSQL 16 con volumen persistente en disco del PC Servidor.

### Decisión
Se estandariza el empaquetado bajo **Docker Compose**. El computador principal actúa como nodo servidor de la base de datos y aplicación; los demás computadores de la oficina se conectan mediante el navegador web apuntando a la IP local (ej. `http://192.168.1.100:8080`).

### Consecuencias
* **Positivas:** Puesta en marcha con un solo clic (`docker compose up -d`); cero problemas de versiones de PHP; backups centralizados en el volumen de PostgreSQL; portable a la nube (AWS/DigitalOcean) sin reescribir configuración.
* **Negativas:** Requiere tener Docker Desktop o Docker Engine activo en el equipo asignado como servidor local.

---

## ADR-005: Flujo de Doble Verificación Humana para Ingestión de Planillas Manuscritas
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
Muchos campos agrícolas carecen de conectividad o computadores en el punto de pesaje, por lo que el capataz anota en hojas de cuaderno o planillas impresas a mano. La caligrafía en terreno suele ser defectuosa (dígitos confusos como 7 y 1, o 8 y 3). Un proceso de OCR 100% automático sin intervención humana provocaría pagos indebidos o quejas de cosechadores.

### Alternativas Consideradas
1. **OCR totalmente automático directo a nómina:** Alto riesgo de errores económicos por dígitos mal leídos.
2. **Digitación manual 100% desde cero:** Lenta, genera retrasos en el pago y fatiga en los operadores de oficina.
3. **Flujo Híbrido Human-in-the-Loop (Scan Asistido):** El supervisor sube la foto; el backend ejecuta el OCR y presenta una pantalla dividida con la imagen a la izquierda y la grilla editable a la derecha, resaltando en amarillo los campos dudosos para validación del operador antes de persistir.

### Decisión
Se aprueba el **Flujo Híbrido Asistido (ADR-005)** implementado en la tabla `planillas_scan` con estados: `pendiente` → `verificado` → `procesado`.

---

## ADR-006: Arquitectura CSS3 BEM y Paleta Institucional Guiada por Isotipo Oficial
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
El sistema requiere una identidad corporativa profesional, legible bajo la luz solar en tablets o teléfonos en terreno y cómoda para digitación continua en oficinas. Además, se cuenta con la paleta e isotipo oficial en `assets/img/logo-default.svg`.

### Decisión
Se estructuran hojas de estilo mediante la metodología **BEM (Block Element Modifier)** sin sobrecargar con frameworks pesados que ralenticen la carga móvil. Se adopta la paleta cromática del logo:
* Primario: Hoja de Vid (`#13490B` / `#206D15`).
* Secundario: Uva / Berries (`#550E3A` / `#7D4DC3`).
* Alertas y Saldos Negativos: Frutilla (`#D92027`).

---

## ADR-007: Auditoría Transaccional Centralizada con Cargas JSONB
* **Estado:** Aceptado
* **Fecha:** 20 de Octubre de 2026

### Contexto
En liquidaciones agrícolas existen disputas sobre si una tarifa fue modificada a posteriori o si se alteraron kilos recolectados. Se requiere una auditoría contable inalterable.

### Decisión
Se implementa la tabla `auditoria_logs` en PostgreSQL almacenando `datos_anteriores` y `datos_nuevos` en formato binario `JSONB`, junto con el ID de usuario, la acción ejecutada (`INSERT`, `UPDATE`, `DELETE`) y la dirección IP de origen.

---

## ADR-008: Evolución a Monolito Desacoplado y Modular con Capa de Servicios y API RESTful
* **Estado:** Aceptado
* **Fecha:** 30 de Octubre de 2026
* **Decisores:** Equipo de Arquitectura de Software & Analista Programador

### Contexto
El ERP requería superar las limitaciones del patrón MVC acoplado tradicional, donde los controladores web gestionaban simultáneamente lógica de negocio, validaciones complejas de nómina/cosecha y renderizado HTML completo. Esta rigidez provocaba que el frontend no pudiera interactuar de forma reactiva ni asíncrona ante importaciones de planillas, actualizaciones de cuadrillas o recálculos de liquidaciones sin recargar toda la página. Asimismo, para asegurar escalabilidad y mantenibilidad conforme a los estándares de `docs/lifecycle/`, se necesitaba desacoplar la lógica de dominio en módulos reutilizables tanto por las vistas tradicionales como por interfaces de API RESTful.

### Alternativas Consideradas
1. **Mantener MVC monolítico tradicional:** Seguir dependiendo de vistas renderizadas en servidor con inyección estática de variables en `<script>` tags. Descartado por fragilidad, falta de reactividad y acoplamiento severo entre vista y controladores.
2. **Microservicios distribuidos:** Dividir la solución en múltiples repositorios/servicios independientes (Auth, Cosecha, Liquidaciones, Cuadrillas). Descartado por complejidad operativa innecesaria para el despliegue local actual en red LAN agrícola.
3. **Monolito Desacoplado y Modular (Modular Monolith) con Capa de Servicios y API RESTful:**
   - **Capa de Servicios de Dominio (`app/Services/`):** Clases de servicio independientes (`CosechaService`, `LiquidacionService`, `TrabajadorService`, `DashboardService`) que encapsulan la lógica de negocio, transacciones atómicas de base de datos, cálculo de nómina y auditoría.
   - **Controladores API RESTful (`app/Controllers/Api/`):** Controladores delgados que exponen endpoints JSON estándar bajo `/api/v1/` con sobre envolvente uniforme (`BaseApiController`).
   - **Cliente API Asíncrono en Frontend (`public/assets/js/api-client.js`):** Capa JS desacoplada con manejo transparente de cabeceras de seguridad (`X-CSRF-TOKEN`, `X-Requested-With`) y promesas asíncronas para consumo reactivo.

### Decisión
Se implementa la arquitectura de **Monolito Desacoplado y Modular (ADR-008)**. Los controladores web y los endpoints API consumen idénticos servicios de dominio (`app/Services/`), eliminando la duplicación de lógica. El frontend web interactúa de forma asíncrona mediante el cliente API (`window.vbApi`), permitiendo que acciones como la importación masiva de planillas, la selección dinámica de cuadrillas por chofer y la consulta de KPIs en tiempo real actualicen la UI sin recargar la página.

### Consecuencias
* **Positivas:**
  - Desacoplamiento total entre capa de presentación y reglas de negocio.
  - Facilidad de pruebas unitarias e integración en `app/Services/` y `app/Controllers/Api/` sin dependencias de sesión web ni mocks.
  - El frontend puede enriquecerse o migrarse progresivamente a frameworks modernos (React/Vue) sin alterar el backend.
  - Tiempos de respuesta inmediatos y experiencia de usuario fluida en terreno y oficina.
* **Negativas:**
  - Requiere mantener la sincronización de tokens CSRF en peticiones AJAX/Fetch mediante el cliente centralizado `api-client.js`.

---

## ADR-009: Automatización de Integración Continua (CI) con GitHub Actions y Certificación Estricta SonarQube
* **Estado:** Aceptado
* **Fecha:** 30 de Octubre de 2026
* **Decisores:** Equipo de Arquitectura de Software & Analista Programador

### Contexto
Para garantizar que ningún cambio de código introduzca regresiones de seguridad, fallos de sintaxis o degradación de deuda técnica en `agricola_erp`, se requería automatizar las inspecciones estáticas mediante GitHub Actions en cada commit y Pull Request hacia las ramas `main` y `develop`, integrando el análisis oficial de SonarQube bajo la política de tolerancia cero (Quality Gate `SSDLC Strict 100`).

### Decisión
Se implementa el flujo automatizado [`.github/workflows/sonar.yml`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/.github/workflows/sonar.yml) utilizando la acción oficial `SonarSource/sonarqube-scan-action@v4`. Se calibra [`sonar-project.properties`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/sonar-project.properties) con exclusiones rigurosas de librerías vendor, cachés y assets legacy, configurando reglas multicriterio para solventar falsos positivos de templates PHP server-side.

### Consecuencias
* **Positivas:**
  - Inspección continua automática en cada pull request y push.
  - Asegura el mantenimiento de la calificación Triple-A (A en Fiabilidad, A en Seguridad, A en Mantenibilidad) y 0 vulnerabilidades.
  - Control de concurrencia (`cancel-in-progress: true`) que optimiza los recursos de CI.
* **Negativas:**
  - Requiere mantener configurados los secretos de repositorio (`SONAR_TOKEN`, `SONAR_HOST_URL`) en GitHub.

---

## ADR-010: Motor de Ingestión Heurístico Tolerante a Formatos Heterogéneos en Planillas Excel
* **Estado:** Aceptado
* **Fecha:** 30 de Octubre de 2026
* **Decisores:** Equipo de Arquitectura de Software & Analista Programador

### Contexto
En faenas agrícolas reales, las planillas remitidas por supervisores de campo presentan alta heterogeneidad: encabezados no estándar, filas de totales o comentarios intercaladas, RUTs con formatos variados, hojas múltiples con nombres arbitrarios y celdas combinadas. Un parser rígido causaba caídas del sistema o importación de datos irreales y duplicados.

### Decisión
Se refactoriza y potencia [`PlanillaParser.php`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/app/Libraries/PlanillaParser.php) dotándolo de heurísticas tolerantes a fallos:
1. Detección dinámica y semántica de columnas (RUT, Nombre, Kilos, Días, Modalidad, Chofer, Fundo) sin importar el orden ni mayúsculas/minúsculas.
2. Limpieza exhaustiva y saneamiento de RUT con validación Módulo 11, descartando filas informativas, subtotales o encabezados repetidos.
3. Agrupación y deduplicación atómica intra-planilla con resolución de identidades y prevención de registros fantasma.
4. Soporte para ingesta masiva de más de 5.000 filas bajo transacciones atómicas (`BEGIN / COMMIT / ROLLBACK`).

### Consecuencias
* **Positivas:**
  - Robustez operativa: el sistema procesa sin fallos planillas complejas y desordenadas (ej. planillas históricas de choferes y contratistas).
  - Cero corrupción de la base de datos de producción; cualquier inconsistencia irrecuperable aborta atómicamente la transacción.
* **Negativas:**
  - Mayor costo computacional en memoria durante el parseo inicial de libros extensos (mitigado mediante lectura en chunks con PhpSpreadsheet).
