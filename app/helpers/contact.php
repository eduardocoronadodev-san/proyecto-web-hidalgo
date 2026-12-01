<?php
declare(strict_types=1);

function guardarAdjuntoContacto(array $archivo): ?array
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo recibir la imagen. Intenta seleccionarla nuevamente.');
    }

    $temporal = (string) ($archivo['tmp_name'] ?? '');
    $tamano = (int) ($archivo['size'] ?? 0);
    if (!is_uploaded_file($temporal)) {
        throw new RuntimeException('El archivo adjunto no es una carga válida.');
    }
    if ($tamano < 1 || $tamano > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen debe pesar como máximo 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($temporal);
    $extensiones = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mime) || !isset($extensiones[$mime]) || @getimagesize($temporal) === false) {
        throw new RuntimeException('Adjunta una imagen JPG, PNG o WEBP válida.');
    }

    $directorio = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'contact';
    if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
        throw new RuntimeException('No fue posible guardar la imagen adjunta.');
    }

    $nombre = bin2hex(random_bytes(24)) . '.' . $extensiones[$mime];
    if (!move_uploaded_file($temporal, $directorio . DIRECTORY_SEPARATOR . $nombre)) {
        throw new RuntimeException('No fue posible guardar la imagen adjunta.');
    }

    return [
        'path' => $nombre,
        'mime' => $mime,
        'name' => basename((string) ($archivo['name'] ?? 'imagen')),
        'size' => $tamano,
    ];
}
