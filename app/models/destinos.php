<?php
declare(strict_types=1);

/** Devuelve destinos activos con el formato que consumen las páginas públicas actuales. */
function obtenerDestinosPublicos(PDO $pdo): array
{
    $destinos = $pdo->query(
        'SELECT d.id AS db_id, d.slug AS id, d.nombre, c.slug AS categoria,
                d.etiqueta, d.municipio AS ubicacion, d.latitud, d.longitud,
                d.resumen, d.descripcion_html AS descripcion,
                d.historia_html AS historia, d.recomendaciones_html AS recomendaciones
         FROM destinos d
         INNER JOIN categorias c ON c.id = d.categoria_id
         WHERE d.activo = 1
         ORDER BY d.id'
    )->fetchAll();

    if ($destinos === []) {
        return [];
    }

    $ids = array_map(static fn (array $destino): int => (int) $destino['db_id'], $destinos);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $porId = [];

    foreach ($destinos as &$destino) {
        foreach (['descripcion', 'historia', 'recomendaciones'] as $campo) {
            $destino[$campo] = sanitizarHtmlSeguro((string) ($destino[$campo] ?? ''));
        }
        $destino['coordenadas'] = $destino['latitud'] !== null && $destino['longitud'] !== null
            ? [(float) $destino['latitud'], (float) $destino['longitud']]
            : null;
        $destino['imagen'] = '';
        $destino['galeria'] = [];
        $destino['atractivos'] = [];
        $destino['actividades'] = [];
        $porId[(int) $destino['db_id']] = &$destino;
        unset($destino['db_id'], $destino['latitud'], $destino['longitud']);
    }
    unset($destino);

    $items = $pdo->prepare(
        "SELECT destino_id, tipo, contenido FROM destino_items
         WHERE destino_id IN ($marcadores)
         ORDER BY destino_id, orden, id"
    );
    $items->execute($ids);
    foreach ($items->fetchAll() as $item) {
        $campo = $item['tipo'] === 'atractivo' ? 'atractivos' : 'actividades';
        $porId[(int) $item['destino_id']][$campo][] = $item['contenido'];
    }

    $medios = $pdo->prepare(
        "SELECT destino_id, ruta, es_principal FROM medios
         WHERE destino_id IN ($marcadores) AND tipo = 'imagen'
         ORDER BY destino_id, es_principal DESC, orden, id"
    );
    $medios->execute($ids);
    foreach ($medios->fetchAll() as $medio) {
        $destinoId = (int) $medio['destino_id'];
        $ruta = '../' . ltrim($medio['ruta'], '/');
        if ((int) $medio['es_principal'] === 1) {
            $porId[$destinoId]['imagen'] = $ruta;
        } else {
            $porId[$destinoId]['galeria'][] = $ruta;
        }
    }

    return array_values($destinos);
}

/** Devuelve hasta cuatro destinos activos marcados como destacados. */
function obtenerDestinosDestacados(PDO $pdo): array
{
    $destinos = $pdo->query(
        'SELECT d.id, d.slug, d.nombre, d.municipio AS ubicacion, d.resumen,
                c.nombre AS categoria, c.slug AS categoria_slug
         FROM destinos d
         INNER JOIN categorias c ON c.id = d.categoria_id
         WHERE d.activo = 1 AND d.destacado = 1
         ORDER BY d.actualizado_en DESC, d.id DESC
         LIMIT 4'
    )->fetchAll();

    if ($destinos === []) {
        return [];
    }

    $ids = array_map(static fn (array $destino): int => (int) $destino['id'], $destinos);
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT destino_id, ruta
         FROM medios
         WHERE destino_id IN ($marcadores)
           AND tipo = 'imagen'
         ORDER BY destino_id, es_principal DESC, orden, id"
    );
    $stmt->execute($ids);

    $imagenes = [];
    foreach ($stmt->fetchAll() as $medio) {
        $destinoId = (int) $medio['destino_id'];
        if (!isset($imagenes[$destinoId])) {
            $imagenes[$destinoId] = 'img/' . ltrim((string) $medio['ruta'], '/');
            if (str_starts_with((string) $medio['ruta'], 'img/')) {
                $imagenes[$destinoId] = ltrim((string) $medio['ruta'], '/');
            }
        }
    }

    foreach ($destinos as &$destino) {
        $destino['imagen'] = $imagenes[(int) $destino['id']] ?? 'img/imagen.webp';
    }
    unset($destino);

    return $destinos;
}
