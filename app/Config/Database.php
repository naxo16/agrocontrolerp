<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * The directory that holds the Migrations and Seeds directories.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Lets you choose which connection group to use if no other is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * The default database connection.
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => 'postgres',
        'password'     => 'postgres',
        'database'     => 'agricola_erp',
        'DBDriver'     => 'Postgre',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8',
        'dbcollat'     => 'utf8_general_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 5433,
        'schema'       => 'public',
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * This database connection is used when running PHPUnit database tests.
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => 'postgres',
        'password'    => '',
        'database'    => 'agricola_erp_tests',
        'DBDriver'    => 'Postgre',
        'DBPrefix'    => '',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => 'utf8_general_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 5432,
        'schema'      => 'public',
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        $this->loadEnvOverrides();
        $this->applyDockerDefaults();

        // Autodetección de red: si el host es 'db' (Docker) pero se ejecuta en la máquina anfitriona nativa, fallback a 127.0.0.1
        if (!$this->isDockerEnvironment()) {
            if (($this->default['hostname'] ?? '') === 'db') {
                $this->default['hostname'] = '127.0.0.1';
            }
            if (($this->tests['hostname'] ?? '') === 'db') {
                $this->tests['hostname'] = '127.0.0.1';
            }
        }

        if (empty($this->tests['password'])) {
            $this->tests['password'] = $this->default['password'];
        }
    }

    /**
     * Carga variables de entorno definidas para la conexión 'default'.
     */
    private function loadEnvOverrides(): void
    {
        $keys = [
            'hostname' => 'database.default.hostname',
            'username' => 'database.default.username',
            'database' => 'database.default.database',
            'schema'   => 'database.default.schema',
            'DBDriver' => 'database.default.DBDriver',
        ];

        foreach ($keys as $property => $envKey) {
            $val = env($envKey);
            if ($val !== null && $val !== '') {
                $this->default[$property] = (string)$val;
            }
        }

        $envPort = env('database.default.port');
        if ($envPort !== null && $envPort !== '') {
            $this->default['port'] = (int)$envPort;
        }

        $envPassword = env('database.default.password');
        if ($envPassword !== null && $envPassword !== '') {
            $this->default['password'] = (string)$envPassword;
        }
    }

    /**
     * Aplica valores por defecto si se ejecuta dentro de un contenedor Docker.
     */
    private function applyDockerDefaults(): void
    {
        if (!$this->isDockerEnvironment()) {
            return;
        }

        $this->default['hostname'] = getenv('database.default.hostname') ?: (env('database.default.hostname') ?: 'db');
        $this->default['database'] = getenv('database.default.database') ?: (env('database.default.database') ?: 'agricola_erp');
        $this->default['username'] = getenv('database.default.username') ?: (env('database.default.username') ?: 'postgres');

        $envDockerPass = getenv('database.default.password') ?: (getenv('POSTGRES_PASSWORD') ?: env('database.default.password'));
        if ($envDockerPass !== null && $envDockerPass !== '') {
            $this->default['password'] = (string)$envDockerPass;
        }
    }

    private function isDockerEnvironment(): bool
    {
        return file_exists('/.dockerenv')
            || file_exists('/run/.containerenv')
            || (is_dir('/var/www/html') && PHP_OS_FAMILY === 'Linux');
    }
}
