# Proyecto Navidad API - Escenario C

**Autora:** Sheila Espinoza

API backend para gestionar el **pesebre de Belén**: recursos (paja, alimento, etc.) y animales. La API se integra con un servicio SOAP heredado, el **Mercado de Belén**, y sigue funcionando cuando ese servicio falla.

**Stack:** PHP 8.3, Laravel, Laravel Sanctum (tokens), SQLite.

## Requisitos

- PHP 8.3+
- Composer

## Cómo levantar el proyecto

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Después abra **dos terminales**:

```bash
php -S localhost:4000 mock-soap/index.php   # terminal 1: mock del servicio SOAP
php artisan serve                           # terminal 2: API en http://localhost:8000
```

> En Windows, si `touch` no existe, crea el archivo vacío `database/database.sqlite` a mano.

## Variables de entorno

Se definen en `.env` (no se sube al repositorio; usa `.env.example` como plantilla).

- `APP_NAME` → nombre de la aplicación. Su valor por defecto es `Laravel`.
- `APP_ENV` → entorno de ejecución (`local` o `production`). Su valor por defecto es `local`.
- `APP_KEY` → clave de cifrado de la aplicación. Se genera con `php artisan key:generate`.
- `APP_DEBUG` → muestra errores detallados. Su valor por defecto es `true` y debe ser `false` en producción.
- `APP_URL` → URL base de la aplicación. Su valor por defecto es `http://localhost:8000`.
- `DB_CONNECTION` → motor de base de datos. Su valor por defecto es `sqlite`.
- `SOAP_URL` → URL del servicio SOAP del Mercado de Belén. Su valor por defecto es `http://localhost:4000/mercado`.
- `SOAP_TIMEOUT` → tiempo máximo de espera, en segundos, por llamada al SOAP antes de declararlo caído. Su valor por defecto es `3`.

Ningún secreto se guarda en el repositorio: `.env` y `mock-soap/modo.txt` están en `.gitignore`.

## Usuarios de prueba

| Rol | Email | Contraseña |
| `ENCARGADO_PESEBRE` | encargado@belen.test | sheila43 |
| `VISITANTE` | visitante@belen.test | jarlet34 |

El token se obtiene con `POST /api/auth/login`:

```json
{ "email": "encargado@belen.test", "password": "sheila43" }
```

y se envía en cada petición protegida como:

```
Authorization: Bearer <token>
```

## Endpoints

| Método | Ruta | Seguridad |
| POST | `/api/auth/login` | pública |
| POST | `/api/recursos` | rol `ENCARGADO_PESEBRE` |
| GET | `/api/recursos` (`?categoria=`, `?estado=`) | pública |
| GET | `/api/recursos/{id}` | pública |
| PATCH | `/api/recursos/{id}/consumo` | rol `ENCARGADO_PESEBRE` |
| PATCH | `/api/recursos/{id}/reabastecimiento` | rol `ENCARGADO_PESEBRE` |
| DELETE | `/api/recursos/{id}` | rol `ENCARGADO_PESEBRE` |
| POST | `/api/animales` | pública |
| GET | `/api/animales` (`?especie=`) | pública |
| PATCH | `/api/animales/{id}/alimentacion` | pública |

Todas las peticiones deben llevar el header `Accept: application/json`.

## Reglas de negocio y códigos de respuesta

- Creación exitosa → responde **201**.
- Consulta exitosa → responde **200**.
- Datos con formato inválido → responde **400**.
- Sin token o token inválido → responde **401**.
- Token con rol insuficiente → responde **403**.
- Recurso o animal inexistente → responde **404**.
- Nombre de recurso duplicado → responde **409**.
- Consumo mayor a la cantidad existente → responde **409**.
- Eliminar un recurso con cantidad mayor a 0 → responde **409**.
- Alimentar un animal sin alimento suficiente → responde **409** y no se descuenta nada.
- El Mercado de Belén responde `SIN_EXISTENCIAS` → responde **422**.
- Animal ya alimentado hoy → responde **422**.
- Mercado de Belén caído (Fault, timeout o conexión rechazada) → responde **202**.

## Formato único de errores

Toda respuesta de error usa la misma estructura:

```json
{
    "codigo": "NO_ENCONTRADO",
    "mensaje": "Recurso no encontrado",
    "detalles": [],
    "timestamp": "2026-12-01T10:15:00Z",
    "ruta": "/api/recursos/99"
}
```

Códigos usados: `DATOS_INVALIDOS` (400, con el detalle de cada campo en `detalles`), `NO_AUTENTICADO` (401), `ROL_INSUFICIENTE` (403), `NO_ENCONTRADO` (404), `CONFLICTO_ESTADO` (409) y `REGLA_NEGOCIO` (422).

## Manejo del fallo del servicio SOAP (Escenario C)

La llamada al Mercado de Belén se hace desde `app/Adapters/MercadoBelenAdapter.php`, con un timeout de 3 segundos y hasta 2 intentos con backoff. Si el servicio responde con un `Fault`, no responde a tiempo o rechaza la conexión:

- El recurso queda en estado `REABASTECIMIENTO_PENDIENTE`.
- La cantidad del recurso **no cambia**; la solicitud se guarda como cantidad pendiente.
- La API responde **202 Accepted** indicando que el reabastecimiento se confirmará después.
- La API nunca responde 500 por culpa del servicio externo.

### Cómo simular los fallos

Con el mock corriendo:

- `http://localhost:4000/modo/ok`: funcionamiento normal.
- `http://localhost:4000/modo/fault`: devuelve un SOAP Fault ("Mercado cerrado").
- `http://localhost:4000/modo/lento`: responde en 10 s y provoca el timeout.
- Apagar el mock (Ctrl+C): conexión rechazada.

Si el mock responde `SIN_EXISTENCIAS` (cantidad solicitada mayor a 100), la API responde 422.

## Arquitectura

![Arquitectura](docs/arquitectura.png)

Flujo de una petición: **Postman → `routes/api.php` → middleware de seguridad (`auth:sanctum` → 401 y `rol` → 403) → controladores (con FormRequest) → servicios (reglas de negocio) → modelos Eloquent / SQLite**.

- Los controladores son delgados: validan y delegan al servicio.
- Las reglas de negocio viven en los servicios (`RecursoService`, `AnimalService`).
- El **manejador global de errores** (`bootstrap/app.php`) convierte toda excepción al formato único de error.
- La integración SOAP está aislada en `MercadoBelenAdapter`, que traduce XML a un resultado de dominio. El resto del sistema no conoce XML.
- El fallo del SOAP se captura en `RecursoService::reabastecer`, que deja el recurso en `REABASTECIMIENTO_PENDIENTE`.

## Pruebas con Postman

La colección está en `postman/belen.postman_collection.json` (importar en Postman).

- Variables de colección: `base_url = http://localhost:8000/api`, `token_enc`, `token_vis`, `recurso_id` y `animal_id` (las llenan los scripts).
- Antes de correr la colección completa, deja la base limpia: `php artisan migrate:fresh --seed`.
- Los requests se ejecutan en orden. Los dos primeros son los logins, que guardan los tokens.
- Para el caso del SOAP caído (202), activa antes `http://localhost:4000/modo/fault` y, al terminar, vuelve a `http://localhost:4000/modo/ok`.

Casos incluidos: 201 y 200, 400, 404, 401, 403, 409, 422 y 202 (SOAP caído).

## Respuesta: ¿y si fuera microservicios? -------------------------------------------------------------

Separaría tres servicios: **Inventario** (recursos, cantidades, estados y reglas de stock), **cuidado de animales** (animales, raciones, historial de alimentación) y **abastecimiento** (integración con el Mercado de Belén y solicitudes de reabastecimiento pendientes). Cada uno tendría su propia base de datos; Animales no leeria tablas de Inventario, sino que le pediria descontar alimento mediante su API. Si Abastecimiento cae el 24 de diciembre a las 23:00, el Inventario seguiría registrando consumos y consultas, pues no depende de el. Los reabastecimientos se aceptarían con 202 y quedarian encolados como pendientes hasta que el servicio vuelva, mientras que alimentar animales seguiria funcionando con el stock disponible.
