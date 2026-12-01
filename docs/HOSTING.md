# Publicar en InfinityFree

Guía para el plan gratuito de InfinityFree. No subas contraseñas a Git ni las
envíes por el chat.

## Compatibilidad y límites importantes

- El proyecto requiere PHP 8.0 o posterior. La documentación actual de
  InfinityFree indica PHP 8.4 en el plan gratuito y que no se puede elegir otra
  versión.
- El código requiere las extensiones `pdo_mysql`, `mbstring`, `dom` y
  `fileinfo`, además de las funciones básicas de sesiones y JSON.
- El plan gratuito ofrece MySQL/phpMyAdmin y `.htaccess`, pero no SSH, acceso
  por terminal, Git ni conexión remota a MySQL. Por eso las migraciones y la
  creación del administrador se hacen desde phpMyAdmin, no ejecutando scripts
  PHP en el servidor.
- La carpeta pública fija es `htdocs`. El servidor no usa `public_html`.
- El host MySQL no es `localhost`: copia el hostname, nombre de base, usuario y
  contraseña que aparecen en el panel de InfinityFree.
- PHP `mail()` y cuentas de correo no están disponibles en el plan gratuito.
  Los mensajes del formulario se guardan en la base de datos para revisarlos
  desde el panel administrativo.

Referencias oficiales:
[límites del plan gratuito](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316),
[versión PHP](https://forum.infinityfree.com/t/which-php-version-does-my-website-use/122048),
[subir archivos por FTP](https://forum.infinityfree.com/t/how-to-upload-files-with-ftp/49306),
[migración y base de datos](https://forum.infinityfree.com/t/how-to-migrate-your-website-to-infinityfree/49315).

## 1. Crear la cuenta y la base de datos

1. Crea una cuenta de hosting y elige el dominio o subdominio que usarás.
2. Desde el panel de control de hosting, abre **MySQL Databases** y crea una
   base de datos.
3. Guarda de forma privada los valores exactos que muestre el panel: host
   MySQL, nombre de la base, usuario, contraseña y puerto (normalmente `3306`).
   No uses `localhost`.
4. Abre phpMyAdmin desde el botón del panel; la base de datos solo acepta
   conexiones desde el propio hosting.

## 2. Preparar los archivos

En el espacio FTP de la cuenta, conserva esta estructura:

```text
<carpeta de la cuenta>/
├── app/
├── storage/
│   └── contact/
└── htdocs/
    ├── index.php
    ├── admin/
    ├── html/
    ├── img/
    ├── css/
    ├── js/
    └── .htaccess
```

1. Sube `app/` y `storage/` al mismo nivel que `htdocs`, no dentro de `htdocs`.
   Así la configuración, los adjuntos privados y el código de la aplicación
   quedan fuera del área pública.
2. Sube **el contenido de `public/`** dentro de `htdocs` (incluidos los archivos
   `.htaccess` y el `.htaccess` que está dentro de `img/`). No subas la carpeta
   `public` como subcarpeta de `htdocs`.
3. Crea `storage/contact/` si aún no existe. No necesitas subir `database/`,
   `docs/`, `tests/` ni el repositorio completo al hosting.
4. Crea `app/config/local.php` a partir de
   `app/config/local.example.php` y reemplaza los valores de ejemplo por los
   datos de tu cuenta. Este archivo está excluido de Git:

   ```php
   <?php
   declare(strict_types=1);

   return [
       'APP_ENV' => 'production',
       'APP_BASE_URL' => '',
       'DB_HOST' => 'HOST_MYSQL_DEL_PANEL',
       'DB_NAME' => 'NOMBRE_COMPLETO_DE_LA_BASE',
       'DB_USER' => 'USUARIO_MYSQL_DEL_PANEL',
       'DB_PASS' => 'CONTRASENA_MYSQL',
       'DB_PORT' => '3306',
   ];
   ```

   `APP_BASE_URL` queda vacío si el dominio abre el sitio directamente desde
   `htdocs`. No subas este archivo dentro de `htdocs`.
5. Si el panel o el dominio permite activar HTTPS, actívalo antes de probar el
   inicio de sesión.

## 3. Crear las tablas y cargar los destinos

Haz esto sobre una base de datos nueva y vacía:

1. En phpMyAdmin, selecciona la base creada y usa **Importar** para importar
   `database/schema.sql`.
2. Genera en tu computadora el SQL de los destinos y las imágenes iniciales.
   Desde la carpeta raíz del proyecto ejecuta:

   ```powershell
   & 'C:\xampp\php\php.exe' database\generar_destinos_sql.php
   ```

   Esto crea `database/destinos_seed.sql`. El generador solo se ejecuta en tu
   computadora; no se debe publicar como página web. Para regenerar el archivo
   después de cambiar el catálogo o las imágenes, regénéralo con:

   ```powershell
   & 'C:\xampp\php\php.exe' database\generar_destinos_sql.php --force
   ```
3. En phpMyAdmin, vuelve a **Importar** y carga `database/destinos_seed.sql`.
   El catálogo actual carga 17 destinos, sus elementos, imágenes y los cuatro
   destacados. No importes este archivo dos veces: está pensado para tablas
   vacías.

`schema.sql` ya crea la tabla de mensajes de contacto; en una instalación nueva
no hace falta ejecutar `migrar_mensajes_contacto.php`.

## 4. Crear el administrador

El script `database/crear_administrador.php` requiere CLI, que no está disponible
en el plan gratuito. Para crear la cuenta sin dejar un instalador web:

1. En PowerShell de tu computadora, genera un hash local para una contraseña
   fuerte. La entrada se solicita como texto seguro; reemplaza la ruta a PHP si
   no tienes XAMPP:

   ```powershell
   $secure = Read-Host 'Contraseña del administrador' -AsSecureString
   $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
   try {
       $env:ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
       & 'C:\xampp\php\php.exe' -r 'echo password_hash(getenv("ADMIN_PASSWORD"), PASSWORD_DEFAULT), PHP_EOL;'
   } finally {
       Remove-Item Env:ADMIN_PASSWORD -ErrorAction SilentlyContinue
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
   }
   ```

2. Copia el hash que se imprimió. En phpMyAdmin, selecciona la base, abre la
   pestaña **SQL** y ejecuta el siguiente comando, cambiando correo y hash:

   ```sql
   INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
   SELECT id, 'Administrador', 'TU_CORREO', 'PEGA_AQUI_EL_HASH', 1
   FROM roles
   WHERE nombre = 'administrador';
   ```

3. Entra a `https://TU-DOMINIO/admin/login.php` y prueba el acceso. Guarda la
   contraseña en un gestor seguro; el panel actual no incluye una pantalla para
   cambiarla.

## 5. Permisos y comprobaciones

- PHP necesita escribir en `storage/contact/` y `htdocs/img/destinos/`. Crea
  `htdocs/img/destinos/` desde el administrador de archivos si hace falta.
  Ajusta permisos solo en esas carpetas si la carga falla; no hagas escribible
  todo el proyecto.
- La aplicación limita cada imagen a 5 MB. Los límites reales de subida del
  hosting pueden ser menores; compruébalos en el panel si el formulario falla.
- Comprueba el sitio público, detalles, mapa y destinos destacados con HTTPS.
- Prueba el login en `/admin/login.php`, el CRUD de destinos, la carga/eliminación
  de imágenes, el formulario de contacto y la lectura autenticada de adjuntos.
- Confirma que abrir `/admin/` sin iniciar sesión redirige al login.
- Si creas un archivo temporal para comprobar la versión/configuración PHP,
  elimínalo al terminar; no dejes `phpinfo()` público.
- Conserva copias de seguridad de la base de datos y de las carpetas `htdocs/img/`
  y `storage/contact/`.
