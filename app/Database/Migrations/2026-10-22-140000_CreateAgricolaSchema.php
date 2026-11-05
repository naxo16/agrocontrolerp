<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migración Oficial del Esquema Canónico 3FN para ERP Agrícola & Cosecha
 * 
 * Estandariza la persistencia relacional y restricciones de integridad
 * conforme a 04_DICCIONARIO_DATOS_Y_MODELO_3FN.md y ADR-001.
 */
class CreateAgricolaSchema extends Migration
{
    public function up()
    {
        // 1. Usuarios y Operadores
        $this->db->query("
            CREATE TABLE IF NOT EXISTS usuarios (
                id_usuario SERIAL PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                email VARCHAR(120) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                rol VARCHAR(30) NOT NULL DEFAULT 'supervisor' CHECK (rol IN ('admin', 'supervisor', 'digitador')),
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 2. Choferes / Jefes de Cuadrilla (Llave de Negocio de Transporte)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS choferes_jefes (
                id_chofer SERIAL PRIMARY KEY,
                rut VARCHAR(20) UNIQUE NOT NULL,
                nombre_completo VARCHAR(150) NOT NULL,
                telefono VARCHAR(30),
                tarifa_transporte_defecto NUMERIC(10,2) DEFAULT 0.00 CHECK (tarifa_transporte_defecto >= 0),
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 3. Furgones (Vehículos de Transporte)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS furgones (
                id_furgon SERIAL PRIMARY KEY,
                patente VARCHAR(15) UNIQUE NOT NULL,
                marca_modelo VARCHAR(100),
                capacidad_pasajeros INT DEFAULT 15 CHECK (capacidad_pasajeros > 0),
                chofer_habitual_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 4. Cuadrillas
        $this->db->query("
            CREATE TABLE IF NOT EXISTS cuadrillas (
                id_cuadrilla SERIAL PRIMARY KEY,
                nombre_cuadrilla VARCHAR(100) NOT NULL,
                jefe_chofer_id INT NOT NULL REFERENCES choferes_jefes(id_chofer) ON DELETE RESTRICT,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 5. Fundos (Predios Agrícolas)
        $this->db->query("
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
        ");

        // 6. Trabajadores (Cosechadores)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS trabajadores (
                id_trabajador SERIAL PRIMARY KEY,
                rut VARCHAR(20) UNIQUE NOT NULL,
                nombre_completo VARCHAR(150) NOT NULL,
                telefono VARCHAR(30),
                cuadrilla_habitual_id INT REFERENCES cuadrillas(id_cuadrilla) ON DELETE SET NULL,
                chofer_habitual_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
                modalidad_habitual VARCHAR(20) DEFAULT 'Por kilo' CHECK (modalidad_habitual IN ('Por kilo', 'Por día', 'A trato')),
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 7. Registro Diario Transaccional de Cosecha
        $this->db->query("
            CREATE TABLE IF NOT EXISTS cosecha_registros (
                id_registro BIGSERIAL PRIMARY KEY,
                fecha DATE NOT NULL,
                trabajador_id INT NOT NULL REFERENCES trabajadores(id_trabajador) ON DELETE RESTRICT,
                fundo_id INT NOT NULL REFERENCES fundos(id_fundo) ON DELETE RESTRICT,
                cuadrilla_id INT REFERENCES cuadrillas(id_cuadrilla) ON DELETE SET NULL,
                chofer_id INT REFERENCES choferes_jefes(id_chofer) ON DELETE SET NULL,
                furgon_id INT REFERENCES furgones(id_furgon) ON DELETE SET NULL,
                modalidad VARCHAR(20) NOT NULL CHECK (modalidad IN ('Por kilo', 'Por día', 'A trato')),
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
        ");

        // 8. Adelantos y Préstamos
        $this->db->query("
            CREATE TABLE IF NOT EXISTS adelantos (
                id_adelanto SERIAL PRIMARY KEY,
                fecha DATE NOT NULL,
                trabajador_id INT NOT NULL REFERENCES trabajadores(id_trabajador) ON DELETE RESTRICT,
                monto NUMERIC(12,2) NOT NULL CHECK (monto > 0),
                tipo VARCHAR(50) DEFAULT 'Adelanto' CHECK (tipo IN ('Adelanto', 'Préstamo', 'Descuento')),
                nota TEXT,
                creado_por_usuario_id INT REFERENCES usuarios(id_usuario),
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // 9. Capturas de Terreno (Scan Móvil)
        $this->db->query("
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
        ");

        // 10. Auditoría Integral y Trazabilidad JSONB (ADR-007)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS auditoria_logs (
                id_log BIGSERIAL PRIMARY KEY,
                tabla_afectada VARCHAR(50) NOT NULL,
                registro_id BIGINT NOT NULL,
                accion VARCHAR(20) NOT NULL CHECK (accion IN ('INSERT', 'UPDATE', 'DELETE', 'DEACTIVATE', 'LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET', 'AUTH_FAIL', 'AUTH_LOCK', 'IMPORT_EXCEL', 'IMPORT')),
                datos_anteriores JSONB,
                datos_nuevos JSONB,
                usuario_id INT REFERENCES usuarios(id_usuario),
                ip_origen VARCHAR(50),
                created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // Índices de Alto Rendimiento
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_cosecha_fecha ON cosecha_registros(fecha);");
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_cosecha_trabajador ON cosecha_registros(trabajador_id);");
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_cosecha_fundo ON cosecha_registros(fundo_id);");
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_cosecha_chofer ON cosecha_registros(chofer_id);");
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_adelantos_fecha_trabajador ON adelantos(fecha, trabajador_id);");
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_trabajadores_rut ON trabajadores(rut);");
    }

    public function down()
    {
        $this->db->query("DROP TABLE IF EXISTS auditoria_logs CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS planillas_scan CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS adelantos CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS cosecha_registros CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS trabajadores CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS fundos CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS cuadrillas CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS furgones CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS choferes_jefes CASCADE;");
        $this->db->query("DROP TABLE IF EXISTS usuarios CASCADE;");
    }
}
