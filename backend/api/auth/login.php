<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Método no permitido.', 405);

$in = entradaJson();
$usuario = trim($in['nombre_de_usuario'] ?? '');
$pass    = $in['password'] ?? '';
if ($usuario === '' || $pass === '') error('Usuario o clave incorrectos.', 401);

$st = $pdo->prepare('SELECT * FROM usuarios WHERE nombre_de_usuario = :u');
$st->execute([':u' => $usuario]);
$u = $st->fetch();

if (!$u || !password_verify($pass, $u['password'])) error('Usuario o clave incorrectos.', 401);

$token = bin2hex(random_bytes(32));
$pdo->prepare('UPDATE usuarios SET token = :t, token_expiracion = :e WHERE id = :id')
    ->execute([':t' => $token, ':e' => date('Y-m-d H:i:s', time() + 86400), ':id' => $u['id']]);

responder([
    'success' => true,
    'message' => 'Inicio de sesión exitoso',
    'token'   => $token,
    'usuario' => [
        'id' => (int)$u['id'],
        'nombre_de_usuario' => $u['nombre_de_usuario'],
        'foto' => urlFoto($u['foto'], 'usuarios'),
    ],
]);
