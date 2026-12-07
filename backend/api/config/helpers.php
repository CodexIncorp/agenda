<?php
// Requiere PHP 8.1+ (tipo de retorno "never").

const MAX_IMAGEN_BYTES = 2 * 1024 * 1024;   // 2 MB

/* ---------- Respuestas ---------- */

function responder(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function error(string $mensaje, int $codigo = 400): never
{
    responder(['success' => false, 'message' => $mensaje], $codigo);
}

/* ---------- Entrada ---------- */

/** Valida el método HTTP y detecta envíos que excedieron post_max_size. */
function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        error('Método no permitido.', 405);
    }
    if ($metodo === 'POST') {
        $tipo  = $_SERVER['CONTENT_TYPE'] ?? '';
        $largo = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if (stripos($tipo, 'multipart/form-data') === 0 && $largo > 0 && empty($_POST) && empty($_FILES)) {
            error('El envío excede el tamaño máximo permitido por el servidor.', 413);
        }
    }
}

function entradaJson(): array
{
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

/**
 * Lee un campo de texto de $_POST: elimina etiquetas HTML/PHP (sanitización),
 * lo recorta, valida longitud y devuelve null si viene vacío.
 * La contraseña NO pasa por aquí: se lee tal cual para no alterarla.
 */
function campo(string $nombre, int $max, bool $obligatorio = false): ?string
{
    $v = $_POST[$nombre] ?? '';
    if (!is_string($v)) {
        error("El campo $nombre no es válido.");
    }
    $v = trim(strip_tags($v));
    if ($v === '') {
        if ($obligatorio) {
            error("El campo $nombre es obligatorio.");
        }
        return null;
    }
    if (mb_strlen($v) > $max) {
        error("El campo $nombre no puede superar $max caracteres.");
    }
    return $v;
}

/**
 * Lee y valida los datos de un contacto.
 * Si se pasa $actual (edición), los campos opcionales que NO vengan en la petición conservan su valor.
 */
function datosContacto(array $actual = []): array
{
    $opcional = function (string $c, int $max) use ($actual): ?string {
        if ($actual && !array_key_exists($c, $_POST)) {
            return $actual[$c] ?? null;
        }
        return campo($c, $max);
    };

    $d = [
        'nombre'    => campo('nombre', 100, true),
        'apellido'  => $opcional('apellido', 100),
        'telefono'  => campo('telefono', 20, true),
        'email'     => $opcional('email', 120),
        'direccion' => $opcional('direccion', 255),
        'notas'     => $opcional('notas', 65000),
    ];

    if (!preg_match('/^[0-9+()\-\s.]+$/', $d['telefono'])) {
        error('El teléfono solo puede contener números, espacios y los símbolos + - ( ) .');
    }
    if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        error('El correo electrónico no es válido.');
    }
    return $d;
}

/* ---------- Imágenes ---------- */

/** URL pública base de /api (respeta proxies que terminan HTTPS). */
function urlBase(): string
{
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $https = stripos($proto, 'https') === 0 || ($_SERVER['HTTPS'] ?? '') === 'on';
    $dir   = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));   // /api
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim($dir, '/');
}

function urlFoto(?string $archivo, string $carpeta): string
{
    return $archivo ? urlBase() . "/uploads/$carpeta/" . $archivo : '';
}

function hayImagen(string $campo): bool
{
    return !empty($_FILES[$campo]) && ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/** Valida y guarda una imagen. Devuelve el nombre del archivo, o null si no se envió ninguna. */
function guardarImagen(string $campo, string $carpeta): ?string
{
    if (!hayImagen($campo)) {
        return null;
    }
    $f = $_FILES[$campo];
    if (!is_int($f['error'])) {
        error('Envío de imagen no válido.');
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        error('La imagen supera el tamaño permitido (2 MB).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        error('Error al subir la imagen.');
    }
    if ($f['size'] > MAX_IMAGEN_BYTES) {
        error('La imagen supera el tamaño permitido (2 MB).');
    }

    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($permitidos[$mime]) || @getimagesize($f['tmp_name']) === false) {
        error('Formato no permitido (solo JPG, PNG o WEBP).');
    }

    $dir = __DIR__ . "/../uploads/$carpeta";
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$nombre")) {
        error('No se pudo guardar la imagen.', 500);
    }
    return $nombre;
}

function borrarImagen(?string $archivo, string $carpeta): void
{
    if (!$archivo) {
        return;
    }
    $ruta = __DIR__ . "/../uploads/$carpeta/" . basename($archivo);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

/* ---------- Formato de salida ---------- */

function formatearContacto(array $c): array
{
    return [
        'id'        => (int)$c['id'],
        'nombre'    => $c['nombre'] ?? '',
        'apellido'  => $c['apellido'] ?? '',
        'telefono'  => $c['telefono'] ?? '',
        'email'     => $c['email'] ?? '',
        'direccion' => $c['direccion'] ?? '',
        'notas'     => $c['notas'] ?? '',
        'foto'      => urlFoto($c['foto'] ?? null, 'contactos'),
    ];
}

function formatearUsuario(array $u): array
{
    return [
        'id'                => (int)$u['id'],
        'nombre_de_usuario' => $u['nombre_de_usuario'],
        'foto'              => urlFoto($u['foto'] ?? null, 'usuarios'),
    ];
}
