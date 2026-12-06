<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$user    = requerirAuth($pdo);
$usuario = campo('nombre_de_usuario', 50, true);
$pass    = (string)($_POST['password'] ?? '');   // opcional

if (mb_strlen($usuario) < 3) {
    error('El nombre de usuario debe tener al menos 3 caracteres.');
}
if ($pass !== '' && strlen($pass) < 6) {
    error('La contraseña debe tener al menos 6 caracteres.');
}

$st = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = :u AND id <> :id');
$st->execute([':u' => $usuario, ':id' => $user['id']]);
if ($st->fetch()) {
    error('El nombre de usuario ya está en uso.', 409);
}

$fotoNueva = guardarImagen('foto', 'usuarios');   // opcional

$set    = ['nombre_de_usuario = :u'];
$params = [':u' => $usuario, ':id' => $user['id']];
if ($pass !== '') {
    $set[] = 'password = :p';
    $params[':p'] = password_hash($pass, PASSWORD_DEFAULT);
}
if ($fotoNueva !== null) {
    $set[] = 'foto = :f';
    $params[':f'] = $fotoNueva;
}

try {
    $pdo->prepare('UPDATE usuarios SET ' . implode(', ', $set) . ' WHERE id = :id')->execute($params);
} catch (PDOException $e) {
    borrarImagen($fotoNueva, 'usuarios');
    if (in_array((string)$e->getCode(), ['23000', '23505'], true)) {
        error('El nombre de usuario ya está en uso.', 409);
    }
    throw $e;
}

if ($fotoNueva !== null) {
    borrarImagen($user['foto'], 'usuarios');   // elimina la foto anterior
}

$st = $pdo->prepare('SELECT id, nombre_de_usuario, foto FROM usuarios WHERE id = :id');
$st->execute([':id' => $user['id']]);

responder([
    'success' => true,
    'message' => 'Perfil actualizado correctamente',
    'usuario' => formatearUsuario($st->fetch()),
]);
