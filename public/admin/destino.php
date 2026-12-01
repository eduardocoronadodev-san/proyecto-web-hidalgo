<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/admin_destinos.php';

requerirAdministrador();
$administrador = usuarioAdministradorActual();
$error = '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$categorias = [];
$medios = [];
$destino = [
    'id' => 0,
    'categoria_id' => '',
    'categoria_slug' => '',
    'slug' => '',
    'nombre' => '',
    'etiqueta' => '',
    'municipio' => '',
    'resumen' => '',
    'descripcion_html' => '',
    'historia_html' => '',
    'recomendaciones_html' => '',
    'latitud' => '',
    'longitud' => '',
    'destacado' => 0,
    'activo' => 1,
    'atractivos' => '',
    'actividades' => '',
];

try {
    $pdo = db();
    $categorias = obtenerCategorias($pdo);
    if ($id > 0) {
        $destinoExistente = obtenerDestinoAdministracion($pdo, $id);
        if ($destinoExistente === null) {
            http_response_code(404);
            $error = 'El destino solicitado no existe.';
        } else {
            $destino = array_merge($destino, $destinoExistente);
            $medios = obtenerMediosDestino($pdo, $id);
        }
    }
} catch (Throwable $exception) {
    error_log('Explora Hidalgo destination form load failed: ' . $exception->getMessage());
    $error = 'No fue posible cargar los datos del formulario.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'La sesión del formulario expiró. Intenta nuevamente.';
    } else {
        $slug = mb_strtolower(trim((string) ($_POST['slug'] ?? '')), 'UTF-8');
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');

        $datos = [
            'categoria_id' => (int) ($_POST['categoria_id'] ?? 0),
            'slug' => $slug,
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'etiqueta' => trim((string) ($_POST['etiqueta'] ?? '')),
            'municipio' => trim((string) ($_POST['municipio'] ?? '')),
            'resumen' => trim((string) ($_POST['resumen'] ?? '')),
            'descripcion_html' => sanitizarHtmlSeguro((string) ($_POST['descripcion_html'] ?? '')),
            'historia_html' => sanitizarHtmlSeguro((string) ($_POST['historia_html'] ?? '')),
            'recomendaciones_html' => sanitizarHtmlSeguro((string) ($_POST['recomendaciones_html'] ?? '')),
            'latitud' => isset($_POST['latitud']) && trim((string) $_POST['latitud']) !== ''
                ? (float) $_POST['latitud']
                : null,
            'longitud' => isset($_POST['longitud']) && trim((string) $_POST['longitud']) !== ''
                ? (float) $_POST['longitud']
                : null,
            'destacado' => isset($_POST['destacado']) ? 1 : 0,
            'activo' => isset($_POST['activo']) ? 1 : 0,
            'atractivos' => (string) ($_POST['atractivos'] ?? ''),
            'actividades' => (string) ($_POST['actividades'] ?? ''),
        ];

        $destino = array_merge($destino, $datos);

        $categoriaValida = false;
        foreach ($categorias as $categoria) {
            if ((int) $categoria['id'] === $datos['categoria_id']) {
                $categoriaValida = true;
                break;
            }
        }

        if (!$categoriaValida) {
            $error = 'Selecciona una categoría válida.';
        } elseif ($datos['slug'] === '' || !validarSlugDestino($datos['slug'])) {
            $error = 'El identificador solo puede contener letras minúsculas, números y guiones.';
        } elseif ($datos['nombre'] === '' || mb_strlen($datos['nombre'], 'UTF-8') > 150) {
            $error = 'El nombre es obligatorio y debe tener como máximo 150 caracteres.';
        } elseif ($datos['municipio'] === '' || mb_strlen($datos['municipio'], 'UTF-8') > 120) {
            $error = 'El municipio es obligatorio y debe tener como máximo 120 caracteres.';
        } elseif ($datos['resumen'] === '' || mb_strlen($datos['resumen'], 'UTF-8') > 600) {
            $error = 'El resumen es obligatorio y debe tener como máximo 600 caracteres.';
        } elseif ($datos['descripcion_html'] === '') {
            $error = 'La descripción es obligatoria.';
        } elseif ($datos['latitud'] !== null && ($datos['latitud'] < -90 || $datos['latitud'] > 90)) {
            $error = 'La latitud debe estar entre -90 y 90.';
        } elseif ($datos['longitud'] !== null && ($datos['longitud'] < -180 || $datos['longitud'] > 180)) {
            $error = 'La longitud debe estar entre -180 y 180.';
        } else {
            try {
                $guardadoId = guardarDestino($pdo, $datos, $id > 0 ? $id : null);
                $usarPrimeraNueva = isset($_POST['usar_primera_nueva']);
                $principalExistente = !$usarPrimeraNueva && isset($_POST['principal_media'])
                    ? (int) $_POST['principal_media']
                    : null;
                $eliminarMedios = isset($_POST['eliminar_media']) && is_array($_POST['eliminar_media'])
                    ? array_map('intval', $_POST['eliminar_media'])
                    : [];
                $textosAlternativos = isset($_POST['media_alt']) && is_array($_POST['media_alt'])
                    ? $_POST['media_alt']
                    : [];

                if ($id > 0) {
                    guardarCambiosMedios(
                        $pdo,
                        $guardadoId,
                        $textosAlternativos,
                        $principalExistente,
                        $eliminarMedios
                    );
                }

                if (isset($_FILES['imagenes']) && is_array($_FILES['imagenes']['name'])) {
                    $principalNueva = $usarPrimeraNueva ? 0 : null;
                    subirImagenesDestino(
                        $pdo,
                        $guardadoId,
                        $_FILES['imagenes'],
                        $datos['nombre'],
                        $principalNueva
                    );
                }

                establecerMensaje('success', $id > 0 ? 'El destino fue actualizado.' : 'El destino fue creado.');
                header('Location: ' . BASE_URL . '/admin/index.php');
                exit;
            } catch (PDOException $exception) {
                error_log('Explora Hidalgo destination save failed: ' . $exception->getMessage());
                $error = str_contains($exception->getMessage(), 'uq_destinos_slug')
                    ? 'Ya existe un destino con ese identificador.'
                    : 'No fue posible guardar el destino.';
            } catch (Throwable $exception) {
                error_log('Explora Hidalgo destination save failed: ' . $exception->getMessage());
                $error = 'No fue posible guardar el destino.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración | <?= $id > 0 ? 'Editar destino' : 'Agregar destino' ?></title>
    <link href="<?= e(BASE_URL) ?>/admin/css/admin.css" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
    <nav class="admin-nav">
        <strong>Explora Hidalgo - Administración</strong>
        <div>
            <a href="<?= e(BASE_URL) ?>/admin/index.php">Destinos</a>
            &nbsp;|&nbsp;
            <a href="<?= e(BASE_URL) ?>/admin/mensajes.php">Mensajes</a>
            &nbsp;|&nbsp;
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </nav>
    <main class="admin-content">
        <div class="admin-header">
            <h1><?= $id > 0 ? 'Editar destino' : 'Agregar destino' ?></h1>
            <a class="admin-secondary" href="<?= e(BASE_URL) ?>/admin/index.php">Cancelar</a>
        </div>
        <?php if ($error !== ''): ?>
            <div class="admin-alert admin-alert-error" data-sweet-alert data-swal-icon="error" data-swal-title="No se pudo guardar">
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        <form class="admin-form" method="post" enctype="multipart/form-data" action="destino.php<?= $id > 0 ? '?id=' . $id : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()) ?>">
            <div class="form-grid">
                <div>
                    <label for="nombre">Nombre *</label>
                    <input id="nombre" name="nombre" maxlength="150" required value="<?= e((string) $destino['nombre']) ?>">
                </div>
                <div>
                    <label for="slug">Clave *</label>
                    <input id="slug" name="slug" maxlength="140" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="<?= e((string) $destino['slug']) ?>">
                </div>
                <div>
                    <label for="categoria_id">Categoría *</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Selecciona una categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id'] ?>" <?= (int) ($destino['categoria_id'] ?? 0) === (int) $categoria['id'] ? 'selected' : '' ?>>
                                <?= e($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="municipio">Municipio *</label>
                    <input id="municipio" name="municipio" maxlength="120" required value="<?= e((string) $destino['municipio']) ?>">
                </div>
                <div>
                    <label for="etiqueta">Etiqueta</label>
                    <input id="etiqueta" name="etiqueta" maxlength="120" value="<?= e((string) ($destino['etiqueta'] ?? '')) ?>">
                </div>
                <div>
                    <label for="resumen">Resumen *</label>
                    <input id="resumen" name="resumen" maxlength="600" required value="<?= e((string) $destino['resumen']) ?>">
                </div>
                <div class="full">
                    <label for="descripcion_html">Descripción *</label>
                    <div class="rich-toolbar" data-target="descripcion_html" aria-label="Formato de descripción">
                        <button type="button" data-command="bold"><b>Negrita</b></button>
                        <button type="button" data-command="italic"><i>Cursiva</i></button>
                        <button type="button" data-command="insertUnorderedList">Lista</button>
                        <button type="button" data-command="insertOrderedList">Numerada</button>
                        <button type="button" data-command="formatBlock" data-value="h3">Título</button>
                        <button type="button" data-command="removeFormat">Limpiar</button>
                    </div>
                    <div id="editor_descripcion_html" class="rich-editor" contenteditable="true" data-placeholder="Escribe la descripción"><?= $destino['descripcion_html'] ?></div>
                    <textarea class="rich-source" id="descripcion_html" name="descripcion_html" required hidden><?= e((string) $destino['descripcion_html']) ?></textarea>
                </div>
                <div class="full">
                    <label for="historia_html">Historia</label>
                    <div class="rich-toolbar" data-target="historia_html" aria-label="Formato de historia">
                        <button type="button" data-command="bold"><b>Negrita</b></button>
                        <button type="button" data-command="italic"><i>Cursiva</i></button>
                        <button type="button" data-command="insertUnorderedList">Lista</button>
                        <button type="button" data-command="removeFormat">Limpiar</button>
                    </div>
                    <div id="editor_historia_html" class="rich-editor" contenteditable="true" data-placeholder="Escribe la historia"><?= $destino['historia_html'] ?? '' ?></div>
                    <textarea class="rich-source" id="historia_html" name="historia_html" hidden><?= e((string) ($destino['historia_html'] ?? '')) ?></textarea>
                </div>
                <div class="full">
                    <label for="recomendaciones_html">Recomendaciones</label>
                    <div class="rich-toolbar" data-target="recomendaciones_html" aria-label="Formato de recomendaciones">
                        <button type="button" data-command="bold"><b>Negrita</b></button>
                        <button type="button" data-command="italic"><i>Cursiva</i></button>
                        <button type="button" data-command="insertUnorderedList">Lista</button>
                        <button type="button" data-command="removeFormat">Limpiar</button>
                    </div>
                    <div id="editor_recomendaciones_html" class="rich-editor" contenteditable="true" data-placeholder="Escribe las recomendaciones"><?= $destino['recomendaciones_html'] ?? '' ?></div>
                    <textarea class="rich-source" id="recomendaciones_html" name="recomendaciones_html" hidden><?= e((string) ($destino['recomendaciones_html'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label for="latitud">Latitud</label>
                    <input id="latitud" name="latitud" type="number" min="-90" max="90" step="0.0000001" value="<?= e((string) ($destino['latitud'] ?? '')) ?>">
                </div>
                <div>
                    <label for="longitud">Longitud</label>
                    <input id="longitud" name="longitud" type="number" min="-180" max="180" step="0.0000001" value="<?= e((string) ($destino['longitud'] ?? '')) ?>">
                </div>
                <div class="full location-help">
                    <strong>Ubicación en el mapa</strong>
                    <p>El icono de ubicación no se adjunta ni dibuja manualmente: el mapa toma estas coordenadas y coloca automáticamente el marcador. Ambas coordenadas pueden obtenerse desde Google Maps al abrir la ubicación y copiar los números que aparecen en la barra.</p>
                </div>
                <div class="full">
                    <label for="atractivos">Atractivos (uno por línea)</label>
                    <textarea id="atractivos" name="atractivos"><?= e((string) ($destino['atractivos'] ?? '')) ?></textarea>
                </div>
                <div class="full">
                    <label for="actividades">Actividades (una por línea)</label>
                    <textarea id="actividades" name="actividades"><?= e((string) ($destino['actividades'] ?? '')) ?></textarea>
                </div>
            </div>
            <?php if ($id > 0 && $medios !== []): ?>
                <section class="media-manager">
                    <h2>Imágenes existentes</h2>
                    <div class="media-grid">
                        <?php foreach ($medios as $medio): ?>
                            <?php $rutaPublica = e(BASE_URL . '/' . ltrim((string) $medio['ruta'], '/')); ?>
                            <article class="media-card">
                                <img src="<?= $rutaPublica ?>" alt="<?= e((string) ($medio['texto_alternativo'] ?? '')) ?>">
                                <label for="media-alt-<?= (int) $medio['id'] ?>">Texto alternativo</label>
                                <input
                                    id="media-alt-<?= (int) $medio['id'] ?>"
                                    name="media_alt[<?= (int) $medio['id'] ?>]"
                                    maxlength="255"
                                    value="<?= e((string) ($medio['texto_alternativo'] ?? '')) ?>"
                                >
                                <div class="media-options">
                                    <label>
                                        <input type="radio" name="principal_media" value="<?= (int) $medio['id'] ?>" <?= (int) $medio['es_principal'] === 1 ? 'checked' : '' ?>>
                                        Principal
                                    </label>
                                    <label class="media-delete">
                                        <input type="checkbox" name="eliminar_media[]" value="<?= (int) $medio['id'] ?>">
                                        Eliminar
                                    </label>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <section class="media-manager">
                <h2>Adjuntar nuevas imágenes</h2>
                <label for="imagenes">Selecciona una o varias imágenes (JPG, PNG o WEBP, máximo 5 MB cada una)</label>
                <input id="imagenes" name="imagenes[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                <div id="nombres-imagenes-seleccionadas" class="selected-image-names" aria-live="polite">
                    No has seleccionado imágenes.
                </div>
                <label class="new-primary-option">
                    <input type="checkbox" name="usar_primera_nueva" value="1">
                    Usar la primera imagen nueva como principal
                </label>
            </section>
            <div class="check-row">
                <label><input type="checkbox" name="destacado" <?= (int) $destino['destacado'] === 1 ? 'checked' : '' ?>> Destacado</label>
                <label><input type="checkbox" name="activo" <?= (int) $destino['activo'] === 1 ? 'checked' : '' ?>> Activo</label>
            </div>
            <div class="form-actions">
                <button class="admin-primary" type="submit">Guardar destino</button>
                <a class="admin-secondary" href="<?= e(BASE_URL) ?>/admin/index.php">Cancelar</a>
            </div>
        </form>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(BASE_URL) ?>/js/sweet-alertas.js"></script>
<script>
document.querySelectorAll('.rich-toolbar').forEach(function (toolbar) {
    toolbar.querySelectorAll('button[data-command]').forEach(function (button) {
        button.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        button.addEventListener('click', function () {
            var targetId = toolbar.dataset.target;
            var editor = document.getElementById('editor_' + targetId);
            editor.focus();
            document.execCommand(button.dataset.command, false, button.dataset.value || null);
            document.getElementById(targetId).value = editor.innerHTML;
        });
    });
});

var adminForm = document.querySelector('.admin-form');
adminForm.addEventListener('submit', function () {
    document.querySelectorAll('.rich-editor').forEach(function (editor) {
        var targetId = editor.id.replace(/^editor_/, '');
        document.getElementById(targetId).value = editor.innerHTML;
    });
});

var inputImagenes = document.getElementById('imagenes');
var nombresImagenes = document.getElementById('nombres-imagenes-seleccionadas');
inputImagenes.addEventListener('change', function () {
    nombresImagenes.replaceChildren();
    var archivos = Array.from(inputImagenes.files || []);
    if (archivos.length === 0) {
        nombresImagenes.textContent = 'No has seleccionado imágenes.';
        return;
    }

    var lista = document.createElement('ul');
    archivos.forEach(function (archivo) {
        var elemento = document.createElement('li');
        elemento.textContent = archivo.name;
        lista.appendChild(elemento);
    });
    nombresImagenes.appendChild(lista);
});
</script>
</body>
</html>
