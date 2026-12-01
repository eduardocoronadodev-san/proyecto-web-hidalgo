<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

requerirAdministrador();
$mensaje = obtenerMensaje();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        establecerMensaje('error', 'La sesión expiró. Intenta nuevamente.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if ($id > 0 && in_array($estado, ['nuevo', 'leido', 'archivado'], true)) {
            try {
                $stmt = db()->prepare('UPDATE mensajes_contacto SET estado = :estado WHERE id = :id');
                $stmt->execute(['estado' => $estado, 'id' => $id]);
                establecerMensaje('success', 'El mensaje fue actualizado.');
            } catch (Throwable $exception) {
                error_log('Explora Hidalgo contact status update failed: ' . $exception->getMessage());
                establecerMensaje('error', 'No fue posible actualizar el mensaje.');
            }
        }
    }
    header('Location: ' . BASE_URL . '/admin/mensajes.php');
    exit;
}

try {
    $pdoMensajes = db();
    $mensajes = $pdoMensajes->query(
        'SELECT mc.id, mc.nombre, mc.email, mc.tipo_consulta, mc.destino_id,
                d.nombre AS destino_nombre, mc.asunto, mc.mensaje,
                mc.adjunto_ruta, mc.adjunto_nombre, mc.adjunto_mime, mc.adjunto_tamano,
                mc.consentimiento_privacidad, mc.estado, mc.creado_en
         FROM mensajes_contacto mc
         LEFT JOIN destinos d ON d.id = mc.destino_id
         ORDER BY mc.estado = "nuevo" DESC, mc.creado_en DESC'
    )->fetchAll();
    $nuevoConteo = db()->query(
        'SELECT COUNT(*) FROM mensajes_contacto WHERE estado = "nuevo"'
    )->fetchColumn();
} catch (Throwable $exception) {
    error_log('Explora Hidalgo contact inbox failed: ' . $exception->getMessage());
    $mensajes = [];
    $nuevoConteo = 0;
    $mensaje = ['tipo' => 'error', 'mensaje' => 'No fue posible cargar los mensajes.'];
}
$mensaje = $mensaje ?? obtenerMensaje();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración | Mensajes</title>
    <link href="<?= e(BASE_URL) ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
    <nav class="admin-nav">
        <strong>Explora Hidalgo - Administración</strong>
        <div>
            <a href="<?= e(BASE_URL) ?>/admin/index.php">Destinos</a>
            &nbsp;|&nbsp;
            <a href="<?= e(BASE_URL) ?>/index.php">Ver sitio</a>
            &nbsp;|&nbsp;
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </nav>
    <main class="admin-content">
        <div class="admin-header">
            <h1>Mensajes de contacto (<?= (int) $nuevoConteo ?> nuevos)</h1>
        </div>
        <?php if ($mensaje !== null): ?>
            <div
                class="admin-alert <?= $mensaje['tipo'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?>"
                data-sweet-alert
                data-swal-icon="<?= $mensaje['tipo'] === 'success' ? 'success' : 'error' ?>"
                data-swal-title="<?= $mensaje['tipo'] === 'success' ? 'Operación completada' : 'Ocurrió un error' ?>"
            >
                <?= e($mensaje['mensaje']) ?>
            </div>
        <?php endif; ?>
        <?php if ($mensajes === []): ?>
            <div class="admin-table-wrap"><p style="padding:16px">No hay mensajes registrados.</p></div>
        <?php else: ?>
            <?php foreach ($mensajes as $item): ?>
                <article class="message-card">
                    <div class="message-header">
                        <div>
                            <strong><?= e($item['nombre']) ?></strong>
                            <a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a>
                        </div>
                        <span class="badge <?= $item['estado'] === 'nuevo' ? 'badge-active' : '' ?>">
                            <?= e(ucfirst($item['estado'])) ?>
                        </span>
                    </div>
                    <h2><?= e($item['asunto']) ?></h2>
                    <p><strong>Tipo:</strong> <?= e(match ($item['tipo_consulta']) {
                        'correccion' => 'Corrección de información',
                        'problema' => 'Problema del sitio',
                        'colaboracion' => 'Colaboración',
                        default => 'Sugerencia',
                    }) ?></p>
                    <?php if (!empty($item['destino_nombre'])): ?>
                        <p><strong>Destino:</strong> <?= e($item['destino_nombre']) ?></p>
                    <?php endif; ?>
                    <p><?= nl2br(e($item['mensaje'])) ?></p>
                    <?php if (!empty($item['adjunto_ruta'])): ?>
                        <div class="message-attachment">
                            <a href="adjunto.php?id=<?= (int) $item['id'] ?>" target="_blank" rel="noopener noreferrer">
                                <img src="adjunto.php?id=<?= (int) $item['id'] ?>" alt="Imagen adjunta al mensaje">
                            </a>
                            <a href="adjunto.php?id=<?= (int) $item['id'] ?>" target="_blank" rel="noopener noreferrer">
                                Ver imagen adjunta: <?= e((string) $item['adjunto_nombre']) ?>
                            </a>
                            <small><?= number_format((int) $item['adjunto_tamano'] / 1024, 0) ?> KB</small>
                        </div>
                    <?php endif; ?>
                    <small><?= e($item['creado_en']) ?></small>
                    <form class="message-actions" method="post" action="mensajes.php">
                        <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <?php if ($item['estado'] !== 'leido'): ?>
                            <button class="admin-link" type="submit" name="estado" value="leido">Marcar leído</button>
                        <?php endif; ?>
                        <?php if ($item['estado'] !== 'archivado'): ?>
                            <button class="admin-danger" type="submit" name="estado" value="archivado">Archivar</button>
                        <?php endif; ?>
                    </form>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(BASE_URL) ?>/js/sweet-alertas.js"></script>
</body>
</html>
