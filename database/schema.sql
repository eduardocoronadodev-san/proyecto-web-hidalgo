
SET NAMES utf8mb4;

CREATE TABLE roles (
    id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(30) NOT NULL,
    descripcion VARCHAR(150) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rol_id TINYINT UNSIGNED NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_rol_activo (rol_id, activo),
    CONSTRAINT fk_usuarios_rol
        FOREIGN KEY (rol_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(60) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_slug (slug),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE destinos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    categoria_id SMALLINT UNSIGNED NOT NULL,
    slug VARCHAR(140) NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    etiqueta VARCHAR(120) NULL,
    municipio VARCHAR(120) NOT NULL,
    resumen VARCHAR(600) NOT NULL,
    descripcion_html MEDIUMTEXT NOT NULL,
    historia_html MEDIUMTEXT NULL,
    recomendaciones_html TEXT NULL,
    latitud DECIMAL(10,7) NULL,
    longitud DECIMAL(10,7) NULL,
    destacado TINYINT(1) NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_destinos_slug (slug),
    KEY idx_destinos_categoria_activo (categoria_id, activo),
    KEY idx_destinos_destacado_activo (destacado, activo),
    CONSTRAINT fk_destinos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE destino_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    destino_id INT UNSIGNED NOT NULL,
    tipo ENUM('atractivo', 'actividad') NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_destino_items_orden (destino_id, tipo, orden),
    CONSTRAINT fk_destino_items_destino
        FOREIGN KEY (destino_id) REFERENCES destinos (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    destino_id INT UNSIGNED NOT NULL,
    subido_por INT UNSIGNED NULL,
    tipo ENUM('imagen', 'pdf') NOT NULL,
    ruta VARCHAR(500) NOT NULL,
    nombre_original VARCHAR(255) NULL,
    mime_type VARCHAR(100) NOT NULL,
    tamano_bytes INT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NULL,
    texto_alternativo VARCHAR(255) NULL,
    es_principal TINYINT(1) NOT NULL DEFAULT 0,
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_medios_ruta (ruta),
    KEY idx_medios_destino_tipo_orden (destino_id, tipo, orden),
    KEY idx_medios_subido_por (subido_por),
    CONSTRAINT fk_medios_destino
        FOREIGN KEY (destino_id) REFERENCES destinos (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_medios_usuario
        FOREIGN KEY (subido_por) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resenas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    destino_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    calificacion TINYINT UNSIGNED NOT NULL,
    comentario TEXT NOT NULL,
    estado ENUM('pendiente', 'aprobada', 'rechazada') NOT NULL DEFAULT 'pendiente',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_resenas_usuario_destino (usuario_id, destino_id),
    KEY idx_resenas_destino_estado_fecha (destino_id, estado, creado_en),
    CONSTRAINT chk_resenas_calificacion CHECK (calificacion BETWEEN 1 AND 5),
    CONSTRAINT fk_resenas_destino
        FOREIGN KEY (destino_id) REFERENCES destinos (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_resenas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo inicial. Las claves numéricas se generan automáticamente.
INSERT INTO roles (nombre, descripcion) VALUES
    ('administrador', 'Puede gestionar el contenido y moderar reseñas.'),
    ('usuario', 'Puede iniciar sesión y publicar reseñas.');

INSERT INTO categorias (slug, nombre, descripcion) VALUES
    ('pueblos-magicos', 'Pueblos Mágicos', 'Localidades con patrimonio, historia y tradiciones.'),
    ('naturaleza', 'Naturaleza y aventura', 'Espacios naturales y actividades al aire libre.'),
    ('gastronomia', 'Gastronomía tradicional', 'Platillos y productos tradicionales de Hidalgo.');

CREATE TABLE mensajes_contacto (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    tipo_consulta ENUM('sugerencia','correccion','problema','colaboracion') NOT NULL DEFAULT 'sugerencia',
    destino_id INT UNSIGNED NULL,
    asunto VARCHAR(180) NOT NULL,
    mensaje TEXT NOT NULL,
    adjunto_ruta VARCHAR(100) NULL,
    adjunto_nombre VARCHAR(255) NULL,
    adjunto_mime VARCHAR(50) NULL,
    adjunto_tamano INT UNSIGNED NULL,
    consentimiento_privacidad TINYINT(1) NOT NULL DEFAULT 0,
    estado ENUM('nuevo', 'leido', 'archivado') NOT NULL DEFAULT 'nuevo',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_mensajes_estado_fecha (estado, creado_en),
    KEY idx_mensajes_destino (destino_id),
    CONSTRAINT fk_mensajes_destino
        FOREIGN KEY (destino_id) REFERENCES destinos (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
