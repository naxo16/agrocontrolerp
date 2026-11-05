<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migración de Seguridad, Roles Operativos y Control de Acceso
 * 
 * Incorpora roles formales ADMIN_TECNICO y GESTOR_OPERATIVO,
 * control de cambio obligatorio de contraseña, protección contra fuerza bruta
 * y trazabilidad de sesión según OWASP.
 */
class UpdateUsuariosSecurityAndRoles extends Migration
{
    public function up()
    {
        // 1. Ampliar restricción de roles para admitir roles canónicos y existentes
        $this->db->query("ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_rol_check;");
        $this->db->query("
            ALTER TABLE usuarios ADD CONSTRAINT usuarios_rol_check 
            CHECK (rol IN ('admin', 'supervisor', 'digitador', 'ADMIN_TECNICO', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO', 'PERSONAL'));
        ");

        // 2. Agregar columna username si no existe
        $this->db->query("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name='usuarios' AND column_name='username') THEN
                    ALTER TABLE usuarios ADD COLUMN username VARCHAR(50) UNIQUE;
                END IF;
            END $$;
        ");

        // 3. Agregar columna debe_cambiar_password
        $this->db->query("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name='usuarios' AND column_name='debe_cambiar_password') THEN
                    ALTER TABLE usuarios ADD COLUMN debe_cambiar_password BOOLEAN NOT NULL DEFAULT FALSE;
                END IF;
            END $$;
        ");

        // 4. Agregar columna intentos_fallidos para protección contra fuerza bruta
        $this->db->query("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name='usuarios' AND column_name='intentos_fallidos') THEN
                    ALTER TABLE usuarios ADD COLUMN intentos_fallidos INT NOT NULL DEFAULT 0;
                END IF;
            END $$;
        ");

        // 5. Agregar columna bloqueado_hasta
        $this->db->query("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name='usuarios' AND column_name='bloqueado_hasta') THEN
                    ALTER TABLE usuarios ADD COLUMN bloqueado_hasta TIMESTAMP WITH TIME ZONE NULL;
                END IF;
            END $$;
        ");

        // 6. Agregar columna ultimo_login
        $this->db->query("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_name='usuarios' AND column_name='ultimo_login') THEN
                    ALTER TABLE usuarios ADD COLUMN ultimo_login TIMESTAMP WITH TIME ZONE NULL;
                END IF;
            END $$;
        ");

        // 7. Ampliar restricción de acciones en auditoria_logs para eventos de seguridad y operacionales
        $this->db->query("ALTER TABLE auditoria_logs DROP CONSTRAINT IF EXISTS auditoria_logs_accion_check;");
        $this->db->query("
            ALTER TABLE auditoria_logs ADD CONSTRAINT auditoria_logs_accion_check 
            CHECK (accion IN ('INSERT', 'UPDATE', 'DELETE', 'DEACTIVATE', 'SOFT_DELETE', 'RESTORE', 'LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET', 'AUTH_FAIL', 'AUTH_LOCK', 'IMPORT_EXCEL', 'IMPORT'));
        ");
    }

    public function down()
    {
        $this->db->query("ALTER TABLE usuarios DROP COLUMN IF EXISTS ultimo_login;");
        $this->db->query("ALTER TABLE usuarios DROP COLUMN IF EXISTS bloqueado_hasta;");
        $this->db->query("ALTER TABLE usuarios DROP COLUMN IF EXISTS intentos_fallidos;");
        $this->db->query("ALTER TABLE usuarios DROP COLUMN IF EXISTS debe_cambiar_password;");
        $this->db->query("ALTER TABLE usuarios DROP COLUMN IF EXISTS username;");
    }
}
