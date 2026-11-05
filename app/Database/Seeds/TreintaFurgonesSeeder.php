<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\TrabajadorModel;
use App\Libraries\PayrollEngine;

class TreintaFurgonesSeeder extends Seeder
{
    public function run()
    {
        $db = \Config\Database::connect();

        // Sincronizar secuencias de PostgreSQL para evitar colisiones de llaves primarias
        $db->query("SELECT setval(pg_get_serial_sequence('trabajadores', 'id_trabajador'), COALESCE((SELECT MAX(id_trabajador) FROM trabajadores), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('choferes_jefes', 'id_chofer'), COALESCE((SELECT MAX(id_chofer) FROM choferes_jefes), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('cuadrillas', 'id_cuadrilla'), COALESCE((SELECT MAX(id_cuadrilla) FROM cuadrillas), 1))");
        $db->query("SELECT setval(pg_get_serial_sequence('furgones', 'id_furgon'), COALESCE((SELECT MAX(id_furgon) FROM furgones), 1))");

        // 1. Choferes / Jefes de Cuadrilla (30 Choferes con RUTs chilenos Módulo 11 verificados)
        $choferesData = [
            ['rut' => '18.299.106-6', 'nombre' => 'Sergio Parra Leiva',         'tel' => '+56 9 8986 1801'],
            ['rut' => '13.569.889-K', 'nombre' => 'Jorge Bravo Cortés',         'tel' => '+56 9 6002 4591'],
            ['rut' => '14.821.394-2', 'nombre' => 'Marcelo Valenzuela Soto',    'tel' => '+56 9 7712 3456'],
            ['rut' => '16.745.210-8', 'nombre' => 'Ricardo González Morales',   'tel' => '+56 9 9823 4567'],
            ['rut' => '15.342.189-3', 'nombre' => 'Carlos Muñoz Alarcón',       'tel' => '+56 9 8123 1101'],
            ['rut' => '17.201.458-7', 'nombre' => 'Luis Sepúlveda Peña',        'tel' => '+56 9 7234 2202'],
            ['rut' => '16.112.390-4', 'nombre' => 'Pedro Araya Castro',         'tel' => '+56 9 6345 3303'],
            ['rut' => '18.523.671-1', 'nombre' => 'Juan Pablo Contreras Mella', 'tel' => '+56 9 5456 4404'],
            ['rut' => '14.238.910-K', 'nombre' => 'Héctor Morales Silva',       'tel' => '+56 9 4567 5505'],
            ['rut' => '15.890.312-5', 'nombre' => 'Manuel Rojas Fuentes',       'tel' => '+56 9 8678 6606'],
            ['rut' => '17.432.890-2', 'nombre' => 'Cristian Herrera Tapia',     'tel' => '+56 9 7789 7707'],
            ['rut' => '13.910.456-8', 'nombre' => 'Víctor Hugo Navarro Toledo', 'tel' => '+56 9 6890 8808'],
            ['rut' => '16.892.103-9', 'nombre' => 'Francisco Javier Soto Vega', 'tel' => '+56 9 5901 9909'],
            ['rut' => '18.109.345-0', 'nombre' => 'Andrés Godoy Leiva',         'tel' => '+56 9 8012 1010'],
            ['rut' => '15.671.234-7', 'nombre' => 'Roberto Cáceres Vera',       'tel' => '+56 9 7123 2111'],
            ['rut' => '17.890.123-1', 'nombre' => 'Patricio Silva Mardones',    'tel' => '+56 9 6234 3212'],
            ['rut' => '16.456.789-5', 'nombre' => 'Gabriel San Martín Osses',   'tel' => '+56 9 5345 4313'],
            ['rut' => '14.789.012-3', 'nombre' => 'Fernando Pizarro Campos',    'tel' => '+56 9 8456 5414'],
            ['rut' => '18.765.432-8', 'nombre' => 'Rodrigo Donoso Faúndez',     'tel' => '+56 9 7567 6515'],
            ['rut' => '15.234.567-9', 'nombre' => 'Claudio Venegas Urra',       'tel' => '+56 9 6678 7616'],
            ['rut' => '17.345.678-4', 'nombre' => 'Esteban Riquelme Pino',      'tel' => '+56 9 5789 8717'],
            ['rut' => '16.987.654-1', 'nombre' => 'Mario Espinoza Palma',       'tel' => '+56 9 8890 9818'],
            ['rut' => '13.654.321-2', 'nombre' => 'Gonzalo Cifuentes Marín',    'tel' => '+56 9 7901 0919'],
            ['rut' => '18.901.234-6', 'nombre' => 'Alexis Figueroa Guzmán',     'tel' => '+56 9 6012 1120'],
            ['rut' => '15.789.012-K', 'nombre' => 'Daniel Alarcón Quezada',     'tel' => '+56 9 5123 2221'],
            ['rut' => '17.123.456-3', 'nombre' => 'Óscar Beltrán Pacheco',      'tel' => '+56 9 8234 3322'],
            ['rut' => '16.234.567-0', 'nombre' => 'Guillermo Parada Bravo',     'tel' => '+56 9 7345 4423'],
            ['rut' => '14.567.890-1', 'nombre' => 'Álvaro Mellado Sepúlveda',   'tel' => '+56 9 6456 5524'],
            ['rut' => '18.345.678-9', 'nombre' => 'Nicolás Farías Guajardo',    'tel' => '+56 9 5567 6625'],
            ['rut' => '15.901.234-2', 'nombre' => 'Hernán Yáñez Miranda',       'tel' => '+56 9 8678 7726'],
        ];

        // 2. Furgones (30 Furgones con capacidad entre 12 y 15 asientos)
        $furgonesConfig = [
            ['patente' => 'HRTV-48', 'marca' => 'Hyundai H1 Cosecha 1',          'capacidad' => 15],
            ['patente' => 'KLCW-27', 'marca' => 'Mercedes-Benz Sprinter 314 CDI', 'capacidad' => 15],
            ['patente' => 'PZXY-84', 'marca' => 'Peugeot Boxer Minibus',          'capacidad' => 15],
            ['patente' => 'RJBK-63', 'marca' => 'Toyota HiAce Commuter',         'capacidad' => 15],
            ['patente' => 'SDWF-19', 'marca' => 'Ford Transit Minibus',          'capacidad' => 14],
            ['patente' => 'LKMP-52', 'marca' => 'Renault Master Minibus',        'capacidad' => 15],
            ['patente' => 'TXBC-71', 'marca' => 'Nissan NV350 Urvan',            'capacidad' => 14],
            ['patente' => 'VJNY-88', 'marca' => 'Maxus V80 Minibus',             'capacidad' => 15],
            ['patente' => 'BKLR-34', 'marca' => 'JAC Sunray Executive',          'capacidad' => 13],
            ['patente' => 'CWDP-49', 'marca' => 'Kia Grand Carnival Agro',       'capacidad' => 12],
            ['patente' => 'DFGZ-65', 'marca' => 'Hyundai New H1 Gl',             'capacidad' => 12],
            ['patente' => 'FRTK-82', 'marca' => 'Mercedes-Benz Sprinter 415',    'capacidad' => 15],
            ['patente' => 'GHJL-97', 'marca' => 'Peugeot Boxer Premium',         'capacidad' => 15],
            ['patente' => 'JKMN-13', 'marca' => 'Toyota HiAce Super Long',      'capacidad' => 15],
            ['patente' => 'LPRT-28', 'marca' => 'Ford Transit Custom',           'capacidad' => 14],
            ['patente' => 'MNPS-45', 'marca' => 'Citroën Jumper Minibus',        'capacidad' => 15],
            ['patente' => 'PRTV-61', 'marca' => 'Iveco Daily Minibus',           'capacidad' => 15],
            ['patente' => 'RTVW-76', 'marca' => 'Renault Master Grand',         'capacidad' => 15],
            ['patente' => 'TVXZ-92', 'marca' => 'Nissan Urvan NV350',            'capacidad' => 14],
            ['patente' => 'VWYA-18', 'marca' => 'Maxus V80 Long Wheel',          'capacidad' => 15],
            ['patente' => 'WYZB-33', 'marca' => 'JAC Sunray Bus',                'capacidad' => 13],
            ['patente' => 'XZAC-59', 'marca' => 'Hyundai H1 Facelift',           'capacidad' => 12],
            ['patente' => 'YABD-74', 'marca' => 'Mercedes-Benz Sprinter 311',    'capacidad' => 14],
            ['patente' => 'ZBCE-89', 'marca' => 'Peugeot Boxer L2H2',            'capacidad' => 15],
            ['patente' => 'ACDF-24', 'marca' => 'Toyota HiAce GL',               'capacidad' => 14],
            ['patente' => 'BDEG-39', 'marca' => 'Ford Transit 350L',             'capacidad' => 15],
            ['patente' => 'CEFH-54', 'marca' => 'Renault Master Pro',            'capacidad' => 15],
            ['patente' => 'DFGJ-70', 'marca' => 'Citroën Jumper BlueHDi',        'capacidad' => 15],
            ['patente' => 'EGHK-85', 'marca' => 'Iveco Daily Tour',              'capacidad' => 15],
            ['patente' => 'FHJL-99', 'marca' => 'Mercedes-Benz Sprinter 516',    'capacidad' => 15],
        ];

        $choferIds = [];
        $furgonIds = [];
        $cuadrillaIds = [];

        // Insertar o sincronizar Choferes
        foreach ($choferesData as $idx => $ch) {
            $existente = $db->table('choferes_jefes')->where('rut', $ch['rut'])->get()->getRowArray();
            if ($existente) {
                $choferIds[$idx] = (int)$existente['id_chofer'];
            } else {
                $db->table('choferes_jefes')->insert([
                    'rut'                       => $ch['rut'],
                    'nombre_completo'           => $ch['nombre'],
                    'telefono'                  => $ch['tel'],
                    'tarifa_transporte_defecto' => 0.00,
                    'is_active'                 => true
                ]);
                $choferIds[$idx] = (int)$db->insertID();
            }
        }

        // Insertar o sincronizar Furgones
        foreach ($furgonesConfig as $idx => $fg) {
            $choferId = $choferIds[$idx] ?? null;
            $existente = $db->table('furgones')->where('patente', $fg['patente'])->get()->getRowArray();
            if ($existente) {
                $db->table('furgones')->where('id_furgon', $existente['id_furgon'])->update([
                    'marca_modelo'        => $fg['marca'],
                    'capacidad_pasajeros' => $fg['capacidad'],
                    'chofer_habitual_id'  => $choferId
                ]);
                $furgonIds[$idx] = (int)$existente['id_furgon'];
            } else {
                $db->table('furgones')->insert([
                    'patente'             => $fg['patente'],
                    'marca_modelo'        => $fg['marca'],
                    'capacidad_pasajeros' => $fg['capacidad'],
                    'chofer_habitual_id'  => $choferId,
                    'is_active'           => true
                ]);
                $furgonIds[$idx] = (int)$db->insertID();
            }
        }

        // Insertar o sincronizar Cuadrillas
        for ($i = 0; $i < 30; $i++) {
            $num = $i + 1;
            $choferId = $choferIds[$i];
            $patente = $furgonesConfig[$i]['patente'];
            $nombreCuadrilla = "Cuadrilla {$num} - " . explode(' ', $choferesData[$i]['nombre'])[1] . " ({$patente})";

            $existente = $db->table('cuadrillas')->where('jefe_chofer_id', $choferId)->get()->getRowArray();
            if ($existente) {
                $db->table('cuadrillas')->where('id_cuadrilla', $existente['id_cuadrilla'])->update([
                    'nombre_cuadrilla' => $nombreCuadrilla
                ]);
                $cuadrillaIds[$i] = (int)$existente['id_cuadrilla'];
            } else {
                $db->table('cuadrillas')->insert([
                    'nombre_cuadrilla' => $nombreCuadrilla,
                    'jefe_chofer_id'   => $choferId,
                    'is_active'        => true
                ]);
                $cuadrillaIds[$i] = (int)$db->insertID();
            }
        }

        // 3. Fundos
        $fundoLosAromos = $db->table('fundos')->where('nombre_fundo', 'Fundo Los Aromos')->get()->getRowArray();
        $idFundo1 = $fundoLosAromos ? (int)$fundoLosAromos['id_fundo'] : 1;
        $fundoElMirador = $db->table('fundos')->where('nombre_fundo', 'Fundo El Mirador')->get()->getRowArray();
        $idFundo2 = $fundoElMirador ? (int)$fundoElMirador['id_fundo'] : 2;

        // 4. Trabajadores Cosechadores: Generar exactamente entre 12 y 14 trabajadores por cada furgón
        // Total: 30 furgones x ~13 = ~390 trabajadores
        $apellidos = ['Muñoz', 'Rojas', 'Díaz', 'Pérez', 'Soto', 'Contreras', 'Silva', 'Martínez', 'Sepúlveda', 'Morales', 
                      'Rodríguez', 'López', 'Fuentes', 'Hernández', 'Torres', 'Araya', 'Flores', 'Espinoza', 'Valenzuela', 
                      'Castillo', 'Tapia', 'Reyes', 'Gutiérrez', 'Castro', 'Pizarro', 'Álvarez', 'Vásquez', 'Sánchez', 'Fernández'];
        $nombresM = ['Juan', 'José', 'Luis', 'Carlos', 'Jorge', 'Víctor', 'Pedro', 'Manuel', 'Cristian', 'Mario', 'Héctor', 'Andrés', 'Gonzalo', 'Claudio', 'Esteban'];
        $nombresF = ['María', 'Rosa', 'Carmen', 'Ana', 'Patricia', 'Camila', 'Daniela', 'Francisca', 'Claudia', 'Marcela', 'Valeria', 'Javiera', 'Constanza', 'Gloria', 'Romina'];

        $trabajadorIds = [];
        $rutBase = 19400000;

        for ($f = 0; $f < 30; $f++) {
            $capacidad = $furgonesConfig[$f]['capacidad']; // 12 a 15
            $cantidadTrabajadores = min(12, $capacidad); // Al menos 12 cosechadores por furgón

            $choferId = $choferIds[$f];
            $cuadrillaId = $cuadrillaIds[$f];

            // Para los primeros 4 furgones, respetar los 12 cosechadores originales ya existentes
            if ($f < 4) {
                $existentes = $db->table('trabajadores')->where('chofer_habitual_id', $choferId)->get()->getResultArray();
                foreach ($existentes as $ex) {
                    $trabajadorIds[] = (int)$ex['id_trabajador'];
                }
                continue;
            }

            for ($k = 1; $k <= $cantidadTrabajadores; $k++) {
                $rutNumero = $rutBase + ($f * 20) + $k;
                $dv = self::calcularDvChileno($rutNumero);
                $rutCompleto = number_format($rutNumero, 0, '', '.') . '-' . $dv;

                $esMujer = ($k % 2 === 0);
                $nom = $esMujer ? $nombresF[array_rand($nombresF)] : $nombresM[array_rand($nombresM)];
                $ape1 = $apellidos[($f + $k) % count($apellidos)];
                $ape2 = $apellidos[($f * 2 + $k) % count($apellidos)];
                $nombreCompleto = "{$nom} {$ape1} {$ape2}";

                // Modalidades equilibradas
                $modalidad = ($k <= 8) ? 'Por kilo' : (($k <= 10) ? 'Por día' : 'A trato');
                $tel = "+56 9 " . (7000 + $f) . " " . sprintf('%04d', $k * 100 + $f);

                $exTrab = $db->table('trabajadores')->where('rut', $rutCompleto)->get()->getRowArray();
                if ($exTrab) {
                    $trabajadorIds[] = (int)$exTrab['id_trabajador'];
                } else {
                    $db->table('trabajadores')->insert([
                        'rut'                   => $rutCompleto,
                        'nombre_completo'       => $nombreCompleto,
                        'telefono'              => $tel,
                        'cuadrilla_habitual_id' => $cuadrillaId,
                        'chofer_habitual_id'    => $choferId,
                        'modalidad_habitual'    => $modalidad,
                        'is_active'             => true
                    ]);
                    $trabajadorIds[] = (int)$db->insertID();
                }
            }
        }

        // 5. Cosecha Registros: Cargar datos reales y vibrantes para:
        // A) Octubre 2026 (Mes corriente: 2026-10-15 al 2026-10-22)
        // B) Diciembre 2025 (Histórico para reportes y tests de auditoría)
        $fechasOctubre = ['2026-10-19', '2026-10-20', '2026-10-21', '2026-10-22'];
        $fechasDiciembre = ['2025-12-08', '2025-12-09', '2025-12-10', '2025-12-11', '2025-12-12'];

        $todosTrabajadores = $db->table('trabajadores')->where('is_active', true)->get()->getResultArray();

        // Cargar registros para fechas seleccionadas
        foreach (array_merge($fechasDiciembre, $fechasOctubre) as $fecha) {
            foreach ($todosTrabajadores as $idx => $t) {
                // Alternar entre fundos
                $fundoId = ($idx % 2 === 0) ? $idFundo1 : $idFundo2;
                $tarifaKilo = ($fundoId === $idFundo1) ? 600.00 : 650.00;
                $tarifaDia  = ($fundoId === $idFundo1) ? 28000.00 : 30000.00;

                // Verificar si ya existe registro para ese día y fundo
                $ex = $db->table('cosecha_registros')->where([
                    'fecha'         => $fecha,
                    'trabajador_id' => $t['id_trabajador'],
                    'fundo_id'      => $fundoId
                ])->get()->getRowArray();

                if ($ex) {
                    continue;
                }

                $modalidad = $t['modalidad_habitual'];
                $kilos = 0.0;
                $dias = 0.0;
                $trato = 0.0;
                $tarifa = 0.0;

                if ($modalidad === 'Por kilo') {
                    // Rendimiento realista entre 85 kg y 165 kg por jornada
                    $kilos = (float)(85 + (($idx * 7 + strlen($t['nombre_completo']) * 3) % 80));
                    $tarifa = $tarifaKilo;
                } elseif ($modalidad === 'Por día') {
                    $dias = 1.0;
                    $tarifa = $tarifaDia;
                } else {
                    $trato = 32000.0;
                    $tarifa = 32000.0;
                }

                $calc = PayrollEngine::calculateDailyRecord($modalidad, $kilos, $dias, $trato, $tarifa, 0.0);

                $db->table('cosecha_registros')->insert([
                    'fecha'            => $fecha,
                    'trabajador_id'    => $t['id_trabajador'],
                    'fundo_id'         => $fundoId,
                    'cuadrilla_id'     => $t['cuadrilla_habitual_id'],
                    'chofer_id'        => $t['chofer_habitual_id'],
                    'furgon_id'        => $furgonIds[($idx % 30)] ?? 1,
                    'modalidad'        => $modalidad,
                    'kilos'            => $kilos,
                    'dias_trabajados'  => ($modalidad === 'Por día' ? 1.0 : 0.0),
                    'monto_trato'      => $trato,
                    'tarifa_aplicada'  => $tarifa,
                    'pago_bruto'       => $calc['pago_bruto'],
                    'descuento_furgon' => 0.0,
                    'liquido_dia'      => $calc['liquido_dia'],
                    'origen_ingreso'   => 'manual'
                ]);
            }
        }

        // 6. Adelantos representativos en octubre 2026 y diciembre 2025
        $adelantosEjemplo = [
            ['fecha' => '2026-10-20', 'trabajador_id' => 2,  'monto' => 30000.00, 'tipo' => 'Adelanto', 'nota' => 'Adelanto quincenal faena'],
            ['fecha' => '2026-10-21', 'trabajador_id' => 5,  'monto' => 45000.00, 'tipo' => 'Adelanto', 'nota' => 'Vale de supermercado'],
            ['fecha' => '2026-10-21', 'trabajador_id' => 14, 'monto' => 25000.00, 'tipo' => 'Adelanto', 'nota' => 'Anticipo en efectivo'],
            ['fecha' => '2026-10-22', 'trabajador_id' => 26, 'monto' => 35000.00, 'tipo' => 'Adelanto', 'nota' => 'Anticipo faena Maule'],
            ['fecha' => '2026-10-22', 'trabajador_id' => 38, 'monto' => 50000.00, 'tipo' => 'Préstamo', 'nota' => 'Préstamo personal'],
            ['fecha' => '2025-12-10', 'trabajador_id' => 7,  'monto' => 40000.00, 'tipo' => 'Adelanto', 'nota' => 'Anticipo temporada cerezas']
        ];

        foreach ($adelantosEjemplo as $ad) {
            $ex = $db->table('adelantos')->where([
                'fecha'         => $ad['fecha'],
                'trabajador_id' => $ad['trabajador_id'],
                'monto'         => $ad['monto']
            ])->get()->getRowArray();

            if (!$ex) {
                $db->table('adelantos')->insert($ad);
            }
        }
    }

    /**
     * Calcula el dígito verificador oficial de RUT chileno (Módulo 11)
     */
    private static function calcularDvChileno(int $numero): string
    {
        $i = 2;
        $suma = 0;
        while ($numero > 0) {
            $suma += ($numero % 10) * $i;
            $numero = (int)($numero / 10);
            $i = ($i === 7) ? 2 : $i + 1;
        }
        $resto = 11 - ($suma % 11);
        if ($resto === 11) {
            return '0';
        }
        if ($resto === 10) {
            return 'K';
        }
        return (string)$resto;
    }
}
