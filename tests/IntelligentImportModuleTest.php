<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use App\Libraries\PlanillaParser;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;
use App\Models\CosechaRegistroModel;
use ZipArchive;

final class IntelligentImportModuleTest extends CIUnitTestCase
{
    private array $trabajadoresPrueba;
    private array $fundosPrueba;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trabajadoresPrueba = [
            ['id_trabajador' => 1, 'rut' => '19.369.671-6', 'nombre_completo' => 'Juan Muñoz Pérez', 'chofer_habitual_id' => 1, 'cuadrilla_habitual_id' => 1],
            ['id_trabajador' => 2, 'rut' => '19.369.678-3', 'nombre_completo' => 'María Soto Vega', 'chofer_habitual_id' => 1, 'cuadrilla_habitual_id' => 1],
            ['id_trabajador' => 13, 'rut' => '18.452.101-7', 'nombre_completo' => 'Rodrigo Carrasco Flores', 'chofer_habitual_id' => 2, 'cuadrilla_habitual_id' => 2]
        ];

        $this->fundosPrueba = [
            ['id_fundo' => 1, 'nombre_fundo' => 'Fundo Los Aromos', 'ubicacion' => 'Parral', 'tarifa_kilo_base' => 600.0],
            ['id_fundo' => 2, 'nombre_fundo' => 'Fundo El Mirador', 'ubicacion' => 'Linares', 'tarifa_kilo_base' => 650.0],
        ];
    }

    /**
     * Prueba: Clasificación automática de tipo de documento (Cosecha vs Asistencia vs Liquidación).
     */
    public function testClasificacionAutomaticaTipoDocumento(): void
    {
        // 1. Archivo de Cosecha (Kilos y Pesajes)
        $csvCosecha = "RUT;Cosechador;Kilos Cosechados\n19.369.671-6;Juan Muñoz;120.0\n";
        $temp1 = tempnam(sys_get_temp_dir(), 'test_cos_');
        file_put_contents($temp1, $csvCosecha);
        $res1 = PlanillaParser::parse($temp1, 'csv', $this->trabajadoresPrueba);
        unlink($temp1);

        $this->assertSame('registro_cosecha', $res1['tipo_documento']);
        $this->assertStringContainsString('Cosecha', $res1['nombre_tipo_documento']);

        // 2. Archivo de Asistencia
        $csvAsistencia = "RUT;Trabajador;Jornada;Asistencia\n19.369.671-6;Juan Muñoz;1.0;Presente\n";
        $temp2 = tempnam(sys_get_temp_dir(), 'test_asist_');
        file_put_contents($temp2, $csvAsistencia);
        $res2 = PlanillaParser::parse($temp2, 'csv', $this->trabajadoresPrueba);
        unlink($temp2);

        $this->assertSame('asistencia_personal', $res2['tipo_documento']);
        $this->assertStringContainsString('Asistencia', $res2['nombre_tipo_documento']);

        // 3. Archivo de Liquidación
        $csvLiq = "RUT;Trabajador;Total Sueldo Imponible;Anticipos;Liquido a Pagar\n19.369.671-6;Juan Muñoz;350000;50000;300000\n";
        $temp3 = tempnam(sys_get_temp_dir(), 'test_liq_');
        file_put_contents($temp3, $csvLiq);
        $res3 = PlanillaParser::parse($temp3, 'csv', $this->trabajadoresPrueba);
        unlink($temp3);

        $this->assertSame('liquidacion_agricola', $res3['tipo_documento']);
        $this->assertStringContainsString('Liquidación', $res3['nombre_tipo_documento']);
    }

    /**
     * Prueba: Detección de Discrepancias entre Contexto Seleccionado y Contenido del Archivo.
     */
    public function testDeteccionDiscrepanciaFundo(): void
    {
        // La planilla indica internamente "Fundo El Mirador", pero en pantalla el usuario seleccionó Fundo 1 (Los Aromos)
        $csvContent = "Planilla Diaria de Pesaje - Fundo El Mirador - Linares\n" .
                      "RUT;Cosechador;Kilos\n" .
                      "19.369.671-6;Juan Muñoz;115.0\n";

        $temp = tempnam(sys_get_temp_dir(), 'disc_test_');
        file_put_contents($temp, $csvContent);

        $contexto = [
            'fundo_id' => 1, // Los Aromos
            'fundosDisponibles' => $this->fundosPrueba
        ];

        $res = PlanillaParser::parse($temp, 'csv', $this->trabajadoresPrueba, $contexto);
        unlink($temp);

        $this->assertNotNull($res['fundo_detectado']);
        $this->assertSame(2, (int)$res['fundo_detectado']['id_fundo']);
        $this->assertSame('Fundo El Mirador', $res['fundo_detectado']['nombre_fundo']);

        // Debe registrar la discrepancia con el contexto
        $this->assertNotEmpty($res['discrepancias_contexto']);
        $this->assertSame('fundo', $res['discrepancias_contexto'][0]['campo']);
        $this->assertStringContainsString('Fundo El Mirador', $res['discrepancias_contexto'][0]['mensaje']);
    }

    /**
     * Prueba: Semaforización de Reglas de Negocio (Válidos, Advertencias y Errores Bloqueantes).
     */
    public function testSemaforizacionYValidacionReglas(): void
    {
        $csvContent = "RUT;Nombre;Kilos\n" .
                      "19.369.671-6;Juan Muñoz;110.0\n" .        // Válido
                      "19.369.678-3;María Soto;320.0\n" .        // Advertencia: Kilos inusuales > 250 kg
                      "99.999.999-9;Desconocido;80.0\n" .        // Error Bloqueante: RUT no registrado
                      "18.452.101-7;Rodrigo Carrasco;-15.0\n";   // Error Bloqueante: Kilos negativos

        $temp = tempnam(sys_get_temp_dir(), 'semaforo_');
        file_put_contents($temp, $csvContent);

        $res = PlanillaParser::parse($temp, 'csv', $this->trabajadoresPrueba);
        unlink($temp);

        $resumen = $res['resumen_validacion'];
        $this->assertSame(4, $resumen['total_detectados']);
        $this->assertSame(1, $resumen['validos']);
        $this->assertSame(1, $resumen['con_advertencias']);
        $this->assertSame(2, $resumen['con_errores']);

        // Fila 1: Válida e incluida por defecto
        $this->assertSame('valido', $res['filas'][0]['estado_validacion']);
        $this->assertFalse($res['filas'][0]['bloqueante']);
        $this->assertTrue($res['filas'][0]['incluir']);

        // Fila 2: Advertencia (kilos inusuales), incluida pero con alerta
        $this->assertSame('advertencia', $res['filas'][1]['estado_validacion']);
        $this->assertFalse($res['filas'][1]['bloqueante']);
        $this->assertTrue($res['filas'][1]['incluir']);
        $this->assertStringContainsString('Pesaje inusual', $res['filas'][1]['motivo_duda']);

        // Fila 3: Error bloqueante (RUT desconocido), desmarcada por defecto
        $this->assertSame('error', $res['filas'][2]['estado_validacion']);
        $this->assertTrue($res['filas'][2]['bloqueante']);
        $this->assertFalse($res['filas'][2]['incluir']);

        // Fila 4: Error bloqueante (kilos negativos), desmarcada por defecto
        $this->assertSame('error', $res['filas'][3]['estado_validacion']);
        $this->assertTrue($res['filas'][3]['bloqueante']);
        $this->assertFalse($res['filas'][3]['incluir']);
    }

    /**
     * Prueba: Conciliación de Kilos (Total Documento vs Total Aprobado vs Total Excluido).
     */
    public function testConciliacionDeTotales(): void
    {
        $csvContent = "RUT;Nombre;Kilos\n" .
                      "19.369.671-6;Juan Muñoz;100.0\n" . // Válido (100)
                      "19.369.678-3;María Soto;50.0\n" .  // Válido (50)
                      "11.111.111-1;Fantasma;40.0\n";     // Error bloqueante (40)

        $temp = tempnam(sys_get_temp_dir(), 'concil_');
        file_put_contents($temp, $csvContent);

        $res = PlanillaParser::parse($temp, 'csv', $this->trabajadoresPrueba);
        unlink($temp);

        $resumen = $res['resumen_validacion'];
        $this->assertEquals(190.0, $resumen['total_kilos_documento']);
        $this->assertEquals(150.0, $resumen['total_kilos_validos']);
        $this->assertEquals(40.0, $resumen['total_kilos_excluidos']);
    }
}
