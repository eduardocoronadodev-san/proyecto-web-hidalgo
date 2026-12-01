<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$email = mb_strtolower(trim((string) (getenv('ADMIN_EMAIL') ?: '')), 'UTF-8');
$nombre = trim((string) (getenv('ADMIN_NAME') ?: ''));
$password = (string) (getenv('ADMIN_PASSWORD') ?: '');

if ($email === '' || $nombre === '' || $password === '') {
    fwrite(STDERR, "Configura ADMIN_EMAIL, ADMIN_NAME y ADMIN_PASSWORD.\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "ADMIN_EMAIL no es válido.\n");
    exit(1);
}

if (strlen($password) < 10) {
    fwrite(STDERR, "ADMIN_PASSWORD debe tener al menos 10 caracteres.\n");
    exit(1);
}

try {
    $pdo = db();
    $rol = $pdo->query(
        'SELECT id FROM roles WHERE nombre = "administrador" LIMIT 1'
    )->fetch();

    if ($rol === false) {
        throw new RuntimeException('No existe el rol administrador.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
         VALUES (:rol_id, :nombre, :email, :password_hash, 1)
         ON DUPLICATE KEY UPDATE
            rol_id = VALUES(rol_id),
            nombre = VALUES(nombre),
            password_hash = VALUES(password_hash),
            activo = 1'
    );
    $stmt->execute([
        'rol_id' => (int) $rol['id'],
        'nombre' => $nombre,
        'email' => $email,
        'password_hash' => $hash,
    ]);

    printf("Administrador creado o actualizado: %s\n", $email);
} catch (Throwable $exception) {
    error_log('Explora Hidalgo admin creation failed: ' . $exception->getMessage());
    fwrite(STDERR, 'No fue posible crear el administrador: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
