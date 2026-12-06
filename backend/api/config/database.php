<?php

declare(strict_types=1);

$cred = require __DIR__ . '/credenciales.php';

// Fecha/hora consistente en toda la API (token y expiración se comparan desde PHP).
date_default_timezone_set('UTC');

// Nunca mostrar errores técnicos al usuario: se registran en el log del servidor.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $e): void {
    error_log('[Agenda] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor.']);
});

if ($cred['driver'] === 'pgsql') {
    $dsn = "pgsql:host={$cred['host']};port={$cred['port']};dbname={$cred['dbname']}";
} else {
    $dsn = "mysql:host={$cred['host']};port={$cred['port']};dbname={$cred['dbname']};charset=utf8mb4";
}

$pdo = new PDO($dsn, $cred['user'], $cred['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statements reales
]);

/** ID del último INSERT, válido en MySQL y PostgreSQL. */
function lastId(PDO $pdo, string $tabla): int
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
        ? (int)$pdo->lastInsertId($tabla . '_id_seq')
        : (int)$pdo->lastInsertId();
}
