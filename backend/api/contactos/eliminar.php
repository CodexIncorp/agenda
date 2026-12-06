<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$user = requerirAuth($pdo);
$in   = entradaJson();
$id   = (int)($in['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    error('El id del contacto es obligatorio.');
}

$st = $pdo->prepare('SELECT foto FROM contactos WHERE id = :id AND usuario_id = :uid');
$st->execute([':id' => $id, ':uid' => $user['id']]);
$c = $st->fetch();
if (!$c) {
    error('Contacto no encontrado.', 404);
}

$pdo->prepare('DELETE FROM contactos WHERE id = :id AND usuario_id = :uid')
    ->execute([':id' => $id, ':uid' => $user['id']]);
borrarImagen($c['foto'], 'contactos');

responder(['success' => true, 'message' => 'Contacto eliminado correctamente']);
