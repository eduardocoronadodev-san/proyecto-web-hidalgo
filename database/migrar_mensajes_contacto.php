<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS mensajes_contacto (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        nombre VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        tipo_consulta ENUM("sugerencia","correccion","problema","colaboracion") NOT NULL DEFAULT "sugerencia",
        destino_id INT UNSIGNED NULL,
        asunto VARCHAR(180) NOT NULL,
        mensaje TEXT NOT NULL,
        adjunto_ruta VARCHAR(100) NULL,
        adjunto_nombre VARCHAR(255) NULL,
        adjunto_mime VARCHAR(50) NULL,
        adjunto_tamano INT UNSIGNED NULL,
        consentimiento_privacidad TINYINT(1) NOT NULL DEFAULT 0,
        estado ENUM("nuevo", "leido", "archivado") NOT NULL DEFAULT "nuevo",
        creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_mensajes_estado_fecha (estado, creado_en),
        KEY idx_mensajes_destino (destino_id),
        CONSTRAINT fk_mensajes_contacto_destino
            FOREIGN KEY (destino_id) REFERENCES destinos (id)
            ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$columnas = $pdo->query('SHOW COLUMNS FROM mensajes_contacto')->fetchAll();
$nombresColumnas = array_column($columnas, 'Field');
$migracionesColumnas = [
    'tipo_consulta' => 'ALTER TABLE mensajes_contacto ADD COLUMN tipo_consulta ENUM("sugerencia","correccion","problema","colaboracion") NOT NULL DEFAULT "sugerencia" AFTER email',
    'destino_id' => 'ALTER TABLE mensajes_contacto ADD COLUMN destino_id INT UNSIGNED NULL AFTER tipo_consulta',
    'adjunto_ruta' => 'ALTER TABLE mensajes_contacto ADD COLUMN adjunto_ruta VARCHAR(100) NULL AFTER mensaje',
    'adjunto_nombre' => 'ALTER TABLE mensajes_contacto ADD COLUMN adjunto_nombre VARCHAR(255) NULL AFTER adjunto_ruta',
    'adjunto_mime' => 'ALTER TABLE mensajes_contacto ADD COLUMN adjunto_mime VARCHAR(50) NULL AFTER adjunto_nombre',
    'adjunto_tamano' => 'ALTER TABLE mensajes_contacto ADD COLUMN adjunto_tamano INT UNSIGNED NULL AFTER adjunto_mime',
    'consentimiento_privacidad' => 'ALTER TABLE mensajes_contacto ADD COLUMN consentimiento_privacidad TINYINT(1) NOT NULL DEFAULT 0 AFTER adjunto_tamano',
];

foreach ($migracionesColumnas as $nombre => $sql) {
    if (!in_array($nombre, $nombresColumnas, true)) {
        $pdo->exec($sql);
        $nombresColumnas[] = $nombre;
    }
}

$indices = $pdo->query('SHOW INDEX FROM mensajes_contacto')->fetchAll();
$nombresIndices = array_unique(array_column($indices, 'Key_name'));
if (!in_array('idx_mensajes_destino', $nombresIndices, true)) {
    $pdo->exec('ALTER TABLE mensajes_contacto ADD KEY idx_mensajes_destino (destino_id)');
}

$fk = $pdo->prepare(
    'SELECT COUNT(*)
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = "mensajes_contacto"
       AND COLUMN_NAME = "destino_id"
       AND REFERENCED_TABLE_NAME = "destinos"'
);
$fk->execute();
if ((int) $fk->fetchColumn() === 0) {
    $huérfanos = (int) $pdo->query(
        'SELECT COUNT(*)
         FROM mensajes_contacto mc
         LEFT JOIN destinos d ON d.id = mc.destino_id
         WHERE mc.destino_id IS NOT NULL AND d.id IS NULL'
    )->fetchColumn();
    if ($huérfanos > 0) {
        throw new RuntimeException(
            'Hay mensajes con destinos inexistentes; corrige esos registros antes de añadir la clave foránea.'
        );
    }
    $pdo->exec(
        'ALTER TABLE mensajes_contacto
         ADD CONSTRAINT fk_mensajes_contacto_destino
         FOREIGN KEY (destino_id) REFERENCES destinos (id)
         ON UPDATE CASCADE ON DELETE SET NULL'
    );
}

printf("Migración de mensajes de contacto lista. Columnas verificadas: %d.\n", count($nombresColumnas));
