# 🗄️ Diccionario de Datos & Modelo Relacional 3FN
## Base de Datos Oficial: `agricola_erp` (PostgreSQL 16)
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Justificación de la Tercera Forma Normal (3FN)

El diseño de la base de datos `agricola_erp` satisface rigurosamente las tres formas normales:

1. **Primera Forma Normal (1FN):**
   * Todos los atributos contienen valores atómicos (indivisibles). Se eliminaron listas separadas por comas o celdas compuestas.
   * Cada tabla cuenta con una clave primaria única (`PRIMARY KEY`).
2. **Segunda Forma Normal (2FN):**
   * Está en 1FN y cada atributo no clave depende funcionalmente de la clave primaria completa, no de una parte de ella.
   * La relación entre el chofer y el furgón se independiza de la faena diaria de cosecha.
3. **Tercera Forma Normal (3FN):**
   * Está en 2FN y no existen dependencias funcionales transitivas entre atributos no clave ($X \to Y \to Z$).
   * Por ejemplo: Los datos del predio (ubicación, contacto) dependen exclusivamente de `id_fundo`. En `cosecha_registros` solo se almacena `fundo_id` y el valor numérico inmutable de la tarifa aplicada en ese momento histórico.

---

## 2. Diagrama Entidad-Relación (ERD)

```mermaid
erDiagram
    usuarios {
        int id_usuario PK
        varchar nombre
        varchar email UK
        varchar password_hash
        varchar rol
        boolean is_active
        timestamp created_at
    }

    choferes_jefes {
        int id_chofer PK
        varchar rut UK
        varchar nombre_completo
        varchar telefono
        numeric tarifa_transporte_defecto
        boolean is_active
        timestamp created_at
    }

    furgones {
        int id_furgon PK
        varchar patente UK
        varchar marca_modelo
        int capacidad_pasajeros
        int chofer_habitual_id FK
        boolean is_active
        timestamp created_at
    }

    cuadrillas {
        int id_cuadrilla PK
        varchar nombre_cuadrilla
        int jefe_chofer_id FK
        boolean is_active
        timestamp created_at
    }

    fundos {
        int id_fundo PK
        varchar nombre_fundo
        varchar ubicacion
        varchar administrador_contacto
        numeric tarifa_kilo_base
        numeric tarifa_dia_base
        boolean is_active
        timestamp created_at
    }

    trabajadores {
        int id_trabajador PK
        varchar rut UK
        varchar nombre_completo
        varchar telefono
        int cuadrilla_habitual_id FK
        int chofer_habitual_id FK
        varchar modalidad_habitual
        boolean is_active
        timestamp created_at
    }

    cosecha_registros {
        bigint id_registro PK
        date fecha
        int trabajador_id FK
        int fundo_id FK
        int cuadrilla_id FK
        int chofer_id FK
        int furgon_id FK
        varchar modalidad
        numeric kilos
        numeric dias_trabajados
        numeric monto_trato
        numeric tarifa_aplicada
        numeric pago_bruto
        numeric descuento_furgon
        numeric liquido_dia
        varchar origen_ingreso
        int creado_por_usuario_id FK
        timestamp created_at
    }

    adelantos {
        int id_adelanto PK
        date fecha
        int trabajador_id FK
        numeric monto
        varchar tipo
        text nota
        int creado_por_usuario_id FK
        timestamp created_at
    }

    planillas_scan {
        int id_scan PK
        date fecha_captura
        int fundo_id FK
        int chofer_id FK
        varchar ruta_imagen
        jsonb datos_extraidos_json
        varchar estado_revision
        int revisado_por_usuario_id FK
        timestamp created_at
    }

    auditoria_logs {
        bigint id_log PK
        varchar tabla_afectada
        bigint registro_id
        varchar accion
        jsonb datos_anteriores
        jsonb datos_nuevos
        int usuario_id FK
        varchar ip_origen
        timestamp created_at
    }

    choferes_jefes ||--o{ furgones : opera_habitual
    choferes_jefes ||--o{ cuadrillas : encabeza
    choferes_jefes ||--o{ trabajadores : traslada_habitual
    cuadrillas ||--o{ trabajadores : compone
    trabajadores ||--o{ cosecha_registros : cosecha
    fundos ||--o{ cosecha_registros : predio_faena
    choferes_jefes ||--o{ cosecha_registros : transporte_faena
    trabajadores ||--o{ adelantos : recibe
    usuarios ||--o{ cosecha_registros : registra
    usuarios ||--o{ auditoria_logs : realiza
```

---

## 3. Diccionario Detallado de Tablas y Columnas

### 3.1. Tabla: `usuarios`
Almacena las credenciales y roles del personal con acceso a la plataforma web.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_usuario` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Identificador único del usuario. |
| `nombre` | `VARCHAR(120)` | NO | - | - | Nombre completo del operador. |
| `email` | `VARCHAR(120)` | NO | - | `UNIQUE` | Correo electrónico de inicio de sesión. |
| `password_hash` | `VARCHAR(255)` | NO | - | - | Hash de la contraseña (Bcrypt/Argon2id). |
| `rol` | `VARCHAR(30)` | NO | `'supervisor'` | `CHECK in ('admin', 'supervisor', 'digitador')` | Rol de permisos asignado. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | Indica si la cuenta está habilitada. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Fecha de creación del registro. |

---

### 3.2. Tabla: `choferes_jefes` (Llave de Negocio Única de Transporte y Cuadrilla)
Representa a los capataces/choferes que lideran cuadrillas y prestan servicio de traslado.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_chofer` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Clave primaria interna. |
| `rut` | `VARCHAR(20)` | NO | - | `UNIQUE` | RUT chileno oficial con guion y dígito verificador. |
| `nombre_completo` | `VARCHAR(150)` | NO | - | - | Nombre y apellidos del chofer/jefe. |
| `telefono` | `VARCHAR(30)` | SÍ | `NULL` | - | Teléfono celular de contacto para terreno. |
| `tarifa_transporte_defecto` | `NUMERIC(10,2)` | NO | `2500.00` | `CHECK >= 0` | Costo diario por cosechador trasladado. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | Estado activo o inactivo en faenas. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Fecha de incorporación. |

---

### 3.3. Tabla: `furgones`
Vehículos físicos utilizados en el traslado de personal.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_furgon` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Identificador único del vehículo. |
| `patente` | `VARCHAR(15)` | NO | - | `UNIQUE` | Patente única del vehículo (ej. `HRTV-48`). |
| `marca_modelo` | `VARCHAR(100)` | SÍ | `NULL` | - | Ej: Hyundai H1, Mercedes-Benz Sprinter. |
| `capacidad_pasajeros` | `INT` | NO | `15` | `CHECK > 0` | Asientos reglamentarios de pasajeros. |
| `chofer_habitual_id` | `INT` | SÍ | `NULL` | `FK -> choferes_jefes` | Chofer asignado habitualmente al vehículo. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | Vehículo operativo o en pana mecánica. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Registro en sistema. |

---

### 3.4. Tabla: `cuadrillas`
Agrupaciones de trabajo coordinadas por el chofer de furgón.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_cuadrilla` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Identificador de la cuadrilla. |
| `nombre_cuadrilla` | `VARCHAR(100)` | NO | - | - | Nombre de fantasía (ej. `Cuadrilla A`, `Cuadrilla B`). |
| `jefe_chofer_id` | `INT` | NO | - | `FK -> choferes_jefes` | Chofer responsable a cargo del grupo. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | Cuadrilla activa en la temporada. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Fecha de creación. |

---

### 3.5. Tabla: `fundos`
Predios agrícolas clientes donde se ejecutan los servicios de cosecha.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_fundo` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Identificador único del fundo. |
| `nombre_fundo` | `VARCHAR(150)` | NO | - | - | Nombre del predio (ej. `Fundo Los Aromos`). |
| `ubicacion` | `VARCHAR(255)` | SÍ | `NULL` | - | Comuna o sector (ej. Parral, Linares). |
| `administrador_contacto` | `VARCHAR(150)` | SÍ | `NULL` | - | Nombre del administrador de campo. |
| `tarifa_kilo_base` | `NUMERIC(10,2)` | NO | `600.00` | `CHECK >= 0` | Tarifa pactada por defecto por kg. |
| `tarifa_dia_base` | `NUMERIC(10,2)` | NO | `28000.00` | `CHECK >= 0` | Tarifa jornal por día completo trabajado. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | Fundo con cosecha activa. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Registro de ingreso. |

---

### 3.6. Tabla: `trabajadores`
Cosechadores registrados en la nómina de la empresa.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_trabajador` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | ID de trabajador. |
| `rut` | `VARCHAR(20)` | NO | - | `UNIQUE` | RUT chileno con validador Módulo 11. |
| `nombre_completo` | `VARCHAR(150)` | NO | - | - | Nombre y apellidos del cosechador. |
| `telefono` | `VARCHAR(30)` | SÍ | `NULL` | - | Celular para avisos de pago y nómina. |
| `cuadrilla_habitual_id`| `INT` | SÍ | `NULL` | `FK -> cuadrillas` | Cuadrilla a la que pertenece habitualmente. |
| `chofer_habitual_id` | `INT` | SÍ | `NULL` | `FK -> choferes_jefes` | Chofer que lo transporta habitualmente. |
| `modalidad_habitual` | `VARCHAR(20)` | NO | `'Por kilo'` | `CHECK in ('Por kilo', 'Por día', 'A trato')` | Modalidad de cobro predeterminada. |
| `is_active` | `BOOLEAN` | NO | `TRUE` | - | `TRUE`: disponible para pesaje diario. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Fecha de enrolamiento. |

---

### 3.7. Tabla: `cosecha_registros` (Libro Diario Transaccional de Pesaje)
Registro individual de faena de cosecha ejecutada por un trabajador en una fecha y predio.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_registro` | `BIGSERIAL` | NO | Secuencia | `PRIMARY KEY` | Clave transaccional única. |
| `fecha` | `DATE` | NO | - | - | Fecha de la faena de cosecha. |
| `trabajador_id` | `INT` | NO | - | `FK -> trabajadores` | Cosechador que efectuó la labor. |
| `fundo_id` | `INT` | NO | - | `FK -> fundos` | Predio donde se ejecutó la recolección. |
| `cuadrilla_id` | `INT` | SÍ | `NULL` | `FK -> cuadrillas` | Cuadrilla operativa del día. |
| `chofer_id` | `INT` | SÍ | `NULL` | `FK -> choferes_jefes` | Chofer responsable del traslado. |
| `furgon_id` | `INT` | SÍ | `NULL` | `FK -> furgones` | Vehículo físico utilizado. |
| `modalidad` | `VARCHAR(20)` | NO | - | `CHECK in ('Por kilo', 'Por día', 'A trato')` | Modalidad aplicada en el día. |
| `kilos` | `NUMERIC(10,2)` | NO | `0.00` | `CHECK >= 0` | Kilos cosechados pesados en báscula. |
| `dias_trabajados` | `NUMERIC(4,2)` | NO | `1.00` | `CHECK in (0.5, 1.0)` | Fracción de jornada cumplida. |
| `monto_trato` | `NUMERIC(12,2)` | NO | `0.00` | `CHECK >= 0` | Monto fijo pactado (si modalidad = 'A trato'). |
| `tarifa_aplicada` | `NUMERIC(10,2)` | NO | `0.00` | `CHECK >= 0` | Tarifa monetaria base aplicada estática. |
| `pago_bruto` | `NUMERIC(12,2)` | NO | `0.00` | `CHECK >= 0` | Monto devengado antes de retenciones. |
| `descuento_furgon` | `NUMERIC(10,2)` | NO | `0.00` | `CHECK >= 0` | Cobro retenido por pasaje de traslado. |
| `liquido_dia` | `NUMERIC(12,2)` | NO | `0.00` | - | `pago_bruto - descuento_furgon`. |
| `origen_ingreso` | `VARCHAR(20)` | NO | `'manual'` | `CHECK in ('manual', 'excel_import', 'scan_movil')` | Canal de procedencia del dato. |
| `creado_por_usuario_id`| `INT` | SÍ | `NULL` | `FK -> usuarios` | Operador que cargó la información. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Marca de tiempo exacta del ingreso. |

---

### 3.8. Tabla: `adelantos`
Vales de caja chica, anticipos semanales y préstamos personales.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_adelanto` | `SERIAL` | NO | Secuencia | `PRIMARY KEY` | Identificador del vale. |
| `fecha` | `DATE` | NO | - | - | Fecha de entrega del dinero. |
| `trabajador_id` | `INT` | NO | - | `FK -> trabajadores` | Cosechador beneficiario. |
| `monto` | `NUMERIC(12,2)` | NO | - | `CHECK > 0` | Dinero entregado en efectivo o transferencia. |
| `tipo` | `VARCHAR(50)` | NO | `'Adelanto'` | `CHECK in ('Adelanto', 'Préstamo', 'Descuento')` | Clasificación contable. |
| `nota` | `TEXT` | SÍ | `NULL` | - | Glosa de justificación (ej. "útiles escolares"). |
| `creado_por_usuario_id`| `INT` | SÍ | `NULL` | `FK -> usuarios` | Usuario que aprobó el anticipo. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Registro de entrega. |

---

### 3.9. Tabla: `auditoria_logs`
Bitácora de seguridad y cumplimiento legal contable.
| Columna | Tipo de Dato | Nulo | Por Defecto | Restricción | Descripción |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id_log` | `BIGSERIAL` | NO | Secuencia | `PRIMARY KEY` | ID de auditoría secuencial. |
| `tabla_afectada` | `VARCHAR(50)` | NO | - | - | Nombre de la tabla modificada. |
| `registro_id` | `BIGINT` | NO | - | - | Identificador de la fila modificada. |
| `accion` | `VARCHAR(20)` | NO | - | `CHECK in ('INSERT', 'UPDATE', 'DELETE')` | Operación ejecutada. |
| `datos_anteriores` | `JSONB` | SÍ | `NULL` | - | Snapshot del registro previo al cambio. |
| `datos_nuevos` | `JSONB` | SÍ | `NULL` | - | Snapshot del registro posterior al cambio. |
| `usuario_id` | `INT` | SÍ | `NULL` | `FK -> usuarios` | Operador que ejecutó la acción. |
| `ip_origen` | `VARCHAR(50)` | SÍ | `NULL` | - | Dirección IP local o remota. |
| `created_at` | `TIMESTAMPTZ` | NO | `CURRENT_TIMESTAMP` | - | Marca de tiempo inalterable. |
