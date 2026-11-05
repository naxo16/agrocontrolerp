<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use App\Libraries\PlanillaParser;
use App\Models\TrabajadorModel;
use App\Models\FundoModel;

class MaestroPlanillaTest extends CIUnitTestCase
{
    public function testParseHoja7BaseTrabajadores300(): void
    {
        $file = FCPATH . 'uploads/scans/1793172207_353847e2f12949372090.xlsx';
        if (!file_exists($file)) {
            $this->markTestSkipped('Archivo 1793172207_353847e2f12949372090.xlsx no disponible.');
        }

        $res = PlanillaParser::parse($file, 'xlsx', [], ['hoja_seleccionada' => 'Base_Trabajadores_300']);

        $this->assertCount(300, $res['filas'], 'Debe extraer exactamente 300 trabajadores de la hoja.');
        $this->assertEquals(0, $res['resumen_validacion']['con_errores'], 'No debe haber errores bloqueantes que impidan la importación.');
        $this->assertEquals(300, $res['resumen_validacion']['con_advertencias'] + $res['resumen_validacion']['validos']);

        $primero = $res['filas'][0];
        $this->assertSame('Esteban Andrés Valenzuela Pinto', $primero['nombre']);
        $this->assertNotEmpty($primero['rut']);
        $this->assertEquals(112, $primero['kilos']);
        $this->assertTrue($primero['incluir'], 'Debe estar marcado para incluirse por defecto.');
        $this->assertFalse($primero['bloqueante'], 'No debe ser bloqueante.');
    }
}
