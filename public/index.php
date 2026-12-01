<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/models/destinos.php';

try {
    $destinosDestacados = obtenerDestinosDestacados(db());
} catch (Throwable $exception) {
    error_log('Explora Hidalgo featured destinations load failed: ' . $exception->getMessage());
    $destinosDestacados = [];
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <title>Descubre Hidalgo | Lugares Populares</title>
        <meta name="keywords" content="turismo, hidalgo, pueblos mágicos, destinos turísticos, paisajes, sitios históricos, lugares en hidalgo, turismo en hidalgo, turismo en méxico, turismo cultural, turismo de aventura, turismo gastronómico, turismo rural, turismo ecológico, turismo histórico, turismo religioso, turismo de naturaleza">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="author" content="Eduardo Coronado Santana">
        <meta name="description" content="Descubre los destinos turísticos, pueblos mágicos, paisajes y sitios históricos del estado de Hidalgo, México.">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="icon" type="image/png" sizes="64x64" href="img/favicon-hidalgo.png">
        <link rel="apple-touch-icon" href="img/pin-turistico-hidalgo-icono-favicon.png">
        <meta name="theme-color" content="#0f172a">

        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Font Awesome para iconos -->
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
        <!-- Google Font -->
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Estilos propios -->
        <link href="css/style.css" rel="stylesheet">
        <link href="css/inicio.css" rel="stylesheet">
    </head>

    <body>

        <?php $activePage = 'inicio'; require dirname(__DIR__) . '/app/views/partials/navigation.php'; ?>

        <main>
            <section class="portada" id="portada-principal">
                <img src="img/reloj_hidalgo_banner.webp" alt="Reloj monumental de Pachuca, Hidalgo">

                <div class="contenido-portada">
                    <h1>Bienvenido a Hidalgo</h1>
                    <h2>Un destino turístico en el corazón de México</h2>
                    <p>Explora lugares increíbles y vive nuevas experiencias.</p>
                    <a href="html/explorar.php" class="boton-portada">Comenzar a explorar <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </section>

            <div class="contenedor seccion-tarjetas">
                <div class="rejilla-tarjetas">

                    <!-- Tarjeta 1: Pueblos Mágicos (estilo clásico) -->
                    <a href="html/explorar.php#pueblos-magicos" class="tarjeta tarjeta-clasica" id="tarjeta-pm">
                        <div class="icono-tarjeta">
                            <img id="icono-pm" src="img/explora-hidalgo-logo-transparente.webp" alt="Icono de Pueblos Mágicos">
                        </div>
                        <h3 class="titulo-tarjeta">Pueblos Mágicos</h3>
                        <p class="descripcion-tarjeta">Rincones llenos de historia colonial, calles empedradas y tradiciones vivas.</p>
                    </a>

                    <!-- Tarjeta 2: Naturaleza (imagen completa con texto superpuesto) -->
                    <a href="html/explorar.php#naturaleza" class="tarjeta tarjeta-superpuesta" id="tarjeta-naturaleza">
                        <img class="imagen-fondo-tarjeta" id="icono-naturaleza" src="img/naturaleza.webp" alt="Naturaleza y Aventura en Hidalgo">
                        <div class="contenido-tarjeta">
                            <h3 class="titulo-tarjeta" id="titulo-naturaleza">Naturaleza y Aventura</h3>
                            <p class="descripcion-tarjeta">Grutas, cascadas, bosques y aguas termales para los amantes de la aventura.</p>
                        </div>
                    </a>

                    <!-- Tarjeta 3: Gastronomía (imagen completa con texto superpuesto) -->
                    <a href="html/explorar.php#gastronomia" class="tarjeta tarjeta-superpuesta" id="tarjeta-gastronomia">
                        <img class="imagen-fondo-tarjeta" id="icono-gastronomia" src="img/gastronomia.webp" alt="Gastronomía Tradicional de Hidalgo">
                        <div class="contenido-tarjeta">
                            <h3 class="titulo-tarjeta" id="titulo-gastronomia">Gastronomía Tradicional</h3>
                            <p class="descripcion-tarjeta">Pastes, barbacoa, ximbo y sabores únicos de la tradición hidalguense.</p>
                        </div>
                    </a>

                </div>
            </div>

            <section class="seccion-informativa" id="seccion-sobre-hidalgo">
                <div class="contenedor">
                    <div class="cabecera-historia texto-centro">
                        <span class="etiqueta-seccion">Descubre Hidalgo</span>
                        <h2 class="titulo-seccion">Un estado lleno de historia y belleza natural</h2>
                    </div>
                    <div class="contenido-historia-hidalgo">
                        <div class="texto-historia-hidalgo">
                            <p>
                                Hidalgo reúne paisajes muy distintos en un territorio cercano: bosques de montaña, barrancas, valles semidesérticos, aguas termales y pueblos de cantera. Esta diversidad natural convive con una cocina de raíces indígenas y una fuerte identidad minera.
                            </p>
                            <p>
                                Antes de la llegada española, la región fue hogar de pueblos otomíes, toltecas y mexicas. Durante el virreinato, las minas de Pachuca y Mineral del Monte transformaron su economía y dejaron haciendas, caminos y una herencia cultural que sigue viva.
                            </p>
                            <p>
                                El 16 de enero de 1869 se creó el Estado Libre y Soberano de Hidalgo por decreto de Benito Juárez, con Pachuca como capital. Su nombre honra a Miguel Hidalgo y Costilla; hoy, el estado conserva en sus comunidades la memoria de los pueblos originarios, el pulque, el ferrocarril y la minería.
                            </p>
                            <a href="html/explorar.php" class="enlace-historia">Conoce sus destinos <i class="fa-solid fa-arrow-right"></i></a>
                        </div>

                        <div class="galeria-historia-hidalgo" aria-label="Imágenes representativas de Hidalgo">
                            <figure class="foto-historia foto-historia-grande">
                                <button type="button" class="foto-historia-boton" aria-label="Ampliar imagen: Historia minera y urbana">
                                    <img src="img/Mina-de-Plata-Britanica.webp" alt="Mina de plata británica en Hidalgo">
                                </button>
                                <figcaption>Historia minera y urbana</figcaption>
                            </figure>
                            <figure class="foto-historia">
                                <button type="button" class="foto-historia-boton" aria-label="Ampliar imagen: Naturaleza">
                                    <img src="img/Bosque-de-las-Truchas.webp" alt="Bosque de las Truchas en Hidalgo">
                                </button>
                                <figcaption>Naturaleza</figcaption>
                            </figure>
                            <figure class="foto-historia">
                                <button type="button" class="foto-historia-boton" aria-label="Ampliar imagen: Legado tolteca">
                                    <img src="img/altlantes-tula.webp" alt="Atlantes toltecas de Tula">
                                </button>
                                <figcaption>Legado tolteca</figcaption>
                            </figure>
                        </div>
                        <dialog class="visor-foto-historia" aria-label="Imagen ampliada">
                            <button type="button" class="visor-foto-cerrar" aria-label="Cerrar imagen ampliada">&times;</button>
                            <img class="visor-foto-imagen" alt="">
                            <p class="visor-foto-descripcion"></p>
                        </dialog>
                    </div>
                </div>
            </section>

            <section class="seccion-legado-hidalgo" id="legado-hidalgo">
                <div class="contenedor contenido-legado-hidalgo">
                    <div class="imagen-legado-hidalgo">
                        <img src="img/atlantes-tula-2.webp" alt="Atlantes toltecas del sitio arqueológico de Tula">
                    </div>
                    <div class="texto-legado-hidalgo">
                        <span class="etiqueta-seccion">Legado que permanece</span>
                        <h2 class="titulo-seccion">Hidalgo: memoria tolteca, ingeniería virreinal y tradición minera</h2>
                        <p>
                            En Tula de Allende se encuentra la antigua Tollan-Xicocotitlan, uno de los centros más importantes del México prehispánico. Sus atlantes representan guerreros toltecas y forman parte de un conjunto arqueológico que permite conocer el desarrollo urbano, artístico y ceremonial de esta cultura.
                        </p>
                        <p>
                            La historia del estado también se reconoce en el Acueducto del Padre Tembleque. Construido entre 1555 y 1572 con la participación de comunidades locales, este sistema hidráulico une conocimientos mesoamericanos y europeos; fue inscrito como Patrimonio Mundial por la UNESCO en 2015.
                        </p>
                        <div class="datos-legado-hidalgo">
                            <div><strong>900 d. C.</strong><span>Inicio del auge de Tula en el Posclásico temprano.</span></div>
                            <div><strong>1555–1572</strong><span>Construcción del Acueducto del Padre Tembleque.</span></div>
                            <div><strong>2015</strong><span>Inscripción del acueducto como Patrimonio Mundial.</span></div>
                        </div>
                        <p class="fuentes-legado">Fuentes: <a href="https://www.inah.gob.mx/zonas/zona-arqueologica-y-museo-de-sitio-de-tula" target="_blank" rel="noopener noreferrer">INAH</a> y <a href="https://whc.unesco.org/es/list/1463" target="_blank" rel="noopener noreferrer">UNESCO</a>.</p>
                    </div>
                </div>
            </section>

            <section class="seccion-destacados" id="destinos-destacados">
                <div class="contenedor">
                    <div class="texto-centro">
                        <span class="etiqueta-seccion">Lo más popular</span>
                        <h2 class="titulo-seccion">Destinos destacados</h2>
                        <p class="texto-seccion">Los lugares más visitados y mejor valorados por nuestros viajeros.</p>
                    </div>

                    <?php if ($destinosDestacados === []): ?>
                        <p class="texto-centro">Próximamente mostraremos nuestros destinos destacados.</p>
                    <?php else: ?>
                        <div class="rejilla-destacados">
                            <?php foreach ($destinosDestacados as $destino): ?>
                                <?php
                                $claseCategoria = match ($destino['categoria_slug']) {
                                    'naturaleza' => 'etiqueta-naturaleza',
                                    'gastronomia' => 'etiqueta-gastronomia',
                                    default => 'etiqueta-pueblo',
                                };
                                ?>
                                <a href="html/detalle.php?id=<?= e(rawurlencode($destino['slug'])) ?>" class="tarjeta-destino">
                                    <div class="imagen-destino">
                                        <img src="<?= e($destino['imagen']) ?>" alt="<?= e($destino['nombre']) ?>">
                                        <span class="etiqueta-categoria <?= $claseCategoria ?>"><?= e($destino['categoria']) ?></span>
                                    </div>
                                    <div class="info-destino">
                                        <h3><?= e($destino['nombre']) ?></h3>
                                        <p class="ubicacion-destino"><i class="fa-solid fa-location-dot"></i> <?= e($destino['ubicacion']) ?></p>
                                        <p class="resumen-destino"><?= e($destino['resumen']) ?></p>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="texto-centro contenedor-boton-ver-mas">
                        <a href="html/explorar.php" class="boton-ver-mas">Ver todos los destinos <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </section>

            <section class="seccion-cta" id="seccion-mapa-cta">
                <div class="fondo-cta">
                    <img src="img/reloj_hidalgo_banner.webp" alt="Vista panorámica de Hidalgo" class="imagen-cta">
                </div>
                <div class="contenido-cta">
                    <div class="contenedor texto-centro">
                        <i class="fa-solid fa-map-location-dot icono-cta"></i>
                        <h2>Descubre Hidalgo en el mapa</h2>
                        <a href="html/mapa.php" class="boton-cta">Abrir mapa interactivo <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </section>

        </main>

        <?php require dirname(__DIR__) . '/app/views/partials/footer.php'; ?>

        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <!-- Lógica principal -->
        <script src="js/principal.js"></script>
    </body>
</html>
