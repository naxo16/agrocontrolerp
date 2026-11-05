<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migración para incorporación del rol OPERARIO (Personal de Terreno)
 * y actualización de cuenta Julio (Gestor Operativo con privilegios elevados)
 */
class AddOperarioRoleAndJulioUser extends Migration
{
    public function up()
    {
        // 1. Ampliar restricción de roles para admitir OPERARIO, PERSONAL y roles existentes
        $this->db->query("ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_rol_check;");
        $this->db->query("
            ALTER TABLE usuarios ADD CONSTRAINT usuarios_rol_check 
            CHECK (rol IN ('admin', 'supervisor', 'digitador', 'ADMIN_TECNICO', 'SUPERVISOR', 'SUPERVISORA', 'GESTOR_OPERATIVO', 'OPERARIO', 'PERSONAL'));
        ");

        // 2. Normalización de usuarios y roles sin alterar ni hardcodear contraseñas
        // Por seguridad defensiva OWASP y REGLA-02, las credenciales dinámicas se generan con 'php spark auth:bootstrap'
        $this->db->query("
            UPDATE usuarios 
            SET username = 'julio', 
                email = 'julio@ejemplo.com', 
                nombre = 'Julio Hernandez (Gestor Operativo)',
                rol = 'GESTOR_OPERATIVO'
            WHERE username IN ('alejo', 'julio') OR email IN ('alejo@ejemplo.com', 'julio@ejemplo.com');
        ");

        // 3. Ajustar cuenta de 'lucia' a rol 'OPERARIO' (Personal de Terreno)
        $this->db->query("
            UPDATE usuarios 
            SET rol = 'OPERARIO',
                nombre = 'Lucia Rodriguez (Operadora Terreno)'
            WHERE username = 'lucia' OR email = 'lucia@ejemplo.com';
        ");
    }

    public function down()
    {
        // Revertir roles operario a digitador antes de restaurar el check anterior
        $this->db->query("UPDATE usuarios SET rol = 'digitador' WHERE rol IN ('OPERARIO', 'PERSONAL');");
        $this->db->query("ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_rol_check;");
        $this->db->query("
            ALTER TABLE usuarios ADD CONSTRAINT usuarios_rol_check 
            CHECK (rol IN ('admin', 'supervisor', 'digitador', 'ADMIN_TECNICO', 'GESTOR_OPERATIVO'));
        ");
    }
}
