<?php
declare(strict_types=1);

$localSettingsPath = __DIR__ . '/local.php';
$localSettings = is_file($localSettingsPath) ? require $localSettingsPath : [];
if (!is_array($localSettings)) {
    throw new RuntimeException('La configuración local debe devolver un arreglo.');
}

$baseUrl = getenv('APP_BASE_URL');
if ($baseUrl === false) {
    $baseUrl = (string) ($localSettings['APP_BASE_URL'] ?? '');
}
define('BASE_URL', rtrim($baseUrl, '/'));

$projectRoot = dirname(__DIR__, 2);
$publicRoot = $projectRoot . DIRECTORY_SEPARATOR . 'public';
if (!is_dir($publicRoot)) {
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if (!is_string($documentRoot) || $documentRoot === '' || !is_dir($documentRoot)) {
        throw new RuntimeException('No fue posible determinar la carpeta pública del sitio.');
    }
    $publicRoot = $documentRoot;
}
define('PUBLIC_ROOT', $publicRoot);
