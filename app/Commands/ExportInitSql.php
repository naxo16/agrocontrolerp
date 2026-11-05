<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExportInitSql extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'db:export-init-sql';
    protected $description = 'Genera el archivo docker/db/init.sql con el esquema y los datos actuales';

    public function run(array $params)
    {
        $db = \Config\Database::connect();

        $empresa = function_exists('brand_company') ? brand_company() : 'Agrícola Genérica SpA';
        $rut = function_exists('brand_rut') ? brand_rut() : '76.000.000-0';
        $sqlHeader = <<<SQL
-- =====================================================================
-- INICIALIZACIÓN DE BASE DE DATOS CANÓNICA: agricola_erp
-- {$empresa} (RUT: {$rut})
-- Esquema Relacional 3FN, Índices, Constraints y Estructura Canónica
-- Flota Completa: 30 Furgones (12-15 pasajeros), 30 Choferes, 30 Cuadrillas, 360 Trabajadores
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
    modalidad_habitual VARCHAR(20) DEFAULT 'Por kilo' CHECK (modalidad_habitual IN ('Por kilo', 'Por día', 'A trato')),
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
    modalidad VARCHAR(20) NOT NULL CHECK (modalidad IN ('Por kilo', 'Por día', 'A trato')),
    kilos NUMERIC(10,2) DEFAULT 0.00 CHECK (kilos >= 0),
    dias_trabajados NUMERIC(4,2) DEFAULT 1.00 CHECK (dias_trabajados >= 0),
    monto_trato NUMERIC(12,2) DEFAULT 0.00 CHECK (monto_trato >= 0),
    tarifa_aplicada NUMERIC(10,2) NOT NULL DEFAULT 0.00,
    pago_bruto NUMERIC(12,2) NOT NULL DEFAULT 0.00,
    descuento_furgon NUMERIC(10,2) NOT NULL DEFAULT 0.00,
    liquido_dia NUMERIC(12,2) NOT NULL DEFAULT 0.00,
    origen_ingreso VARCHAR(20) DEFAULT 'manual' CHECK (origen_ingreso IN ('manual', 'excel_import', 'scan_movil', 'excel_matriz')),
    creado_por_usuario_id INT REFERENCES usuarios(id_usuario),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_cosecha_trabajador_fecha_fundo UNIQUE (fecha, trabajador_id, fundo_id)
);

-- 8. Adelantos y Préstamos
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
    accion VARCHAR(20) NOT NULL CHECK (accion IN ('INSERT', 'UPDATE', 'DELETE', 'DEACTIVATE', 'LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET', 'AUTH_FAIL', 'AUTH_LOCK', 'IMPORT_EXCEL', 'IMPORT')),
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

SQL;

        $out = $sqlHeader . "\n-- =====================================================================\n";
        $out .= "-- DATOS INICIALES DEL SISTEMA\n";
        $out .= "-- =====================================================================\n\n";

        // 1. Usuarios: Por seguridad OWASP y REGLA-02, no exportar hashes de contraseñas
        $out .= "-- Usuarios: Se inicializan de forma segura mediante 'php spark auth:bootstrap'\n\n";

        // 2. Fundos
        $fundos = $db->table('fundos')->orderBy('id_fundo')->get()->getResultArray();
        $out .= "-- Fundos\n";
        $out .= "INSERT INTO fundos (id_fundo, nombre_fundo, ubicacion, administrador_contacto, tarifa_kilo_base, tarifa_dia_base) VALUES\n";
        $fLines = [];
        foreach ($fundos as $f) {
            $id = (int)$f['id_fundo'];
            $nom = $db->escape($f['nombre_fundo']);
            $ubi = $db->escape($f['ubicacion']);
            $adm = $db->escape($f['administrador_contacto']);
            $kilo = (float)$f['tarifa_kilo_base'];
            $dia = (float)$f['tarifa_dia_base'];
            $fLines[] = "({$id}, {$nom}, {$ubi}, {$adm}, {$kilo}, {$dia})";
        }
        $out .= implode(",\n", $fLines) . "\nON CONFLICT (id_fundo) DO NOTHING;\n";
        $out .= "SELECT setval('fundos_id_fundo_seq', (SELECT MAX(id_fundo) FROM fundos));\n\n";

        // 3. Choferes
        $choferes = $db->table('choferes_jefes')->orderBy('id_chofer')->get()->getResultArray();
        $out .= "-- Choferes Jefes (30 choferes con llave única)\n";
        $out .= "INSERT INTO choferes_jefes (id_chofer, rut, nombre_completo, telefono, tarifa_transporte_defecto) VALUES\n";
        $chLines = [];
        foreach ($choferes as $ch) {
            $id = (int)$ch['id_chofer'];
            $rut = $db->escape($ch['rut']);
            $nom = $db->escape($ch['nombre_completo']);
            $tel = $db->escape($ch['telefono']);
            $tar = (float)$ch['tarifa_transporte_defecto'];
            $chLines[] = "({$id}, {$rut}, {$nom}, {$tel}, {$tar})";
        }
        $out .= implode(",\n", $chLines) . "\nON CONFLICT (id_chofer) DO NOTHING;\n";
        $out .= "SELECT setval('choferes_jefes_id_chofer_seq', (SELECT MAX(id_chofer) FROM choferes_jefes));\n\n";

        // 4. Furgones
        $furgones = $db->table('furgones')->orderBy('id_furgon')->get()->getResultArray();
        $out .= "-- Furgones (30 vehículos con capacidad entre 12 y 15 asientos)\n";
        $out .= "INSERT INTO furgones (id_furgon, patente, marca_modelo, capacidad_pasajeros, chofer_habitual_id) VALUES\n";
        $fgLines = [];
        foreach ($furgones as $fg) {
            $id = (int)$fg['id_furgon'];
            $pat = $db->escape($fg['patente']);
            $mod = $db->escape($fg['marca_modelo']);
            $cap = (int)$fg['capacidad_pasajeros'];
            $chId = !empty($fg['chofer_habitual_id']) ? (int)$fg['chofer_habitual_id'] : 'NULL';
            $fgLines[] = "({$id}, {$pat}, {$mod}, {$cap}, {$chId})";
        }
        $out .= implode(",\n", $fgLines) . "\nON CONFLICT (id_furgon) DO NOTHING;\n";
        $out .= "SELECT setval('furgones_id_furgon_seq', (SELECT MAX(id_furgon) FROM furgones));\n\n";

        // 5. Cuadrillas
        $cuadrillas = $db->table('cuadrillas')->orderBy('id_cuadrilla')->get()->getResultArray();
        $out .= "-- Cuadrillas (30 cuadrillas asignadas)\n";
        $out .= "INSERT INTO cuadrillas (id_cuadrilla, nombre_cuadrilla, jefe_chofer_id) VALUES\n";
        $cuLines = [];
        foreach ($cuadrillas as $cu) {
            $id = (int)$cu['id_cuadrilla'];
            $nom = $db->escape($cu['nombre_cuadrilla']);
            $chId = (int)$cu['jefe_chofer_id'];
            $cuLines[] = "({$id}, {$nom}, {$chId})";
        }
        $out .= implode(",\n", $cuLines) . "\nON CONFLICT (id_cuadrilla) DO NOTHING;\n";
        $out .= "SELECT setval('cuadrillas_id_cuadrilla_seq', (SELECT MAX(id_cuadrilla) FROM cuadrillas));\n\n";

        // 6. Trabajadores
        $trabajadores = $db->table('trabajadores')->orderBy('id_trabajador')->get()->getResultArray();
        $out .= "-- Trabajadores Cosechadores (360 cosechadores con RUTs Módulo 11 verificados)\n";
        $chunks = array_chunk($trabajadores, 50);
        foreach ($chunks as $chunk) {
            $out .= "INSERT INTO trabajadores (id_trabajador, rut, nombre_completo, telefono, cuadrilla_habitual_id, chofer_habitual_id, modalidad_habitual, is_active) VALUES\n";
            $trLines = [];
            foreach ($chunk as $tr) {
                $id = (int)$tr['id_trabajador'];
                $rut = $db->escape($tr['rut']);
                $nom = $db->escape($tr['nombre_completo']);
                $tel = $db->escape($tr['telefono']);
                $cuId = !empty($tr['cuadrilla_habitual_id']) ? (int)$tr['cuadrilla_habitual_id'] : 'NULL';
                $chId = !empty($tr['chofer_habitual_id']) ? (int)$tr['chofer_habitual_id'] : 'NULL';
                $mod = $db->escape($tr['modalidad_habitual']);
                $act = $tr['is_active'] ? 'TRUE' : 'FALSE';
                $trLines[] = "({$id}, {$rut}, {$nom}, {$tel}, {$cuId}, {$chId}, {$mod}, {$act})";
            }
            $out .= implode(",\n", $trLines) . "\nON CONFLICT (id_trabajador) DO NOTHING;\n";
        }
        $out .= "SELECT setval('trabajadores_id_trabajador_seq', (SELECT MAX(id_trabajador) FROM trabajadores));\n\n";

        // 7. Adelantos
        $adelantos = $db->table('adelantos')->orderBy('id_adelanto')->get()->getResultArray();
        if (!empty($adelantos)) {
            $out .= "-- Adelantos y Vales Registrados\n";
            $out .= "INSERT INTO adelantos (id_adelanto, fecha, trabajador_id, monto, tipo, nota) VALUES\n";
            $adLines = [];
            foreach ($adelantos as $ad) {
                $id = (int)$ad['id_adelanto'];
                $fec = $db->escape($ad['fecha']);
                $trId = (int)$ad['trabajador_id'];
                $monto = (float)$ad['monto'];
                $tipo = $db->escape($ad['tipo']);
                $nota = $db->escape($ad['nota']);
                $adLines[] = "({$id}, {$fec}, {$trId}, {$monto}, {$tipo}, {$nota})";
            }
            $out .= implode(",\n", $adLines) . "\nON CONFLICT (id_adelanto) DO NOTHING;\n";
            $out .= "SELECT setval('adelantos_id_adelanto_seq', (SELECT MAX(id_adelanto) FROM adelantos));\n\n";
        }

        // 8. Cosechas (Registros transaccionales de pesaje)
        $cosechas = $db->table('cosecha_registros')->orderBy('id_registro')->get()->getResultArray();
        if (!empty($cosechas)) {
            $out .= "-- Registros Transaccionales de Cosecha (" . count($cosechas) . " registros)\n";
            $chunksCos = array_chunk($cosechas, 100);
            foreach ($chunksCos as $cChunk) {
                $out .= "INSERT INTO cosecha_registros (id_registro, fecha, trabajador_id, fundo_id, cuadrilla_id, chofer_id, furgon_id, modalidad, kilos, dias_trabajados, monto_trato, tarifa_aplicada, pago_bruto, descuento_furgon, liquido_dia, origen_ingreso) VALUES\n";
                $cLines = [];
                foreach ($cChunk as $c) {
                    $id = (int)$c['id_registro'];
                    $fec = $db->escape($c['fecha']);
                    $trId = (int)$c['trabajador_id'];
                    $fuId = (int)$c['fundo_id'];
                    $cuId = !empty($c['cuadrilla_id']) ? (int)$c['cuadrilla_id'] : 'NULL';
                    $chId = !empty($c['chofer_id']) ? (int)$c['chofer_id'] : 'NULL';
                    $fgId = !empty($c['furgon_id']) ? (int)$c['furgon_id'] : 'NULL';
                    $mod = $db->escape($c['modalidad']);
                    $kg = (float)$c['kilos'];
                    $dias = (float)$c['dias_trabajados'];
                    $trato = (float)$c['monto_trato'];
                    $tar = (float)$c['tarifa_aplicada'];
                    $bruto = (float)$c['pago_bruto'];
                    $furgon = (float)$c['descuento_furgon'];
                    $liq = (float)$c['liquido_dia'];
                    $orig = $db->escape($c['origen_ingreso'] ?? 'manual');
                    $cLines[] = "({$id}, {$fec}, {$trId}, {$fuId}, {$cuId}, {$chId}, {$fgId}, {$mod}, {$kg}, {$dias}, {$trato}, {$tar}, {$bruto}, {$furgon}, {$liq}, {$orig})";
                }
                $out .= implode(",\n", $cLines) . "\nON CONFLICT (id_registro) DO NOTHING;\n";
            }
            $out .= "SELECT setval('cosecha_registros_id_registro_seq', (SELECT MAX(id_registro) FROM cosecha_registros));\n\n";
        }

        $destPath = ROOTPATH . 'docker/db/init.sql';
        file_put_contents($destPath, $out);
        CLI::write("Archivo init.sql generado exitosamente en: {$destPath} (" . strlen($out) . " bytes)", 'green');
    }
}
