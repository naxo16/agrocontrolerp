<?php

if (!function_exists('sanitize_input')) {
    /**
     * Sanitizar entrada de datos
     */
    function sanitize_input($data)
    {
        if (is_array($data)) {
            return array_map('sanitize_input', $data);
        }
        
        // Eliminar espacios en blanco al inicio y final
        $data = trim($data);
        
        // Convertir caracteres especiales a entidades HTML
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
}

if (!function_exists('sanitize_output')) {
    /**
     * Sanitizar salida de datos para mostrar en vistas
     */
    function sanitize_output($data)
    {
        if (is_array($data)) {
            return array_map('sanitize_output', $data);
        }
        
        if (is_object($data)) {
            $array = (array) $data;
            return (object) array_map('sanitize_output', $array);
        }
        
        return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('validate_rut')) {
    /**
     * Validar formato de RUT chileno
     */
    function validate_rut($rut)
    {
        // Eliminar puntos y guiones
        $rut = preg_replace('/[^0-9kK]/', '', $rut);
        
        if (strlen($rut) < 8 || strlen($rut) > 9) {
            return false;
        }
        
        $dv = strtoupper(substr($rut, -1));
        $numero = substr($rut, 0, -1);
        
        // Calcular dígito verificador
        $suma = 0;
        $multiplicador = 2;
        
        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $suma += $numero[$i] * $multiplicador;
            $multiplicador = $multiplicador == 7 ? 2 : $multiplicador + 1;
        }
        
        $resto = $suma % 11;
        $dvCalculado = 11 - $resto;
        
        if ($dvCalculado == 11) {
            $dvCalculado = '0';
        } elseif ($dvCalculado == 10) {
            $dvCalculado = 'K';
        } else {
            $dvCalculado = (string) $dvCalculado;
        }
        
        return $dv === $dvCalculado;
    }
}

if (!function_exists('format_rut')) {
    /**
     * Formatear RUT con puntos y guión
     */
    function format_rut($rut)
    {
        // Limpiar RUT
        $rut = preg_replace('/[^0-9kK]/', '', $rut);
        
        if (strlen($rut) < 8) {
            return $rut;
        }
        
        $dv = strtoupper(substr($rut, -1));
        $numero = substr($rut, 0, -1);
        
        // Formatear con puntos
        $numero = number_format($numero, 0, '', '.');
        
        return $numero . '-' . $dv;
    }
}

if (!function_exists('validate_email_format')) {
    /**
     * Validar formato de email
     */
    function validate_email_format($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}

if (!function_exists('validate_phone_format')) {
    /**
     * Validar formato de teléfono chileno
     */
    function validate_phone_format($phone)
    {
        // Eliminar espacios y caracteres especiales
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Formatos válidos:
        // +56912345678 (celular con código país)
        // 912345678 (celular)
        // 221234567 (fijo)
        // +56221234567 (fijo con código país)
        
        if (preg_match('/^\+56[29]\d{8}$/', $phone)) {
            return true; // Con código país
        }
        
        if (preg_match('/^[29]\d{8}$/', $phone)) {
            return true; // Sin código país
        }
        
        return false;
    }
}

if (!function_exists('generate_secure_token')) {
    /**
     * Generar token seguro
     */
    function generate_secure_token($length = 32)
    {
        return bin2hex(random_bytes($length));
    }
}

if (!function_exists('hash_password_secure')) {
    /**
     * Hash seguro de contraseña
     */
    function hash_password_secure($password)
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iteraciones
            'threads' => 3,         // 3 hilos
        ]);
    }
}

if (!function_exists('verify_password_secure')) {
    /**
     * Verificar contraseña hasheada
     */
    function verify_password_secure($password, $hash)
    {
        return password_verify($password, $hash);
    }
}

if (!function_exists('log_security_event')) {
    /**
     * Registrar evento de seguridad
     */
    function log_security_event($event, $details = [])
    {
        $logger = service('logger');
        
        $logData = [
            'event' => $event,
            'ip' => service('request')->getIPAddress(),
            'user_agent' => service('request')->getUserAgent(),
            'timestamp' => date('Y-m-d H:i:s'),
            'details' => $details
        ];
        
        $logger->warning('Security Event: ' . $event, $logData);
    }
}

if (!function_exists('rate_limit_check')) {
    /**
     * Verificar límite de velocidad (rate limiting)
     */
    function rate_limit_check($key, $maxAttempts = 5, $timeWindow = 300)
    {
        $cache = service('cache');
        $attempts = $cache->get($key) ?? 0;
        
        if ($attempts >= $maxAttempts) {
            return false;
        }
        
        $cache->save($key, $attempts + 1, $timeWindow);
        return true;
    }
}