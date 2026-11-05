<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\TrabajadorModel;
use App\Models\CosechaRegistroModel;
use App\Models\AdelantoModel;
use App\Libraries\PayrollEngine;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controlador de Boleta Individual Imprimible con QR Canónico
 *
 * Emite la liquidación unitaria en formato oficial A4 lista para impresión física
 * o firma de recibo de sueldo. Incluye:
 * - Resumen patronal e institucional.
 * - Identificación del chofer y furgón responsable del traslado.
 * - Detalle cronológico de pesajes y kilos recolectados en el período.
 * - Desglose de anticipos / vales imputados.
 * - Código QR de validación con el string canónico estandarizado.
 *
 * @package App\Controllers
 */
class Boleta extends BaseController
{
    private const JOIN_CUADRILLAS = 'cuadrillas c';
    private const JOIN_CHOFERES = 'choferes_jefes ch';
    private const JOIN_FURGONES = 'furgones fur';
    private const JOIN_FURGONES_ON = 'fur.chofer_habitual_id = ch.id_chofer';

    /**
     * Muestra la boleta individual de liquidación para un trabajador en el período.
     *
     * @param int $trabajadorId ID único del cosechador.
     * @return string|ResponseInterface Vista renderizada o redirección si no existe.
     */
    public function individual(int $trabajadorId)
    {
        $tipoPeriodo = (string)($this->request->getGet('tipo_periodo') ?? 'Semanal');
        $fechaRef    = (string)($this->request->getGet('fecha_ref') ?? date('Y-m-d'));
        $getDesde    = $this->request->getGet('desde');
        $getHasta    = $this->request->getGet('hasta');

        if (!empty($getDesde) && !empty($getHasta)) {
            $tipoPeriodo = 'Personalizado';
            $rango = PayrollEngine::resolvePeriodDates('Personalizado', $fechaRef, (string)$getDesde, (string)$getHasta);
        } else {
            $rango = PayrollEngine::resolvePeriodDates($tipoPeriodo, $fechaRef);
        }
        $desde = $rango['desde'];
        $hasta = $rango['hasta'];

        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->select('trabajadores.*, 
                                                c.nombre_cuadrilla, 
                                                ch.nombre_completo as chofer_nombre,
                                                ch.rut as chofer_rut,
                                                fur.patente as furgon_patente')
                                      ->join(self::JOIN_CUADRILLAS, 'c.id_cuadrilla = trabajadores.cuadrilla_habitual_id', 'left')
                                      ->join(self::JOIN_CHOFERES, 'ch.id_chofer = trabajadores.chofer_habitual_id', 'left')
                                      ->join(self::JOIN_FURGONES, self::JOIN_FURGONES_ON, 'left')
                                      ->find($trabajadorId);

        if (!$trabajador) {
            return redirect()->to(base_url('/liquidacion'))
                ->with('error', 'Cosechador no encontrado.');
        }

        $cosechaModel = new CosechaRegistroModel();
        $faenas = $cosechaModel->select('cosecha_registros.*, f.nombre_fundo')
                               ->join('fundos f', 'f.id_fundo = cosecha_registros.fundo_id')
                               ->where('cosecha_registros.is_active', true)
                               ->where('trabajador_id', $trabajadorId)
                               ->where('fecha >=', $desde)
                               ->where('fecha <=', $hasta)
                               ->orderBy('fecha', 'ASC')
                               ->findAll();

        $adelantoModel = new AdelantoModel();
        $adelantos = $adelantoModel->where('trabajador_id', $trabajadorId)
                                   ->where('fecha >=', $desde)
                                   ->where('fecha <=', $hasta)
                                   ->orderBy('fecha', 'ASC')
                                   ->findAll();

        $totalKilos  = 0.0;
        $totalBruto  = 0.0;
        $totalFurgon = 0.0;
        foreach ($faenas as $f) {
            $totalKilos  += (float)$f['kilos'];
            $totalBruto  += (float)$f['pago_bruto'];
            $totalFurgon += (float)$f['descuento_furgon'];
        }

        $totalAdelantos = 0.0;
        foreach ($adelantos as $ad) {
            $totalAdelantos += (float)$ad['monto'];
        }

        $liquidoFinal = $totalBruto - $totalFurgon - $totalAdelantos;

        // Resolver IP accesible en la red LAN para descarga en celulares desde el QR
        $serverIp = env('app.lan_ip', $_SERVER['SERVER_NAME'] ?? 'localhost');
        if (file_exists(WRITEPATH . 'server_ip.txt')) {
            $savedIp = trim((string)file_get_contents(WRITEPATH . 'server_ip.txt'));
            if (!empty($savedIp)) {
                $serverIp = $savedIp;
            }
        }

        $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
        $isHttps = (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $isHttps ? 'https' : 'http';

        if (str_contains($httpHost, 'localhost') || str_contains($httpHost, '127.0.0.1')) {
            $mobileHost = $serverIp . ':8080';
        } else {
            $mobileHost = $httpHost;
        }

        $signedToken = self::generateSignedToken($trabajadorId, $desde, $hasta);
        $qrDownloadUrl = "{$scheme}://{$mobileHost}/boleta/publica?token={$signedToken}&descargar=1";

        // Generar cadena canónica de QR (Excel Boleta!B56)
        $qrString = PayrollEngine::generateCanonicalQRString(
            $trabajador['rut'],
            $trabajador['nombre_completo'],
            $desde,
            $hasta,
            $totalKilos,
            $liquidoFinal
        );

        $fDesdeFmt = date('d/m/Y', strtotime($desde));
        $fHastaFmt = date('d/m/Y', strtotime($hasta));
        $kgFmt     = number_format($totalKilos, 1, ',', '.');
        $liqFmt    = number_format($liquidoFinal, 0, ',', '.');
        $brutoFmt  = number_format($totalBruto, 0, ',', '.');
        $validador = strtoupper(substr(hash('sha256', $trabajador['rut'] . $desde . $hasta . $liquidoFinal), 0, 8));

        // Resumen legible sin conexión a internet (offline 100%) para la cámara de cualquier celular
        $empresaNombre = function_exists('brand_company') ? mb_strtoupper(brand_company()) : 'AGRÍCOLA GENÉRICA SpA';
        $qrOfflineText = $empresaNombre . "\n" .
            "LIQUIDACIÓN OFICIAL DE COSECHA\n" .
            "Trabajador: {$trabajador['nombre_completo']}\n" .
            "RUT: {$trabajador['rut']}\n" .
            "Período: {$fDesdeFmt} al {$fHastaFmt}\n" .
            "Kilos Cosechados: {$kgFmt} kg\n" .
            "Total Ganado: \${$brutoFmt}\n" .
            "TOTAL LÍQUIDO A PAGAR: \${$liqFmt}\n" .
            "Certificación: #{$validador}";

        $data = [
            'titulo'         => 'Comprobante de Kilos Cosechados · ' . $trabajador['nombre_completo'],
            'trabajador'     => $trabajador,
            'tipoPeriodo'    => $tipoPeriodo,
            'fechaRef'       => $fechaRef,
            'desde'          => $desde,
            'hasta'          => $hasta,
            'faenas'         => $faenas,
            'adelantos'      => $adelantos,
            'totalKilos'     => $totalKilos,
            'totalBruto'     => $totalBruto,
            'totalFurgon'    => $totalFurgon,
            'totalAdelantos' => $totalAdelantos,
            'liquidoFinal'   => $liquidoFinal,
            'qrString'       => $qrString,
            'qrDownloadUrl'  => $qrDownloadUrl,
            'qrOfflineText'  => $qrOfflineText,
            'mobileHost'     => $mobileHost
        ];

        return view('boleta/individual', $data);
    }

    /**
     * Obtiene la clave secreta institucional para cálculo y verificación HMAC.
     * Falla cerrado (fail-closed) si no está definida en .env o Config\Encryption::$key.
     *
     * @throws \RuntimeException Si la clave no está configurada.
     */
    public static function getHmacSecret(): string
    {
        $appKey = env('encryption.key');
        if (empty($appKey)) {
            $encConfig = config('Encryption');
            $appKey = $encConfig->key ?? '';
        }
        if (empty($appKey)) {
            throw new \RuntimeException(
                'Fallo de seguridad crítico: La variable de entorno "encryption.key" no está configurada. ' .
                'Por políticas de seguridad defensiva (OWASP / REGLA-06), no se admiten secretos por defecto. ' .
                'Genere una clave criptográfica de 32 bytes ejecutando "php spark key:generate --show" y configúrela en su archivo .env.'
            );
        }
        return (string)$appKey;
    }

    /**
     * Genera un token firmado criptográficamente para acceso seguro y temporal a la boleta pública (anti-IDOR).
     */
    public static function generateSignedToken(int $trabajadorId, string $desde, string $hasta, int $ttlSeconds = 2592000): string
    {
        $exp = time() + $ttlSeconds; // Por defecto 30 días de vigencia
        $payload = "{$trabajadorId}|{$desde}|{$hasta}|{$exp}";
        $sig = hash_hmac('sha256', $payload, self::getHmacSecret());
        $data = [
            'id'  => $trabajadorId,
            'd'   => $desde,
            'h'   => $hasta,
            'exp' => $exp,
            'sig' => $sig
        ];
        return rtrim(strtr(base64_encode((string)json_encode($data)), '+/', '-_'), '=');
    }

    /**
     * Valida el token o parámetros firmados de la boleta pública.
     * Retorna array asociativo con datos verificados o null si es inválido, manipulado o expirado.
     *
     * @return array{id: int, desde: string, hasta: string}|null
     */
    public static function verifySignedAccess(mixed $token, ?int $trabajadorId = null, ?string $sig = null, ?int $exp = null, ?string $desde = null, ?string $hasta = null): ?array
    {
        try {
            $secret = self::getHmacSecret();
        } catch (\Throwable $e) {
            log_message('critical', 'Error de verificación HMAC en boleta pública: ' . $e->getMessage());
            return null;
        }

        // Modo A: Token base64url unificado
        if (!empty($token) && is_string($token)) {
            $json = base64_decode(strtr($token, '-_', '+/'));
            if ($json !== false) {
                $decoded = json_decode($json, true);
                if (is_array($decoded) && isset($decoded['id'], $decoded['d'], $decoded['h'], $decoded['exp'], $decoded['sig'])) {
                    if (time() > (int)$decoded['exp']) {
                        return null; // Expirado
                    }
                    $expectedSig = hash_hmac('sha256', "{$decoded['id']}|{$decoded['d']}|{$decoded['h']}|{$decoded['exp']}", $secret);
                    if (hash_equals($expectedSig, (string)$decoded['sig'])) {
                        return [
                            'id'    => (int)$decoded['id'],
                            'desde' => (string)$decoded['d'],
                            'hasta' => (string)$decoded['h']
                        ];
                    }
                }
            }
        }

        // Modo B: Parámetros individuales explícitos
        if ($trabajadorId !== null && !empty($sig) && !empty($exp) && !empty($desde) && !empty($hasta)) {
            if (time() > (int)$exp) {
                return null; // Expirado
            }
            $expectedSig = hash_hmac('sha256', "{$trabajadorId}|{$desde}|{$hasta}|{$exp}", $secret);
            if (hash_equals($expectedSig, (string)$sig)) {
                return [
                    'id'    => $trabajadorId,
                    'desde' => (string)$desde,
                    'hasta' => (string)$hasta
                ];
            }
        }

        return null;
    }

    /**
     * Enmascara el RUT para proteger datos personales (PII) en dispositivos móviles públicos.
     * Ejemplo: 12.345.678-9 -> 12.***.***-9
     */
    public static function maskRut(string $rut): string
    {
        $clean = preg_replace('/[^0-9kK]/', '', $rut) ?? '';
        if (strlen($clean) < 7) {
            return $rut;
        }
        $dv = strtoupper(substr($clean, -1));
        $body = substr($clean, 0, -1);
        $prefix = substr($body, 0, min(2, strlen($body)));
        return $prefix . '.***.***-' . $dv;
    }

    /**
     * Enmascara el número de teléfono para resguardo de privacidad.
     * Ejemplo: +56912345678 -> +56 9 **** 5678
     */
    public static function maskPhone(?string $phone): string
    {
        if (empty($phone)) {
            return 'No registrado';
        }
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (strlen($digits) < 8) {
            return '****';
        }
        return '+56 9 **** ' . substr($digits, -4);
    }

    /**
     * Vista pública optimizada para celular accesible desde el escaneo de código QR.
     * Protegida contra enumeración IDOR mediante firma criptográfica HMAC y expiración temporal.
     * Incluye rate limiting contra scraping masivo y enmascaramiento de PII.
     *
     * @param int|null $trabajadorId ID opcional del cosechador en ruta.
     * @return string|ResponseInterface
     */
    public function publica(?int $trabajadorId = null)
    {
        // 1. Throttling / Rate Limiting defensivo (máximo 30 solicitudes por minuto por IP)
        $throttler = \Config\Services::throttler();
        $clientIp = $this->request->getIPAddress();
        if ($throttler->check(md5('boleta_pub_' . $clientIp), 30, 60) === false) {
            return $this->response->setStatusCode(429)
                ->setHeader('Retry-After', '60')
                ->setBody('Límite de solicitudes de boleta excedido. Por favor espere un momento antes de reintentar.');
        }

        // 2. Validación de firma criptográfica y expiración (Anti-IDOR)
        $token    = $this->request->getGet('token');
        $sig      = $this->request->getGet('sig');
        $exp      = $this->request->getGet('exp') ? (int)$this->request->getGet('exp') : null;
        $getDesde = $this->request->getGet('desde');
        $getHasta = $this->request->getGet('hasta');

        $verified = self::verifySignedAccess(
            $token,
            $trabajadorId,
            $sig ? (string)$sig : null,
            $exp,
            $getDesde ? (string)$getDesde : null,
            $getHasta ? (string)$getHasta : null
        );

        if ($verified === null) {
            log_message('warning', "Bloqueado acceso no autorizado a boleta pública. IP: {$clientIp}, trabajadorId: " . ($trabajadorId ?? 'null'));
            return $this->response->setStatusCode(403)
                ->setBody('Acceso no autorizado: El enlace digital no contiene una firma criptográfica válida, ha sido manipulado o ha expirado.');
        }

        $targetTrabajadorId = $verified['id'];
        $desde              = $verified['desde'];
        $hasta              = $verified['hasta'];
        $tipoPeriodo        = (string)($this->request->getGet('tipo_periodo') ?? 'Personalizado');
        $autoDescargar      = ($this->request->getGet('descargar') === '1');

        log_message('info', "Acceso autorizado a boleta pública para trabajador ID {$targetTrabajadorId} desde IP {$clientIp}.");

        $trabajadorModel = new TrabajadorModel();
        $trabajador = $trabajadorModel->select('trabajadores.*, 
                                                c.nombre_cuadrilla, 
                                                ch.nombre_completo as chofer_nombre,
                                                ch.rut as chofer_rut,
                                                fur.patente as furgon_patente')
                                      ->join(self::JOIN_CUADRILLAS, 'c.id_cuadrilla = trabajadores.cuadrilla_habitual_id', 'left')
                                      ->join(self::JOIN_CHOFERES, 'ch.id_chofer = trabajadores.chofer_habitual_id', 'left')
                                      ->join(self::JOIN_FURGONES, self::JOIN_FURGONES_ON, 'left')
                                      ->find($targetTrabajadorId);

        if (!$trabajador) {
            return $this->response->setStatusCode(404)->setBody('Cosechador no encontrado.');
        }

        // Enmascaramiento de datos personales sensibles (PII) para resguardo del cosechador
        $trabajador['rut_completo'] = $trabajador['rut'];
        $trabajador['rut'] = self::maskRut($trabajador['rut']);
        $trabajador['telefono'] = self::maskPhone($trabajador['telefono'] ?? null);

        $cosechaModel = new CosechaRegistroModel();
        $faenas = $cosechaModel->select('cosecha_registros.*, f.nombre_fundo')
                               ->join('fundos f', 'f.id_fundo = cosecha_registros.fundo_id')
                               ->where('cosecha_registros.is_active', true)
                               ->where('trabajador_id', $targetTrabajadorId)
                               ->where('fecha >=', $desde)
                               ->where('fecha <=', $hasta)
                               ->orderBy('fecha', 'ASC')
                               ->findAll();

        $totalKilos = 0.0;
        $totalDias  = 0.0;
        $totalBruto = 0.0;
        foreach ($faenas as $f) {
            $totalKilos += (float)$f['kilos'];
            $totalDias  += (float)$f['dias_trabajados'];
            $totalBruto += (float)($f['pago_bruto'] ?? 0.0);
        }

        $data = [
            'titulo'        => 'Comprobante de Kilos Cosechados · ' . $trabajador['nombre_completo'],
            'trabajador'    => $trabajador,
            'faenas'        => $faenas,
            'totalKilos'    => $totalKilos,
            'totalDias'     => $totalDias,
            'totalBruto'    => $totalBruto,
            'liquidoFinal'  => $totalBruto,
            'desde'         => $desde,
            'hasta'         => $hasta,
            'tipoPeriodo'   => $tipoPeriodo,
            'autoDescargar' => $autoDescargar
        ];

        return view('boleta/publica', $data);
    }

    /**
     * Emite el comprobante / boleta oficial de anticipo o vale de dinero para firma.
     *
     * @param int $idAdelanto Identificador único del vale.
     * @return string|ResponseInterface
     */
    public function adelanto(int $idAdelanto)
    {
        $adelantoModel = new AdelantoModel();
        $adelanto = $adelantoModel->select('adelantos.*, 
                                           t.nombre_completo as trabajador_nombre, 
                                           t.rut as trabajador_rut, 
                                           t.telefono as trabajador_telefono,
                                           t.modalidad_habitual,
                                           c.nombre_cuadrilla,
                                           ch.nombre_completo as chofer_nombre,
                                           fur.patente as furgon_patente,
                                           u.nombre as emisor_nombre,
                                           u.username as emisor_username')
                                  ->join('trabajadores t', 't.id_trabajador = adelantos.trabajador_id')
                                  ->join(self::JOIN_CUADRILLAS, 'c.id_cuadrilla = t.cuadrilla_habitual_id', 'left')
                                  ->join(self::JOIN_CHOFERES, 'ch.id_chofer = t.chofer_habitual_id', 'left')
                                  ->join(self::JOIN_FURGONES, self::JOIN_FURGONES_ON, 'left')
                                  ->join('usuarios u', 'u.id_usuario = adelantos.creado_por_usuario_id', 'left')
                                  ->find($idAdelanto);

        if (!$adelanto) {
            return redirect()->to(base_url('/maestros/adelantos'))
                ->with('error', 'Vale de adelanto no encontrado.');
        }

        $monto = (float)$adelanto['monto'];
        $montoPalabras = PayrollEngine::convertirNumeroAPalabras((int)$monto);

        // QR Canónico de verificación del vale
        $fechaFmt = date('d-m-Y', strtotime($adelanto['fecha']));
        $montoFmt = number_format($monto, 0, '', '');
        $qrString = "VALE|#{$adelanto['id_adelanto']}|{$adelanto['trabajador_rut']}|{$adelanto['trabajador_nombre']}|{$fechaFmt}|\${$montoFmt}|{$adelanto['tipo']}";

        $data = [
            'titulo'        => 'Comprobante de Vale de Adelanto · ' . $adelanto['trabajador_nombre'],
            'adelanto'      => $adelanto,
            'montoPalabras' => $montoPalabras,
            'qrString'      => $qrString
        ];

        return view('boleta/adelanto', $data);
    }
}
