<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';

exigirMetodo('POST');

$usuario = campo('nombre_de_usuario', 50, true);
$pass    = (string)($_POST['password'] ?? '');

if (mb_strlen($usuario) < 3) {
    error('El nombre de usuario debe tener al menos 3 caracteres.');
}
if (strlen($pass) < 6) {
    error('La contraseña debe tener al menos 6 caracteres.');
}

$st = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = :u');
$st->execute([':u' => $usuario]);
if ($st->fetch()) {
    error('El nombre de usuario ya está en uso.', 409);
}

$foto = guardarImagen('foto', 'usuarios');   // opcional

try {
    $pdo->prepare('INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (:u, :p, :f)')
        ->execute([':u' => $usuario, ':p' => password_hash($pass, PASSWORD_DEFAULT), ':f' => $foto]);
} catch (PDOException $e) {
    borrarImagen($foto, 'usuarios');
    // 23000 = MySQL, 23505 = PostgreSQL (clave única duplicada por una carrera)
    if (in_array((string)$e->getCode(), ['23000', '23505'], true)) {
        error('El nombre de usuario ya está en uso.', 409);
    }
    throw $e;
}

responder(['success' => true, 'message' => 'Usuario registrado correctamente'], 201);
