# 🍇 ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
## **Sistema Modular de Gestión Agrícola (Marca Blanca Reutilizable)**

[![Quality Gate Status](https://img.shields.io/badge/SonarQube-Quality%20Gate%20A%20Passed-brightgreen.svg)](http://localhost:9000)
[![CI](https://img.shields.io/badge/GitHub%20Actions-CI%20Automated-blue.svg)](.github/workflows/sonar.yml)
[![Tests](https://img.shields.io/badge/PHPUnit-141%20passed%20(1110%20assertions)-success.svg)](tests/)
[![Architecture](https://img.shields.io/badge/Architecture-Decoupled%20Modular%20Monolith-orange.svg)](docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md#adr-008-evolución-a-monolito-desacoplado-y-modular-con-capa-de-servicios-y-api-restful)

> **Solución Web Transaccional Multi-PC Containerizada para Faenas Agrícolas en Terreno y Oficina**  
> Basado en PHP 8.4+ / CodeIgniter 4 / PostgreSQL 16 3FN / Nginx / CSS3 BEM / Docker Compose  
> **Versión Actual:** 3.0.0 (Release Certificado Marca Blanca, Monolito Desacoplado y Cobertura Strict 100)  
> Capa de Identidad Corporativa: Configurable vía variables de entorno (`brand.*` en `.env`) con defaults neutros.

---

## 🚀 Puesta en Marcha Rápida

### 1. Clonado y Configuración Inicial
```bash
# Clonar el repositorio
git clone <url-del-repositorio> agricola-erp
cd agricola-erp

# Crear archivo de configuración local a partir de la plantilla
cp .env.example .env

# Generar clave de cifrado criptográfico y HMAC para boletas públicas
php spark key:generate --force
```

### 2. Inicialización de Credenciales y Datos
```bash
# Ejecutar migraciones
php spark migrate --all

# Generar credenciales administrativas iniciales (contraseñas seguras aleatorias)
php spark auth:bootstrap

# (Opcional) Poblar base de datos con flota de demostración reproducible
php spark db:seed-demo
```

---

## 🐳 Despliegue con Contenedores Docker Compose (Recomendado para Red Local Multi-PC)

```bash
# 1. Iniciar los tres contenedores (App PHP 8.4, Webserver Nginx y BD PostgreSQL 16)
docker compose up -d --build

# 2. Inicializar base de datos y cuentas administrativas dentro del contenedor
docker compose exec -T app php spark migrate --all
docker compose exec -T app php spark auth:bootstrap

# 3. Acceder al sistema desde el navegador:
http://localhost:8080/
```

Para acceder desde otros computadores de la oficina conectados a la red local (LAN):
```
http://[IP-DEL-SERVIDOR]:8080   (Ej: http://192.168.1.150:8080)
```

---

## 🔐 Perfiles y Control de Acceso (RBAC)

El sistema cuenta con tres perfiles oficiales preconfigurados según la matriz de segregación de funciones:

| Usuario | Correo Electrónico | Contraseña | Rol Oficial | Alcance y Permisos |
| :--- | :--- | :--- | :--- | :--- |
| **admin** | `admin@ejemplo.com` | *(Generada por `auth:bootstrap`)* | `ADMIN_TECNICO` | **Técnico / Sysadmin:** Control total del sistema, administración de cuentas en `/admin/usuarios`, bitácora en `/admin/auditoria`, gestión exclusiva de infraestructura (`Choferes`, `Cuadrillas`, `Furgones`, `Adelantos`), respaldos y mantenimiento. |
| **julio** | `julio@ejemplo.com` | *(Generada por `auth:bootstrap`)* | `GESTOR_OPERATIVO` | **Gestor Operativo:** Gestión de cosechadores (crear, editar, eliminar/desactivar), digitalización y escaneo de lotes en terreno, y exportación oficial de nóminas. En `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos` opera en **Modo Consulta** (módulos sujetos a pago). |
| **lucia** | `lucia@ejemplo.com` | *(Generada por `auth:bootstrap`)* | `OPERARIO` | **Operador de Terreno (Secretaria):** Registro de nuevos cosechadores (con clasificación de chofer/furgón asistida), captura y **acumulación automática de pesajes diarios**, consulta de liquidaciones e impresión de boletas y comprobantes con QR. En `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos` opera en **Modo Consulta**. Bloqueada de edición o eliminación de trabajadores. |

> [!NOTE]
> Las contraseñas se almacenan con algoritmos de hashing seguro (Bcrypt con coste 12 y Argon2id) y nunca se exponen en texto plano. Las credenciales de acceso inicial se generan dinámicamente mediante `php spark auth:bootstrap`, registrándose con requerimiento de cambio forzoso al primer login.

---

## 🚐 Simulación de Flota Operativa Demo (Comando `db:seed-demo`)

Mediante el comando `php spark db:seed-demo`, la base de datos puede poblarse en un solo paso con datos sintéticos reproducibles:
- **30 Furgones Demo:** Vehículos de transporte con patentes chilenas (`DEMO-01` a `DEMO-30`) y capacidades homologadas entre **14 y 15 pasajeros**.
- **30 Choferes / Jefes de Cuadrilla Demo:** Registrados como llave única de negocio (`choferes_jefes`) con RUTs verificados mediante algoritmo Módulo 11.
- **30 Cuadrillas Demo Vinculadas:** Asignadas a sus respectivos choferes y vehículos.
- **360 Cosechadores Demo Activos:** Distribución de 12 trabajadores por chofer con validación de RUT Módulo 11.
- **Registros Transaccionales de Cosecha:** Pesajes acumulados listos para validar liquidaciones, matriz pivote y boletas.

---

## 🎨 Capa de Marca Blanca Configurable

Toda la identidad corporativa es parametrizable mediante variables en `.env`:
```ini
brand.appName = "ERP Cosecha & Gestión"
brand.companyName = "Agrícola Ejemplo SpA"
brand.companyRut = "76.000.000-0"
brand.companyActivity = "Servicios Agrícolas y Cosecha Especializada"
brand.companyLocation = "Región del Maule, Chile"
brand.contactEmail = "contacto@ejemplo.com"
brand.contactPhone = "+56 9 8000 0000"
brand.logoUrl = "assets/img/logo-default.svg"
brand.logoBoleta = "assets/img/logo-default.png"
brand.footerText = "Sistema de Gestión y Cosecha Agrícola · Marca Blanca"
```

Si no se configuran estas variables, el sistema aplica automáticamente valores neutros por defecto, garantizando cero presencia de datos de clientes específicos.

---

## 🧪 Pruebas Automatizadas y Control de Calidad

El proyecto dispone de una suite intensiva de pruebas unitarias, de integración, arquitectónicas y de seguridad que verifican cálculos financieros, inmutabilidad de tarifas, validación de RUT, acumulación de kilos, importación de planillas, capa desacoplada de servicios/API y matriz de seguridad por roles:

```bash
# Ejecutar toda la suite de pruebas con PHPUnit dentro del contenedor Docker
docker compose exec app vendor/bin/phpunit

# O localmente:
vendor/bin/phpunit --no-coverage

# Ejecutar suites específicas:
vendor/bin/phpunit tests/ApiDecoupledArchitectureTest.php
vendor/bin/phpunit tests/SecurityAndRolesAuditTest.php
vendor/bin/phpunit tests/TrabajadorChoferWorkflowTest.php
```

**Resultado de la última ejecución oficial:**
```
OK (141 tests, 1110 assertions)
Tiempo de ejecución: ~33 segundos. 100% Exitoso (0 errores, 0 fallos, 0 omitidos).
```

### 🛡️ Certificación de Calidad y Seguridad SonarQube (SSDLC Strict 100)

El proyecto cuenta con integración nativa a **SonarQube** y automatización en **GitHub Actions** (`.github/workflows/sonar.yml`), cumpliendo con el **Quality Gate SSDLC Strict 100**:

| Métrica / Dimensión | Resultado Oficial | Umbral Requerido | Estado |
| :--- | :--- | :--- | :--- |
| **Quality Gate Global** | **PASSED (OK)** | `OK` | ✅ Aprobado |
| **Reliability Rating** | **A (1.0)** | A | ✅ Óptimo (0 Bugs) |
| **Security Rating** | **A (1.0)** | A | ✅ Óptimo (0 Vulnerabilidades) |
| **Maintainability Rating (SQALE)** | **A (1.0)** | A | ✅ Óptimo (Deuda < 5%) |
| **Security Hotspots** | **0** | 0 | ✅ Cero |
| **Blocker Violations** | **0** | 0 | ✅ Cero |
| **Critical Violations** | **0** | 0 | ✅ Cero |
| **New Violations** | **0** | 0 | ✅ Cero |
| **Duplicated Lines Density** | **< 2.0%** | < 3.0% | ✅ Aprobado |

---

## 📚 Documentación Técnica del Ciclo de Vida (SDLC)

El proyecto cuenta con un conjunto exhaustivo de especificaciones de ingeniería de software listas para su consulta, auditoría y exportación:

| Archivo | Documento | Descripción |
| :--- | :--- | :--- |
| [`docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md`](docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md) | **ERS / SRS** | Especificación de Requerimientos de Software bajo estándar IEEE 830, reglas de negocio y matriz de trazabilidad. |
| [`docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md`](docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md) | **ADRs** | Registros de Decisión Arquitectónica (PostgreSQL 16, Chofer como Llave Única, Inmutabilidad de Tarifas, Docker Multi-PC, Scan Terreno). |
| [`docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md`](docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md) | **Modelo C4** | Diagramas de Contexto, Contenedores, Componentes y Código con flujos transaccionales. |
| [`docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md`](docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md) | **Diccionario 3FN** | Modelo Entidad-Relación Mermaid, catálogo exhaustivo de tablas, tipos de datos, restricciones y auditoría JSONB. |
| [`docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md`](docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md) | **Plan de Pruebas** | Casos de prueba de aceptación financiera verificados contra matrices de liquidación oficiales. |
| [`docs/06_GUIA_DESPLIEGUE_DOCKER_Y_OPERACION_MULTI_PC.md`](docs/06_GUIA_DESPLIEGUE_DOCKER_Y_OPERACION_MULTI_PC.md) | **Despliegue Multi-PC** | Guía de configuración de red local, firewall y respaldos automáticos de base de datos. |
| [`docs/07_MANUAL_DE_USUARIO_Y_OPERACION_TERRENO.md`](docs/07_MANUAL_DE_USUARIO_Y_OPERACION_TERRENO.md) | **Manual de Usuario** | Manual operativo paso a paso para supervisores de terreno y administradores de oficina. |
| [`docs/08_HISTORIAS_DE_USUARIO_MVP.md`](docs/08_HISTORIAS_DE_USUARIO_MVP.md) | **Historias de Usuario** | Catálogo ágil de HUs con criterios de aceptación Gherkin, reglas de negocio y trazabilidad. |
| [`docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md`](docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md) | **Seguridad OWASP** | Controles de seguridad, mitigación OWASP Top 10, sanitización y manejo de secretos. |
| [`docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md`](docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md) | **Base de Datos & Backup** | Instrucciones de migración CI4, índices de alto rendimiento y scripts de respaldo. |
| [`docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md`](docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md) | **Changelog** | Historial de versiones y modificaciones bajo estándar Keep a Changelog. |

---

## 📦 Estructura del Proyecto

```
agricola_erp/
├── .github/
│   └── workflows/
│       ├── ci.yml                  # Flujo de CI automatizado efímero
│       ├── deploy-production.yml   # Despliegue manual controlado a PC1
│       └── sonar.yml               # Pipeline de escaneo continuo SonarQube
├── app/
│   ├── Config/
│   │   ├── Brand.php               # Capa de configuración de Marca Blanca
│   │   ├── Routes.php              # Definición de rutas Web y API RESTful
│   │   └── Filters.php             # Filtro CSRF, SecureHeaders, Auth y Roles
│   ├── Controllers/
│   │   ├── Api/                    # Capa API RESTful (/api/v1/)
│   │   ├── Home.php                # Dashboard con KPIs y autenticación
│   │   ├── Cosecha.php             # Registro de pesaje diario transaccional
│   │   ├── Liquidacion.php         # Motor de liquidación multiperíodo y exportación CSV
│   │   ├── Boleta.php              # Boleta A4 con código QR y enlace firmado HMAC
│   │   ├── Matriz.php              # Cuadro pivote mensual Trabajador vs Días 1-31
│   │   ├── Scan.php                # Módulo de escaneo móvil e ingesta de planillas
│   │   └── Maestros.php            # CRUDs con validación RUT Módulo 11
│   ├── Services/                   # Capa de Servicios de Negocio Desacoplada
│   ├── Database/
│   │   ├── Migrations/             # Migraciones 3FN oficiales
│   │   └── Seeds/                  # Siembra de cuadrillas, furgones y fundos
│   ├── Libraries/
│   │   ├── PayrollEngine.php       # Motor financiero probado con tolerancia $0
│   │   └── PlanillaParser.php      # Ingestor heurístico tolerante a formatos irregulares
│   ├── Models/                     # Modelos de dominio con validación y auditoría
│   └── Views/                      # Vistas BEM desacopladas con helpers brand_*()
├── docker/                         # Entorno Docker containerizado multi-PC
├── docs/                           # Documentación completa del ciclo SDLC, ADRs y auditoría
├── public/                         # Punto de entrada público y assets
├── tests/                          # 141 pruebas automatizadas (PHPUnit 10 - 100% éxito)
├── sonar-project.properties        # Configuración oficial de inspección SonarQube
└── docker-compose.yml              # Orquestador multi-contenedor
```

---

## ⚖️ Licencia y Propiedad Intelectual

Software desarrollado y licenciado por el Autor / Equipo de Desarrollo (Copyright © 2026). Licenciado para operación interna. Todos los derechos reservados. Para términos legales y condiciones de uso comercial, consulte el archivo `LICENSE`.
