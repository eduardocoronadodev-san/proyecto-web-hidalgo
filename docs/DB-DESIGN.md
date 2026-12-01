# Diseño inicial de base de datos

El DDL está en `database/schema.sql`. Se preparó para MySQL/MariaDB con InnoDB y `utf8mb4`. No se ha ejecutado y no contiene `CREATE DATABASE`; por ahora es un archivo para revisar.

## Tablas y relaciones

- `roles` 1:N `usuarios`: define `administrador` y `usuario`.
- `categorias` 1:N `destinos`: las tres categorías corresponden a los slugs actuales del catálogo.
- `destinos` 1:N `destino_items`: cada destino conserva listas ordenadas de atractivos y actividades.
- `destinos` 1:N `medios`: cada imagen o PDF se relaciona con su destino; se guarda la ruta, MIME, tamaño y metadatos, no los bytes del archivo.
- `usuarios` 1:N `medios`: registra quién subió un archivo; si se elimina la cuenta, el medio puede permanecer sin ese dato.
- `destinos` 1:N `resenas` y `usuarios` 1:N `resenas`: las reseñas requieren cuenta y quedan pendientes de moderación.

## Correspondencia con `datos-destinos.js`

| Campo frontend | Destino en MySQL |
|---|---|
| `id` | `destinos.slug` |
| `nombre`, `etiqueta`, `ubicacion` | `nombre`, `etiqueta`, `municipio` |
| `categoria` | Relación a `categorias.slug` |
| `resumen`, `descripcion`, `historia`, `recomendaciones` | Campos de texto de `destinos` |
| `coordenadas` | `latitud` y `longitud` |
| `atractivos`, `actividades` | Filas de `destino_items` con tipo y orden |
| `imagen`, `galeria` | Registros `medios` de tipo `imagen`; una imagen se marca como principal |

## Decisiones para revisar

- `resenas` tiene una restricción única por usuario y destino: un usuario puede tener una reseña editable por destino.
- La calificación debe estar entre 1 y 5. La aplicación PHP también debe validarla, aunque el servidor aplique `CHECK`.
- `activo` en destinos y usuarios permite ocultar o deshabilitar registros sin borrarlos.
- Las claves foráneas evitan borrar una categoría que todavía se usa y protegen usuarios que ya tienen reseñas. Si se elimina un destino, se borran sus filas asociadas; el código PHP deberá ocuparse también de borrar los archivos del disco.
- La base no incluye una cuenta de administrador ni contraseñas iniciales. La cuenta se debe crear después mediante PHP usando `password_hash()`.
- El panel debe garantizar que haya como máximo una imagen principal por destino y validar rangos de coordenadas; esas reglas dependen también de la lógica de aplicación.

Para probarlo más adelante habrá que crear una base vacía desde MySQL/phpMyAdmin e importar el SQL. No se debe importar hasta revisar este esquema y confirmar el motor/versión disponible en XAMPP o en el hosting.
