<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Brand Configuration for White-Label ERP System.
 *
 * Allows full branding customization (company name, RUT, logos, colors, etc.)
 * via environment variables (.env) or configuration files, with completely
 * neutral defaults.
 */
class Brand extends BaseConfig
{
    /**
     * Nombre comercial o título de la aplicación.
     */
    public string $appName = 'ERP Cosecha & Gestión';

    /**
     * Razón social legal de la empresa empleadora / operadora.
     */
    public string $companyName = 'Agrícola Genérica SpA';

    /**
     * R.U.T. oficial con formato formal (XX.XXX.XXX-X).
     * Por defecto: RUT neutral válido según algoritmo Módulo 11 chileno.
     */
    public string $companyRut = '76.000.000-0';

    /**
     * Giro o actividad económica para membretes y boletas.
     */
    public string $companyActivity = 'Servicios Agrícolas y Cosecha Especializada';

    /**
     * Ubicación, dirección o comuna corporativa.
     */
    public string $companyLocation = 'Región del Maule, Chile';

    /**
     * Correo electrónico de contacto institucional.
     */
    public string $contactEmail = 'contacto@ejemplo.com';

    /**
     * Teléfono institucional de contacto / soporte.
     */
    public string $contactPhone = '+56 9 0000 0000';

    /**
     * Ruta relativa al logo principal (SVG o PNG) para interfaz web y login.
     */
    public string $logoUrl = 'assets/img/logo-default.svg';

    /**
     * Ruta relativa al logo para boletas, comprobantes imprimibles y exportación Excel.
     */
    public string $logoBoleta = 'assets/img/logo-default.png';

    /**
     * Color primario corporativo (HEX).
     */
    public string $colorPrimary = '#13490b';

    /**
     * Color primario claro / acento (HEX).
     */
    public string $colorPrimaryLight = '#1e7311';

    /**
     * Color secundario / complementario (HEX).
     */
    public string $colorSecondary = '#701c3e';

    /**
     * Texto legal o institucional para pie de página de comprobantes.
     */
    public string $footerText = 'Sistema de Gestión y Liquidación de Cosecha · Software Certificado';

    /**
     * Nombre de la cookie de sesión del sistema.
     */
    public string $sessionCookie = 'agricola_erp_session';

    public function __construct()
    {
        parent::__construct();

        $this->appName           = (string) (env('brand.appName') ?: $this->appName);
        $this->companyName       = (string) (env('brand.companyName') ?: $this->companyName);
        $this->companyRut        = (string) (env('brand.companyRut') ?: $this->companyRut);
        $this->companyActivity   = (string) (env('brand.companyActivity') ?: $this->companyActivity);
        $this->companyLocation   = (string) (env('brand.companyLocation') ?: $this->companyLocation);
        $this->contactEmail      = (string) (env('brand.contactEmail') ?: $this->contactEmail);
        $this->contactPhone      = (string) (env('brand.contactPhone') ?: $this->contactPhone);
        $this->logoUrl           = (string) (env('brand.logoUrl') ?: $this->logoUrl);
        $this->logoBoleta        = (string) (env('brand.logoBoleta') ?: $this->logoBoleta);
        $this->colorPrimary      = (string) (env('brand.colorPrimary') ?: $this->colorPrimary);
        $this->colorPrimaryLight = (string) (env('brand.colorPrimaryLight') ?: $this->colorPrimaryLight);
        $this->colorSecondary    = (string) (env('brand.colorSecondary') ?: $this->colorSecondary);
        $this->footerText        = (string) (env('brand.footerText') ?: $this->footerText);
        $this->sessionCookie     = (string) (env('brand.sessionCookie') ?: $this->sessionCookie);
    }
}
