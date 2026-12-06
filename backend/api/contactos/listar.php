<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$user = requerirAuth($pdo);

$st = $pdo->prepare('SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
                     FROM contactos WHERE usuario_id = :uid ORDER BY nombre, apellido, id');
$st->execute([':uid' => $user['id']]);

responder(['success' => true, 'data' => array_map('formatearContacto', $st->fetchAll())]);
