<?php
/**
 * Conexión PDO a MySQL/MariaDB.
 * Las credenciales se leen de config/.env (fuera de public/ y bloqueado por .htaccess).
 */
declare(strict_types=1);

/** Lee un archivo .env sencillo (CLAVE=valor, # comentarios). */
function load_env(string $path): array
{
    $env = [];
    if (!is_readable($path)) {
        return $env;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\"'");
    }
    return $env;
}

/** Devuelve una única instancia de PDO (patrón singleton ligero). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $env = load_env(__DIR__ . '/.env');
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $env['DB_HOST'] ?? '127.0.0.1',
        $env['DB_PORT'] ?? '3306',
        $env['DB_NAME'] ?? 'codice_eclipse',
        $env['DB_CHARSET'] ?? 'utf8mb4'
    );
    try {
        $pdo = new PDO($dsn, $env['DB_USER'] ?? 'root', $env['DB_PASS'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // sentencias preparadas reales
        ]);
    } catch (PDOException $ex) {
        // Nunca se muestran credenciales ni detalles al visitante.
        error_log('[codice] DB connection failed: ' . $ex->getMessage());
        http_response_code(500);
        exit('Database connection error. Check config/.env / Error de conexión a la base de datos. Revise config/.env');
    }
    return $pdo;
}
