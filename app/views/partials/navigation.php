<?php cerrarSesionAdministradorEnSitioPublico(); ?>
<header>
    <nav class="navbar navbar-expand-lg barra-navegacion <?= $activePage === 'inicio' ? '' : 'barra-interna' ?>" id="barra-principal">
        <div class="container">
            <a class="navbar-brand marca-nav" href="<?= e(BASE_URL) ?>/index.php">
                <img src="<?= e(BASE_URL) ?>/img/pin-turistico-hidalgo-icono-favicon.png" alt="Pin tur&#xED;stico de Descubre Hidalgo" class="logo-nav">
                Descubre Hidalgo
            </a>
            <button class="navbar-toggler boton-hamburguesa" type="button" data-bs-toggle="collapse" data-bs-target="#menu-navegacion" aria-controls="menu-navegacion" aria-expanded="false" aria-label="Abrir menú de navegación">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu-navegacion">
                <ul class="navbar-nav ms-auto enlaces-nav">
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'inicio' ? 'activo' : '' ?>" href="<?= e(BASE_URL) ?>/index.php"><i class="fa-solid fa-house"></i> Inicio</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'explorar' || $activePage === 'detalle' ? 'activo' : '' ?>" href="<?= e(BASE_URL) ?>/html/explorar.php"><i class="fa-solid fa-compass"></i> Explorar</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'mapa' ? 'activo' : '' ?>" href="<?= e(BASE_URL) ?>/html/mapa.php"><i class="fa-solid fa-map-location-dot"></i> Mapa</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'acerca' ? 'activo' : '' ?>" href="<?= e(BASE_URL) ?>/html/acerca.php"><i class="fa-solid fa-circle-info"></i> Acerca de</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>
