<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/destinos.php';

try {
    $destinosParaPagina = obtenerDestinosPublicos(db());
} catch (Throwable $exception) {
    error_log('Explora Hidalgo catalog load failed: ' . $exception->getMessage());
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
        <title>Descubre Hidalgo | Catálogo de Destinos</title>
        <meta name="keywords" content="destinos hidalgo, pueblos mágicos, naturaleza hidalgo, gastronomía hidalgo, turismo hidalgo">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Eduardo Coronado Santana">
        <meta name="description" content="Catálogo completo de lugares turísticos, pueblos mágicos, atracciones naturales y gastronomía en Hidalgo.">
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
        <link href="../css/explorar.css" rel="stylesheet">
    </head>

    <body class="pagina-interna">

        <?php $activePage = 'explorar'; require dirname(__DIR__, 2) . '/app/views/partials/navigation.php'; ?>

        <main>
            <section class="encabezado-pagina">
                <div class="contenedor texto-centro">
                    <span class="subtitulo-encabezado"><i class="fa-solid fa-compass"></i> Guía Turística</span>
                    <h1 class="titulo-encabezado">Destinos Turísticos de Hidalgo</h1>
                </div>
            </section>

            <section class="seccion-filtros">
                <div class="contenedor">
                    <div class="fila-filtros">
                        <!-- Campo de búsqueda -->
                        <div class="caja-buscador">
                            <i class="fa-solid fa-magnifying-glass icono-buscador"></i>
                            <input type="text" id="campo-busqueda" class="campo-texto" placeholder="Buscar por nombre o municipio..." aria-label="Buscar destino">
                        </div>

                        <!-- Botones de categoría -->
                        <div class="grupo-botones-filtro" role="group" aria-label="Filtrar por categoría">
                            <button type="button" class="boton-filtro activo" data-categoria="todos">Todos</button>
                            <button type="button" class="boton-filtro" data-categoria="pueblos-magicos">Pueblos Mágicos</button>
                            <button type="button" class="boton-filtro" data-categoria="naturaleza">Naturaleza</button>
                            <button type="button" class="boton-filtro" data-categoria="gastronomia">Gastronomía</button>
                            <button type="button" class="boton-filtro boton-favoritos" data-categoria="favoritos"><i class="fa-regular fa-heart"></i> Guardados</button>
                        </div>
                    </div>

                    <!-- Contador de resultados -->
                    <div class="contador-resultados">
                        <span id="texto-contador">Mostrando <?= count($destinosParaPagina) ?> destinos</span>
                    </div>
                </div>
            </section>

            <section class="seccion-catalogo">
                <div class="contenedor">
                    <!-- Cuadrícula donde se inyectan las tarjetas con JS -->
                    <div class="rejilla-catalogo" id="contenedor-destinos">
                        <!-- Se llena dinámicamente con JavaScript desde datos-destinos.js -->
                    </div>

                    <!-- Mensaje si no hay resultados -->
                    <div class="mensaje-vacio d-none" id="mensaje-sin-resultados">
                        <i class="fa-solid fa-location-dot-slash icono-vacio"></i>
                        <h3>No encontramos destinos</h3>
                        <p>Intenta con otra palabra clave o selecciona otra categoría.</p>
                        <button type="button" class="boton-reiniciar-filtro" id="boton-limpiar-busqueda">Ver todos los destinos</button>
                    </div>
                </div>
            </section>
        </main>

        <?php require dirname(__DIR__, 2) . '/app/views/partials/footer.php'; ?>
        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <script>window.EXPLORA_DESTINOS = <?= $destinosJson ?>;</script>
        <!-- Datos de destinos -->
        <script src="../js/datos-destinos.js"></script>
        <!-- Lógica interactiva de catálogo -->
        <script src="../js/explorar.js"></script>
    </body>
</html>
