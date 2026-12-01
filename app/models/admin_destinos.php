<?php
declare(strict_types=1);

function obtenerDestinosAdministracion(PDO $pdo): array
{
    return $pdo->query(
        'SELECT d.id, d.slug, d.nombre, d.municipio, d.destacado, d.activo,
                d.actualizado_en, c.nombre AS categoria
         FROM destinos d
         INNER JOIN categorias c ON c.id = d.categoria_id
         ORDER BY d.nombre'
    )->fetchAll();
}

function obtenerCategorias(PDO $pdo): array
{
    return $pdo->query('SELECT id, slug, nombre FROM categorias ORDER BY nombre')->fetchAll();
}

function obtenerDestinoAdministracion(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT d.*, c.slug AS categoria_slug,
                GROUP_CONCAT(CASE WHEN di.tipo = "atractivo" THEN di.contenido END
                    ORDER BY di.orden SEPARATOR "\n") AS atractivos,
                GROUP_CONCAT(CASE WHEN di.tipo = "actividad" THEN di.contenido END
                    ORDER BY di.orden SEPARATOR "\n") AS actividades
         FROM destinos d
         INNER JOIN categorias c ON c.id = d.categoria_id
         LEFT JOIN destino_items di ON di.destino_id = d.id
         WHERE d.id = :id
         GROUP BY d.id'
    );
    $stmt->execute(['id' => $id]);
    $destino = $stmt->fetch();
    if ($destino !== false) {
        foreach (['descripcion_html', 'historia_html', 'recomendaciones_html'] as $campo) {
            $destino[$campo] = sanitizarHtmlSeguro((string) ($destino[$campo] ?? ''));
        }
    }
    return $destino === false ? null : $destino;
}

function validarSlugDestino(string $slug): bool
{
    return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1
        && strlen($slug) <= 140;
}

function obtenerMediosDestino(PDO $pdo, int $destinoId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, destino_id, ruta, nombre_original, mime_type, tamano_bytes,
                titulo, texto_alternativo, es_principal, orden
         FROM medios
         WHERE destino_id = :destino_id AND tipo = "imagen"
         ORDER BY es_principal DESC, orden, id'
    );
    $stmt->execute(['destino_id' => $destinoId]);
    return $stmt->fetchAll();
}

function guardarCambiosMedios(
    PDO $pdo,
    int $destinoId,
    array $textosAlternativos,
    ?int $principalId,
    array $eliminarIds
): void
{
    $pdo->beginTransaction();
    try {
        $eliminarIds = array_values(array_filter(array_map('intval', $eliminarIds), static fn (int $id): bool => $id > 0));
        $rutasEliminadas = [];

        if ($eliminarIds !== []) {
            $marcadores = implode(',', array_fill(0, count($eliminarIds), '?'));
            $stmt = $pdo->prepare("SELECT id, ruta FROM medios WHERE destino_id = ? AND id IN ($marcadores)");
            $stmt->execute(array_merge([$destinoId], $eliminarIds));
            $rutasEliminadas = $stmt->fetchAll();

            $stmt = $pdo->prepare("DELETE FROM medios WHERE destino_id = ? AND id IN ($marcadores)");
            $stmt->execute(array_merge([$destinoId], $eliminarIds));
        }

        $pdo->prepare(
            'UPDATE medios SET es_principal = 0 WHERE destino_id = :destino_id AND tipo = "imagen"'
        )->execute(['destino_id' => $destinoId]);

        foreach ($textosAlternativos as $medioId => $textoAlternativo) {
            $medioId = (int) $medioId;
            if ($medioId <= 0 || in_array($medioId, $eliminarIds, true)) {
                continue;
            }
            $stmt = $pdo->prepare(
                'UPDATE medios SET texto_alternativo = :texto_alternativo
                 WHERE id = :id AND destino_id = :destino_id'
            );
            $stmt->execute([
                'texto_alternativo' => trim((string) $textoAlternativo),
                'id' => $medioId,
                'destino_id' => $destinoId,
            ]);
        }

        if ($principalId !== null && $principalId > 0 && !in_array($principalId, $eliminarIds, true)) {
            $stmt = $pdo->prepare(
                'UPDATE medios SET es_principal = 1
                 WHERE id = :id AND destino_id = :destino_id AND tipo = "imagen"'
            );
            $stmt->execute(['id' => $principalId, 'destino_id' => $destinoId]);
        }

        $pdo->commit();

        $publicRoot = PUBLIC_ROOT;
        $imgRootReal = realpath($publicRoot . DIRECTORY_SEPARATOR . 'img');
        foreach ($rutasEliminadas as $medio) {
            $rutaRelativa = str_replace(['\\', '/'], '/', (string) $medio['ruta']);
            if (!str_starts_with($rutaRelativa, 'img/')) {
                continue;
            }
            $archivoReal = realpath($publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rutaRelativa));
            if ($archivoReal !== false && $imgRootReal !== false && str_starts_with($archivoReal, $imgRootReal)) {
                @unlink($archivoReal);
            }
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function subirImagenesDestino(PDO $pdo, int $destinoId, array $archivos, string $textoAlternativo, ?int $principalIndex): array
{
    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $directorio = PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'destinos';
    if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
        throw new RuntimeException('No fue posible crear la carpeta de imágenes.');
    }

    $nombres = $archivos['name'] ?? [];
    $temporales = $archivos['tmp_name'] ?? [];
    $errores = $archivos['error'] ?? [];
    $tamanos = $archivos['size'] ?? [];
    $subidas = 0;

    $contarPrincipales = $pdo->prepare(
        'SELECT COUNT(*) FROM medios WHERE destino_id = :destino_id AND tipo = "imagen" AND es_principal = 1'
    );
    $contarPrincipales->execute(['destino_id' => $destinoId]);
    $hayPrincipal = (int) $contarPrincipales->fetchColumn() > 0;

    $ultimoOrden = $pdo->prepare(
        'SELECT COALESCE(MAX(orden), -1) FROM medios WHERE destino_id = :destino_id AND tipo = "imagen"'
    );
    $ultimoOrden->execute(['destino_id' => $destinoId]);
    $orden = (int) $ultimoOrden->fetchColumn() + 1;

    $insertar = $pdo->prepare(
        'INSERT INTO medios
            (destino_id, subido_por, tipo, ruta, nombre_original, mime_type, tamano_bytes,
             titulo, texto_alternativo, es_principal, orden)
         VALUES
            (:destino_id, :subido_por, "imagen", :ruta, :nombre_original, :mime_type, :tamano_bytes,
             NULL, :texto_alternativo, :es_principal, :orden)'
    );

    foreach ($nombres as $indice => $nombreOriginal) {
        if (!isset($errores[$indice]) || (int) $errores[$indice] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ((int) $errores[$indice] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Una imagen no pudo cargarse correctamente.');
        }
        $temporal = (string) ($temporales[$indice] ?? '');
        $tamano = (int) ($tamanos[$indice] ?? 0);
        if (!is_uploaded_file($temporal)) {
            throw new RuntimeException('El archivo recibido no es una subida válida.');
        }
        if ($tamano < 1 || $tamano > 5 * 1024 * 1024) {
            throw new RuntimeException('Cada imagen debe pesar entre 1 byte y 5 MB.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporal);
        if (!is_string($mime) || !isset($permitidos[$mime])) {
            throw new RuntimeException('Solo se permiten imágenes JPG, PNG o WEBP.');
        }
        if (@getimagesize($temporal) === false) {
            throw new RuntimeException('El archivo seleccionado no contiene una imagen válida.');
        }

        $nombreSeguro = 'destino-' . bin2hex(random_bytes(10)) . '.' . $permitidos[$mime];
        $rutaAbsoluta = $directorio . DIRECTORY_SEPARATOR . $nombreSeguro;
        if (!move_uploaded_file($temporal, $rutaAbsoluta)) {
            throw new RuntimeException('No fue posible guardar la imagen en el servidor.');
        }

        $esPrincipal = (!$hayPrincipal && $principalIndex === null && $subidas === 0) || $principalIndex === $indice ? 1 : 0;
        if ($esPrincipal === 1) {
            $pdo->prepare(
                'UPDATE medios SET es_principal = 0 WHERE destino_id = :destino_id AND tipo = "imagen"'
            )->execute(['destino_id' => $destinoId]);
        }

        $administrador = usuarioAdministradorActual();
        $insertar->execute([
            'destino_id' => $destinoId,
            'subido_por' => $administrador['id'] ?? null,
            'ruta' => 'img/destinos/' . $nombreSeguro,
            'nombre_original' => basename((string) $nombreOriginal),
            'mime_type' => $mime,
            'tamano_bytes' => $tamano,
            'texto_alternativo' => $textoAlternativo,
            'es_principal' => $esPrincipal,
            'orden' => $orden,
        ]);

        if ($esPrincipal === 1) {
            $hayPrincipal = true;
        }
        $orden++;
        $subidas++;
    }

    return ['subidas' => $subidas];
}

function guardarDestino(PDO $pdo, array $datos, ?int $id = null): int
{
    $pdo->beginTransaction();

    try {
        if ($id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO destinos
                    (categoria_id, slug, nombre, etiqueta, municipio, resumen,
                     descripcion_html, historia_html, recomendaciones_html,
                     latitud, longitud, destacado, activo)
                 VALUES
                    (:categoria_id, :slug, :nombre, :etiqueta, :municipio, :resumen,
                     :descripcion_html, :historia_html, :recomendaciones_html,
                     :latitud, :longitud, :destacado, :activo)'
            );
        } else {
            $stmt = $pdo->prepare(
                'UPDATE destinos SET
                    categoria_id = :categoria_id,
                    slug = :slug,
                    nombre = :nombre,
                    etiqueta = :etiqueta,
                    municipio = :municipio,
                    resumen = :resumen,
                    descripcion_html = :descripcion_html,
                    historia_html = :historia_html,
                    recomendaciones_html = :recomendaciones_html,
                    latitud = :latitud,
                    longitud = :longitud,
                    destacado = :destacado,
                    activo = :activo
                 WHERE id = :id'
            );
        }

        $stmt->execute([
            'categoria_id' => $datos['categoria_id'],
            'slug' => $datos['slug'],
            'nombre' => $datos['nombre'],
            'etiqueta' => $datos['etiqueta'],
            'municipio' => $datos['municipio'],
            'resumen' => $datos['resumen'],
            'descripcion_html' => $datos['descripcion_html'],
            'historia_html' => $datos['historia_html'],
            'recomendaciones_html' => $datos['recomendaciones_html'],
            'latitud' => $datos['latitud'],
            'longitud' => $datos['longitud'],
            'destacado' => $datos['destacado'],
            'activo' => $datos['activo'],
            ...($id === null ? [] : ['id' => $id]),
        ]);

        $destinoId = $id ?? (int) $pdo->lastInsertId();

        $deleteItems = $pdo->prepare('DELETE FROM destino_items WHERE destino_id = :destino_id');
        $deleteItems->execute(['destino_id' => $destinoId]);

        $insertItem = $pdo->prepare(
            'INSERT INTO destino_items (destino_id, tipo, contenido, orden)
             VALUES (:destino_id, :tipo, :contenido, :orden)'
        );

        foreach ([['atractivo', $datos['atractivos']], ['actividad', $datos['actividades']]] as $grupo) {
            $tipo = $grupo[0];
            $lineas = preg_split('/\r\n|\r|\n/', (string) $grupo[1]) ?: [];
            $orden = 0;
            foreach ($lineas as $linea) {
                $contenido = trim($linea);
                if ($contenido === '') {
                    continue;
                }
                $insertItem->execute([
                    'destino_id' => $destinoId,
                    'tipo' => $tipo,
                    'contenido' => $contenido,
                    'orden' => $orden++,
                ]);
            }
        }

        $pdo->commit();
        return $destinoId;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function eliminarDestino(PDO $pdo, int $id): void
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('SELECT ruta FROM medios WHERE destino_id = :id');
        $stmt->execute(['id' => $id]);
        $rutas = $stmt->fetchAll();

        $delete = $pdo->prepare('DELETE FROM destinos WHERE id = :id');
        $delete->execute(['id' => $id]);

        $pdo->commit();

        $publicRoot = PUBLIC_ROOT;
        foreach ($rutas as $medio) {
            $rutaRelativa = str_replace(['\\', '/'], '/', (string) $medio['ruta']);
            if (!str_starts_with($rutaRelativa, 'img/') && !str_starts_with($rutaRelativa, 'public/img/')) {
                continue;
            }
            $rutaRelativa = str_starts_with($rutaRelativa, 'public/') ? substr($rutaRelativa, 7) : $rutaRelativa;
            $archivo = $publicRoot . '/' . str_replace('/', DIRECTORY_SEPARATOR, $rutaRelativa);
            $archivoReal = realpath($archivo);
            $imgRootReal = realpath($publicRoot . DIRECTORY_SEPARATOR . 'img');
            if ($archivoReal !== false && $imgRootReal !== false && str_starts_with($archivoReal, $imgRootReal)) {
                @unlink($archivoReal);
            }
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
