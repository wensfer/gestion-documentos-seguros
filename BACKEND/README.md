# Backend — API REST (Laravel 12)

API interna del sistema de gestión y seguimiento de documentos de seguros (PRD v0.8). La consume el frontend Quasar de `../FRONTEND`.

## Puesta en marcha

```bash
composer install
cp .env.example .env          # configurar DB_* (PostgreSQL)
php artisan key:generate
php artisan migrate           # crea las tablas y los 4 tipos de documento iniciales
php artisan sistema:crear-administrador   # primer usuario ADM (pide los datos)
php artisan serve             # http://localhost:8000
```

Revisión diaria de vencimientos (PRD RN-06): `php artisan schedule:work` en desarrollo, o en el servidor una entrada de cron `* * * * * php artisan schedule:run`. Para ejecutarla a mano: `php artisan documentos:revisar-vencimientos [--fecha=AAAA-MM-DD]`.

## Pruebas

```bash
php artisan test                                              # SQLite en memoria
DB_CONNECTION=pgsql DB_DATABASE=backend_test php artisan test # PostgreSQL (base de pruebas aparte)
```

`RefreshDatabase` borra la base que usa: nunca ejecute las pruebas contra la base de desarrollo.

## API

Todas las rutas llevan el prefijo `/api` y usan JSON. La autenticación es por token Sanctum (`Authorization: Bearer <token>`). El token expira a las 8 horas, y 5 intentos fallidos de inicio de sesión bloquean el acceso durante 15 minutos (SOL-05).

| Método y ruta | Roles | HU |
|---|---|---|
| `POST /login` · `POST /logout` · `GET /me` · `PUT /me/password` | todos | HU-012 |
| `GET /catalogos` · `GET /resumen` | todos | listas de selección y panel de inicio |
| `GET/POST /usuarios` · `GET/PUT /usuarios/{id}` · `PATCH /usuarios/{id}/activar\|desactivar` | ADM | HU-001, HU-016 |
| `GET/POST /clientes` · `GET/PUT /clientes/{id}` · `PATCH /clientes/{id}/activar\|desactivar` | ADM | HU-002, HU-016 |
| `GET/POST /tipos-documento` · `PUT /tipos-documento/{id}` · `PATCH …/activar\|desactivar` | ADM | HU-014 |
| `GET /documentos` (filtros: `tipo_documento_id`, `estado`, `cliente_id`, `responsable_id`, `desde`, `hasta`, `buscar`) | todos (SEG: asignados) | HU-005 |
| `POST /documentos` | ADM, SEG | HU-003, HU-004 |
| `GET /documentos/{id}` · `GET /documentos/{id}/historial` · `GET /documentos/{id}/renovaciones` | todos (SEG: asignados) | HU-006, HU-010 |
| `PUT /documentos/{id}` | ADM, SEG responsable | HU-015 |
| `POST /documentos/{id}/renovaciones` | ADM, SEG responsable | HU-009 |
| `PATCH /documentos/{id}/responsable` · `POST /documentos/reasignacion-masiva` | ADM | HU-013 |
| `GET /documentos/{id}/archivos` · `GET /archivos/{id}/descarga` | todos (SEG: asignados) | HU-017 |
| `POST /documentos/{id}/archivos` (multipart: `archivo` PDF/JPG/PNG ≤ 10 MB, `descripcion`) | ADM, SEG responsable | HU-017 |
| `GET /alertas` (`umbral`, `solo_pendientes`, `responsable_id`) | todos (SEG: propias) | HU-008 |
| `GET /reportes/{general\|vigentes\|proximos\|vencidos\|renovaciones\|por_responsable\|por_cliente}` | ADM, SUPER | HU-011 |

Formato de errores: `422` con `errors` por campo (validación) o con `codigo` (regla de negocio, por ejemplo `DOCUMENTOS_ASIGNADOS`, `ULTIMO_ADMINISTRADOR`, `VENCIMIENTO_NO_POSTERIOR`, `ARCHIVO_DUPLICADO`); `403` con `codigo: SIN_PERMISO`; `401` con `codigo: NO_AUTENTICADO`.

## Estructura

- `app/Services`: reglas de negocio (registro, modificación, renovación, reasignación, digitalización, estados, revisión diaria).
- Copias digitales (HU-017): disco privado `documentos` (`storage/app/private/documentos`, configurable con `DOCUMENTOS_RUTA`). Inclúyalo en las copias de seguridad junto con la base de datos (RNF-03). El límite de PHP `upload_max_filesize` debe ser de al menos 10M.
- `app/Http/Controllers/Api`, `app/Http/Requests`, `app/Http/Resources`: capa HTTP.
- `app/Policies/DocumentoPolicy.php` y el middleware `rol`: matriz RBAC (PRD 3.2).
- `tests/Feature`: pruebas de servicios y de API vinculadas a los escenarios BDD (`../features`).
