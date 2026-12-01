<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

requerirAdministrador();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit;
}

try {
    $stmt = db()->prepare(
        'SELECT adjunto_ruta, adjunto_nombre, adjunto_mime
         FROM mensajes_contacto WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $id]);
    $adjunto = $stmt->fetch();
} catch (Throwable $exception) {
    error_log('Explora Hidalgo contact attachment lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit;
}

$mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
if (
    $adjunto === false
    || !is_string($adjunto['adjunto_ruta'])
    || !in_array($adjunto['adjunto_mime'], $mimesPermitidos, true)
) {
    http_response_code(404);
    exit;
}

$directorio = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'contact');
$archivo = realpath(
    dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'contact'
    . DIRECTORY_SEPARATOR . basename($adjunto['adjunto_ruta'])
);
if ($directorio === false || $archivo === false || dirname($archivo) !== $directorio || !is_file($archivo)) {
    http_response_code(404);
    exit;
}

$nombre = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $adjunto['adjunto_nombre']) ?: 'imagen';
header('Content-Type: ' . $adjunto['adjunto_mime']);
header('Content-Length: ' . (string) filesize($archivo));
header('Content-Disposition: inline; filename="' . $nombre . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($archivo);
