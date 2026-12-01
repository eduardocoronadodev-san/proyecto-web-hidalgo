<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizarHtmlSeguro(string $html): string
{
    if ($html === '') {
        return '';
    }

    if (!class_exists(DOMDocument::class)) {
        throw new RuntimeException('La extensión DOM de PHP es necesaria para procesar contenido enriquecido.');
    }

    $etiquetasPermitidas = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote'];
    $etiquetasPeligrosas = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript'];
    $erroresPrevios = libxml_use_internal_errors(true);

    try {
        $documento = new DOMDocument('1.0', 'UTF-8');
        $htmlCompleto = '<!doctype html><html><head><meta charset="UTF-8"></head><body><div id="rich-content">'
            . $html
            . '</div></body></html>';

        if (!$documento->loadHTML($htmlCompleto, LIBXML_NONET | LIBXML_HTML_NODEFDTD)) {
            throw new RuntimeException('No fue posible procesar el contenido enriquecido.');
        }

        $xpath = new DOMXPath($documento);
        $contenedores = $xpath->query('//*[@id="rich-content"]');
        $contenedor = $contenedores === false ? null : $contenedores->item(0);
        if (!$contenedor instanceof DOMElement) {
            throw new RuntimeException('No fue posible procesar el contenido enriquecido.');
        }

        $hijos = [];
        foreach ($contenedor->childNodes as $hijo) {
            $hijos[] = $hijo;
        }
        foreach ($hijos as $hijo) {
            sanitizarNodoRichText($hijo, $etiquetasPermitidas, $etiquetasPeligrosas);
        }

        $resultado = '';
        foreach ($contenedor->childNodes as $hijo) {
            $serializado = $documento->saveHTML($hijo);
            if ($serializado === false) {
                throw new RuntimeException('No fue posible serializar el contenido enriquecido.');
            }
            $resultado .= $serializado;
        }

        return $resultado;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($erroresPrevios);
    }
}

function sanitizarNodoRichText(DOMNode $nodo, array $permitidas, array $peligrosas): void
{
    if ($nodo instanceof DOMComment) {
        $nodo->parentNode?->removeChild($nodo);
        return;
    }

    if (!$nodo instanceof DOMElement) {
        return;
    }

    $etiqueta = strtolower($nodo->tagName);
    if (in_array($etiqueta, $peligrosas, true)) {
        $nodo->parentNode?->removeChild($nodo);
        return;
    }

    $hijos = [];
    foreach ($nodo->childNodes as $hijo) {
        $hijos[] = $hijo;
    }
    foreach ($hijos as $hijo) {
        sanitizarNodoRichText($hijo, $permitidas, $peligrosas);
    }

    if (!in_array($etiqueta, $permitidas, true)) {
        $padre = $nodo->parentNode;
        if ($padre !== null) {
            while ($nodo->firstChild !== null) {
                $padre->insertBefore($nodo->firstChild, $nodo);
            }
            $padre->removeChild($nodo);
        }
        return;
    }

    while ($nodo->attributes->length > 0) {
        $atributo = $nodo->attributes->item(0);
        if ($atributo !== null) {
            $nodo->removeAttributeNode($atributo);
        }
    }
}
