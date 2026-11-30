# Farmacia API (Laravel 12)

Copia completa del proyecto Farmacia migrada de Laravel 10 a Laravel 12.

## Instalación

Requiere PHP 8.2 o superior, Composer y Node.js.

```bash
composer install
npm install
npm run build
php artisan storage:link
php artisan migrate
php artisan serve
```

La base de datos configurada en `.env` es `farmacia_api` (créala en phpMyAdmin antes de migrar).

## Interfaz web

La interfaz web principal usa las vistas Blade del proyecto
[Farmacia](https://github.com/Andyor-prog/Farmacia): catálogo en `/`, portal de paciente en
`/cliente`, portal médico en `/doctor` y administración en `/admin`. Sus rutas web y controladores
están separados de los endpoints JSON, que siguen disponibles bajo `/api`.

Compila sus estilos y scripts desde la raíz del proyecto con `npm run build`.

## Cambios por la migración a Laravel 12

- `app/Http/Kernel.php`, `app/Console/Kernel.php`, `app/Exceptions/Handler.php` y los providers de rutas/eventos/broadcast ya no existen; su configuración vive en `bootstrap/app.php`.
- Las redirecciones de `Authenticate` y `RedirectIfAuthenticated` (login de doctor / admin) se configuran con `redirectGuestsTo` y `redirectUsersTo` en `bootstrap/app.php`.
- Las rutas de `routes/api.php` se cargan con el prefijo `/api` desde `bootstrap/app.php`. Sanctum 4 sigue disponible para `auth:sanctum`.
- Las migraciones base de Laravel 10 (users, password_reset_tokens, failed_jobs) se sustituyeron por las de Laravel 12 (users + sessions, cache, jobs).

## Acceso administrativo

El panel utiliza el guardia de sesión `admin`, independiente del guardia `web`. Para instalar la tabla de administradores:

```bash
php artisan migrate
```

Crea la primera cuenta desde Tinker; el modelo almacena la contraseña como hash:

```bash
php artisan tinker
```

```php
use App\Models\Administrador;
use Illuminate\Support\Facades\Hash;

Administrador::create([
    'nombre_completo' => 'Nombre del administrador',
    'nombre_usuario' => 'admin',
    'password' => Hash::make('reemplaza-por-una-contrasena-segura'),
    'activo' => true,
]);
```

Abre `/admin/login` para iniciar sesión. El catálogo de productos y sus detalles son públicos; el panel y las operaciones de administración requieren un administrador activo. Para cerrar sesión, utiliza el botón del panel.

En producción, configura HTTPS y no guardes contraseñas reales ni credenciales en el repositorio.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## API v1 — Actividad 4.3 (administración con Sanctum)

El backoffice está separado de los endpoints públicos bajo `/api/v1/admin`. Inicia sesión con una cuenta de la tabla `administradores` (`nombre_usuario` y `password`); el token Sanctum resultante debe enviarse como `Authorization: Bearer <token>`.

| Método | Endpoint | Permiso |
|---|---|---|
| `POST` | `/api/v1/admin/login` | Público; valida cuenta activa y emite token `admin` |
| `POST` | `/api/v1/admin/logout` | Administrador autenticado; revoca el token actual |
| `GET` | `/api/v1/admin/recursos` | Nivel 1, 2 o 3; productos, incluidos los eliminados lógicamente |
| `GET` | `/api/v1/admin/recursos/{id}` | Nivel 1, 2 o 3 |
| `POST` | `/api/v1/admin/recursos` | Nivel 2 o 3 |
| `PUT/PATCH` | `/api/v1/admin/recursos/{id}` | Nivel 2 o 3 |
| `DELETE` | `/api/v1/admin/recursos/{id}` | Nivel 3; eliminación lógica |
| `GET` | `/api/v1/admin/usuarios` | Nivel 1, 2 o 3; lista usuarios y administradores por separado |
| `PATCH` | `/api/v1/admin/usuarios/{id}/estado` | Nivel 3 |

El endpoint `recursos` administra el catálogo de productos y admite `nombre`, `precio`, `stock`, `categoria` y una imagen opcional. El listado se pagina de 15 en 15 (`?page=2`) e incluye la papelera. Para editar parcialmente, `PATCH` acepta solo los campos que cambian. Las imágenes se guardan en el disco público igual que en los endpoints v1 del catálogo. Las respuestas exitosas y los errores siguen el formato `{ success, message, data, errors }`; las validaciones están en Form Requests y las salidas usan Json Resources.

Para cambiar un estado se debe especificar el tipo de cuenta, ya que las tablas `usuarios` y `administradores` tienen IDs independientes:

```json
{ "tipo": "usuario", "activo": false }
```

Los Gates reutilizan los niveles administrativos existentes: nivel 1 consulta, nivel 2 crea/edita y nivel 3 elimina y administra estados. Un administrador no puede desactivar su propia cuenta ni al último administrador activo de nivel 3. La colección de Postman incluye las solicitudes de esta API; configura `admin_username` y `admin_password` en sus variables antes de ejecutar el login.

## API v1 — Actividad 4.2 (endpoints públicos)

Endpoints públicos bajo `/api/v1` (no usan Sanctum, roles ni permisos). Todas las respuestas tienen la forma:

```json
{ "success": true, "message": "Producto consultado correctamente", "data": { }, "errors": null }
```

| Recurso | Endpoints |
|---|---|
| Productos (con imagen) | `GET/POST /api/v1/productos` · `GET/PUT/PATCH/DELETE /api/v1/productos/{id}` · `POST/DELETE /api/v1/productos/{id}/imagen` |
| Especialidades | `GET/POST /api/v1/especialidades` · `GET/PUT/PATCH/DELETE /api/v1/especialidades/{id}` · `GET /api/v1/especialidades/{id}/medicos` |
| Servicios médicos | `GET/POST /api/v1/servicios-medicos` · `GET/PUT/PATCH/DELETE /api/v1/servicios-medicos/{id}` |

Archivos involucrados:

- `app/Http/Controllers/Api/V1/*` — controladores con `Validator::make()` y `find()`.
- `app/Support/RespuestaApi.php` — formato estándar de éxito y error.
- `app/Http/Middleware/PrepararSolicitudApi.php` — 400 (JSON mal formado), 413 (archivo demasiado grande) y 415 (Content-Type no admitido).
- `bootstrap/app.php` — convierte cualquier excepción (404, 405, 413, 422, 500…) al formato estándar sin exponer detalles internos.

Imágenes: se guardan en `storage/app/public/productos` con nombre `producto_<uuid>.<ext>`; la BD guarda la ruta (`imagen`) y la API devuelve además la URL pública (`imagen_url`). Requiere `php artisan storage:link` y que `APP_URL` en `.env` sea la URL real del proyecto.

Para enviar una imagen al actualizar se usa `POST` con el campo `_method=PATCH` (PHP no procesa archivos en `PUT`/`PATCH` reales), o el endpoint `POST /api/v1/productos/{id}/imagen`.

Colección de pruebas: `FarmaciaAPI-v1.postman_collection.json`.

## API v1 — Cliente final (Actividad 5.9)

El registro e inicio de sesión emiten tokens Sanctum; las rutas privadas bajo `/api/v1/client`
validan el token y vinculan pedidos, apartados, reservaciones y favoritos con el usuario
autenticado. No se acepta un `user_id` de la petición como propietario. La interfaz web principal
se sirve desde Laravel con las vistas Blade descritas arriba.

| Operación | Endpoints privados |
|---|---|
| Sesión / identidad | `GET /perfil`, `POST /logout` |
| Pedidos | `GET/POST /mis-registros`, `GET/DELETE /mis-registros/{pedido}` |
| Apartados | `GET/POST /apartados`, `PATCH /apartados/{id}/cancelar` |
| Reservaciones | `GET/POST /reservaciones`, `PATCH /reservaciones/{id}/cancelar` |
| Favoritos | `GET/POST /favoritos`, `DELETE /favoritos/{producto}` |

Ejecuta `php artisan migrate` para crear el detalle de pedidos y las tablas `apartados`,
`reservaciones` y `favoritos`. Los pedidos descuentan existencias con el precio actual de la API,
permanecen pendientes de pago y restauran el stock al cancelarse mientras sigan pendientes. No se
integra una pasarela de pago.
