-- =====================================================================
-- INICIALIZACIÓN DE BASE DE DATOS CANÓNICA: agricola_erp
-- Esquema Relacional 3FN, Índices, Constraints y Estructura Canónica
-- Roles: ADMIN_TECNICO (admin), GESTOR_OPERATIVO (julio), OPERARIO (lucia)
-- =====================================================================

SET client_encoding = 'UTF8';

-- 1. Tabla de Usuarios y Operadores
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(30) NOT NULL DEFAULT 'SUPERVISOR' CHECK (rol IN ('admin', 'supervisor', 'digitador', 'ADMIN_TECNICO', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO', 'PERSONAL')),
    is_active BOOLEAN DEFAULT TRUE,
    debe_cambiar_password BOOLEAN NOT NULL DEFAULT FALSE,
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta TIMESTAMP WITH TIME ZONE NULL,
    ultimo_login TIMESTAMP WITH TIME ZONE NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 2. Choferes / Jefes de Cuadrilla (Llave de Negocio de Transporte)
CREATE TABLE IF NOT EXISTS choferes_jefes (
    id_chofer SERIAL PRIMARY KEY,
    rut VARCHAR(20) UNIQUE NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    telefono VARCHAR(30),
    tarifa_transporte_defecto NUMERIC(10,2) DEFAULT 0.00 CHECK (tarifa_transporte_defecto >= 0),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 3. Furgones (Vehículos de Transporte)
CREATE TABLE IF NOT EXISTS furgones (
    id_furgon SERIAL PRIMARY KEY,
    patente VARCHAR(15) UNIQUE NOT NULL,
    marca_modelo VARCHAR(100),
    capacidad_pasajeros INT DEFAULT 15 CHECK (capacidad_pasajeros > 0),
    chofer_habitual_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 4. Cuadrillas
CREATE TABLE IF NOT EXISTS cuadrillas (
    id_cuadrilla SERIAL PRIMARY KEY,
    nombre_cuadrilla VARCHAR(100) NOT NULL,
    jefe_chofer_id INT NOT NULL REFERENCES choferes_jefes(id_chofer) ON DELETE RESTRICT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 5. Fundos (Predios Agrícolas)
CREATE TABLE IF NOT EXISTS fundos (
    id_fundo SERIAL PRIMARY KEY,
    nombre_fundo VARCHAR(150) NOT NULL,
    ubicacion VARCHAR(255),
    administrador_contacto VARCHAR(150),
    tarifa_kilo_base NUMERIC(10,2) DEFAULT 600.00 CHECK (tarifa_kilo_base >= 0),
    tarifa_dia_base NUMERIC(10,2) DEFAULT 28000.00 CHECK (tarifa_dia_base >= 0),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 6. Trabajadores (Cosechadores)
CREATE TABLE IF NOT EXISTS trabajadores (
    id_trabajador SERIAL PRIMARY KEY,
    rut VARCHAR(20) UNIQUE NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    telefono VARCHAR(30),
    cuadrilla_habitual_id INT REFERENCES cuadrillas(id_cuadrilla) ON DELETE SET NULL,
    chofer_habitual_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
    modalidad_habitual VARCHAR(20) DEFAULT 'Por kilo' CHECK (modalidad_habitual IN ('Por kilo', 'Por día', 'Por dia', 'A trato')),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 7. Registro Diario Transaccional de Cosecha
CREATE TABLE IF NOT EXISTS cosecha_registros (
    id_registro BIGSERIAL PRIMARY KEY,
    fecha DATE NOT NULL,
    trabajador_id INT NOT NULL REFERENCES trabajadores(id_trabajador) ON DELETE RESTRICT,
    fundo_id INT NOT NULL REFERENCES fundos(id_fundo) ON DELETE RESTRICT,
    cuadrilla_id INT REFERENCES cuadrillas(id_cuadrilla) ON DELETE SET NULL,
    chofer_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
    furgon_id INT REFERENCES furgones(id_furgon) ON DELETE SET NULL,
    modalidad VARCHAR(20) NOT NULL CHECK (modalidad IN ('Por kilo', 'Por día', 'Por dia', 'A trato')),
    kilos NUMERIC(10,2) DEFAULT 0.00 CHECK (kilos >= 0),
    dias_trabajados NUMERIC(4,2) DEFAULT 1.00 CHECK (dias_trabajados >= 0),
    monto_trato NUMERIC(12,2) DEFAULT 0.00 CHECK (monto_trato >= 0),
    tarifa_aplicada NUMERIC(10,2) NOT NULL DEFAULT 0.00,
    pago_bruto NUMERIC(12,2) NOT NULL DEFAULT 0.00,
    descuento_furgon NUMERIC(10,2) NOT NULL DEFAULT 0.00,
    liquido_dia NUMERIC(12,2) NOT NULL DEFAULT 0.00,
    origen_ingreso VARCHAR(20) DEFAULT 'manual' CHECK (origen_ingreso IN ('manual', 'excel_import', 'scan_movil', 'excel_matriz')),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    creado_por_usuario_id INT REFERENCES usuarios(id_usuario),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS uq_cosecha_trabajador_fecha_fundo ON cosecha_registros (fecha, trabajador_id, fundo_id) WHERE is_active = TRUE;

-- 8. Adelantos y Préstamos
CREATE TABLE IF NOT EXISTS adelantos (
    id_adelanto SERIAL PRIMARY KEY,
    fecha DATE NOT NULL,
    trabajador_id INT NOT NULL REFERENCES trabajadores(id_trabajador) ON DELETE RESTRICT,
    monto NUMERIC(12,2) NOT NULL CHECK (monto > 0),
    tipo VARCHAR(50) DEFAULT 'Adelanto' CHECK (tipo IN ('Adelanto', 'Préstamo', 'Prestamo', 'Descuento')),
    nota TEXT,
    creado_por_usuario_id INT REFERENCES usuarios(id_usuario),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 9. Capturas de Terreno (Scan Móvil)
CREATE TABLE IF NOT EXISTS planillas_scan (
    id_scan SERIAL PRIMARY KEY,
    fecha_captura DATE NOT NULL,
    fundo_id INT REFERENCES fundos(id_fundo),
    chofer_id INT REFERENCES choferes_jefes(id_chofer),
    ruta_imagen VARCHAR(255) NOT NULL,
    datos_extraidos_json JSONB,
    estado_revision VARCHAR(30) DEFAULT 'pendiente' CHECK (estado_revision IN ('pendiente', 'verificado', 'rechazado', 'procesado')),
    revisado_por_usuario_id INT REFERENCES usuarios(id_usuario),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 10. Auditoría Integral y Trazabilidad
CREATE TABLE IF NOT EXISTS auditoria_logs (
    id_log BIGSERIAL PRIMARY KEY,
    tabla_afectada VARCHAR(50) NOT NULL,
    registro_id BIGINT NOT NULL,
    accion VARCHAR(20) NOT NULL CHECK (accion IN ('INSERT', 'UPDATE', 'DELETE', 'DEACTIVATE', 'LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET', 'AUTH_FAIL', 'AUTH_LOCK')),
    datos_anteriores JSONB,
    datos_nuevos JSONB,
    usuario_id INT REFERENCES usuarios(id_usuario),
    ip_origen VARCHAR(50),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- Índices de Alto Rendimiento
CREATE INDEX IF NOT EXISTS idx_cosecha_fecha ON cosecha_registros(fecha);
CREATE INDEX IF NOT EXISTS idx_cosecha_trabajador ON cosecha_registros(trabajador_id);
CREATE INDEX IF NOT EXISTS idx_cosecha_fundo ON cosecha_registros(fundo_id);
CREATE INDEX IF NOT EXISTS idx_cosecha_chofer ON cosecha_registros(chofer_id);
CREATE INDEX IF NOT EXISTS idx_adelantos_fecha_trabajador ON adelantos(fecha, trabajador_id);
CREATE INDEX IF NOT EXISTS idx_trabajadores_rut ON trabajadores(rut);

-- =====================================================================
-- INICIALIZACIÓN SEGURA DE USUARIOS (AUTOGENERACIÓN DINÁMICA)
-- Por razones de seguridad defensiva y privacidad (OWASP / REGLA-02),
-- no se versionan hashes estáticos de contraseñas ni identidades en este script.
-- Las cuentas del sistema (admin, gestor operativo y operario) se inicializan
-- de forma segura, idempotente y con credenciales de alta entropía ejecutando:
--   php spark auth:bootstrap
-- =====================================================================
