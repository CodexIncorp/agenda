<?php
function responder(array $datos, int $codigo = 200): never {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
function error(string $mensaje, int $codigo = 400): never {
    responder(['success' => false, 'message' => $mensaje], $codigo);
}
function entradaJson(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}
/** URL pública base de /api (respeta el proxy de Render). */
function urlBase(): string {
    $https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
          || ($_SERVER['HTTPS'] ?? '') === 'on';
    $dir = dirname(dirname($_SERVER['SCRIPT_NAME']));   // /api
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir;
}
function urlFoto(?string $archivo, string $carpeta): string {
    return $archivo ? urlBase() . "/uploads/$carpeta/" . $archivo : '';
}
/** Valida y guarda una imagen. Devuelve el nombre de archivo o null si no hay. */
function guardarImagen(string $campo, string $carpeta): ?string {
    if (empty($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$campo];
    if ($f['error'] !== UPLOAD_ERR_OK) error('Error al subir la imagen.');
    if ($f['size'] > 5 * 1024 * 1024) error('La imagen supera 5 MB.');
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($permitidos[$mime])) error('Formato no permitido (solo JPG, PNG o WEBP).');
    $nombre = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/../uploads/$carpeta/$nombre"))
        error('No se pudo guardar la imagen.', 500);
    return $nombre;
}
