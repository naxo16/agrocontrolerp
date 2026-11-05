<?php

declare(strict_types=1);

/**
 * Procedural helper functions for White-Label ERP System.
 */

if (!function_exists('formato_fecha_cl')) {
    /**
     * Formatea una fecha al estándar oficial chileno (dd-mm-yyyy).
     *
     * @param string|null $fecha Fecha en formato parseable (ej. YYYY-MM-DD o ISO).
     * @param bool $conHora Si es true, incluye hora en formato dd-mm-yyyy HH:i.
     * @return string Fecha formateada en dd-mm-yyyy o cadena vacía si es nula/inválida.
     */
    function formato_fecha_cl(?string $fecha, bool $conHora = false): string
    {
        if (empty($fecha)) {
            return '';
        }
        $ts = strtotime($fecha);
        if ($ts === false) {
            return (string)$fecha;
        }
        return $conHora ? date('d-m-Y H:i', $ts) : date('d-m-Y', $ts);
    }
}

if (!function_exists('formato_rango_cl')) {
    /**
     * Formatea un intervalo de fechas en estándar chileno (dd-mm-yyyy al dd-mm-yyyy).
     *
     * @param string|null $desde Fecha inicio.
     * @param string|null $hasta Fecha término.
     * @return string Intervalo formateado.
     */
    function formato_rango_cl(?string $desde, ?string $hasta): string
    {
        $d = formato_fecha_cl($desde);
        $h = formato_fecha_cl($hasta);
        if (empty($d) && empty($h)) {
            return '';
        }
        if (empty($d)) {
            return 'Hasta ' . $h;
        }
        if (empty($h)) {
            return 'Desde ' . $d;
        }
        return "{$d} al {$h}";
    }
}

if (!function_exists('mask_rut')) {
    /**
     * Enmascara un RUT chileno para resguardo de privacidad (PII) en vistas públicas o comprobantes móviles.
     * Ejemplo: '12.345.678-9' o '12345678-9' -> '12.***.***-9'
     *
     * @param string|null $rut
     * @return string
     */
    function mask_rut(?string $rut): string
    {
        if (empty($rut)) {
            return '';
        }
        $clean = preg_replace('/[^0-9kK]/', '', (string)$rut) ?? '';
        if (strlen($clean) < 7) {
            return (string)$rut;
        }
        $dv = strtoupper(substr($clean, -1));
        $body = substr($clean, 0, -1);
        $prefix = substr($body, 0, min(2, strlen($body)));
        return $prefix . '.***.***-' . $dv;
    }
}

if (!function_exists('mask_phone')) {
    /**
     * Enmascara un número telefónico para resguardo de datos personales en vistas públicas.
     * Preserva los últimos 4 dígitos y enmascara los precedentes de forma agnóstica al prefijo.
     * Ejemplo: '+56912345678' -> '+56 9 **** 5678', '987654321' -> '**** 4321'
     *
     * @param string|null $phone
     * @return string
     */
    function mask_phone(?string $phone): string
    {
        if (empty($phone)) {
            return 'No registrado';
        }
        $trimmed = trim((string)$phone);
        $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';
        if (strlen($digits) < 4) {
            return '****';
        }
        $last4 = substr($digits, -4);

        if (str_starts_with($digits, '569')) {
            return '+56 9 **** ' . $last4;
        }
        if (str_starts_with($digits, '56')) {
            return '+56 **** ' . $last4;
        }
        if (str_starts_with($trimmed, '+')) {
            return '+ **** ' . $last4;
        }
        return '**** ' . $last4;
    }
}

if (!function_exists('brand_config')) {
    /**
     * Obtiene la instancia de configuración de marca del sistema.
     */
    function brand_config(): \Config\Brand
    {
        /** @var \Config\Brand|null $cfg */
        $cfg = config('Brand');
        return $cfg ?? new \Config\Brand();
    }
}

if (!function_exists('brand_name')) {
    /**
     * Retorna el nombre de la aplicación o producto ERP.
     */
    function brand_name(): string
    {
        return brand_config()->appName;
    }
}

if (!function_exists('brand_company')) {
    /**
     * Retorna la razón social o nombre de la empresa.
     */
    function brand_company(): string
    {
        return brand_config()->companyName;
    }
}

if (!function_exists('brand_rut')) {
    /**
     * Retorna el RUT legal de la empresa.
     */
    function brand_rut(): string
    {
        return brand_config()->companyRut;
    }
}

if (!function_exists('brand_activity')) {
    /**
     * Retorna el giro o actividad económica de la empresa.
     */
    function brand_activity(): string
    {
        return brand_config()->companyActivity;
    }
}

if (!function_exists('brand_location')) {
    /**
     * Retorna la ubicación corporativa de la empresa.
     */
    function brand_location(): string
    {
        return brand_config()->companyLocation;
    }
}

if (!function_exists('brand_email')) {
    /**
     * Retorna el email de contacto corporativo.
     */
    function brand_email(): string
    {
        return brand_config()->contactEmail;
    }
}

if (!function_exists('brand_phone')) {
    /**
     * Retorna el teléfono corporativo.
     */
    function brand_phone(): string
    {
        return brand_config()->contactPhone;
    }
}

if (!function_exists('brand_logo')) {
    /**
     * Retorna la URL o ruta pública del logo principal.
     */
    function brand_logo(): string
    {
        return brand_config()->logoUrl;
    }
}

if (!function_exists('brand_logo_boleta')) {
    /**
     * Retorna la ruta relativa o URL del logo para boletas y planillas.
     */
    function brand_logo_boleta(): string
    {
        return brand_config()->logoBoleta;
    }
}

if (!function_exists('brand_footer')) {
    /**
     * Retorna el texto para pie de página legal / institucional.
     */
    function brand_footer(): string
    {
        return brand_config()->footerText;
    }
}
