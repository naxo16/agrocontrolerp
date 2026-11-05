<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\UsuarioModel;
use App\Models\AuditoriaLogModel;

/**
 * Comando de Inicialización Segura (Bootstrap) de Cuentas Iniciales
 * 
 * Implementa la creación idempotente y segura de:
 * 1. admin (ADMIN_TECNICO)
 * 2. julio (GESTOR_OPERATIVO - Privilegios elevados)
 * 3. lucia (OPERARIO - Personal de terreno: agregar, buscar, imprimir y sumar kilos)
 * 
 * Genera contraseñas temporales aleatorias de alta entropía, marca debe_cambiar_password = true
 * y no sobrescribe contraseñas existentes en arranques posteriores.
 */
class AuthBootstrap extends BaseCommand
{
    protected $group       = 'Seguridad';
    protected $name        = 'auth:bootstrap';
    protected $description = 'Inicializa de forma segura e idempotente las cuentas admin, julio y lucia.';

    public function run(array $params)
    {
        $appTitle = function_exists('brand_name') ? mb_strtoupper(brand_name()) : 'SISTEMA ERP';
        CLI::write("==================================================", 'green');
        CLI::write("  {$appTitle} - INICIALIZACIÓN DE CUENTAS", 'green');
        CLI::write("==================================================", 'green');

        $usuarioModel = new UsuarioModel();

        $cuentasConfig = [
            [
                'username' => 'admin',
                'email'    => 'admin@ejemplo.com',
                'nombre'   => 'Administrador Técnico',
                'rol'      => 'ADMIN_TECNICO',
                'entropy'  => 16 // Longitud alta para el administrador
            ],
            [
                'username' => 'julio',
                'email'    => 'julio@ejemplo.com',
                'nombre'   => 'Julio Hernández (Gestor Operativo)',
                'rol'      => 'GESTOR_OPERATIVO',
                'entropy'  => 12
            ],
            [
                'username' => 'lucia',
                'email'    => 'lucia@ejemplo.com',
                'nombre'   => 'Lucía Rodríguez (Operadora Terreno)',
                'rol'      => 'OPERARIO',
                'entropy'  => 12
            ]
        ];

        $creadas = [];
        $omitidas = [];

        foreach ($cuentasConfig as $cfg) {
            // Verificar existencia previa por email o username
            $existente = $usuarioModel->groupStart()
                                     ->where('email', $cfg['email'])
                                     ->orWhere('username', $cfg['username'])
                                     ->groupEnd()
                                     ->first();

            // Caso especial de migración: buscar 'alejo' para reemplazarlo por 'julio'
            if (!$existente && $cfg['username'] === 'julio') {
                $existente = $usuarioModel->where('username', 'alejo')->orWhere('email', 'alejo@ejemplo.com')->first();
            }

            if ($existente) {
                // Si el rol o username difiere, sincronizarlo sin tocar la contraseña
                if ($existente['rol'] !== $cfg['rol'] || $existente['username'] !== $cfg['username']) {
                    $usuarioModel->update($existente['id_usuario'], [
                        'rol'      => $cfg['rol'],
                        'username' => $cfg['username'],
                        'email'    => $cfg['email'],
                        'nombre'   => $cfg['nombre']
                    ]);
                    AuditoriaLogModel::log('usuarios', (int)$existente['id_usuario'], 'UPDATE', 
                        ['rol' => $existente['rol'], 'username' => $existente['username']], 
                        ['rol' => $cfg['rol'], 'username' => $cfg['username']], 
                        null
                    );
                }
                $omitidas[] = "{$cfg['username']} ({$cfg['email']}) -> Ya existe en el sistema. Rol: {$cfg['rol']}. Contraseña preservada.";
                continue;
            }

            // Generar contraseña temporal criptográficamente aleatoria
            $passwordTemp = self::generarPasswordSegura($cfg['entropy']);
            $passwordHash = password_hash($passwordTemp, PASSWORD_BCRYPT, ['cost' => 12]);

            $payload = [
                'username'              => $cfg['username'],
                'email'                 => $cfg['email'],
                'nombre'                => $cfg['nombre'],
                'password_hash'         => $passwordHash,
                'rol'                   => $cfg['rol'],
                'is_active'             => true,
                'debe_cambiar_password' => true,
                'intentos_fallidos'     => 0
            ];

            $inserted = $usuarioModel->insert($payload);
            if (!$inserted) {
                CLI::error("Error al insertar {$cfg['username']}: " . json_encode($usuarioModel->errors()));
                continue;
            }
            $newId = (int)$usuarioModel->getInsertID();

            // Registrar en auditoría de seguridad
            AuditoriaLogModel::log('usuarios', $newId, 'INSERT', null, [
                'username' => $cfg['username'],
                'email'    => $cfg['email'],
                'rol'      => $cfg['rol']
            ], null);

            $creadas[] = [
                'usuario'      => $cfg['username'],
                'email'        => $cfg['email'],
                'rol'          => $cfg['rol'],
                'passwordTemp' => $passwordTemp
            ];
        }

        if (!empty($omitidas)) {
            CLI::newLine();
            CLI::write("Cuentas existentes (sin cambios de clave):", 'yellow');
            foreach ($omitidas as $om) {
                CLI::write("  - " . $om, 'light_gray');
            }
        }

        if (!empty($creadas)) {
            CLI::newLine();
            CLI::write("==================================================", 'yellow');
            CLI::write("  CREDENCIALES TEMPORALES GENERADAS (MOSTRAR UNA SOLA VEZ)", 'yellow');
            CLI::write("==================================================", 'yellow');
            CLI::write("IMPORTANTE: Estas contraseñas son temporales y se exigirá", 'white');
            CLI::write("cambio obligatorio en el primer inicio de sesión.", 'white');
            CLI::newLine();

            $logFileContent = "# CREDENCIALES DE BOOTSTRAP GENERADAS: " . date('Y-m-d H:i:s') . "\n";
            $logFileContent .= "# ESTE ARCHIVO NO DEBE VERSIONARSE EN GIT\n\n";

            foreach ($creadas as $c) {
                CLI::write("  Usuario:   " . $c['usuario'], 'cyan');
                CLI::write("  Email:     " . $c['email'], 'cyan');
                CLI::write("  Rol:       " . $c['rol'], 'cyan');
                CLI::write("  Clave Temp: " . $c['passwordTemp'], 'red');
                CLI::write("  ------------------------------------------------", 'dark_gray');

                $logFileContent .= "Usuario: {$c['usuario']}\nEmail: {$c['email']}\nRol: {$c['rol']}\nClave Temp: {$c['passwordTemp']}\n\n";
            }

            // Guardar copia local en un archivo ignorado por git para que el operador técnico la consulte
            $credPath = WRITEPATH . 'bootstrap_credentials.txt';
            file_put_contents($credPath, $logFileContent);
            CLI::write("Copia segura generada en: {$credPath}", 'green');
            CLI::write("Elimine este archivo una vez distribuidas las claves.", 'yellow');
        } else {
            CLI::newLine();
            CLI::write("Todas las cuentas requeridas ya se encontraban creadas. No se generaron nuevas claves.", 'green');
        }

        CLI::newLine();
        CLI::write("Proceso de inicialización finalizado.", 'green');
    }

    /**
     * Genera una cadena aleatoria de alta entropía con letras, números y símbolos.
     */
    public static function generarPasswordSegura(int $longitud = 12): string
    {
        $letras = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numeros = '0123456789';
        $simbolos = '!@#$%&*';

        $pass = '';
        $pass .= $letras[random_int(0, strlen($letras) - 1)];
        $pass .= $numeros[random_int(0, strlen($numeros) - 1)];
        $pass .= $simbolos[random_int(0, strlen($simbolos) - 1)];

        $todos = $letras . $numeros . $simbolos;
        for ($i = 3; $i < $longitud; $i++) {
            $pass .= $todos[random_int(0, strlen($todos) - 1)];
        }

        return str_shuffle($pass);
    }
}
