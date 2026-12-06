<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$user = requerirAuth($pdo);
$id   = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    error('El id del contacto es obligatorio.');
}

// El contacto debe existir Y pertenecer al usuario autenticado.
$st = $pdo->prepare('SELECT * FROM contactos WHERE id = :id AND usuario_id = :uid');
$st->execute([':id' => $id, ':uid' => $user['id']]);
$actual = $st->fetch();
if (!$actual) {
    error('Contacto no encontrado.', 404);
}

$d         = datosContacto($actual);
$fotoNueva = guardarImagen('foto', 'contactos');   // opcional: si no llega, conserva la anterior

try {
    $pdo->prepare('UPDATE contactos
                   SET nombre = :nombre, apellido = :apellido, telefono = :telefono, email = :email,
                       direccion = :direccion, notas = :notas, foto = :foto
                   WHERE id = :id AND usuario_id = :uid')
        ->execute([
            ':nombre'    => $d['nombre'],
            ':apellido'  => $d['apellido'],
            ':telefono'  => $d['telefono'],
            ':email'     => $d['email'],
            ':direccion' => $d['direccion'],
            ':notas'     => $d['notas'],
            ':foto'      => $fotoNueva ?? $actual['foto'],
            ':id'        => $id,
            ':uid'       => $user['id'],
        ]);
} catch (Throwable $e) {
    borrarImagen($fotoNueva, 'contactos');
    throw $e;
}

if ($fotoNueva !== null) {
    borrarImagen($actual['foto'], 'contactos');
}

responder([
    'success' => true,
    'message' => 'Contacto actualizado correctamente',
    'data'    => formatearContacto($d + ['id' => $id, 'foto' => $fotoNueva ?? $actual['foto']]),
]);
