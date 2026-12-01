<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function valorSql(mixed $valor): string
{
    if ($valor === null) {
        return 'NULL';
    }
    if (is_bool($valor)) {
        return $valor ? '1' : '0';
    }
    if (is_int($valor) || is_float($valor)) {
        if (is_float($valor) && !is_finite($valor)) {
            throw new RuntimeException('El SQL de salida no admite valores numéricos no finitos.');
        }
        return (string) $valor;
    }
    if (!is_string($valor)) {
        throw new RuntimeException('Tipo de dato no admitido al generar el SQL.');
    }

    return "CONVERT(X'" . bin2hex($valor) . "' USING utf8mb4)";
}

function numeroDecimal(mixed $valor): string
{
    return $valor === null ? 'NULL' : sprintf('%.7F', (float) $valor);
}

try {
    $root = dirname(__DIR__);
    $destinos = json_decode(
        file_get_contents(__DIR__ . '/destinos.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    if (!is_array($destinos) || $destinos === []) {
        throw new RuntimeException('El catálogo no contiene destinos.');
    }

    $argumentos = array_slice($argv, 1);
    $forzar = in_array('--force', $argumentos, true);
    $rutas = array_values(array_filter($argumentos, static fn (string $arg): bool => $arg !== '--force'));
    if (count($rutas) > 1) {
        throw new RuntimeException('Indica como máximo una ruta de salida.');
    }
    $salida = $rutas[0] ?? (__DIR__ . '/destinos_seed.sql');
    if (is_file($salida) && !$forzar) {
        throw new RuntimeException('El archivo de salida ya existe; usa --force para reemplazarlo.');
    }

    $lineas = [
        'SET NAMES utf8mb4;',
        'START TRANSACTION;',
        '',
    ];
    $conteoItems = 0;
    $conteoMedios = 0;

    foreach ($destinos as $destino) {
        $categoria = valorSql((string) ($destino['categoria'] ?? ''));
        $latitud = numeroDecimal($destino['coordenadas'][0] ?? null);
        $longitud = numeroDecimal($destino['coordenadas'][1] ?? null);
        $lineas[] = 'INSERT INTO destinos';
        $lineas[] = '    (categoria_id, slug, nombre, etiqueta, municipio, resumen,';
        $lineas[] = '     descripcion_html, historia_html, recomendaciones_html, latitud, longitud, destacado, activo)';
        $lineas[] = 'SELECT c.id, '
            . valorSql((string) $destino['id']) . ', '
            . valorSql((string) $destino['nombre']) . ', '
            . valorSql(isset($destino['etiqueta']) ? (string) $destino['etiqueta'] : null) . ', '
            . valorSql((string) $destino['ubicacion']) . ', '
            . valorSql((string) $destino['resumen']) . ', '
            . valorSql((string) $destino['descripcion']) . ', '
            . valorSql(isset($destino['historia']) ? (string) $destino['historia'] : null) . ', '
            . valorSql(isset($destino['recomendaciones']) ? (string) $destino['recomendaciones'] : null) . ', '
            . $latitud . ', ' . $longitud . ', '
            . (!empty($destino['destacado']) ? '1' : '0') . ', 1';
        $lineas[] = 'FROM categorias c WHERE c.slug = ' . $categoria . ' LIMIT 1;';
        $lineas[] = 'SET @destino_id = LAST_INSERT_ID();';

        foreach (['atractivo' => 'atractivos', 'actividad' => 'actividades'] as $tipo => $campo) {
            foreach (($destino[$campo] ?? []) as $orden => $contenido) {
                $lineas[] = 'INSERT INTO destino_items (destino_id, tipo, contenido, orden) VALUES ('
                    . '@destino_id, ' . valorSql($tipo) . ', ' . valorSql((string) $contenido) . ', ' . $orden . ');';
                $conteoItems++;
            }
        }

        $imagenes = array_merge(
            [['ruta' => $destino['imagen'], 'principal' => true]],
            array_map(
                static fn (string $ruta): array => ['ruta' => $ruta, 'principal' => false],
                $destino['galeria'] ?? []
            )
        );
        foreach ($imagenes as $orden => $imagen) {
            $rutaOriginal = str_replace('\\', '/', (string) $imagen['ruta']);
            if (!str_starts_with($rutaOriginal, '../img/')) {
                throw new RuntimeException('Ruta de imagen no permitida: ' . $destino['id']);
            }
            $ruta = substr($rutaOriginal, 3);
            $rutaAbsoluta = $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $ruta);
            if (!is_file($rutaAbsoluta)) {
                throw new RuntimeException('No se encontró la imagen: ' . $ruta);
            }

            $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
            $mimes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            ];
            if (!isset($mimes[$extension])) {
                throw new RuntimeException('Extensión de imagen no reconocida: ' . $ruta);
            }

            $lineas[] = 'INSERT INTO medios';
            $lineas[] = '    (destino_id, tipo, ruta, nombre_original, mime_type, tamano_bytes, es_principal, orden)';
            $lineas[] = 'VALUES (@destino_id, ' . valorSql('imagen') . ', ' . valorSql($ruta) . ', '
                . valorSql(basename($ruta)) . ', ' . valorSql($mimes[$extension]) . ', '
                . filesize($rutaAbsoluta) . ', ' . (!empty($imagen['principal']) ? '1' : '0') . ', ' . $orden . ');';
            $conteoMedios++;
        }
        $lineas[] = '';
    }

    $lineas[] = 'COMMIT;';
    $contenidoSql = implode(PHP_EOL, $lineas) . PHP_EOL;
    $directorioSalida = dirname($salida);
    if (!is_dir($directorioSalida)) {
        throw new RuntimeException('La carpeta de salida no existe: ' . $directorioSalida);
    }
    if (file_put_contents($salida, $contenidoSql, LOCK_EX) === false) {
        throw new RuntimeException('No fue posible escribir el archivo SQL.');
    }

    printf(
        "SQL generado: %d destinos, %d elementos, %d imágenes en %s\n",
        count($destinos),
        $conteoItems,
        $conteoMedios,
        $salida
    );
} catch (Throwable $exception) {
    fwrite(STDERR, 'Generación cancelada: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
