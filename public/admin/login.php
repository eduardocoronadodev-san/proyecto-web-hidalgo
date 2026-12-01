<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$error = '';
iniciarSesionSegura();

if (usuarioAdministradorActual() !== null) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'La sesión del formulario expiró. Intenta nuevamente.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $password = (string) ($_POST['password'] ?? '');

        try {
            $stmt = db()->prepare(
                'SELECT u.id, u.nombre, u.email, u.password_hash
                 FROM usuarios u
                 INNER JOIN roles r ON r.id = u.rol_id
                 WHERE u.email = :email AND u.activo = 1
                   AND r.nombre = "administrador"
                 LIMIT 1'
            );
            $stmt->execute(['email' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario === false || !password_verify($password, $usuario['password_hash'])) {
                $error = 'Correo o contraseña incorrectos.';
            } else {
                iniciarSesionAdministrador($usuario);
                header('Location: ' . BASE_URL . '/admin/index.php');
                exit;
            }
        } catch (Throwable $exception) {
            error_log('Explora Hidalgo admin login failed: ' . $exception->getMessage());
            $error = 'No fue posible iniciar sesión en este momento.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración | Iniciar sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body class="admin-login">
<main class="login-card">
    <h1>Panel administrativo</h1>
    <p>Explora Hidalgo</p>
    <?php if ($error !== ''): ?>
        <div class="admin-alert admin-alert-error" data-sweet-alert data-swal-icon="error" data-swal-title="No se pudo iniciar sesión">
            <?= e($error) ?>
        </div>
    <?php endif; ?>
    <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()) ?>">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button type="submit">Iniciar sesión</button>
    </form>
    <a class="login-back" href="<?= e(BASE_URL) ?>/index.php">Volver al sitio</a>
</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(BASE_URL) ?>/js/sweet-alertas.js"></script>
</body>
</html>
