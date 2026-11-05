# 📊 Resumen Ejecutivo del Sistema
## Sistema Web ERP de Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

---

## 1. Ficha Técnica del Producto

| Parámetro | Detalle Corporativo |
| :--- | :--- |
| **Nombre del Software** | **Web ERP ERP AgrÃ­cola 2.0** (Cosecha, Transporte & Liquidaciones) |
| **Empresa Mandante** | **Agrícola AgrÃ­cola Demo SpA** |
| **RUT Empresa** | `76.000.000-0` |
| **Giro / Dominio de Operación** | Faenas agrícolas de recolección intensiva (uva de mesa, arándanos, moras, frambuesas), logística de cuadrillas rurales y nómina de faena. |
| **Versión del Sistema** | **2.0.0** (Paridad Funcional Completa + Backend de Datos Especializado) |
| **Fecha de Emisión** | 28 de Octubre de 2026 |
| **Ubicación Operativa** | Región del Maule (Parral, Linares, Longaví y valles adyacentes) |
| **Estándar de Especificación** | IEEE 830-1998 adaptado a metodologías ágiles e ingeniería de requerimientos B2B |

### 1.1. Arquitectura y Stack Tecnológico (Síntesis de Decisiones ADR)

```mermaid
flowchart TD
    subgraph CLIENT["Capa de Presentación (Frontend Desacoplado)"]
        UI["HTML5 Semántico + Vanilla JS Reactivo\nEstilos Modulares BEM (agricola-erp.css)\nQR Dinámico (qrcode.js) & Impresión A4 (@media print)\nPaleta Oficial: Verde Vid (#13490B) / Uva (#550E3A) / Alerta Frutilla (#D92027)"]
    end

    subgraph ENGINE["Capa de Negocio y Datos (Backend de Alto Rendimiento)"]
        API["FastAPI / Python 3.12 Asíncrono (Uvicorn)\nMotor de Ingesta Vectorial: Pandas & OpenPyXL\nSeguridad Criptográfica: Bcrypt (Coste 12) & Tokens JWT\nValidador Oficial Módulo 11 para Cédulas Chilenas"]
    end

    subgraph STORAGE["Capa de Persistencia Relacional"]
        DB["PostgreSQL 16 en Tercera Forma Normal (3FN)\nTipos Numéricos Exactos: NUMERIC(12,2) Tolerancia $0\nAuditoría Integral con Cargas Útiles JSONB\nAislamiento Transaccional ACID Estricto"]
    end

    subgraph INFRA["Infraestructura y Despliegue Multi-PC"]
        DEPLOY["Red Local de Oficina (LAN / Wi-Fi)\nPC 1: Servidor Local + Báscula en Terreno\nPC 2+: Estaciones Administrativas y Móviles\nContenedores Docker Compose & Scripts Windows 1-Clic"]
    end

    CLIENT <-->|REST API JSON / HTTP| ENGINE
    ENGINE <-->|SQLAlchemy ORM + Driver Psycopg 3| STORAGE
    ENGINE --- INFRA
```

* **Motor de Persistencia Transaccional (ADR-001):** PostgreSQL 16 estructurado bajo Tercera Forma Normal (3FN) con 10 tablas relacionales. Asegura precisión monetaria de $0 margen de error mediante tipos `NUMERIC(12,2)` e integridad referencial foránea estricta.
* **Llave de Negocio Única de Transporte (ADR-002):** El Chofer/Jefe de Cuadrilla (vinculado a su RUT) actúa como la entidad persistente para la flota de 30 furgones (12-15 pasajeros), evitando inconsistencias cuando los vehículos entran a mantenimiento.
* **Inmutabilidad Financiera (ADR-003):** Tarifas de predio y descuentos de pasaje se registran de forma estática en la fila transaccional diaria, blindando las liquidaciones históricas contra cualquier variación tarifaria posterior.
* **Despliegue Multi-PC en Red Local (ADR-004):** Arquitectura colaborativa de red local donde el computador principal (PC 1) oficia de servidor y las demás estaciones de oficina (PC 2) o dispositivos móviles acceden vía navegador web sin instalaciones complejas.
* **Doble Verificación en Digitalización (ADR-005):** Flujo human-in-the-loop que presenta pantalla dividida (imagen original vs. grilla editable) para garantizar fidelidad del 100% en planillas manuscritas.
* **Identidad Institucional BEM (ADR-006):** Paleta cromática oficial y diseño limpio responsivo optimizado para digitación prolongada bajo luz de sol o en oficina.
* **Auditoría Transaccional Centralizada (ADR-007):** Tabla inalterable `auditoria_logs` con almacenamiento en formato binario `JSONB` de valores anteriores y nuevos ante cualquier mutación del sistema.

---

## 2. Alcance del Software (ERS Consolidado)

### 2.1. Funcionalidades Incluidas en el Alcance (In-Scope)

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                          ALCANCE FUNCIONAL INTEGRAL DEL SISTEMA                         │
├───────────────────────────────┬───────────────────────────────┬────────────────────────┤
│ 1. GESTIÓN DE FAENA & BÁSCULA │ 2. LOGÍSTICA & CUADRILLAS     │ 3. FINANZAS & NÓMINA   │
├───────────────────────────────┼───────────────────────────────┼────────────────────────┤
│ • Pesaje rápido por RUT       │ • Maestro de 360 cosechadores │ • Liquidación Diaria   │
│ • Modalidades: Kilo, Día,     │ • Flota de 30 furgones        │ • Liquidación Semanal  │
│   y A Trato                   │ • Choferes como jefes únicos  │ • Liquidación Quincenal│
│ • Acumulación automática en   │ • Control de aforo (12-15 p.) │ • Liquidación Mensual  │
│   entregas continuas (mañana  │ • Asignación flexible a fundos│ • Rango libre de fechas│
│   y tarde)                    │ • Validación RUT Módulo 11    │ • Tolerancia $0 error  │
├───────────────────────────────┼───────────────────────────────┼────────────────────────┤
│ 4. INGESTA MASIVA & SCAN      │ 5. EMISIÓN DE COMPROBANTES    │ 6. GESTIÓN & AUDITORÍA │
├───────────────────────────────┼───────────────────────────────┼────────────────────────┤
│ • Ingesta de Excel (.xlsx)    │ • Boleta A4 con código QR     │ • Matriz pivote 1-31   │
│ • Ingesta de archivos CSV     │ • Vales de anticipo/préstamos │ • Trazabilidad JSONB   │
│ • Normalización de decimales  │ • Monto en palabras legal     │ • Control de roles RBAC│
│ • Scan asistido en pantalla   │ • Exportación Excel (.xlsx)   │ • Reseteo de claves    │
│   dividida (Human-in-the-Loop)│ • Exportación CSV con BOM     │ • Inmutabilidad contable│
└───────────────────────────────┴───────────────────────────────┴────────────────────────┘
```

1. **Gestión de Cosecha y Báscula de Terreno:**
   * Captura ágil de pesajes diarios con precarga de tarifas de fundo y cuadrilla habitual.
   * Soporte de tres modalidades de retribución: *Por Kilo* (peso neto por tarifa pactada), *Por Día / Jornal* (jornada completa o 0.5 jornal) y *A Trato* (suma alzada fija).
   * **Acumulación Atómica de Kilos:** Capacidad de sumar automáticamente entregas sucesivas de un trabajador en la misma jornada y fundo, recalculando en vivo el ingreso bruto y aplicando la tarifa de transporte una sola vez.
2. **Logística de Cuadrillas y Transporte:**
   * Administración del padrón de 360 trabajadores activos con validación estricta del dígito verificador del RUT mediante el algoritmo del Módulo 11 chileno.
   * Gestión de la flota oficial de 30 furgones de pasajeros (12 a 15 cupos) vinculados al chofer/jefe de cuadrilla como eje relacional persistente.
   * Monitoreo y advertencias visuales de aforo máximo de vehículos.
3. **Ingestión Masiva y Scan Móvil Asistido:**
   * Importador de planillas de cálculo (Excel `.xlsx`, `.xls` y `.csv`) con motor inteligente de reconocimiento de columnas y estandarización de números decimales.
   * Módulo de digitalización de planillas físicas mediante fotografía con validación humana en dos pantallas (imagen original vs. grilla de edición rápida).
   * Plantillas oficiales estandarizadas descargables para distribución a predios agrícolas.
4. **Administración Financiera de Adelantos y Vales:**
   * Emisión y registro de anticipos monetarios entregados en efectivo durante la semana.
   * Generación de vales de dinero con transcripción automática del valor numérico a palabras en español para respaldo legal y firma del cosechador.
   * Imputación e interceptación automática del descuento en el período de liquidación correspondiente.
5. **Motor de Liquidaciones Multiperíodo:**
   * Resolución paramétrica de calendarios de faena: Diaria, Semanal (lunes a domingo según estándar ISO-8601), Quincenal (días 1 al 15 y 16 al corte de mes), Mensual y Rango Libre de fechas.
   * Detección visual de saldos negativos (destacados en color Rojo Frutilla `#D92027`) provocados por anticipos superiores al total recolectado, sin interrumpir el flujo administrativo contable.
   * Exportación de la nómina a planillas Excel institucionales y archivos CSV universales.
6. **Comprobantes Oficiales de Pago e Identidad Digital:**
   * Generación de boletas individuales de liquidación personalizadas en formato A4 vertical con estilos de impresión optimizados (`@media print`).
   * **Código QR Canónico:** Cifrado de cadena de texto estructurada con los datos de auditoría (`LIQ|RUT|Nombre|Desde|Hasta|KG|Líquido`) para verificación antifraude inmediata desde cualquier dispositivo móvil.
7. **Cuadro de Mando Ejecutivo (Matriz Mensual 1 a 31):**
   * Grilla multidimensional que cruza a los trabajadores contra los 31 días del mes seleccionado.
   * Conmutación reactiva e instantánea entre la visualización de producción física (Kilogramos) y producción económica (Pesos Chilenos $).
8. **Seguridad y Trazabilidad Transaccional:**
   * Control de acceso basado en perfiles (RBAC) con almacenamiento seguro de contraseñas mediante algoritmo criptográfico Bcrypt (coste 12).
   * Bitácora inalterable de auditoría (`auditoria_logs`) que almacena la IP, usuario, timestamp y los deltas en JSONB de cada registro creado, editado o desactivado.

---

### 2.2. Límites del Sistema / Exclusiones Explícitas (Out-of-Scope)

Para delimitar el alcance contractual del ERP y prevenir confusiones con otros sistemas contables o de campo, se establecen las siguientes exclusiones expresas:

* ❌ **Facturación Electrónica ante el SII (DTEs):** El software genera boletas de liquidación interna de faena agrícola y vales de efectivo con QR para pago de cuadrillas. No emite Facturas Electrónicas afectas o exentas, Facturas de Compra de Fruta ni Boletas de Honorarios electrónicas con timbraje fiscal directo ante el Servicio de Impuestos Internos (SII).
* ❌ **Control de Inventarios de Bodega y Agroquímicos:** El ERP está especializado en producción de cosecha, cuadrillas y liquidaciones. No realiza gestión de inventario de fertilizantes, agroquímicos, plaguicidas, herramientas agrícolas ni materiales de embalaje (cajas, esquineros, bins).
* ❌ **Telemetría y Rastreo Satelital GPS en Tiempo Real:** El sistema administra la flota de 30 furgones, sus patentes, capacidades y asignaciones de personal, pero no efectúa geolocalización satelital en vivo ni control telemático de velocidad o consumo de combustible.
* ❌ **Gestión Contractual Previsional (Previred / Dirección del Trabajo):** El software calcula la remuneración líquida devengada por producción de faena. No procesa imposiciones previsionales (AFP, Fonasa, Isapre), libros de remuneraciones electrónicos ante la Dirección del Trabajo (LRE) ni archivos de pago masivo previsional para Previred.
* ❌ **Conexión Bancaria Directa (Host-to-Host / API TEF):** El sistema emite la nómina consolidada en formatos estándar `.xlsx` y `.csv`. La ejecución de transferencias electrónicas bancarias masivas debe gestionarse importando dichos archivos en las plataformas de tesorería del banco respectivo.
* ❌ **OCR 100% Autónomo sin Intervención Humana:** La captura de planillas manuscritas opera bajo el modelo asistido human-in-the-loop (ADR-005) para garantizar exactitud financiera. No se contempla lectura automatizada ciega por el riesgo de error ante caligrafías deficientes en terreno.

---

## 3. Matriz de Roles y Permisos (RBAC)

El sistema implementa tres perfiles oficiales de operación, garantizando el principio de menor privilegio:

| Módulo / Acción Funcional | Administrador Técnico (`ADMIN_TECNICO`) | Gestor Operativo (`GESTOR_OPERATIVO`) | Operario Báscula / Terreno (`OPERARIO`) |
| :--- | :---: | :---: | :---: |
| **Inicio de Sesión y Autenticación** | ✅ Total | ✅ Total | ✅ Total |
| **Cambio de Contraseña Personal** | ✅ Total | ✅ Total | ✅ Total |
| **Tablero de Control / KPIs de Cosecha** | ✅ Consulta | ✅ Consulta | ✅ Consulta |
| **Registro de Pesaje Diario en Báscula** | ✅ Total | ✅ Total | ✅ Total |
| **Acumulación Automática de Kilos (Doble Pesaje)** | ✅ Permitido | ✅ Permitido | ✅ Permitido |
| **Edición / Anulación de Pesajes de Faena** | ✅ Total | ✅ Total | ❌ Bloqueado |
| **Carga Masiva de Planillas Excel / CSV** | ✅ Total | ✅ Total | ❌ Bloqueado |
| **Scan y Verificación Asistida de Terreno** | ✅ Total | ✅ Total | ✅ Subida de Fotos |
| **Aprobación de Lotes Escaneados a Cosecha** | ✅ Permitido | ✅ Permitido | ❌ Bloqueado |
| **Catálogo de Cosechadores (Ver / Buscar)** | ✅ Permitido | ✅ Permitido | ✅ Permitido |
| **Crear / Editar / Desactivar Cosechadores** | ✅ Total | ✅ Total | ❌ Solo Lectura |
| **Catálogo de Choferes, Cuadrillas y Furgones** | ✅ Total | ✅ Total | ❌ Solo Lectura |
| **Catálogo de Fundos y Tarifas Contractuales** | ✅ Total | ✅ Total | ❌ Solo Lectura |
| **Registro y Emisión de Vales de Anticipo** | ✅ Total | ✅ Total | ❌ Bloqueado |
| **Cálculo de Liquidaciones Multiperíodo** | ✅ Total | ✅ Total | ✅ Solo Consulta |
| **Exportación de Nóminas a Excel y CSV** | ✅ Permitido | ✅ Permitido | ❌ Bloqueado |
| **Visualización e Impresión de Boleta A4 con QR**| ✅ Permitido | ✅ Permitido | ✅ Permitido |
| **Consulta de Matriz Mensual Pivote (1 a 31)** | ✅ Kilos y $ | ✅ Kilos y $ | ✅ Solo Kilos |
| **Administración de Usuarios y Cuentas** | ✅ Total | ❌ Bloqueado | ❌ Bloqueado |
| **Reseteo de Claves de Otros Usuarios** | ✅ Total | ❌ Bloqueado | ❌ Bloqueado |
| **Consulta de Bitácora de Auditoría JSONB** | ✅ Total | ❌ Bloqueado | ❌ Bloqueado |
| **Mantenimiento y Respaldo de Base de Datos** | ✅ Total | ❌ Bloqueado | ❌ Bloqueado |

---

## 4. Notas de Revisión / Pendientes de Confirmación

Con el objeto de cerrar formalmente la fase de auditoría técnica y preparar las siguientes extensiones del servicio para *Agrícola AgrÃ­cola Demo SpA*, se detallan los siguientes requerimientos sujetos a confirmación por la contraparte gerencial:

1. **Protocolo ante Saldo Negativo Prolongado:**
   * *Situación:* Cuando un cosechador mantiene un saldo deudor al término de la semana o quincena, el sistema actualmente lo resalta visualmente en rojo pero no suspende sus asignaciones.
   * *Punto de Confirmación:* Definir si la administración requiere un módulo formal de liquidación de pasivos para arrastrar el saldo deudor como cargo automático al primer pesaje de la temporada o quincena siguiente.
2. **Plantilla de Transferencias para Portal Bancario Específico:**
   * *Situación:* La exportación actual genera nóminas en formato CSV estándar.
   * *Punto de Confirmación:* Confirmar la entidad bancaria principal donde la empresa dispersa los fondos de remuneraciones (ej. BancoEstado, Santander, Scotiabank) para adaptar la descarga a los anchos fijos y formatos de línea exigidos por dicho portal.
3. **Rigidez de Aforo en Transporte vs. Flexibilidad Operativa:**
   * *Situación:* El sistema emite advertencias cuando una cuadrilla supera la capacidad del furgón (12 a 15 pasajeros), pero no imposibilita el registro de pesajes de ese cosechador.
   * *Punto de Confirmación:* Ratificar si se mantiene este criterio de advertencia no bloqueante o si se desea un bloqueo total por motivos de cumplimiento normativo de transporte laboral agrícola.
