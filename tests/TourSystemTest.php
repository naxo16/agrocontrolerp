<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;

final class TourSystemTest extends CIUnitTestCase
{
    public function testTourAssetsExistAndAreSecure(): void
    {
        $cssPath = ROOTPATH . 'public/assets/css/tour.css';
        $jsPath  = ROOTPATH . 'public/assets/js/tour.js';

        $this->assertFileExists($cssPath, 'El archivo tour.css debe existir.');
        $this->assertFileExists($jsPath, 'El archivo tour.js debe existir.');

        $jsContent = file_get_contents($jsPath);
        // Validar que use Javascript moderno nativo y seguro sin eval ni librerías inseguras
        $this->assertStringNotContainsString('eval(', $jsContent);
        $this->assertStringNotContainsString('document.write(', $jsContent);
        $this->assertStringContainsString('class ErpTour', $jsContent);
        $this->assertStringContainsString('erp_tour_seen', $jsContent);
        $this->assertStringContainsString('vbBtnIniciarTour', $jsContent);
    }

    public function testLayoutIncludesTourAndReactivateButton(): void
    {
        $layoutPath = APPPATH . 'Views/layouts/main.php';
        $this->assertFileExists($layoutPath);

        $content = file_get_contents($layoutPath);
        $this->assertStringContainsString('assets/css/tour.css', $content);
        $this->assertStringContainsString('assets/js/tour.js', $content);
        $this->assertStringContainsString('vbBtnIniciarTour', $content);
    }

    public function testFurgonDiscountRemovedFromHarvestView(): void
    {
        $registroPath = APPPATH . 'Views/cosecha/registro.php';
        $content = file_get_contents($registroPath);

        // Ya no debe existir el input con name="tarifa_furgon"
        $this->assertStringNotContainsString('name="tarifa_furgon"', $content);
        // Ya no debe restar furgón en la previsualización en vivo
        $this->assertStringNotContainsString('Retención Furgón', $content);
    }
}
