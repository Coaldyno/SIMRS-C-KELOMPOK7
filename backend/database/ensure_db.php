<?php

declare(strict_types=1);
use Pdo\Mysql;

require __DIR__.'/../vendor/autoload.php';

$backendDir = dirname(__DIR__);
if (is_file($backendDir.'/.env')) {
    Dotenv\Dotenv::createImmutable($backendDir)->safeLoad();
}

$host = trim((string) ($_ENV['DB_HOST'] ?? '127.0.0.1'));
$port = trim((string) ($_ENV['DB_PORT'] ?? '3306'));
$database = trim((string) ($_ENV['DB_DATABASE'] ?? 'simrs_irj'));
$username = trim((string) ($_ENV['DB_USERNAME'] ?? 'root'));
$password = (string) ($_ENV['DB_PASSWORD'] ?? '');
$modeArg = $argv[1] ?? 'ensure';

$isLocal = in_array($host, ['127.0.0.1', 'localhost', ''], true);

if ($modeArg === 'is-cloud') {
    exit($isLocal ? 1 : 0);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_TIMEOUT => 10,
];

if (! $isLocal && str_contains($host, 'tidbcloud.com')) {
    $caPath = __DIR__.'/certs/cacert.pem';
    if (! is_file($caPath)) {
        @mkdir(dirname($caPath), 0755, true);
        $escapedPath = escapeshellarg($caPath);
        @exec("curl.exe -fsSL https://curl.se/ca/cacert.pem -o {$escapedPath} 2>nul");
    }

    if (is_file($caPath)) {
        if (defined('Pdo\Mysql::ATTR_SSL_CA')) {
            $options[Mysql::ATTR_SSL_CA] = $caPath;
        } else {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        }
    }
}

try {
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
    $pdo = new PDO($dsn, $username, $password, $options);
    $safeDb = str_replace('`', '``', $database);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    echo sprintf("      Terhubung ke %s (%s) — Database [%s] siap.\n", $isLocal ? 'MySQL Lokal' : 'Cloud Database Bersama', $version, $database);
    exit(0);
} catch (Throwable $e) {
    if ($modeArg === 'probe') {
        exit(2);
    }
    fwrite(STDERR, "      Gagal terhubung ke database ({$host}:{$port}): ".$e->getMessage()."\n");
    exit(1);
}
