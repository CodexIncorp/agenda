<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$user = requerirAuth($pdo);
$id   = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    error('El id del contacto es obligatorio.');
}

// El filtro por usuario_id garantiza el aislamiento de datos entre usuarios.
$st = $pdo->prepare('SELECT * FROM contactos WHERE id = :id AND usuario_id = :uid');
$st->execute([':id' => $id, ':uid' => $user['id']]);
$c = $st->fetch();
if (!$c) {
    error('Contacto no encontrado.', 404);
}

responder(['success' => true, 'data' => formatearContacto($c)]);
