<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$user = requerirAuth($pdo);
$d    = datosContacto();

if (!hayImagen('foto')) {
    error('La foto del contacto es obligatoria.');
}
$foto = guardarImagen('foto', 'contactos');

try {
    $pdo->prepare('INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
                   VALUES (:uid, :nombre, :apellido, :telefono, :email, :direccion, :notas, :foto)')
        ->execute([
            ':uid'       => $user['id'],
            ':nombre'    => $d['nombre'],
            ':apellido'  => $d['apellido'],
            ':telefono'  => $d['telefono'],
            ':email'     => $d['email'],
            ':direccion' => $d['direccion'],
            ':notas'     => $d['notas'],
            ':foto'      => $foto,
        ]);
} catch (Throwable $e) {
    borrarImagen($foto, 'contactos');
    throw $e;
}

$id = lastId($pdo, 'contactos');

responder([
    'success' => true,
    'message' => 'Contacto creado correctamente',
    'data'    => formatearContacto($d + ['id' => $id, 'foto' => $foto]),
], 201);
