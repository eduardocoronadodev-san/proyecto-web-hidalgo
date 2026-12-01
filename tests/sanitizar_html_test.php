<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/helpers/view.php';

$html = '<p class="contenedor" onclick="alert(1)">Información <strong style="color:red">válida</strong>'
    . '<script>alert(2)</script><img src="x" onerror="alert(3)">'
    . '<a href="javascript:alert(4)">Enlace</a></p>';
$resultado = sanitizarHtmlSeguro($html);

$debeContener = ['<p>Información ', '<strong>válida</strong>', 'Enlace</p>'];
$noDebeContener = ['onclick', 'onerror', 'javascript:', '<script', '<img', 'class=', 'style='];

foreach ($debeContener as $fragmento) {
    if (!str_contains($resultado, $fragmento)) {
        fwrite(STDERR, "No se conservó el formato esperado: {$fragmento}\n");
        exit(1);
    }
}

foreach ($noDebeContener as $fragmento) {
    if (str_contains($resultado, $fragmento)) {
        fwrite(STDERR, "Se encontró contenido HTML no permitido: {$fragmento}\n");
        exit(1);
    }
}

echo "Prueba de sanitización enriquecida correcta.\n";
