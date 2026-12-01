# Fase 3: conexión PDO

La conexión está definida en `app/config/database.php` mediante `db()`. La función abre una única conexión por petición y deja que PDO lance excepciones, use resultados asociativos y prepare consultas nativas. `app/bootstrap.php` carga la definición, pero no conecta por sí solo; las páginas públicas pueden seguir cargando mientras ninguna necesite MySQL.

## Configuración local predeterminada

La conexión espera MySQL/MariaDB en `127.0.0.1:3306`, base `explora_hidalgo`, usuario `root` y contraseña vacía, que son los valores habituales de una instalación local de XAMPP sin contraseña configurada. Si XAMPP tiene otros datos, define estas variables de entorno antes de iniciar PHP:

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

En producción todas deben configurarse para el hosting y nunca deben publicarse en Git ni exponerse al navegador. Los errores detallados se escriben en el log de PHP; la excepción que recibe la aplicación muestra un mensaje genérico.

El esquema SQL se importa por separado; PHP no ejecuta DDL automáticamente. La siguiente fase ya trasladó el catálogo inicial e integró consultas de lectura en las páginas públicas.

## Estado de esta instalación

La conexión local PDO se abrió correctamente y se confirmó que la base tiene las siete tablas del esquema y tres categorías. La fase 4 migró los destinos; su resultado se detalla en `docs/PHASE-4.md`.
