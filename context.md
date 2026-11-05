# 🍇 Contexto del Proyecto: Web ERP Agrícola Cosecha & Gestión
## **Sistema Transaccional de Cosecha, Cuadrillas, Transporte y Liquidaciones Multiperíodo (Marca Blanca)**

**Sistema:** Web ERP Transaccional de Cosecha, Cuadrillas, Transporte y Liquidaciones Multiperíodo  
**Versión Actual:** 3.0.0 (Monolito Desacoplado Modular, CI/CD GitHub Actions & Certificación SonarQube Quality Gate A)  
**Última Actualización:** Noviembre de 2026  

---

## 1. Contexto del Negocio y Dominio

El ERP opera como una solución integral para contratistas de servicios agrícolas y recolección de fruta (uva, arándanos, moras, frambuesas y cerezas) en zonas de alta producción. Su actividad principal comprende la recepción de personal, pesaje en báscula, coordinación logística de transporte y liquidación de cosechadores para temporadas intensivas.

La faena agrícola se caracteriza por:
* **Alta rotación y volumen de personal:** Cosechadores en campo contratados bajo modalidades variables (*Por Kilo*, *Por Día/Jornal* y *A Trato*).
* **Flota de transporte dedicada:** Traslado de cuadrillas desde sectores rurales hasta los fundos en vehículos con capacidad homologada entre 12 y 15 pasajeros. **El servicio de transporte es 100% gratuito ($0 de descuento)** para todos los cosechadores por política estándar del contratista.
* **Logística centrada en el Chofer como Jefe de Cuadrilla:** El chofer (`choferes_jefes`) lidera y responde por su grupo de cosechadores. El sistema permite dar de alta y asignar choferes, furgones y cuadrillas desde el módulo de cosechadores.
* **Liquidaciones de alta frecuencia y precisión:** Pagos semanales, quincenales o mensuales con descuento automático de anticipos (vales en efectivo), requiriendo tolerancia de cálculo $0 y emisión de boletas legales con firma y código QR canónico.

---

## 2. Problemática Operativa Histórica

Antes de la implementación de este ERP, la faena operaba en un escenario de alta vulnerabilidad operativa y financiera:

1. **Uso Caótico de Hojas de Cálculo (Excel) y Anotaciones Físicas:**
   * La recepción de fruta se anotaba en hojas de papel expuestas al polvo, barro y pérdida física en báscula.
   * La digitación en oficina dependía de planillas Excel dispersas entre computadores, con fórmulas alteradas accidentalmente, nombres duplicados y RUTs mal tipeados.
2. **Entregas Múltiples de Fruta en el Mismo Día (Doble Pesaje):**
   * En jornadas de alta producción, un cosechador acude 2 o más veces a la báscula a entregar bandejas.
   * En Excel esto generaba filas duplicadas, dobles cobros de pasaje de furgón o sobreescritura errónea del primer pesaje.
3. **Pérdida Crítica de Respaldos y Descuadres de Caja:**
   * Fallos en discos duros locales provocaron en temporadas pasadas la pérdida irrecuperable de planillas de pago.
   * La falta de control en los vales de dinero generaba que trabajadores cobraran su liquidación completa sin descontar los anticipos, ocasionando mermas financieras directas.
4. **Necesidad de Operación Multi-PC sin Infraestructura Compleja:**
   * La faena requiere operar simultáneamente en dos computadores de oficina conectados en red local (LAN) compartiendo la misma base de datos, sin contratar servidores en la nube ni incurrir en costos de licencias recurrentes por usuario.

---

## 3. Objetivos y Alcance de la Solución

1. **Punto Único de Verdad (Single Source of Truth):** Base de datos relacional PostgreSQL 16 normalizada en Tercera Forma Normal (3FN), garantizando consistencia, claves foráneas y restricciones de negocio.
2. **Despliegue Local Multi-PC mediante Docker Compose:**
   * **PC 1 (Servidor + Estación de Trabajo):** Ejecuta la aplicación web, PostgreSQL 16 y Nginx bajo Docker Compose, permitiendo al operador trabajar directamente en el equipo (`http://localhost:8080/`).
   * **PC 2 (Estación de Oficina):** Accede mediante navegador web (Chrome/Edge) a través de la IP local (`http://192.168.1.xxx:8080/`), sin requerir Docker, Python ni base de datos instalada.
3. **Segregación Estricta de Funciones (RBAC de 3 Niveles):**
   * Separación entre administración técnica del sistema, gestión administrativa del negocio y labores de pesaje en terreno.
4. **Acumulación Automática de Kilos en Terreno:**
   * Capacidad de ingresar pesajes sucesivos de un mismo trabajador en la misma fecha y predio, sumando automáticamente los kilos al registro existente y recalculando el líquido en tiempo real.
5. **Boleta Legal de Liquidación con QR Canónico y Enlace Firmado HMAC:**
   * Generación de comprobante A4 imprimible con membrete dinámico de marca blanca, detalle diario, resumen contable y código QR con token HMAC-SHA256 para validación contra fraude sin IDOR.

---

## 4. Matriz de Roles y Perfiles de Usuario

El sistema implementa un modelo de control de acceso estricto mediante los filtros [`AuthFilter.php`](app/Filters/AuthFilter.php) y [`RoleFilter.php`](app/Filters/RoleFilter.php):

| Usuario | Correo Electrónico | Contraseña | Rol Oficial | Alcance y Responsabilidades |
| :--- | :--- | :--- | :--- | :--- |
| **admin** | `admin@ejemplo.com` | *(Generada dinámicamente)* | `ADMIN_TECNICO` | **Administrador Técnico:** Control total y exclusivo del sistema, administración de usuarios y claves ([`Admin.php`](app/Controllers/Admin.php)), bitácora inmutable de auditoría (`auditoria_logs`), control CRUD directo de infraestructura (`Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`), respaldos y base de datos. |
| **julio** | `julio@ejemplo.com` | *(Generada dinámicamente)* | `GESTOR_OPERATIVO` | **Gestor Operativo:** Gestión integral de cosechadores (crear, editar, eliminar), registro de cosecha diaria, digitalización/scan de planillas y fotos con aprobación de columnas, cálculo y exportación de liquidaciones y matriz mensual. Modo consulta en infraestructura financiera. |
| **lucia** | `lucia@ejemplo.com` | *(Generada dinámicamente)* | `OPERARIO` | **Operador de Terreno (Secretaria):** Registro asistido de nuevos cosechadores, captura y acumulación automática de pesajes diarios, liquidaciones y emisión de boletas QR. Modo consulta en infraestructura financiera. |

> [!NOTE]
> Las contraseñas se resguardan mediante hashing seguro (Bcrypt con coste 12) y nunca se exponen en texto plano en la documentación del repositorio.

---

## 5. Arquitectura del Sistema e Infraestructura

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                            ESTACIONES DE TRABAJO                            │
│  PC 1 (Servidor & Operador): http://localhost:8080/                         │
│  PC 2 (Oficina Cliente LAN): http://192.168.1.xxx:8080/                    │
└──────────────────────────────────────┬──────────────────────────────────────┘
                                       │ HTTP / REST (Puerto 8080)
┌──────────────────────────────────────▼──────────────────────────────────────┐
│                    DOCKER COMPOSE (Host en PC 1 Servidor)                   │
│                                                                             │
│  ┌─────────────────────────┐         ┌───────────────────────────────────┐  │
│  │  Webserver Nginx 1.25   │ FastCGI │  Backend PHP 8.4-FPM              │  │
│  │  Alpine (:80 -> :8080)  ├────────►│  CodeIgniter 4 + PhpSpreadsheet   │  │
│  └─────────────────────────┘         └─────────────────┬─────────────────┘  │
│                                                        │ PDO pgsql (:5432)  │
│                                      ┌─────────────────▼─────────────────┐  │
│                                      │  Base de Datos PostgreSQL 16      │  │
│                                      │  - Prod: agricola_erp             │  │
│                                      │  - Test: agricola_erp_tests       │  │
│                                      │  (Volumen erp_pgdata)             │  │
│                                      └───────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 5.1 Componentes de Software Clave
- **Framework:** CodeIgniter 4 (PHP 8.4 CLI / FPM) con arquitectura MVC estricta y `declare(strict_types=1);`.
- **Capa de Marca Blanca:** [`Brand.php`](app/Config/Brand.php) con helpers procedimentales `brand_*()` en `Common.php`.
- **Motor Financiero:** [`PayrollEngine.php`](app/Libraries/PayrollEngine.php) con tolerancia financiera $0 comprobada contra planillas oficiales.
- **Validador de Identidad:** Validación algorítmica obligatoria de RUT chileno mediante algoritmo del Módulo 11 en [`RutHelper.php`](app/Helpers/rut_helper.php) y modelos.
- **Importador Inteligente:** [`PlanillaParser.php`](app/Libraries/PlanillaParser.php) para ingesta transaccional multi-hoja de archivos `.xlsx` y `.csv`.
- **Servicio QR y Seguridad Boletas:** Token firmado con HMAC-SHA256, expiración de 30 días, rate limiting de 30 req/min por IP, y enmascaramiento estricto de PII (RUT y teléfono ofuscados en vista pública).
- **Seguridad OWASP:** Hash Bcrypt/Argon2id, tokens CSRF por sesión, cabeceras HTTP seguras (`X-Frame-Options`, `X-Content-Type-Options`), expiración por inactividad de 30 minutos y retardo deliberado contra fuerza bruta.

---

## 6. Estado de la Base de Datos y Aislamiento de Entornos

En cumplimiento riguroso de las directrices corporativas de calidad e integridad de datos:

1. **Base de Datos Operativa de Producción (`agricola_erp`):**
   * **Sanitización Total:** Se purgaron todos los mocks, registros simulados, contraseñas fijas y hashes estáticos.
   * **Instalación Limpia:** Creada mediante `php spark migrate` y aprovisionada con el administrador mediante `php spark auth:bootstrap`.
2. **Base de Datos Aislada de Pruebas (`agricola_erp_tests`):**
   * Base de datos dedicada en PostgreSQL exclusiva para la ejecución de pruebas automatizadas.
   * Configurada en [`phpunit.xml.dist`](phpunit.xml.dist).
   * **Garantía:** Las pruebas jamás tocan, truncan ni modifican los datos de la base de producción.
3. **Cero Mocks en Código de Producción:**
   * Código de [`PlanillaParser.php`](app/Libraries/PlanillaParser.php) limpio de nombres quemados, RUTs dummy y fórmulas simuladas de kilos.
   * Vistas [`verificar_scan.php`](app/Views/cosecha/verificar_scan.php) y [`scan.php`](app/Views/cosecha/scan.php) 100% dinámicas y desprovistas de selectores estáticos obsoletos.

---

## 7. Módulos Funcionales del Sistema

1. **Dashboard General ([`Home.php`](app/Controllers/Home.php)):** KPIs de kilos totales recolectados, haberes brutos, retenciones de furgón, líquido a pagar y resumen de pesajes recientes con fallback automático.
2. **Registro de Cosecha Diaria ([`Cosecha.php`](app/Controllers/Cosecha.php)):** Captura rápida de pesajes, cálculo reactivo del líquido día y **acumulación automática de kilos** para entregas continuas en terreno.
3. **Módulo de Liquidaciones ([`Liquidacion.php`](app/Controllers/Liquidacion.php)):** Consolidación multiperíodo (Diaria, Semanal, Quincenal, Mensual, Rango personalizado), detección de saldos negativos y exportación a formato CSV con codificación UTF-8 BOM.
4. **Boleta Individual con QR ([`Boleta.php`](app/Controllers/Boleta.php)):** Renderizado formal para impresión A4 (`@media print`) con cadena QR canónica verificable y token firmado.
5. **Matriz Mensual Pivote ([`Matriz.php`](app/Controllers/Matriz.php)):** Vista matricial de rendimiento días 1 al 31 vs trabajadores con conmutación dinámica entre Kilos y Dinero Líquido.
6. **Scan Terreno y Carga Masiva Multi-Hoja ([`Scan.php`](app/Controllers/Scan.php)):** Ingesta automática consolidada de libros Excel multi-pestaña, selector interactivo de hojas, auto-resolución de cuadrillas y verificación asistida de fotos de campo.
7. **Catálogo de Maestros ([`Maestros.php`](app/Controllers/Maestros.php)):** Mantenimiento de Cosechadores, Furgones, Choferes, Cuadrillas, Fundos y Anticipos.
8. **Consola Técnica y Seguridad ([`Admin.php`](app/Controllers/Admin.php)):** Gestión de cuentas de usuario, reseteo de claves y consulta de la bitácora de auditoría JSONB.

---

## 8. Calidad, Testing y Análisis Estático

* **Batería Automatizada PHPUnit 10:**
  * **Total de Pruebas:** **141 pruebas automatizadas** (unitarias, integración, arquitectura desacoplada y seguridad).
  * **Aserciones:** **1110 aserciones verificadas**.
  * **Tasa de Éxito:** **100% pasando** (0 errores, 0 fallos, 0 omitidos).
  * Ejecución aislada sobre `agricola_erp_tests`.
* **Certificación Quality Gate SSDLC Strict 100:**
  - Reliability Rating: **A (1.0)** (0 Bugs)
  - Security Rating: **A (1.0)** (0 Vulnerabilidades)
  - Maintainability Rating: **A (1.0)** (Deuda técnica < 5%)
  - Security Hotspots: **0**
  - Blocker & Critical Violations: **0**
  - New Violations: **0**
  - Duplicación de código: **< 2.0%** (< 3.0%)
* **Pipeline de Integración Continua (CI):**
  * Workflow automatizado en [`.github/workflows/sonar.yml`](.github/workflows/sonar.yml) ejecutando análisis de calidad con control de concurrencia y validación estricta en cada push y PR a `main` y `develop`.

---

## 9. Marco de Ciclo de Vida (SDLC) y Reglas de Orquestación

* **Marco SDLC Corporativo:** [`docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md`](docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md)  
  Establece el flujo seguro de 7 fases, PSR-12 para PHP 8.4, atomicidad transaccional obligatoria (`transBegin`, `transCommit`, `transRollback`), política de cero mocks y compuertas de calidad.
* **10 Reglas de Orquestación del Agente:** [`docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md`](docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md) y [`AGENTS.md`](AGENTS.md)  
  Reglas inmutables para desarrollo, testing, GitFlow en `develop` y trazabilidad.

