<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$user = requerirAuth($pdo);

$pdo->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = :id')
    ->execute([':id' => $user['id']]);

responder(['success' => true, 'message' => 'Sesión cerrada correctamente']);
