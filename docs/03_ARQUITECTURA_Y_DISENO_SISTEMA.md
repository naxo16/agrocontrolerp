# 🏗️ Arquitectura y Diseño del Sistema (Modelo C4 & Flujos)
## Web ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Modelo C4 de Arquitectura

El diseño arquitectónico se documenta mediante los 4 niveles del modelo **C4 (Contexto, Contenedores, Componentes y Código)** para garantizar claridad tanto para directivos como para desarrolladores y administradores de sistemas.

### 1.1. Nivel 1: Diagrama de Contexto del Sistema (System Context)
Describe cómo el ERP se integra con los actores humanos y los ecosistemas externos (dispositivos móviles, planillas de fundos, impresoras).

```mermaid
flowchart TD
    subgraph Actores["Actores del Negocio"]
        Super["Supervisor de Terreno<br>(Smartphone / Tablet)"]
        Digit["Digitador de Oficina<br>(PC Oficina LAN)"]
        Admin["Administrador / Contraloría<br>(PC / Laptop)"]
        Trab["Cosechador Agrícola<br>(Receptor de Boleta)"]
    end

    subgraph Sistema["Frontera del ERP AgrÃ­cola ERP"]
        ERP["ERP Web Cosecha & Liquidaciones<br>[PHP 8.4 CI4 / PostgreSQL 16]"]
    end

    subgraph Externos["Entradas y Salidas"]
        ExcelPredios["Planillas Excel / CSV de Fundos"]
        HojasPapel["Planillas Manuscritas de Campo"]
        BoletaPrint["Boleta Impresa / PDF Digital con QR"]
    end

    Super -->|Registro diario de pesaje y fotos de planillas| ERP
    Digit -->|Carga masiva Excel y corrección asistida| ERP
    Admin -->|Cierre de período, configuración de tarifas y reportes| ERP
    ExcelPredios -->|Ingestión atómica| ERP
    HojasPapel -->|Captura móvil / OCR| ERP
    ERP -->|Emisión y validación QR| BoletaPrint
    BoletaPrint -->|Firma y recepción conforme| Trab
```

---

### 1.2. Nivel 2: Diagrama de Contenedores (Container Diagram)
Estructura de infraestructura virtualizada bajo Docker Compose para operación local e interconectada.

```mermaid
flowchart LR
    subgraph Cliente["Navegadores Clientes"]
        PC1["PC Servidor Principal<br>(localhost:8080)"]
        PC2["PC Oficina 2<br>(192.168.1.xxx:8080)"]
        Movil["Smartphone Supervisor<br>(WiFi LAN / VPN)"]
    end

    subgraph Docker["Ambiente Docker Compose (erp_net)"]
        Nginx["Contenedor Webserver<br>[Nginx 1.25 Alpine]<br>Puerto: 8080 -> 80"]
        PHP["Contenedor Aplicación<br>[PHP 8.4-FPM]<br>CI4 + PhpSpreadsheet + Extensions"]
        Postgres["Contenedor Base de Datos<br>[PostgreSQL 16 Alpine]<br>Puerto: 5432 -> 5432"]
        Storage[("Volumen Persistente<br>erp_pgdata")]
    end

    PC1 -->|HTTP / REST| Nginx
    PC2 -->|HTTP / REST| Nginx
    Movil -->|HTTP / REST| Nginx

    Nginx -->|FastCGI pass :9000| PHP
    PHP -->|Conexión TCP / Socket PDO| Postgres
    Postgres -->|Persistencia en Bloque| Storage
```

---

### 1.3. Nivel 3: Diagrama de Componentes (Component Diagram - Monolito Desacoplado)
Desglose modular interno del framework CodeIgniter 4 adaptado a la arquitectura de monolito desacoplado (ADR-008).

```mermaid
flowchart TD
    subgraph Frontend["Frontend Web & Cliente API"]
        UI_Web["Vistas HTML5 / BEM<br>(SSR Blade-like)"]
        ApiClient["Cliente API Asíncrono<br>[public/assets/js/api-client.js]"]
        SearchPag["Buscadores y Paginación<br>[autocomplete-search.js, table-pagination.js]"]
    end

    subgraph Controladores["Capa Controladores (app/Controllers)"]
        WebCtrl["Controladores Web Tradicionales:<br>- Cosecha, Liquidacion, Boleta<br>- Matriz, Scan, Maestros, Home"]
        ApiCtrl["Controladores API RESTful (app/Controllers/Api):<br>- BaseApiController (/api/v1/)<br>- CosechaApiController, LiquidacionApiController<br>- TrabajadorApiController, DashboardApiController"]
    end

    subgraph Servicios["Capa de Servicios de Dominio (app/Services)"]
        S_Cosecha["CosechaService<br>Pesajes, acumulación, turnos, soft delete"]
        S_Liq["LiquidacionService<br>Consolidación haberes, anticipos y saldos"]
        S_Trab["TrabajadorService<br>Resolución RUT, cuadrillas y choferes"]
        S_Dash["DashboardService<br>Métricas, totales y KPIs en tiempo real"]
    end

    subgraph Librerias["Librerías Core & Motores (app/Libraries)"]
        PayrollEngine["PayrollEngine<br>Cálculos financieros $0 tolerancia"]
        QRService["QRCodeGeneratorService<br>Cadenas canónicas inmutables"]
        PlanillaParser["PlanillaParser (v2.0 Heurístico)<br>Ingesta tolerante a formatos irregulares"]
        AuditService["AuditoriaLogModel<br>Trazabilidad JSONB"]
    end

    subgraph Modelos["Capa de Persistencia (app/Models)"]
        M_Cosecha["CosechaRegistroModel"]
        M_Trabajador["TrabajadorModel"]
        M_Chofer["ChoferJefeModel"]
        M_Fundo["FundoModel"]
        M_Adelanto["AdelantoModel"]
        M_Audit["AuditoriaLogModel"]
    end

    UI_Web --> WebCtrl
    ApiClient --> ApiCtrl
    SearchPag --> ApiClient

    WebCtrl --> S_Cosecha
    WebCtrl --> S_Liq
    WebCtrl --> S_Trab
    WebCtrl --> S_Dash

    ApiCtrl --> S_Cosecha
    ApiCtrl --> S_Liq
    ApiCtrl --> S_Trab
    ApiCtrl --> S_Dash

    S_Cosecha --> PayrollEngine
    S_Cosecha --> PlanillaParser
    S_Liq --> PayrollEngine
    S_Liq --> QRService
    
    S_Cosecha --> M_Cosecha
    S_Liq --> M_Cosecha
    S_Liq --> M_Adelanto
    S_Trab --> M_Trabajador
    S_Trab --> M_Chofer
    S_Cosecha --> M_Audit
```

---

### 1.4. Nivel 4: Diagrama de Clases del Motor de Liquidación (Code Level)

```mermaid
classDiagram
    class PayrollCalculationEngine {
        +calculateDailyRecord(kilos, dias, montoTrato, modalidad, tarifaBase, furgonTarifa) DailyPayResult
        +consolidatePeriod(trabajadorId, fechaDesde, fechaHasta, tipoPeriodo) PeriodLiquidationResult
        +computeNegativeBalanceAlert(netAmount) bool
    }

    class DailyPayResult {
        +decimal bruto
        +decimal descuentoFurgon
        +decimal liquidoDia
        +string modalidadAplicada
    }

    class PeriodLiquidationResult {
        +int trabajadorId
        +string nombreTrabajador
        +string rut
        +decimal totalKilos
        +decimal totalDias
        +decimal totalBruto
        +decimal totalFurgon
        +decimal totalAdelantos
        +decimal totalLiquidoFinal
        +bool alertaSaldoNegativo
        +DailyPayResult[] detalleDias
    }

    class QRCodeGeneratorService {
        +generatePayloadString(rut, nombre, desde, hasta, kilos, liquido) string
        +renderSvgBase64(payloadString) string
    }

    PayrollCalculationEngine ..> DailyPayResult : genera
    PayrollCalculationEngine ..> PeriodLiquidationResult : genera
    PeriodLiquidationResult --> QRCodeGeneratorService : alimenta
```

---

## 2. Flujo Transaccional de Cosecha & Motor de Liquidaciones

### 2.1. Secuencia de Registro Diario de Pesaje
```mermaid
sequenceDiagram
    autonumber
    actor Operador as Supervisor / Digitador
    participant UI as Formulario Cosecha
    participant Controller as CosechaController
    participant Engine as PayrollCalculationEngine
    participant DB as PostgreSQL 16
    participant Audit as AuditoriaLog

    Operador->>UI: Selecciona Fecha, Trabajador y Fundo
    UI->>Controller: GET /api/trabajador/{id}/contexto
    Controller->>DB: Consulta Cuadrilla, Chofer y Furgón habitual
    DB-->>Controller: Retorna datos vinculados
    Controller-->>UI: Precarga Chofer, Tarifa Fundo ($600) y Furgón ($2.500)
    
    Operador->>UI: Digita Kilos (ej. 118 kg) o Jornal
    UI->>UI: Cálculo reactivo en pantalla ($70.800 - $2.500 = $68.300)
    Operador->>UI: Clic en "Guardar Fila"
    
    UI->>Controller: POST /cosecha/guardar (payload JSON)
    Controller->>Engine: Validar consistencia y recalcular lado servidor
    Engine-->>Controller: Totales validados
    
    Controller->>DB: BEGIN TRANSACTION
    Controller->>DB: INSERT INTO cosecha_registros (con tarifas estáticas)
    Controller->>Audit: Registrar INSERT con datos nuevos
    Audit->>DB: INSERT INTO auditoria_logs
    Controller->>DB: COMMIT TRANSACTION
    DB-->>Controller: OK (id_registro)
    Controller-->>UI: Confirmación toast verde (Éxito)
```

---

### 2.2. Algoritmo de Consolidación Multiperíodo (Pseudocódigo)
```python
def calcular_liquidacion_cosechador(trabajador_id, fecha_desde, fecha_hasta):
    # 1. Obtener todas las faenas del rango de fechas
    registros = db.query("""
        SELECT SUM(kilos) as total_kg,
               SUM(dias_trabajados) as total_dias,
               SUM(pago_bruto) as subtotal_bruto,
               SUM(descuento_furgon) as total_furgon
        FROM cosecha_registros
        WHERE trabajador_id = :id AND fecha BETWEEN :desde AND :hasta
    """, id=trabajador_id, desde=fecha_desde, hasta=fecha_hasta)
    
    # 2. Obtener los adelantos y préstamos dentro del corte
    adelantos = db.query("""
        SELECT COALESCE(SUM(monto), 0) as total_adelantos
        FROM adelantos
        WHERE trabajador_id = :id AND fecha BETWEEN :desde AND :hasta
    """, id=trabajador_id, desde=fecha_desde, hasta=fecha_hasta)
    
    # 3. Aplicar fórmula canónica de liquidación
    total_bruto = registros.subtotal_bruto or 0.0
    total_furgon = registros.total_furgon or 0.0
    total_adelantos = adelantos.total_adelantos or 0.0
    
    liquido_final = total_bruto - total_furgon - total_adelantos
    alerta_saldo_negativo = liquido_final < 0.0
    
    return {
        "kilos": registros.total_kg or 0.0,
        "dias": registros.total_dias or 0.0,
        "bruto": total_bruto,
        "descuento_furgon": total_furgon,
        "adelantos": total_adelantos,
        "liquido_final": liquido_final,
        "saldo_negativo": alerta_saldo_negativo
    }
```

---

## 3. Seguridad, Trazabilidad y Configuración Multi-PC en Red Local

### 3.1. Operación Simultánea en Red Local de Oficina (LAN)
Para que los computadores de la oficina de *Agrícola AgrÃ­cola Demo SpA* operen de forma transparente:
1. **Equipo Servidor (Host Docker):**
   * Tiene asignada una IP local estática (ej. `192.168.1.150`).
   * Ejecuta los 3 contenedores mediante `docker compose up -d`.
   * El cortafuegos de Windows (Windows Defender Firewall) tiene habilitada una regla de entrada en el puerto TCP `8080`.
2. **Equipos Clientes (PC 2, PC 3, Laptops de Supervisores):**
   * No requieren instalar software adicional.
   * Acceden directamente desde Google Chrome o Microsoft Edge mediante el acceso directo:
     `http://192.168.1.150:8080/`
   * Las cookies de sesión y autenticación se manejan de forma aislada por navegador.

### 3.2. Estrategia de Copias de Seguridad (Backups Automatizados)
El contenedor de base de datos incluye un script programado que genera volcados lógicos diarios de PostgreSQL:
```bash
# Script de Backup Automático Diario
docker exec -t erp_db pg_dump -U postgres -d agricola_erp | gzip > /backups/agricola_erp_$(date +%Y%m%d_%H%M%S).sql.gz
```
Garantizando que ante cualquier fallo físico del equipo servidor, los datos históricos de cosechas y pagos se recuperen íntegramente en menos de 5 minutos en otro computador.

---

### 3.3. Modelo de Control de Acceso por Roles (RBAC) y Segregación de Funciones

El sistema implementa una arquitectura de autorización estricta en 3 capas mediante filtros HTTP de CodeIgniter 4 (`RoleFilter` y `AuthFilter`):

```mermaid
flowchart TD
    subgraph Actores["Perfiles de Usuario"]
        AdminUser["Administrador Técnico<br>(admin / admin@ejemplo.com)<br>Rol: ADMIN_TECNICO"]
        GestorUser["Personal Administrativo<br>(julio / julio@ejemplo.com)<br>Rol: GESTOR_OPERATIVO"]
        OperarioUser["Personal de Terreno<br>(lucia / lucia@ejemplo.com)<br>Rol: OPERARIO / PERSONAL"]
    end

    subgraph CapaFiltros["Capa de Seguridad (Filters & Gateways)"]
        AuthF["AuthFilter<br>Valida sesión activa y timeout 30 min"]
        RoleF["RoleFilter<br>Valida permisos por ruta y verbo HTTP"]
    end

    subgraph Modulos["Módulos del ERP"]
        ModAdmin["Consola Técnica / Admin<br>- Bitácora de Auditoría JSONB<br>- Gestión de Usuarios y Permisos<br>- Diagnóstico y Respaldos"]
        ModOperativo["Operación Administrativa CRUD<br>- Maestros (Trabajadores, Choferes, Furgones, Fundos)<br>- Adelantos y Vales<br>- Importación Planilla / Scan Terreno<br>- Exportación Nómina CSV"]
        ModTerreno["Terreno y Báscula<br>- Consulta / Búsqueda en grillas<br>- Pesaje Cosecha Diaria<br>- Acumulación Automática de Kilos<br>- Impresión Boletas A4 con QR"]
    end

    AdminUser --> AuthF --> RoleF --> ModAdmin
    AdminUser --> ModOperativo
    AdminUser --> ModTerreno

    GestorUser --> AuthF --> RoleF --> ModOperativo
    GestorUser --> ModTerreno

    OperarioUser --> AuthF --> RoleF --> ModTerreno
```

#### Matriz de Capacidades por Perfil:
1. **`ADMIN_TECNICO` (admin - Técnico):**
   * Control total y sin restricciones sobre todos los módulos.
   * Gestión de credenciales, bloqueo/desbloqueo de cuentas y reseteo forzoso de contraseñas.
   * Acceso exclusivo a `/admin/auditoria`, `/admin/usuarios` y comandos spark CLI.
2. **`GESTOR_OPERATIVO` (Julio - Personal Administrativo):**
   * CRUD completo para todas las labores operativas del negocio: cosechadores, fundos, furgones, choferes, adelantos de dinero.
   * Procesamiento de planillas Excel/CSV y verificación asistida de planillas escaneadas.
   * Generación y exportación de nóminas consolidadas multiperíodo.
   * Restricción: No puede acceder a la consola técnica ni administrar cuentas del sistema.
3. **`OPERARIO` (Lucía - Personal de Terreno):**
   * Consulta y búsqueda en todos los catálogos y liquidaciones.
   * Registro rápido de pesaje diario de campo.
   * **Acumulación Automática de Kilos:** Si un cosechador realiza múltiples entregas de fruta en el mismo día, el sistema suma los nuevos kilos al registro existente recalculando el pago bruto y el líquido sin generar duplicados.
   * Impresión de boletas unitarias A4 con código QR canónico.
   * Restricción: No puede editar ni eliminar maestros ni registros existentes, ni emitir adelantos/vales de dinero.

---

### 3.4. Arquitectura de Transporte y Escala de la Flota (30 Furgones)

Para soportar faenas agrícolas de gran envergadura durante la temporada alta de cosecha:
- **Flota de 30 Furgones:** Cada vehículo cuenta con patente chilena única y capacidad nominal homologada entre 12 y 15 pasajeros (ej. Hyundai H1, Mercedes-Benz Sprinter, Peugeot Boxer, Toyota HiAce, Ford Transit).
- **30 Choferes/Jefes de Cuadrilla:** Cada chofer actúa como llave única de negocio (`choferes_jefes`), garantizando que la cuadrilla conserve su identidad y tarifa pactada independientemente de si el furgón físico sufre una mantención mecánica.
- **360 Cosechadores Activos:** Distribución equilibrada (~12 trabajadores por vehículo) vinculados a sus cuadrillas y choferes habituales con RUT chileno validado por Módulo 11.
- **Motor Concurrente:** Soporta registros simultáneos desde PC 1 (Servidor) y PC 2 (Cliente LAN) con aislamiento transaccional `READ COMMITTED` en PostgreSQL 16 y bloqueo optimista para prevenir colisiones en pesajes.
