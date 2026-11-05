<?php

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class SidebarAndSplashTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testExclusiveOfficialLogoUsageInViews(): void
    {
        $viewsDir = APPPATH . 'Views';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir));

        $foundOfficialLogo = 0;
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                // Asegurar que no se referencie ningún logo viejo
                $this->assertStringNotContainsString('logo_inseguro.jpg', $content, "No debe usarse 'logo_inseguro.jpg' en {$file->getFilename()}. Solo el logo corporativo.");
                $this->assertStringNotContainsString('logo.jpg', $content, "No debe usarse 'logo.jpg' en {$file->getFilename()}. Solo el logo oficial.");

                if (str_contains($content, 'brand_logo()') || str_contains($content, brand_logo())) { $foundOfficialLogo++; }
            }
        }

        $this->assertGreaterThanOrEqual(2, $foundOfficialLogo, "El logo corporativo configurable debe estar presente en las vistas principales.");
    }

    public function testSplashScreenMarkupAndAssetsPresent(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];
        $result = $this->withSession($session)->get('/');
        $result->assertOK();

        // Verificar componentes de la pantalla de carga fluida
        $result->assertSee('id="vbAppSplashScreen"');
        $result->assertSee('id="vbSplashProgressBar"');
        $result->assertSee('id="vbSplashStatus"');
        // Verificar que se utilice el logo oficial (con o sin entidades HTML de URL)
        $body = $result->getBody();
        $this->assertTrue(str_contains($body, brand_logo()), "El logo corporativo configurable debe estar presente en el HTML renderizado.");

        // Verificar assets CSS y JS de sidebar y splash
        $result->assertSee('assets/css/sidebar.css');
        $result->assertSee('assets/js/sidebar.js');
    }

    public function testLeftSidebarAndHamburgerButtonPresent(): void
    {
        $session = [
            'usuario_logueado'      => true,
            'usuario_id'            => 1,
            'nombre'                => 'Administrador General',
            'email'                 => 'admin@ejemplo.com',
            'username'              => 'admin',
            'rol'                   => 'ADMIN_TECNICO',
            'debe_cambiar_password' => false
        ];
        $result = $this->withSession($session)->get('/');
        $result->assertOK();

        // Barra de navegación lateral de mano izquierda
        $result->assertSee('class="vb-sidebar"');
        $result->assertSee('id="vbSidebar"');

        // Botón hamburguesa para retraer y desplegar
        $result->assertSee('id="btnToggleSidebar"');
        $result->assertSee('class="vb-btn-hamburger"');

        // Contenedor principal con margen responsivo
        $result->assertSee('class="vb-main-wrapper"');
    }

    public function testSidebarCssContainsFluidAnimations(): void
    {
        $cssPath = ROOTPATH . 'public/assets/css/sidebar.css';
        $this->assertFileExists($cssPath);

        $css = file_get_contents($cssPath);
        $this->assertStringContainsString('.vb-splash-screen', $css);
        $this->assertStringContainsString('vbAuraPulse', $css);
        $this->assertStringContainsString('vbLogoEnter', $css);
        $this->assertStringContainsString('.vb-sidebar', $css);
        $this->assertStringContainsString('.vb-sidebar--collapsed', $css);
        $this->assertStringContainsString('.vb-btn-hamburger', $css);
    }
}
