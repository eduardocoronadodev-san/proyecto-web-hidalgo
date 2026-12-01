<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = null;

try {
    $jsonPath = __DIR__ . '/destinos.json';
    $destinos = json_decode(
        file_get_contents($jsonPath),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($destinos) || $destinos === []) {
        throw new RuntimeException('El archivo JSON no contiene destinos.');
    }

    $pdo = db();
    $cantidadExistente = (int) $pdo->query('SELECT COUNT(*) FROM destinos')->fetchColumn();
    if ($cantidadExistente !== 0) {
        throw new RuntimeException(
            'La tabla destinos ya contiene registros; se canceló para evitar duplicados o sobrescrituras.'
        );
    }

    $categorias = $pdo->query('SELECT id, slug FROM categorias')->fetchAll();
    $categoriaIdPorSlug = [];
    foreach ($categorias as $categoria) {
        $categoriaIdPorSlug[$categoria['slug']] = (int) $categoria['id'];
    }

    $pdo->beginTransaction();

    $insertarDestino = $pdo->prepare(
        'INSERT INTO destinos
            (categoria_id, slug, nombre, etiqueta, municipio, resumen,
             descripcion_html, historia_html, recomendaciones_html, latitud, longitud, destacado, activo)
         VALUES
            (:categoria_id, :slug, :nombre, :etiqueta, :municipio, :resumen,
             :descripcion, :historia, :recomendaciones, :latitud, :longitud, :destacado, 1)'
    );
    $insertarItem = $pdo->prepare(
        'INSERT INTO destino_items (destino_id, tipo, contenido, orden)
         VALUES (:destino_id, :tipo, :contenido, :orden)'
    );
    $insertarMedio = $pdo->prepare(
        'INSERT INTO medios
            (destino_id, tipo, ruta, nombre_original, mime_type, tamano_bytes,
             titulo, texto_alternativo, es_principal, orden)
         VALUES
            (:destino_id, :tipo, :ruta, :nombre_original, :mime_type, :tamano_bytes,
             :titulo, :texto_alternativo, :es_principal, :orden)'
    );

    $conteoMedios = 0;
    $conteoItems = 0;

    foreach ($destinos as $destino) {
        $slugCategoria = $destino['categoria'] ?? '';
        if (!isset($categoriaIdPorSlug[$slugCategoria])) {
            throw new RuntimeException('Categoría desconocida para el destino: ' . ($destino['id'] ?? 'sin slug'));
        }

        $coordenadas = $destino['coordenadas'] ?? null;
        $insertarDestino->execute([
            'categoria_id' => $categoriaIdPorSlug[$slugCategoria],
            'slug' => $destino['id'],
            'nombre' => $destino['nombre'],
            'etiqueta' => $destino['etiqueta'] ?? null,
            'municipio' => $destino['ubicacion'],
            'resumen' => $destino['resumen'],
            // El catálogo actual contiene texto plano; el editor HTML se integrará después.
            'descripcion' => $destino['descripcion'],
            'historia' => $destino['historia'] ?? null,
            'recomendaciones' => $destino['recomendaciones'] ?? null,
            'latitud' => isset($coordenadas[0]) ? (float) $coordenadas[0] : null,
            'longitud' => isset($coordenadas[1]) ? (float) $coordenadas[1] : null,
            'destacado' => !empty($destino['destacado']) ? 1 : 0,
        ]);
        $destinoId = (int) $pdo->lastInsertId();

        foreach (['atractivo' => 'atractivos', 'actividad' => 'actividades'] as $tipo => $campo) {
            foreach (($destino[$campo] ?? []) as $indice => $contenido) {
                $insertarItem->execute([
                    'destino_id' => $destinoId,
                    'tipo' => $tipo,
                    'contenido' => $contenido,
                    'orden' => $indice,
                ]);
                $conteoItems++;
            }
        }

        $imagenes = array_merge(
            [['ruta' => $destino['imagen'], 'principal' => true]],
            array_map(static fn (string $ruta): array => ['ruta' => $ruta, 'principal' => false], $destino['galeria'] ?? [])
        );

        foreach ($imagenes as $indice => $imagen) {
            $rutaOriginal = str_replace('\\', '/', $imagen['ruta']);
            if (!str_starts_with($rutaOriginal, '../img/')) {
                throw new RuntimeException('Ruta de imagen no permitida en el destino: ' . $destino['id']);
            }

            $ruta = substr($rutaOriginal, 3);
            $rutaAbsoluta = PUBLIC_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ruta);
            if (!is_file($rutaAbsoluta)) {
                throw new RuntimeException('No se encontró el archivo de imagen: ' . $ruta);
            }

            $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
            $mimesPermitidos = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            ];
            if (!isset($mimesPermitidos[$extension])) {
                throw new RuntimeException('Extensión de imagen no reconocida: ' . $ruta);
            }

            $insertarMedio->execute([
                'destino_id' => $destinoId,
                'tipo' => 'imagen',
                'ruta' => $ruta,
                'nombre_original' => basename($ruta),
                'mime_type' => $mimesPermitidos[$extension],
                'tamano_bytes' => filesize($rutaAbsoluta),
                'titulo' => null,
                'texto_alternativo' => $destino['nombre'],
                'es_principal' => $imagen['principal'] ? 1 : 0,
                'orden' => $indice,
            ]);
            $conteoMedios++;
        }
    }

    $pdo->commit();
    printf(
        "Importación terminada: %d destinos, %d elementos y %d imágenes.\n",
        count($destinos),
        $conteoItems,
        $conteoMedios
    );
} catch (Throwable $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Importación cancelada: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
