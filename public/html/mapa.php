<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/destinos.php';

try {
    $destinosParaPagina = obtenerDestinosPublicos(db());
} catch (Throwable $exception) {
    error_log('Explora Hidalgo map data load failed: ' . $exception->getMessage());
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
        <title>Descubre Hidalgo | Mapa Turístico Interactivo</title>
        <meta name="keywords" content="mapa hidalgo, mapa turístico hidalgo, ubicaciones turísticas hidalgo, destinos en el mapa">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Eduardo Coronado Santana">
        <meta name="description" content="Mapa interactivo con las ubicaciones de todos los destinos turísticos, pueblos mágicos y atractivos de Hidalgo.">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="icon" type="image/png" sizes="64x64" href="../img/favicon-hidalgo.png">
        <link rel="apple-touch-icon" href="../img/pin-turistico-hidalgo-icono-favicon.png">
        <meta name="theme-color" content="#0f172a">

        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <!-- Leaflet CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <!-- Google Font -->
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Estilos propios -->
        <link href="../css/style.css" rel="stylesheet">
        <link href="../css/mapa.css" rel="stylesheet">
    </head>

    <body class="pagina-interna">

        <?php $activePage = 'mapa'; require dirname(__DIR__, 2) . '/app/views/partials/navigation.php'; ?>

        <main>
            <section class="encabezado-pagina">
                <div class="contenedor texto-centro">
                    <span class="subtitulo-encabezado"><i class="fa-solid fa-map-location-dot"></i> Geografía y Destinos</span>
                    <h1 class="titulo-encabezado">Mapa Turístico de Hidalgo</h1>
                </div>
            </section>

            <section class="seccion-mapa">
                <div class="contenedor">
                    
                    <!-- Controles sobre el mapa -->
                    <div class="controles-mapa">
                        <div class="grupo-botones-filtro" role="group" aria-label="Filtrar marcadores del mapa">
                            <button type="button" class="boton-filtro activo" data-filtro="todos">
                                <i class="fa-solid fa-layer-group"></i> Todos
                            </button>
                            <button type="button" class="boton-filtro" data-filtro="pueblos-magicos">
                                <img src="../img/explora-hidalgo-logo-transparente.webp" alt="" class="icono-pin-turistico" aria-hidden="true"> Pueblos Mágicos
                            </button>
                            <button type="button" class="boton-filtro" data-filtro="naturaleza">
                                <i class="fa-solid fa-mountain-sun"></i> Naturaleza
                            </button>
                            <button type="button" class="boton-filtro" data-filtro="gastronomia">
                                <i class="fa-solid fa-utensils"></i> Gastronomía
                            </button>
                        </div>

                        <!-- Leyenda de colores -->
                        <div class="leyenda">
                            <span class="punto-leyenda leyenda-pueblos">Pueblos Mágicos</span>
                            <span class="punto-leyenda leyenda-naturaleza">Naturaleza</span>
                            <span class="punto-leyenda leyenda-gastro">Gastronomía</span>
                        </div>
                    </div>

                    <!-- Fila con el mapa y la lista lateral de destinos -->
                    <div class="fila-mapa">
                        <!-- Contenedor del mapa -->
                        <div class="area-mapa">
                            <div id="mapa-hidalgo" class="mapa"></div>
                        </div>

                        <!-- Lista lateral con acceso directo -->
                        <aside class="panel-mapa">
                            <div class="cab-panel">
                                <h3><i class="fa-solid fa-list-check"></i> Destinos (<span id="cuenta-destinos-mapa"><?= count($destinosParaPagina) ?></span>)</h3>
                                <p>Haz clic en cualquier lugar para centrar el mapa:</p>
                            </div>
                            <div class="lista-mapa" id="lista-destinos-panel"> 
                            </div>
                        </aside>
                    </div>

                </div>
            </section>
        </main>

        <?php require dirname(__DIR__, 2) . '/app/views/partials/footer.php'; ?>

        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>window.EXPLORA_DESTINOS = <?= $destinosJson ?>;</script>
        <!-- base de datos de destinos -->
        <script src="../js/datos-destinos.js"></script>
        <!-- límite geográfico del Estado de Hidalgo -->
        <script src="../js/limite-hidalgo.js"></script>
        <!-- lógica interactiva del mapa -->
        <script src="../js/mapa.js"></script>
    </body>
</html>
