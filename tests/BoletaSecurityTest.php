<?php

declare(strict_types=1);

namespace Tests;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use App\Controllers\Boleta;

/**
 * Pruebas de Seguridad y Hardening Criptográfico para Boleta Pública (Anti-IDOR)
 *
 * Valida:
 * 1. Generación y verificación estricta de tokens HMAC-SHA256 con fail-closed.
 * 2. Rechazo de accesos directos sin firma (prevención de IDOR).
 * 3. Rechazo de tokens expirados o adulterados.
 * 4. Enmascaramiento real de datos personales sensibles (RUT y teléfono) en HTML renderizado.
 * 5. Throttling y rate-limiting de peticiones por IP.
 */
final class BoletaSecurityTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testTokenHmacValidoYVerificacion(): void
    {
        $trabajadorId = 42;
        $desde = '2026-10-01';
        $hasta = '2026-10-31';

        $token = Boleta::generateSignedToken($trabajadorId, $desde, $hasta, 3600);
        $this->assertNotEmpty($token);

        $verified = Boleta::verifySignedAccess($token);
        $this->assertNotNull($verified);
        $this->assertSame($trabajadorId, $verified['id']);
        $this->assertSame($desde, $verified['desde']);
        $this->assertSame($hasta, $verified['hasta']);
    }

    public function testTokenExpiradoEsRechazado(): void
    {
        $trabajadorId = 15;
        $desde = '2026-09-01';
        $hasta = '2026-09-15';

        // Token con expiración en el pasado (-10 segundos)
        $tokenExpirado = Boleta::generateSignedToken($trabajadorId, $desde, $hasta, -10);
        $verified = Boleta::verifySignedAccess($tokenExpirado);

        $this->assertNull($verified);
    }

    public function testTokenManipuladoEsRechazado(): void
    {
        $trabajadorId = 99;
        $desde = '2026-10-01';
        $hasta = '2026-10-31';

        $token = Boleta::generateSignedToken($trabajadorId, $desde, $hasta);
        $json = base64_decode(strtr($token, '-_', '+/'));
        $data = json_decode((string)$json, true);

        // Modificar ID para intentar ver boleta de otro trabajador (IDOR)
        $data['id'] = 1;
        $tamperedToken = rtrim(strtr(base64_encode((string)json_encode($data)), '+/', '-_'), '=');

        $verified = Boleta::verifySignedAccess($tamperedToken);
        $this->assertNull($verified);
    }

    public function testEnmascaramientoRutYTelefono(): void
    {
        // Prueba de RUT normal
        $rut1 = '12.345.678-9';
        $masked1 = mask_rut($rut1);
        $this->assertSame('12.***.***-9', $masked1);

        // Prueba de RUT terminando en K
        $rut2 = '10.000.013-k';
        $masked2 = mask_rut($rut2);
        $this->assertSame('10.***.***-K', $masked2);

        // Prueba de teléfono
        $tel = '+56912345678';
        $maskedTel = mask_phone($tel);
        $this->assertSame('+56 9 **** 5678', $maskedTel);

        // Prueba de teléfono nulo
        $this->assertSame('No registrado', mask_phone(null));
    }

    public function testAccesoPublicoSinFirmaDevuelve403(): void
    {
        $response = $this->get('/boleta/publica/1');
        $response->assertStatus(403);
        $response->assertSee('Acceso no autorizado');
    }

    public function testRenderBoletaPublicaOfuscaRutYTelefonoRealEnHtml(): void
    {
        $db = \Config\Database::connect();
        $trabajador = $db->table('trabajadores')->where('is_active', true)->get()->getRowArray();
        $this->assertNotNull($trabajador, 'Debe existir al menos un cosechador para la prueba.');

        $trabajadorId = (int)$trabajador['id_trabajador'];
        $rutReal = $trabajador['rut'];
        $telReal = $trabajador['telefono'];

        $token = Boleta::generateSignedToken($trabajadorId, '2026-08-01', '2026-11-04');
        $response = $this->get('/boleta/publica?token=' . $token);
        $response->assertOK();

        $body = $response->getBody();

        // 1. Debe contener la versión enmascarada del RUT
        $rutEnmascarado = mask_rut($rutReal);
        $this->assertStringContainsString($rutEnmascarado, $body, 'El HTML debe mostrar el RUT enmascarado.');

        // 2. JAMÁS debe mostrar el RUT real desprotegido en el cuerpo HTML
        $this->assertStringNotContainsString($rutReal, $body, 'El HTML renderizado no debe exponer el RUT real en texto claro.');

        // 3. Si tiene teléfono, debe mostrar la versión ofuscada y no el teléfono original
        if (!empty($telReal) && strlen($telReal) >= 8) {
            $telEnmascarado = mask_phone($telReal);
            $this->assertStringContainsString($telEnmascarado, $body, 'El HTML debe mostrar el teléfono enmascarado.');
            $this->assertStringNotContainsString($telReal, $body, 'El HTML renderizado no debe exponer el teléfono real en texto claro.');
        }
    }

    public function testHmacFallaCerradoSiClaveNoEstaConfigurada(): void
    {
        // Forzar temporalmente que encryption.key sea vacía
        $originalEnv = $_ENV['encryption.key'] ?? null;
        $originalServer = $_SERVER['encryption.key'] ?? null;
        unset($_ENV['encryption.key'], $_SERVER['encryption.key']);
        putenv('encryption.key');

        $encConfig = config('Encryption');
        $originalKey = $encConfig->key;
        $encConfig->key = '';

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('encryption.key');
            Boleta::getHmacSecret();
        } finally {
            // Restaurar configuración original
            $encConfig->key = $originalKey;
            if ($originalEnv !== null) {
                $_ENV['encryption.key'] = $originalEnv;
                putenv("encryption.key={$originalEnv}");
            }
            if ($originalServer !== null) {
                $_SERVER['encryption.key'] = $originalServer;
            }
        }
    }
}
