<?php
declare(strict_types=1);


function db(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    if (!extension_loaded('pdo_mysql')) {
        throw new RuntimeException('La extensión PDO MySQL no está habilitada en PHP.');
    }

    $localSettingsPath = __DIR__ . '/local.php';
    $localSettings = is_file($localSettingsPath) ? require $localSettingsPath : [];
    if (!is_array($localSettings)) {
        throw new RuntimeException('La configuración local debe devolver un arreglo.');
    }
    $setting = static function (string $name) use ($localSettings) {
        $value = getenv($name);
        return $value === false ? ($localSettings[$name] ?? false) : $value;
    };

    $environmentValue = $setting('APP_ENV');
    $environment = strtolower(trim((string) ($environmentValue === false ? 'development' : $environmentValue)));
    $databaseSettings = [
        'DB_HOST' => $setting('DB_HOST'),
        'DB_NAME' => $setting('DB_NAME'),
        'DB_USER' => $setting('DB_USER'),
        'DB_PASS' => $setting('DB_PASS'),
    ];

    if ($environment === 'production') {
        foreach ($databaseSettings as $name => $value) {
            if (!is_string($value) || trim($value) === '') {
                throw new RuntimeException("Falta configurar {$name} para producción.");
            }
        }
        if (strtolower(trim((string) $databaseSettings['DB_USER'])) === 'root') {
            throw new RuntimeException('Configura un usuario MySQL propio para producción; no uses root.');
        }
    }

    $host = is_string($databaseSettings['DB_HOST']) && $databaseSettings['DB_HOST'] !== ''
        ? $databaseSettings['DB_HOST']
        : '127.0.0.1';
    $database = is_string($databaseSettings['DB_NAME']) && $databaseSettings['DB_NAME'] !== ''
        ? $databaseSettings['DB_NAME']
        : 'explora_hidalgo';
    $username = is_string($databaseSettings['DB_USER']) && $databaseSettings['DB_USER'] !== ''
        ? $databaseSettings['DB_USER']
        : 'root';
    $password = is_string($databaseSettings['DB_PASS']) ? $databaseSettings['DB_PASS'] : '';
    $portValue = $setting('DB_PORT');
    $port = $portValue === false || trim((string) $portValue) === ''
        ? 3306
        : filter_var($portValue, FILTER_VALIDATE_INT);

    if (!is_int($port) || $port < 1 || $port > 65535) {
        throw new RuntimeException('El puerto de base de datos configurado no es válido.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );

    try {
        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $connection;
    } catch (PDOException $exception) {
        error_log('Explora Hidalgo database connection failed: ' . $exception->getMessage());
        throw new RuntimeException('No fue posible conectar con la base de datos.');
    }
}
