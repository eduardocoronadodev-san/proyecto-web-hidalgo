<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/admin_destinos.php';

requerirAdministrador();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

if (!validarCsrf($_POST['csrf_token'] ?? null)) {
    establecerMensaje('error', 'La sesión expiró. Intenta nuevamente.');
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    establecerMensaje('error', 'El destino solicitado no es válido.');
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

try {
    eliminarDestino(db(), $id);
    establecerMensaje('success', 'El destino fue eliminado.');
} catch (Throwable $exception) {
    error_log('Explora Hidalgo destination deletion failed: ' . $exception->getMessage());
    establecerMensaje('error', 'No fue posible eliminar el destino.');
}

header('Location: ' . BASE_URL . '/admin/index.php');
exit;
