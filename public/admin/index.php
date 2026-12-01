<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/admin_destinos.php';

requerirAdministrador();
$administrador = usuarioAdministradorActual();
$mensaje = obtenerMensaje();

try {
    $destinos = obtenerDestinosAdministracion(db());
    $busqueda = trim((string) ($_GET['buscar'] ?? ''));
    if ($busqueda !== '') {
        $busquedaNormalizada = mb_strtolower($busqueda, 'UTF-8');
        $destinos = array_values(array_filter(
            $destinos,
            static function (array $destino) use ($busquedaNormalizada): bool {
                $texto = implode(' ', [
                    (string) $destino['nombre'],
                    (string) $destino['slug'],
                    (string) $destino['municipio'],
                    (string) $destino['categoria'],
                ]);
                return str_contains(mb_strtolower($texto, 'UTF-8'), $busquedaNormalizada);
            }
        ));
    }
} catch (Throwable $exception) {
    error_log('Explora Hidalgo admin catalog failed: ' . $exception->getMessage());
    $destinos = [];
    $mensaje = ['tipo' => 'error', 'mensaje' => 'No fue posible cargar los destinos.'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración | Destinos</title>
    <link href="<?= e(BASE_URL) ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
    <nav class="admin-nav">
        <strong>Explora Hidalgo - Administración</strong>
        <div>
            <a href="<?= e(BASE_URL) ?>/index.php">Ver sitio</a>
            &nbsp;|&nbsp;
            <a href="<?= e(BASE_URL) ?>/admin/mensajes.php">Mensajes</a>
            &nbsp;|&nbsp;
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </nav>
    <main class="admin-content">
        <div class="admin-header">
            <h1>Destinos turísticos</h1>
            <a class="admin-primary" href="destino.php">Agregar destino</a>
        </div>
        <form class="admin-search" method="get" action="index.php">
            <label for="buscar">Buscar destinos</label>
            <div class="admin-search-row">
                <input
                    id="buscar"
                    name="buscar"
                    type="search"
                    placeholder="Nombre, municipio, categoría o clave"
                    value="<?= e((string) ($busqueda ?? '')) ?>"
                >
                <button class="admin-primary" type="submit">Buscar</button>
                <?php if (($busqueda ?? '') !== ''): ?>
                    <a class="admin-secondary" href="index.php">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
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
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Destino</th>
                        <th>Municipio</th>
                        <th>Categoría</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($destinos === []): ?>
                    <tr><td colspan="5">No hay destinos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($destinos as $destino): ?>
                        <tr>
                            <td><strong><?= e($destino['nombre']) ?></strong><br><small><?= e($destino['slug']) ?></small></td>
                            <td><?= e($destino['municipio']) ?></td>
                            <td><?= e($destino['categoria']) ?></td>
                            <td>
                                <span class="badge <?= (int) $destino['activo'] === 1 ? 'badge-active' : '' ?>">
                                    <?= (int) $destino['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                                </span>
                                <?php if ((int) $destino['destacado'] === 1): ?>
                                    <span class="badge">Destacado</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="admin-actions">
                                    <a class="admin-link" href="destino.php?id=<?= (int) $destino['id'] ?>">Editar</a>
                                    <form class="js-confirmar-eliminacion" method="post" action="eliminar.php">
                                        <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $destino['id'] ?>">
                                        <button class="admin-danger" type="submit">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(BASE_URL) ?>/js/sweet-alertas.js"></script>
<script>
document.querySelectorAll('.js-confirmar-eliminacion').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!window.Swal) {
            console.error('SweetAlert2 no está disponible; se canceló la eliminación.');
            return;
        }

        window.Swal.fire({
            title: '¿Eliminar destino?',
            text: 'Se eliminarán también sus medios relacionados. Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true
        }).then(function (resultado) {
            if (resultado.isConfirmed) {
                form.submit();
            }
        });
    });
});
</script>
</body>
</html>
