# Línea base para la integración PHP de Explora Hidalgo

> Este inventario describe el estado observado al finalizar la fase 1, antes de la migración PHP de la fase 2. El estado posterior está documentado en `docs/PHASE-2.md`.

## Inventario actual

El proyecto es un sitio frontend estático. No contiene código PHP, esquema MySQL, configuración de conexión ni autenticación.

| Ruta actual | Función | Recursos propios principales |
|---|---|---|
| `index.html` | Portada, categorías, contenido informativo y cuatro destinos destacados | `css/style.css`, `css/inicio.css`, `js/principal.js`, `img/` |
| `html/explorar.html` | Catálogo con filtros, búsqueda y favoritos | `css/style.css`, `css/explorar.css`, `js/datos-destinos.js`, `js/explorar.js` |
| `html/detalle.html?id={slug}` | Ficha, galería, recomendaciones, mapa y sugerencias | `css/style.css`, `css/detalle.css`, `js/datos-destinos.js`, `js/detalle.js`, `js/limite-hidalgo.js` |
| `html/mapa.html` | Mapa general, filtros y lista de destinos | `css/style.css`, `css/mapa.css`, `js/datos-destinos.js`, `js/limite-hidalgo.js`, `js/mapa.js` |
| `html/acerca.html` | Información del proyecto y formulario de contacto demostrativo | `css/style.css`, `css/acerca.css`, `js/acerca.js` |

Los estilos compartidos están en `css/style.css`; los estilos específicos están separados por página. Las imágenes actuales están en `img/`. Los datos de destinos, incluida su ubicación, descripción, galería, atractivos y actividades, viven en `js/datos-destinos.js`; el límite estatal está en `js/limite-hidalgo.js`.

## Conteo confirmado

`js/datos-destinos.js` contiene 17 registros: 9 Pueblos Mágicos, 4 destinos de Naturaleza y 4 de Gastronomía. Se actualizaron los valores iniciales del contador del catálogo y del panel del mapa para que muestren 17; el JavaScript vuelve a calcularlos al cargar y filtrar los datos.

## Bibliotecas y comportamiento actual

- Bootstrap 5.3.3, Font Awesome 6.5.1 y Google Fonts (Inter) se cargan desde CDN.
- Leaflet 1.9.4 se usa en el mapa y las fichas; el mapa base emplea teselas de CARTO y atribución de OpenStreetMap/CARTO.
- SweetAlert2 se carga en “Acerca de”; allí solo muestra una confirmación local y el formulario no transmite datos.
- Los favoritos usan `localStorage`; no hay AJAX, `fetch`, llamadas a API ni persistencia en servidor.
- No se encontró un editor enriquecido.

## Hallazgos a corregir durante las fases correspondientes

- La etiqueta de imagen del pie de `html/mapa.html` está mal formada (`src` y `alt` quedaron unidos), por lo que esa referencia no se resuelve correctamente.
- `html/detalle.html` muestra el primer destino como alternativa cuando el parámetro `id` falta o es inválido.
- `html/acerca.html` y `js/acerca.js` simulan el envío del formulario; todavía no existe un destino de backend.
- La portada contiene cuatro tarjetas de destinos escritas manualmente, mientras que catálogo, ficha y mapa leen el arreglo JavaScript.
- Hay navegación y pie repetidos en las páginas; pueden convertirse en includes PHP comunes.
- `bustrap/` está vacía y no es necesaria para la propuesta; Bootstrap se obtiene de CDN.

## Raíz pública propuesta para hosting

La estructura objetivo propuesta es usar `public/` como **document root** del sitio PHP. Las páginas servidas al navegador y los recursos públicos vivirían dentro de esa carpeta; configuración, conexión PDO, autenticación y lógica interna quedarían fuera de ella. Esto reduce la posibilidad de exponer archivos internos por URL.

El proyecto aún no identifica proveedor de hosting. Por eso `public/` es la decisión de arquitectura para la migración, no una configuración ya verificada en un servidor. Antes del despliegue habrá que comprobar si el proveedor permite seleccionar esa carpeta como raíz web; si no, se adaptará la estructura al document root que ofrezca.

## Guía para migración sin rediseño

- Convertir las páginas públicas gradualmente a PHP y conservar sus clases, CSS y distribución actual.
- Mantener `css/`, `js/` e `img/` como recursos del frontend al moverlos a `public/assets/`, ajustando sus rutas.
- Reemplazar progresivamente `datos-destinos.js` por consultas PDO para catálogo, detalle y mapa; mantener `limite-hidalgo.js` como recurso estático.
- Extraer navegación y pie repetidos a includes PHP. No mover ni reescribir páginas hasta completar la fase de preparación.

## Estado del repositorio al iniciar esta preparación

Antes de los cambios de esta fase, Git ya reportaba modificaciones locales en `html/explorar.html` (espacio en blanco antes del cierre del pie) y `css/mapa.css` (línea vacía eliminada). Se conservaron ambas modificaciones.
