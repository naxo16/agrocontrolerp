<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\TrabajadorModel;

class CuatroFurgonesSeeder extends Seeder
{
    /**
     * Calcula el dígito verificador del RUT según Módulo 11
     */
    private function calcularDv(string $cuerpo): string
    {
        $suma = 0;
        $multiplicador = 2;
        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += ((int)$cuerpo[$i]) * $multiplicador;
            $multiplicador = ($multiplicador === 7) ? 2 : $multiplicador + 1;
        }
        $resto = 11 - ($suma % 11);
        return ($resto === 11) ? '0' : (($resto === 10) ? 'K' : (string)$resto);
    }

    /**
     * Formatea un cuerpo numérico a RUT chileno con puntos y guión
     */
    private function formatearRut(string $cuerpo): string
    {
        $dv = $this->calcularDv($cuerpo);
        $numFormateado = number_format((int)$cuerpo, 0, '', '.');
        return $numFormateado . '-' . $dv;
    }

    public function run()
    {
        $db = \Config\Database::connect();

        // 1. Deshabilitar temporalmente checks o limpiar si se desea refrescar
        // Limpiamos datos dependientes para no duplicar en re-ejecución
        $db->query('TRUNCATE TABLE cosecha_registros, adelantos, trabajadores, cuadrillas, furgones, choferes_jefes RESTART IDENTITY CASCADE');

        // 2. Fundos (asegurar que existan)
        $fundoCount = $db->table('fundos')->countAllResults();
        if ($fundoCount === 0) {
            $fundos = [
                ['id_fundo' => 1, 'nombre_fundo' => 'Fundo Los Aromos', 'ubicacion' => 'Parral', 'administrador_contacto' => 'Sr. Andrés', 'tarifa_kilo_base' => 600.00, 'tarifa_dia_base' => 28000.00, 'is_active' => true],
                ['id_fundo' => 2, 'nombre_fundo' => 'Fundo El Mirador', 'ubicacion' => 'Linares', 'administrador_contacto' => 'Sra. Paula', 'tarifa_kilo_base' => 650.00, 'tarifa_dia_base' => 30000.00, 'is_active' => true],
            ];
            $db->table('fundos')->insertBatch($fundos);
        }

        // 3. Choferes / Jefes de Cuadrilla (4 Choferes) - Tarifa transporte $0 (liberado)
        $choferesData = [
            [
                'rut' => '18.299.106-6',
                'nombre_completo' => 'Sergio Parra Leiva',
                'telefono' => '+56 9 8986 1801',
                'tarifa_transporte_defecto' => 0.00,
                'is_active' => true
            ],
            [
                'rut' => '13.569.889-K',
                'nombre_completo' => 'Jorge Bravo Cortés',
                'telefono' => '+56 9 6002 4591',
                'tarifa_transporte_defecto' => 0.00,
                'is_active' => true
            ],
            [
                'rut' => '14.821.394-2',
                'nombre_completo' => 'Marcelo Valenzuela Soto',
                'telefono' => '+56 9 7712 3456',
                'tarifa_transporte_defecto' => 0.00,
                'is_active' => true
            ],
            [
                'rut' => '16.745.210-8',
                'nombre_completo' => 'Ricardo González Morales',
                'telefono' => '+56 9 9823 4567',
                'tarifa_transporte_defecto' => 0.00,
                'is_active' => true
            ]
        ];

        foreach ($choferesData as $c) {
            $db->table('choferes_jefes')->insert($c);
        }

        // 4. Furgones (4 Furgones asignados a los 4 choferes)
        $furgonesData = [
            [
                'patente' => 'HRTV-48',
                'marca_modelo' => 'Hyundai H1 Cosecha 1',
                'capacidad_pasajeros' => 15,
                'chofer_habitual_id' => 1,
                'is_active' => true
            ],
            [
                'patente' => 'KLCW-27',
                'marca_modelo' => 'Mercedes Sprinter Cosecha 2',
                'capacidad_pasajeros' => 15,
                'chofer_habitual_id' => 2,
                'is_active' => true
            ],
            [
                'patente' => 'PZXY-84',
                'marca_modelo' => 'Peugeot Boxer Cosecha 3',
                'capacidad_pasajeros' => 15,
                'chofer_habitual_id' => 3,
                'is_active' => true
            ],
            [
                'patente' => 'RJBK-63',
                'marca_modelo' => 'Toyota HiAce Cosecha 4',
                'capacidad_pasajeros' => 15,
                'chofer_habitual_id' => 4,
                'is_active' => true
            ]
        ];

        foreach ($furgonesData as $f) {
            $db->table('furgones')->insert($f);
        }

        // 5. Cuadrillas (4 Cuadrillas correspondientes a los 4 choferes y furgones)
        $cuadrillasData = [
            ['nombre_cuadrilla' => 'Cuadrilla 1 - Parra (Furgón HRTV-48)', 'jefe_chofer_id' => 1, 'is_active' => true],
            ['nombre_cuadrilla' => 'Cuadrilla 2 - Bravo (Furgón KLCW-27)', 'jefe_chofer_id' => 2, 'is_active' => true],
            ['nombre_cuadrilla' => 'Cuadrilla 3 - Valenzuela (Furgón PZXY-84)', 'jefe_chofer_id' => 3, 'is_active' => true],
            ['nombre_cuadrilla' => 'Cuadrilla 4 - González (Furgón RJBK-63)', 'jefe_chofer_id' => 4, 'is_active' => true]
        ];

        foreach ($cuadrillasData as $cu) {
            $db->table('cuadrillas')->insert($cu);
        }

        // 6. 48 Trabajadores (Exactamente 12 personales por furgón)
        // Algunos a trato / por kilo y otros al día ("por kilo es lo mismo que a trato")
        // En cada furgón: 8 Por kilo / A trato (6 Por kilo + 2 A trato) y 4 Por día
        $nombresFurgon1 = [
            'Juan Muñoz Pérez', 'María Soto Vega', 'Luis Rojas Díaz', 'Carmen Pérez Lagos',
            'José Contreras Mella', 'Rosa Fuentes Silva', 'Pedro Sepúlveda Ortiz', 'Ana Vergara Cáceres',
            'Héctor Araya Toro', 'Marcela Tapia Bravo', 'Claudio Núñez Rivera', 'Patricia Reyes Campos'
        ];

        $nombresFurgon2 = [
            'Rodrigo Carrasco Flores', 'Daniela Morales Pinto', 'Esteban Castro Riquelme', 'Francisca Herrera Vidal',
            'Gabriel San Martín', 'Lorena Pizarro Espinoza', 'Andrés Navarro Toledo', 'Camila Valenzuela Osses',
            'Felipe Godoy Bustos', 'Gloria Cárdenas Meza', 'Matías Silva Garrido', 'Constanza Leiva Duarte'
        ];

        $nombresFurgon3 = [
            'Cristián Vera Poblete', 'Ignacio Campos Salgado', 'Macarena Palma Quintana', 'Benjamín Lagos Henríquez',
            'Valeria Espinoza Sandoval', 'Tomás Cifuentes Marín', 'Paola Figueroa Arriagada', 'Sebastián Guzmán Loyola',
            'Javiera Alarcón Donoso', 'Mauricio Quezada Faúndez', 'Carla Venegas Ibáñez', 'Álvaro Peña Urra'
        ];

        $nombresFurgon4 = [
            'Víctor Rivas Mardones', 'Natalia Beltrán Sanhueza', 'Guillermo Parada Cornejo', 'Bárbara Bravo Sepúlveda',
            'Nicolás Mellado Salazar', 'Tamara Sepúlveda Mora', 'Hernán Farías Villegas', 'Evelyn Pacheco Molina',
            'Oscar Guajardo Cerda', 'Romina Yáñez Bascur', 'Gonzalo Miranda Véliz', 'Yessenia Pino Caroca'
        ];

        // Base de números de RUT correlativos pero realistas para evitar colisiones
        $rutBases = [
            1 => 19369670, // Furgón 1
            2 => 18452100, // Furgón 2
            3 => 17654300, // Furgón 3
            4 => 16543200  // Furgón 4
        ];

        $furgonesWorkers = [
            1 => $nombresFurgon1,
            2 => $nombresFurgon2,
            3 => $nombresFurgon3,
            4 => $nombresFurgon4
        ];

        $trabajadorIdCounter = 1;
        $trabajadoresList = [];

        foreach ($furgonesWorkers as $furgonId => $nombres) {
            $baseRut = $rutBases[$furgonId];

            foreach ($nombres as $idx => $nombre) {
                $cuerpoRut = (string)($baseRut + $idx * 7 + 1);
                $rut = $this->formatearRut($cuerpoRut);

                // Asegurar validez según módulo 11 del modelo
                if (!TrabajadorModel::validarRutChileno($rut)) {
                    throw new \RuntimeException("RUT generado inválido: {$rut}");
                }

                // Modalidad: 12 trabajadores por furgón
                // 0..5 (6): Por kilo
                // 6..7 (2): A trato (por kilo es lo mismo que a trato)
                // 8..11 (4): Por día
                if ($idx < 6) {
                    $modalidad = 'Por kilo';
                } elseif ($idx < 8) {
                    $modalidad = 'A trato';
                } else {
                    $modalidad = 'Por día';
                }

                $telefono = '+56 9 ' . random_int(5000, 9999) . ' ' . random_int(1000, 9999);

                $tData = [
                    'id_trabajador' => $trabajadorIdCounter,
                    'rut' => $rut,
                    'nombre_completo' => $nombre,
                    'telefono' => $telefono,
                    'cuadrilla_habitual_id' => $furgonId,
                    'chofer_habitual_id' => $furgonId,
                    'modalidad_habitual' => $modalidad,
                    'is_active' => true
                ];

                $db->table('trabajadores')->insert($tData);
                $trabajadoresList[] = $tData;
                $trabajadorIdCounter++;
            }
        }

        // 7. Cosechas de Prueba (Faenas para varios días del mes activo)
        // Fechas de prueba: 2026-10-18, 2026-10-19, 2026-10-20, 2026-10-21
        $fechasCosecha = ['2026-10-18', '2026-10-19', '2026-10-20', '2026-10-21'];
        $fundosList = [1, 2];

        foreach ($fechasCosecha as $fecha) {
            foreach ($trabajadoresList as $t) {
                // Alternar fundos
                $fundoId = ($t['cuadrilla_habitual_id'] % 2 === 0) ? 2 : 1;
                $modalidad = $t['modalidad_habitual'];

                $kilos = 0.0;
                $dias = 0.0;
                $montoTrato = 0.0;
                $tarifa = 0.0;
                $bruto = 0.0;

                if ($modalidad === 'Por kilo') {
                    $kilos = (float)random_int(90, 160);
                    $tarifa = ($fundoId === 1) ? 600.0 : 650.0;
                    $bruto = round($kilos * $tarifa, 2);
                } elseif ($modalidad === 'Por día') {
                    $dias = 1.0;
                    $tarifa = ($fundoId === 1) ? 28000.0 : 30000.0;
                    $bruto = round($dias * $tarifa, 2);
                } else { // A trato
                    $montoTrato = (float)random_int(55000, 95000);
                    $tarifa = $montoTrato;
                    $bruto = $montoTrato;
                }

                // Descuento furgón ELIMINADO = 0.00
                $descuentoFurgon = 0.00;
                $liquidoDia = $bruto;

                $registro = [
                    'fecha' => $fecha,
                    'trabajador_id' => $t['id_trabajador'],
                    'fundo_id' => $fundoId,
                    'cuadrilla_id' => $t['cuadrilla_habitual_id'],
                    'chofer_id' => $t['chofer_habitual_id'],
                    'furgon_id' => $t['cuadrilla_habitual_id'],
                    'modalidad' => $modalidad,
                    'kilos' => $kilos,
                    'dias_trabajados' => $dias,
                    'monto_trato' => $montoTrato,
                    'tarifa_aplicada' => $tarifa,
                    'pago_bruto' => $bruto,
                    'descuento_furgon' => $descuentoFurgon,
                    'liquido_dia' => $liquidoDia,
                    'origen_ingreso' => 'manual',
                    'creado_por_usuario_id' => 1
                ];

                $db->table('cosecha_registros')->insert($registro);
            }
        }

        // 8. Adelantos de Prueba (Para probar los descuentos y la alerta de saldo negativo)
        $adelantosData = [
            ['fecha' => '2026-10-21', 'trabajador_id' => 2, 'monto' => 30000.00, 'tipo' => 'Adelanto', 'nota' => 'Adelanto semanal faena'],
            ['fecha' => '2026-10-21', 'trabajador_id' => 5, 'monto' => 40000.00, 'tipo' => 'Adelanto', 'nota' => 'Adelanto semanal'],
            ['fecha' => '2026-10-21', 'trabajador_id' => 14, 'monto' => 25000.00, 'tipo' => 'Adelanto', 'nota' => 'Adelanto en efectivo'],
            ['fecha' => '2026-10-21', 'trabajador_id' => 26, 'monto' => 35000.00, 'tipo' => 'Adelanto', 'nota' => 'Vale de combustible / traslado'],
            ['fecha' => '2026-10-22', 'trabajador_id' => 38, 'monto' => 45000.00, 'tipo' => 'Adelanto', 'nota' => 'Adelanto quincenal'],
            ['fecha' => '2026-10-22', 'trabajador_id' => 45, 'monto' => 50000.00, 'tipo' => 'Préstamo', 'nota' => 'Préstamo para insumos'],
        ];

        foreach ($adelantosData as $ad) {
            $db->table('adelantos')->insert($ad);
        }
    }
}
