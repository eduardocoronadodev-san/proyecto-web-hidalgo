<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$contactoMensaje = null;
$destinosConsulta = [];

try {
    $destinosConsulta = db()->query(
        'SELECT id, nombre FROM destinos WHERE activo = 1 ORDER BY nombre'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('Explora Hidalgo contact destination list failed: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCsrf($_POST['csrf_token'] ?? null)) {
        $contactoMensaje = ['tipo' => 'error', 'texto' => 'La sesión del formulario ya no está activa. Recarga la página y vuelve a enviar el mensaje.'];
    } else {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
        $tipoConsulta = (string) ($_POST['tipo_consulta'] ?? '');
        $destinoId = (int) ($_POST['destino_id'] ?? 0);
        $asunto = trim((string) ($_POST['asunto'] ?? ''));
        $mensaje = trim((string) ($_POST['mensaje'] ?? ''));
        $consentimiento = isset($_POST['consentimiento_privacidad']);
        $honeypot = trim((string) ($_POST['sitio_web'] ?? ''));

        $tiposPermitidos = ['sugerencia', 'correccion', 'problema', 'colaboracion'];

        if ($honeypot !== '') {
            $contactoMensaje = ['tipo' => 'success', 'texto' => 'Gracias. Tu mensaje fue recibido correctamente.'];
        } elseif (mb_strlen($nombre, 'UTF-8') < 2 || mb_strlen($nombre, 'UTF-8') > 120) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'Escribe un nombre válido.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 190) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'Escribe un correo electrónico válido.'];
        } elseif (!in_array($tipoConsulta, $tiposPermitidos, true)) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'Selecciona el tipo de consulta.'];
        } elseif (!$consentimiento) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'Debes autorizar el uso de tus datos para responderte.'];
        } elseif (mb_strlen($asunto, 'UTF-8') < 3 || mb_strlen($asunto, 'UTF-8') > 180) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'Describe el lugar o tema en máximo 180 caracteres.'];
        } elseif (mb_strlen($mensaje, 'UTF-8') < 10 || mb_strlen($mensaje, 'UTF-8') > 5000) {
            $contactoMensaje = ['tipo' => 'error', 'texto' => 'El mensaje debe tener entre 10 y 5000 caracteres.'];
        } else {
            try {
                $pdo = db();
                $adjunto = null;
                $stmt = $pdo->prepare(
                    'INSERT INTO mensajes_contacto
                        (nombre, email, tipo_consulta, destino_id, asunto, mensaje,
                         adjunto_ruta, adjunto_nombre, adjunto_mime, adjunto_tamano, consentimiento_privacidad)
                     VALUES
                        (:nombre, :email, :tipo_consulta, :destino_id, :asunto, :mensaje,
                         :adjunto_ruta, :adjunto_nombre, :adjunto_mime, :adjunto_tamano, 1)'
                );
                try {
                    $adjunto = guardarAdjuntoContacto($_FILES['imagen'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
                    $stmt->execute([
                        'nombre' => $nombre,
                        'email' => $email,
                        'tipo_consulta' => $tipoConsulta,
                        'destino_id' => $destinoId > 0 ? $destinoId : null,
                        'asunto' => $asunto,
                        'mensaje' => $mensaje,
                        'adjunto_ruta' => $adjunto['path'] ?? null,
                        'adjunto_nombre' => $adjunto['name'] ?? null,
                        'adjunto_mime' => $adjunto['mime'] ?? null,
                        'adjunto_tamano' => $adjunto['size'] ?? null,
                    ]);
                } catch (Throwable $exception) {
                    if ($adjunto !== null) {
                        $rutaAdjunto = dirname(__DIR__, 2) . '/storage/contact/' . $adjunto['path'];
                        if (is_file($rutaAdjunto)) {
                            unlink($rutaAdjunto);
                        }
                    }
                    throw $exception;
                }
                $contactoMensaje = ['tipo' => 'success', 'texto' => 'Gracias. Tu mensaje fue recibido correctamente.'];
            } catch (Throwable $exception) {
                error_log('Explora Hidalgo contact submission failed: ' . $exception->getMessage());
                $contactoMensaje = ['tipo' => 'error', 'texto' => 'No fue posible enviar el mensaje en este momento.'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <title>Descubre Hidalgo | Acerca del Proyecto</title>
        <meta name="keywords" content="acerca de explora hidalgo, proyecto turismo hidalgo, aplicaciones web hidalgo">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Eduardo Coronado Santana">
        <meta name="description" content="Conoce la misión, objetivos y detalles del proyecto web Descubre Hidalgo desarrollado para la materia de Aplicaciones Web.">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="icon" type="image/png" sizes="64x64" href="../img/favicon-hidalgo.png">
        <link rel="apple-touch-icon" href="../img/pin-turistico-hidalgo-icono-favicon.png">
        <meta name="theme-color" content="#0f172a">

        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <!-- Google Font -->
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Estilos propios -->
        <link href="../css/style.css" rel="stylesheet">
        <link href="../css/acerca.css" rel="stylesheet">
    </head>

    <body class="pagina-interna">

        <?php $activePage = 'acerca'; require dirname(__DIR__, 2) . '/app/views/partials/navigation.php'; ?>

        <main>
            <section class="encabezado-pagina">
                <div class="contenedor texto-centro">
                    <span class="subtitulo-encabezado"><i class="fa-solid fa-circle-info"></i> Información del Sitio</span>
                    <h1 class="titulo-encabezado">Acerca de Descubre Hidalgo</h1>
                    <p class="descripcion-encabezado">Un proyecto web dedicado a difundir los tesoros culturales, históricos y naturales del estado.</p>
                </div>
            </section>

            <section class="seccion-acerca-contenido">
                <div class="contenedor">
                    <div class="rejilla-dos-columnas">
                        <div class="tarjeta-informacion-acerca">
                            <div class="icono-acerca">
                                <i class="fa-solid fa-bullseye"></i>
                            </div>
                            <h2>Nuestra Misión</h2>
                            <p>Brindar a viajeros nacionales e internacionales una plataforma accesible, intuitiva y visualmente atractiva para descubrir los destinos turísticos más destacados de Hidalgo, facilitando información verídica, recomendaciones prácticas y ubicación en mapas interactivos.</p>
                        </div>

                        <div class="tarjeta-informacion-acerca">
                            <div class="icono-acerca">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <h2>Nuestra Visión</h2>
                            <p>Convertirnos en un portal de referencia turística para el estado de Hidalgo, promoviendo el turismo sustentable, el orgullo por nuestras tradiciones culinarias e históricas y el respeto a nuestros parques naturales protegidos.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="seccion-contacto">
                <div class="contenedor">
                    <div class="caja-formulario-contacto">
                        <div class="texto-centro">
                            <span class="subtitulo-seccion"><i class="fa-solid fa-envelope"></i> Comunícate con nosotros</span>
                            <h2 class="titulo-seccion">¿Tienes alguna recomendación?</h2>
                            <p class="descripcion-seccion">Envíanos tus sugerencias de nuevos lugares turísticos o comentarios sobre el sitio.</p>
                        </div>

                        <?php if ($contactoMensaje !== null): ?>
                            <div
                                class="admin-alert js-sweet-alert <?= $contactoMensaje['tipo'] === 'success' ? 'admin-alert-success' : 'admin-alert-error' ?>"
                                data-sweet-alert
                                data-swal-icon="<?= $contactoMensaje['tipo'] === 'success' ? 'success' : 'error' ?>"
                                data-swal-title="<?= $contactoMensaje['tipo'] === 'success' ? 'Mensaje enviado' : 'No se pudo enviar' ?>"
                            >
                                <?= e($contactoMensaje['texto']) ?>
                            </div>
                        <?php endif; ?>
                        <form id="formulario-contacto" class="formulario-estilizado" method="post" enctype="multipart/form-data" action="acerca.php">
                            <input type="hidden" name="csrf_token" value="<?= e(tokenCsrf()) ?>">
                            <div class="campo-honeypot" aria-hidden="true">
                                <label for="sitio-web">Sitio web</label>
                                <input type="text" id="sitio-web" name="sitio_web" tabindex="-1" autocomplete="off">
                            </div>
                            <div class="fila-formulario">
                                <div class="campo-grupo">
                                    <label for="nombre-contacto" class="etiqueta-formulario">Nombre completo</label>
                                    <input type="text" id="nombre-contacto" name="nombre" class="campo-entrada" placeholder="Tu nombre" required maxlength="120">
                                </div>
                                <div class="campo-grupo">
                                    <label for="correo-contacto" class="etiqueta-formulario">Correo electrónico</label>
                                    <input type="email" id="correo-contacto" name="email" class="campo-entrada" placeholder="tucorreo@ejemplo.com" required maxlength="190">
                                </div>
                            </div>
                            <div class="fila-formulario">
                                <div class="campo-grupo">
                                    <label for="tipo-consulta" class="etiqueta-formulario">Tipo de consulta</label>
                                    <select id="tipo-consulta" name="tipo_consulta" class="campo-entrada" required>
                                        <option value="">Selecciona una opción</option>
                                        <option value="sugerencia">Sugerencia de contenido</option>
                                        <option value="correccion">Corrección de información</option>
                                        <option value="problema">Problema del sitio</option>
                                        <option value="colaboracion">Colaboración</option>
                                    </select>
                                </div>
                                <div class="campo-grupo">
                                    <label for="destino-contacto" class="etiqueta-formulario">Destino relacionado</label>
                                    <select id="destino-contacto" name="destino_id" class="campo-entrada">
                                        <option value="">Ninguno / General</option>
                                        <?php foreach ($destinosConsulta as $destino): ?>
                                            <option value="<?= (int) $destino['id'] ?>"><?= e($destino['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="campo-grupo">
                                <label for="asunto-contacto" class="etiqueta-formulario">Lugar o asunto</label>
                                <input type="text" id="asunto-contacto" name="asunto" class="campo-entrada" placeholder="Asunto a agregar" required maxlength="180">
                            </div>
                            <div class="campo-grupo">
                                <label for="mensaje-contacto" class="etiqueta-formulario">Mensaje o detalles</label>
                                <textarea id="mensaje-contacto" name="mensaje" class="campo-entrada area-texto" rows="4" placeholder="Escribe tus comentarios aquí..." required maxlength="5000"></textarea>
                            </div>
                            <div class="campo-grupo">
                                <label for="imagen-contacto" class="etiqueta-formulario">Adjuntar imagen (opcional)</label>
                                <input type="file" id="imagen-contacto" name="imagen" class="campo-entrada" accept="image/jpeg,image/png,image/webp">
                                <small>JPG, PNG o WEBP. Máximo 5 MB.</small>
                            </div>
                            <div class="campo-grupo consentimiento-contacto">
                                <label for="consentimiento-privacidad">
                                    <input type="checkbox" id="consentimiento-privacidad" name="consentimiento_privacidad" required>
                                    Autorizo usar mi correo electrónico únicamente para responder a esta consulta.
                                </label>
                            </div>
                            <div class="texto-centro">
                                <button type="submit" class="boton-enviar-formulario">
                                    Enviar mensaje <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <?php require dirname(__DIR__, 2) . '/app/views/partials/footer.php'; ?>

        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="../js/sweet-alertas.js"></script>
        <!-- Lógica de la página acerca -->
        <script src="../js/acerca.js"></script>
    </body>
</html>
