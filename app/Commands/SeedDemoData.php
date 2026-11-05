<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Comando para generar datos de demostración y pruebas reproducibles (Demo Data).
 *
 * Crea 30 choferes, 30 furgones, 30 cuadrillas, 4 fundos, 360 trabajadores y
 * registros transaccionales de cosecha y adelantos 100% ficticios y explícitamente
 * identificados como DEMO.
 */
class SeedDemoData extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'db:seed-demo';
    protected $description = 'Puebla la base de datos con flota completa demo (30 furgones, 360 cosechadores, fundos y pesajes).';

    public function run(array $params)
    {
        CLI::write("==================================================", 'yellow');
        CLI::write("  GENERACIÓN DE DATOS DE DEMOSTRACIÓN (DEMO DATA)", 'yellow');
        CLI::write("==================================================", 'yellow');

        $dbGroup = $params['group'] ?? $params[0] ?? null;
        if ($dbGroup) {
            CLI::write("Conectando a grupo de base de datos: {$dbGroup}", 'cyan');
        }
        $db = Database::connect($dbGroup);

        // Sincronizar secuencias de PostgreSQL para evitar colisiones con IDs existentes
        $db->query("SELECT setval(pg_get_serial_sequence('fundos', 'id_fundo'), COALESCE((SELECT MAX(id_fundo) FROM fundos), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('choferes_jefes', 'id_chofer'), COALESCE((SELECT MAX(id_chofer) FROM choferes_jefes), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('furgones', 'id_furgon'), COALESCE((SELECT MAX(id_furgon) FROM furgones), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('cuadrillas', 'id_cuadrilla'), COALESCE((SELECT MAX(id_cuadrilla) FROM cuadrillas), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('trabajadores', 'id_trabajador'), COALESCE((SELECT MAX(id_trabajador) FROM trabajadores), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('cosecha_registros', 'id_registro'), COALESCE((SELECT MAX(id_registro) FROM cosecha_registros), 1))");

        $db->transBegin();

        try {
            // 1. Fundos Demo
            $fundosData = [
                ['nombre_fundo' => 'Fundo Demo Los Aromos', 'ubicacion' => 'Maule Sur, Lote 1', 'administrador_contacto' => 'Admin Fundo 1', 'tarifa_kilo_base' => 650.00, 'tarifa_dia_base' => 30000.00],
                ['nombre_fundo' => 'Fundo Demo San Carlos', 'ubicacion' => 'Maule Central, Lote 4', 'administrador_contacto' => 'Admin Fundo 2', 'tarifa_kilo_base' => 620.00, 'tarifa_dia_base' => 29000.00],
                ['nombre_fundo' => 'Fundo Demo El Roble', 'ubicacion' => 'Talca Oriente, Km 12', 'administrador_contacto' => 'Admin Fundo 3', 'tarifa_kilo_base' => 600.00, 'tarifa_dia_base' => 28000.00],
                ['nombre_fundo' => 'Fundo Demo Santa Elena', 'ubicacion' => 'Linares Norte, Parcela 8', 'administrador_contacto' => 'Admin Fundo 4', 'tarifa_kilo_base' => 700.00, 'tarifa_dia_base' => 32000.00],
            ];
            $fundoIds = [];
            foreach ($fundosData as $fd) {
                $exist = $db->table('fundos')->where('nombre_fundo', $fd['nombre_fundo'])->get()->getRowArray();
                if ($exist) {
                    $fundoIds[] = (int)$exist['id_fundo'];
                } else {
                    $db->table('fundos')->insert($fd);
                    $row = $db->table('fundos')->where('nombre_fundo', $fd['nombre_fundo'])->select('id_fundo')->get()->getRowArray();
                    $fundoIds[] = (int)($row['id_fundo'] ?? 1);
                }
            }
            CLI::write("✓ " . count($fundoIds) . " Fundos Demo asegurados.", 'green');

            // 2. 30 Choferes Demo
            $choferIds = [];
            for ($i = 1; $i <= 30; $i++) {
                $baseRut = 20000000 + $i;
                $rut = self::formatearRutChileno($baseRut);
                $nombre = sprintf("Chofer Demo %02d", $i);
                $exist = $db->table('choferes_jefes')->where('rut', $rut)->get()->getRowArray();
                if ($exist) {
                    $choferIds[$i] = (int)$exist['id_chofer'];
                } else {
                    $db->table('choferes_jefes')->insert([
                        'rut'                       => $rut,
                        'nombre_completo'           => $nombre,
                        'telefono'                  => sprintf("+56 9 8000 %04d", $i),
                        'tarifa_transporte_defecto' => ($i % 2 === 0) ? 3000.00 : 2500.00,
                        'is_active'                 => true
                    ]);
                    $row = $db->table('choferes_jefes')->where('rut', $rut)->select('id_chofer')->get()->getRowArray();
                    $choferIds[$i] = (int)($row['id_chofer'] ?? $i);
                }
            }
            CLI::write("✓ 30 Choferes / Jefes de Cuadrilla Demo asegurados.", 'green');

            // 3. 30 Furgones Demo
            $furgonIds = [];
            for ($i = 1; $i <= 30; $i++) {
                $patente = sprintf("DEMO-%02d", $i);
                $choferId = $choferIds[$i];
                $capacidad = 14 + ($i % 2); // 14 o 15 pasajeros
                $exist = $db->table('furgones')->where('patente', $patente)->get()->getRowArray();
                if ($exist) {
                    $furgonIds[$i] = (int)$exist['id_furgon'];
                } else {
                    $db->table('furgones')->insert([
                        'patente'             => $patente,
                        'marca_modelo'        => 'Furgón Transporte Demo 2026',
                        'capacidad_pasajeros' => $capacidad,
                        'chofer_habitual_id'  => $choferId,
                        'is_active'           => true
                    ]);
                    $row = $db->table('furgones')->where('patente', $patente)->select('id_furgon')->get()->getRowArray();
                    $furgonIds[$i] = (int)($row['id_furgon'] ?? $i);
                }
            }
            CLI::write("✓ 30 Furgones Demo asegurados (capacidad 14-15 pasajeros).", 'green');

            // 4. 30 Cuadrillas Demo
            $cuadrillaIds = [];
            for ($i = 1; $i <= 30; $i++) {
                $nombreCuadrilla = sprintf("Cuadrilla Demo %02d", $i);
                $choferId = $choferIds[$i];
                $exist = $db->table('cuadrillas')->where('nombre_cuadrilla', $nombreCuadrilla)->get()->getRowArray();
                if ($exist) {
                    $cuadrillaIds[$i] = (int)$exist['id_cuadrilla'];
                } else {
                    $db->table('cuadrillas')->insert([
                        'nombre_cuadrilla' => $nombreCuadrilla,
                        'jefe_chofer_id'   => $choferId,
                        'is_active'        => true
                    ]);
                    $row = $db->table('cuadrillas')->where('nombre_cuadrilla', $nombreCuadrilla)->select('id_cuadrilla')->get()->getRowArray();
                    $cuadrillaIds[$i] = (int)($row['id_cuadrilla'] ?? $i);
                }
            }
            CLI::write("✓ 30 Cuadrillas Demo aseguradas.", 'green');

            // 5. 360 Cosechadores Demo (12 por cada cuadrilla)
            $trabajadorIds = [];
            $workerIndex = 1;
            for ($c = 1; $c <= 30; $c++) {
                $choferId = $choferIds[$c];
                $cuadrillaId = $cuadrillaIds[$c];
                for ($w = 1; $w <= 12; $w++) {
                    $baseRut = 15000000 + $workerIndex;
                    $rut = self::formatearRutChileno($baseRut);
                    $nombre = sprintf("Cosechador Demo %03d", $workerIndex);
                    $exist = $db->table('trabajadores')->where('rut', $rut)->get()->getRowArray();
                    if ($exist) {
                        $trabajadorIds[] = (int)$exist['id_trabajador'];
                    } else {
                        $db->table('trabajadores')->insert([
                            'rut'                   => $rut,
                            'nombre_completo'       => $nombre,
                            'telefono'              => sprintf("+56 9 7000 %04d", $workerIndex),
                            'cuadrilla_habitual_id' => $cuadrillaId,
                            'chofer_habitual_id'    => $choferId,
                            'modalidad_habitual'    => 'Por kilo',
                            'is_active'             => true
                        ]);
                        $row = $db->table('trabajadores')->where('rut', $rut)->select('id_trabajador')->get()->getRowArray();
                        $trabajadorIds[] = (int)($row['id_trabajador'] ?? $workerIndex);
                    }
                    $workerIndex++;
                }
            }
            CLI::write("✓ " . count($trabajadorIds) . " Cosechadores Demo asegurados (12 por chofer).", 'green');

            // 6. Registros de Cosecha Demo
            $totalCosechas = $db->table('cosecha_registros')->countAllResults();
            if ($totalCosechas === 0) {
                $fechaRef = '2026-10-20';
                $sampleWorkers = array_slice($trabajadorIds, 0, 60);
                foreach ($sampleWorkers as $idx => $tId) {
                    $fundoId = $fundoIds[$idx % count($fundoIds)];
                    $choferId = $choferIds[($idx % 30) + 1];
                    $furgonId = $furgonIds[($idx % 30) + 1];
                    $cuadrillaId = $cuadrillaIds[($idx % 30) + 1];
                    $kilos = 80.0 + ($idx % 50);
                    $tarifa = 650.0;
                    $bruto = $kilos * $tarifa;
                    $furgonDesc = 2500.0;
                    $liquido = $bruto - $furgonDesc;

                    $db->table('cosecha_registros')->insert([
                        'fecha'            => $fechaRef,
                        'trabajador_id'    => $tId,
                        'fundo_id'         => $fundoId,
                        'cuadrilla_id'     => $cuadrillaId,
                        'chofer_id'        => $choferId,
                        'furgon_id'        => $furgonId,
                        'modalidad'        => 'Por kilo',
                        'kilos'            => $kilos,
                        'dias_trabajados'  => 1.0,
                        'monto_trato'      => 0.0,
                        'tarifa_aplicada'  => $tarifa,
                        'pago_bruto'       => $bruto,
                        'descuento_furgon' => $furgonDesc,
                        'liquido_dia'      => $liquido,
                        'origen_ingreso'   => 'manual',
                        'is_active'        => true
                    ]);
                }
                CLI::write("✓ 60 Registros de Cosecha Demo insertados.", 'green');
            } else {
                CLI::write("✓ Registros de Cosecha ya presentes ({$totalCosechas} registros).", 'green');
            }

            $db->transCommit();
            CLI::write("Proceso completado exitosamente con atomicidad transaccional.", 'green');
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error("Error durante la generación demo: " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private static function formatearRutChileno(int $numero): string
    {
        $factor = 2;
        $suma = 0;
        $temp = $numero;
        while ($temp > 0) {
            $suma += ($temp % 10) * $factor;
            $temp = (int)($temp / 10);
            $factor = ($factor === 7) ? 2 : $factor + 1;
        }
        $resto = 11 - ($suma % 11);
        $dv = match($resto) {
            11 => '0',
            10 => 'K',
            default => (string)$resto
        };

        $numStr = (string)$numero;
        $formatted = number_format((float)$numStr, 0, '', '.');
        return "{$formatted}-{$dv}";
    }
}
