<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DbDiagnose extends BaseCommand
{
    protected $group       = 'Diagnostico';
    protected $name        = 'db:diagnose';
    protected $description = 'Diagnostica las tablas y cuenta registros';

    public function run(array $params)
    {
        $db = \Config\Database::connect();
        $tables = ['trabajadores', 'choferes_jefes', 'cuadrillas', 'furgones', 'fundos', 'cosecha_registros', 'adelantos', 'usuarios'];

        CLI::write("=== ESTADO DE REGISTROS EN BASE DE DATOS ===", 'yellow');
        foreach ($tables as $t) {
            $count = $db->table($t)->countAllResults();
            CLI::write("  - $t: $count registros", 'cyan');
        }

        CLI::write("\nUsuarios registrados:", 'yellow');
        $usuarios = $db->table('usuarios')->get()->getResultArray();
        foreach ($usuarios as $u) {
            $checkAdmin = password_verify('Admin2026!', $u['password_hash']) ? 'OK' : 'NO';
            CLI::write("  ID: {$u['id_usuario']} | User: {$u['username']} | Email: {$u['email']} | Rol: {$u['rol']} | PwdVerify(Admin2026!): $checkAdmin | Hash: " . substr($u['password_hash'], 0, 15), 'cyan');
        }
        CLI::write("\nDiagnóstico de Trabajadores:", 'yellow');
        $tModel = new \App\Models\TrabajadorModel();
        $activos = $tModel->getActivosConRelaciones();
        CLI::write("  - getActivosConRelaciones() count: " . count($activos), 'green');
        foreach ($activos as $a) {
            CLI::write("    * ID: {$a['id_trabajador']} | RUT: {$a['rut']} | Nombre: {$a['nombre_completo']}", 'white');
        }

        $ultimos = $db->table('cosecha_registros')->orderBy('fecha', 'DESC')->limit(5)->get()->getResultArray();
        CLI::write("\nÚltimos 5 registros de cosecha:", 'yellow');
        if (empty($ultimos)) {
            CLI::write("  (No hay registros de cosecha)", 'red');
        } else {
            foreach ($ultimos as $u) {
                CLI::write("  Fecha: {$u['fecha']} | Trabajador ID: {$u['trabajador_id']} | Kilos: {$u['kilos']} | Bruto: {$u['pago_bruto']}", 'green');
            }
        }
    }
}
