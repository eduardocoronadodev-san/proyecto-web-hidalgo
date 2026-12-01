# Fase 4: migración de destinos y lectura pública

## Datos migrados

`database/destinos.json` conserva una exportación del arreglo frontend que se revisó antes de importarlo. `database/importar_destinos.php` es un importador CLI transaccional: se detiene si `destinos` ya tiene filas, valida categorías y archivos y revierte la transacción si falla. Se ejecutó una vez en la base `explora_hidalgo`.

Resultado de esta migración: 17 destinos, 161 atractivos/actividades y 67 imágenes. No había rutas de imagen repetidas ni faltantes. No se importaron PDFs, usuarios ni reseñas porque no existen registros de esos tipos en el frontend actual.

## Lectura desde MySQL

`app/models/destinos.php` obtiene destinos activos y relaciona categorías, listas, imagen principal y galería mediante PDO. `explorar.php`, `detalle.php` y `mapa.php` serializan solo los datos públicos necesarios y los entregan a los scripts existentes. `datos-destinos.js` ahora es el adaptador que consume ese arreglo; ya no contiene el catálogo duplicado.

La portada conserva por ahora sus cuatro tarjetas destacadas estáticas. El catálogo, las fichas y el mapa leen desde MySQL, preservando el buscador, filtros, favoritos locales, galerías y marcadores actuales.

El importador se ejecuta desde la raíz del proyecto con `php database/importar_destinos.php` únicamente al poblar una tabla destinos vacía. No se debe usar para actualizar contenido; la edición se implementará mediante el CRUD administrativo.
