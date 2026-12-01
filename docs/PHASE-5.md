# Fase 5: panel administrativo de destinos

## Acceso

El panel está disponible en `/admin/login.php` y requiere una cuenta con el rol `administrador`.

Antes del primer acceso, crea la cuenta desde PowerShell desde la raíz del proyecto:

```powershell
$env:ADMIN_NAME = "Administrador"
$env:ADMIN_EMAIL = "admin@ejemplo.com"
$env:ADMIN_PASSWORD = "UnaClaveSegura123"
php database/crear_administrador.php
```

La contraseña no se guarda en texto plano: se convierte con `password_hash()` y se guarda en `usuarios.password_hash`.

## Funcionalidades

- Inicio y cierre de sesión con cookies HTTP-only.
- Protección de formularios con token CSRF.
- Listado de todos los destinos y su categoría, municipio y estado.
- Creación y edición de destinos.
- Activación, desactivación y marcado como destacado.
- Edición de atractivos y actividades como una lista por líneas.
- Validación de identificador, campos obligatorios y coordenadas.
- Eliminación transaccional con confirmación.
- Eliminación de los archivos locales asociados desde `public/img/` después de borrar el destino.
- Adjuntar varias imágenes JPG, PNG o WEBP.
- Cambiar el texto alternativo de una imagen existente.
- Elegir una imagen principal.
- Eliminar imágenes desde el mismo formulario.
- Editor enriquecido seguro para descripción, historia y recomendaciones.
- Bandeja administrativa de mensajes de contacto.
- Adjuntar una imagen JPG, PNG o WEBP (máximo 5 MB) al formulario de contacto; los archivos se almacenan fuera de `public/` y solo el administrador puede verlos.
- Migración de la tabla de contacto ejecutable desde CLI, sin privilegios DDL en las peticiones web.

## Implementación

- `public/admin/login.php`: inicio de sesión.
- `public/admin/index.php`: listado administrativo.
- `public/admin/destino.php`: formulario de alta y edición.
- `public/admin/eliminar.php`: operación POST de eliminación.
- `public/admin/mensajes.php`: bandeja y estado de mensajes de contacto.
- `database/migrar_mensajes_contacto.php`: crea o actualiza el esquema de mensajes de contacto.
- `app/models/admin_destinos.php`: consultas y transacciones CRUD.
- `app/helpers/auth.php`: sesión, CSRF y protección de rutas.
- `database/crear_administrador.php`: utilidad CLI para crear o actualizar el administrador.

Antes de habilitar el formulario en un entorno nuevo, ejecuta desde la raíz:

```powershell
php database/migrar_mensajes_contacto.php
```

