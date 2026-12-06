<?php
/**
 * Valida el header "Authorization: Bearer TOKEN".
 * Devuelve el usuario autenticado (id, nombre_de_usuario, foto) o responde 401.
 * El id devuelto es el usuario_id que filtra todas las consultas de contactos.
 */
function requerirAuth(PDO $pdo): array
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === 'authorization') {
                $h = $v;
            }
        }
    }
    if (!preg_match('/^Bearer\s+(\S+)$/i', $h, $m)) {
        error('Token no proporcionado.', 401);
    }

    $st = $pdo->prepare('SELECT id, nombre_de_usuario, foto FROM usuarios
                         WHERE token = :t AND token_expiracion > :ahora');
    $st->execute([':t' => $m[1], ':ahora' => date('Y-m-d H:i:s')]);
    $u = $st->fetch();
    if (!$u) {
        error('Token inválido o expirado.', 401);
    }
    return $u;
}
