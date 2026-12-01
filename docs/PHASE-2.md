# Fase 2: estructura PHP y migración mínima

## Estructura creada

```text
app/
├── bootstrap.php
├── config/app.php
├── helpers/view.php
└── views/partials/
    ├── navigation.php
    └── footer.php
public/
├── index.php
├── html/
│   ├── explorar.php
│   ├── detalle.php
│   ├── mapa.php
│   └── acerca.php
├── css/
├── js/
└── img/
```

`public/` es el document root previsto. `app/` queda fuera de la carpeta pública. `app/bootstrap.php` carga la configuración visual y el helper `e()` para escapar valores en HTML. `APP_BASE_URL` permite establecer un prefijo si el sitio se monta en un subdirectorio; se deja vacío cuando el servidor apunta directamente a `public/`.

Las páginas originales se trasladaron a PHP y comparten navegación y pie mediante includes. Se actualizaron enlaces internos para apuntar a `.php`, incluidos los enlaces de detalle que genera JavaScript. Se mantuvieron las carpetas `css/`, `js/` e `img/` dentro de `public/` con sus nombres actuales, para conservar las rutas relativas y reducir cambios visuales. El pie común también corrige la etiqueta de imagen mal formada que estaba en la página del mapa.

## Cómo servirlo localmente

Con PHP instalado, desde la carpeta raíz del proyecto se puede iniciar el servidor integrado con:

```powershell
php -S localhost:8000 -t public
```

Después se abre `http://localhost:8000/`. Esto requiere PHP, pero todavía no requiere MySQL.

## Alcance de la fase

Esta fase solo prepara la estructura y la reutilización de interfaz. No se creó una conexión PDO, base de datos, CRUD, login, ni panel administrativo. El diseño SQL se preparó después en `database/schema.sql` y se explica en `docs/DB-DESIGN.md`. Sigue sin ejecutarse; la base de datos se creará después de revisar el diseño.
