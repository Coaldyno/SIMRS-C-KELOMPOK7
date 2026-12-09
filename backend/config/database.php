<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

$resolveCloudSslCa = static function (): ?string {
    $custom = env('MYSQL_ATTR_SSL_CA');
    if (! empty($custom)) {
        return $custom;
    }

    $needsSsl = filter_var(env('DB_SSL', false), FILTER_VALIDATE_BOOLEAN)
        || str_contains((string) env('DB_HOST', ''), 'tidbcloud.com');

    if (! $needsSsl) {
        return null;
    }

    $caPath = base_path('database/certs/cacert.pem');
    if (! is_file($caPath)) {
        @mkdir(dirname($caPath), 0755, true);
        $cmd = PHP_OS_FAMILY === 'Windows'
            ? 'curl.exe -fsSL https://curl.se/ca/cacert.pem -o '.escapeshellarg($caPath).' 2>nul'
            : 'curl -fsSL https://curl.se/ca/cacert.pem -o '.escapeshellarg($caPath).' 2>/dev/null';
        @exec($cmd);
    }

    return is_file($caPath) ? $caPath : null;
};

return [
    'default' => env('DB_CONNECTION', 'sqlite'),

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'simrs_irj'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => $resolveCloudSslCa(),
            ]) : [],
        ],
    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    'redis' => [
        'client' => env('REDIS_CLIENT', 'phpredis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'simrs')).'-db-'),
        ],
        'default' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
    ],
];
