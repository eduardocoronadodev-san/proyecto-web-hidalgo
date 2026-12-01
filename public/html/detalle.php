<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/destinos.php';

try {
    $destinosParaPagina = obtenerDestinosPublicos(db());
} catch (Throwable $exception) {
    error_log('Explora Hidalgo destination load failed: ' . $exception->getMessage());
    http_response_code(500);
    $destinosParaPagina = [];
}

$destinosJson = json_encode(
    $destinosParaPagina,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <title id="titulo-pagina-dinamico">Descubre Hidalgo | Detalle de Destino</title>
        <meta name="keywords" content="hidalgo, turismo hidalgo, destinos turísticos, viajar a hidalgo">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Eduardo Coronado Santana">
        <meta name="description" content="Información detallada, atractivos, actividades, recomendaciones y mapa de destinos turísticos en Hidalgo.">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="icon" type="image/png" sizes="64x64" href="../img/favicon-hidalgo.png">
        <link rel="apple-touch-icon" href="../img/pin-turistico-hidalgo-icono-favicon.png">
        <meta name="theme-color" content="#0f172a">

        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <!-- Leaflet CSS para el mapa interactivo -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <!-- Google Font -->
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Estilos propios -->
        <link href="../css/style.css" rel="stylesheet">
        <link href="../css/detalle.css" rel="stylesheet">
    </head>

    <body class="pagina-interna">

        <?php $activePage = 'detalle'; require dirname(__DIR__, 2) . '/app/views/partials/navigation.php'; ?>

        <main class="principal-detalle">
            <section class="seccion-cabecera-detalle">
                <div class="contenedor">
                    <nav aria-label="breadcrumb" class="migas-de-pan">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="../index.php">Inicio</a></li>
                            <li class="breadcrumb-item"><a href="explorar.php">Explorar</a></li>
                            <li class="breadcrumb-item active" aria-current="page" id="miga-nombre-destino">Cargando...</li>
                        </ol>
                    </nav>

                    <div class="cabecera-destino">
                        <div class="etiquetas-cabecera">
                            <span class="insignia-categoria" id="etiqueta-categoria">Categoría</span>
                            <button type="button" class="boton-favorito-detalle" id="boton-favorito" aria-pressed="false">
                                <i class="fa-regular fa-heart"></i> Guardar
                            </button>
                        </div>
                        <h1 class="titulo-detalle" id="titulo-destino">Nombre del Destino</h1>
                        <p class="ubicacion-detalle" id="ubicacion-destino">
                            <i class="fa-solid fa-location-dot"></i> Municipio, Hidalgo
                        </p>
                    </div>
                </div>
            </section>

            <section class="seccion-cuerpo-detalle">
                <div class="contenedor">

                    <!-- Espacio para la imagen principal -->
                    <div class="espacio-imagen-principal">
                        <img id="imagen-principal-destino" src="../img/imagen.webp" alt="Foto principal del destino" class="imagen-principal-grande">
                    </div>

                    <!-- Fila con información detallada y barra lateral -->
                    <div class="fila-detalle">
                        <!-- Columna izquierda: Información profunda -->
                        <div class="columna-informacion-detalle">
                            
                            <!-- Descripción -->
                            <article class="bloque-detalle">
                                <h2 class="subtitulo-detalle" id="titulo-descripcion"><i class="fa-solid fa-circle-info"></i> Acerca de este lugar</h2>
                                <p class="parrafo-descripcion" id="descripcion-destino">Cargando información...</p>
                            </article>

                            <!-- Historia y Orígenes -->
                            <article class="bloque-detalle" id="bloque-historia">
                                <h2 class="subtitulo-detalle"><i class="fa-solid fa-landmark-dome"></i> Historia y Orígenes</h2>
                                <p class="parrafo-descripcion" id="historia-destino">Cargando historia...</p>
                            </article>

                            <!-- Atractivos turísticos -->
                            <article class="bloque-detalle">
                                <h2 class="subtitulo-detalle" id="titulo-atractivos"><i class="fa-solid fa-star"></i> Principales Atractivos</h2>
                                <ul class="lista-atractivos" id="lista-atractivos">
                                    <!-- Inyectado por JS -->
                                </ul>
                            </article>

                            <!-- Actividades recomendadas -->
                            <article class="bloque-detalle">
                                <h2 class="subtitulo-detalle" id="titulo-actividades"><i class="fa-solid fa-person-hiking"></i> ¿Qué puedes hacer?</h2>
                                <ul class="lista-actividades" id="lista-actividades">
                                    <!-- Inyectado por JS -->
                                </ul>
                            </article>

                            <!-- Galería de imágenes con espacio para fotos -->
                            <article class="bloque-detalle">
                                <h2 class="subtitulo-detalle"><i class="fa-solid fa-images"></i> Galería fotográfica</h2>
                                <div class="rejilla-galeria" id="galeria-imagenes">
                                    <!-- 3 espacios de fotos inyectados por JS -->
                                </div>
                            </article>
                        </div>

                        <!-- Columna derecha: Tarjetas informativas y mapa -->
                        <aside class="columna-lateral-detalle">
                            
                            <!-- Tarjeta de recomendaciones -->
                            <div class="tarjeta-lateral tarjeta-consejos">
                                <h3 class="titulo-tarjeta-lateral">
                                    <i class="fa-solid fa-lightbulb"></i> Recomendaciones
                                </h3>
                                <p id="texto-recomendaciones" class="texto-recomendaciones">
                                    Cargando recomendaciones...
                                </p>
                            </div>

                            <!-- Tarjeta de ubicación y mini mapa -->
                            <div class="tarjeta-lateral tarjeta-mapa-miniatura">
                                <h3 class="titulo-tarjeta-lateral" id="titulo-ubicacion">
                                    <i class="fa-solid fa-map-location-dot"></i> Ubicación
                                </h3>
                                <div id="mapa-miniatura" class="caja-mapa-miniatura"></div>
                                <div class="acciones-mapa-lateral">
                                    <a href="mapa.php" class="boton-abrir-mapa-completo">
                                        <i class="fa-solid fa-expand"></i> Ver en el mapa general
                                    </a>
                                </div>
                            </div>

                            <!-- Botón para regresar al catálogo -->
                            <div class="tarjeta-lateral accion-volver">
                                <a href="explorar.php" class="boton-volver-catalogo">
                                    <i class="fa-solid fa-arrow-left"></i> Volver a Explorar
                                </a>
                            </div>

                        </aside>
                    </div>

                </div>
            </section>

            <section class="seccion-sugeridos">
                <div class="contenedor">
                    <h2 class="titulo-seccion texto-centro">Otros destinos que te pueden interesar</h2>
                    <div class="rejilla-sugeridos" id="contenedor-sugeridos">
                        <!-- Inyectado con JS -->
                    </div>
                </div>
            </section>
        </main>

        <?php require dirname(__DIR__, 2) . '/app/views/partials/footer.php'; ?>

        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>window.EXPLORA_DESTINOS = <?= $destinosJson ?>;</script>
        <!-- Leaflet JS -->
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <!-- Base de datos de destinos -->
        <script src="../js/datos-destinos.js"></script>
        <!-- Límite geográfico del Estado de Hidalgo -->
        <script src="../js/limite-hidalgo.js"></script>
        <!-- Lógica interactiva de detalle -->
        <script src="../js/detalle.js"></script>
    </body>
</html>
