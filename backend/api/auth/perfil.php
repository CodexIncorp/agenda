<?php
require __DIR__ . '/../config/cors.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';
require __DIR__ . '/../config/auth.php';

exigirMetodo('GET');

$user = requerirAuth($pdo);

responder(['success' => true, 'data' => formatearUsuario($user)]);
