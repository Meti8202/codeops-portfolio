# Addis Eats API

A versioned Laravel REST API for dishes, restaurants, menus and food orders in Addis Ababa. API routes use the `/api/v1` prefix and JSON request/response bodies. Monetary values are integers in santim (100 santim = 1 ETB).

## Setup

Requirements: PHP and Composer versions supported by the project, plus the configured database driver.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database connection in `.env`, then run migrations and seed data:

```bash
php artisan migrate --seed
php artisan serve
```

The local API base URL is `http://127.0.0.1:8000/api/v1`. Generated interactive API documentation is available at `http://127.0.0.1:8000/docs`.

## Endpoints

| Resource | List | Show | Create | Update | Delete |
|---|---|---|---|---|---|
| Dishes | `GET /api/v1/dishes` | `GET /api/v1/dishes/{dish}` | `POST /api/v1/dishes` | `PUT/PATCH /api/v1/dishes/{dish}` | `DELETE /api/v1/dishes/{dish}` |
| Restaurants | `GET /api/v1/restaurants` | `GET /api/v1/restaurants/{restaurant}` | `POST /api/v1/restaurants` | `PUT/PATCH /api/v1/restaurants/{restaurant}` | `DELETE /api/v1/restaurants/{restaurant}` |
| Restaurant dishes | `GET /api/v1/restaurants/{restaurant}/dishes` | — | `POST /api/v1/restaurants/{restaurant}/dishes` | — | — |
| Orders | `GET /api/v1/orders` | `GET /api/v1/orders/{order}` | `POST /api/v1/orders` | — | — |
| Menu | `GET /api/v1/menu` | — | — | — | — |

For query parameters, request fields, response examples and the complete generated endpoint reference, open `/docs`. The design notes are in [API_DESIGN.md](API_DESIGN.md).

## Conventions and versioning

- All API endpoints are versioned under `/api/v1`.
- Send and accept JSON (`Content-Type: application/json`, `Accept: application/json`).
- Resource collections use pagination. Dish and restaurant lists use page pagination; orders use cursor pagination. `per_page` defaults to 15 and is capped at 100.
- Dish filters include `area`, `max_price`, `fasting`, `q` and `sort`. Restaurant filters include `area`, `include=dishes` and `sort`. Menu accepts `area` and `budget`.
- Sort fields are allow-listed by resource; prefix a field with `-` for descending order.
- Money is represented as integer santim, not floating-point ETB.
- Errors use `{ "error": { "code": "...", "message": "...", "meta": {} } }`. Client logic should use the stable `error.code`, not the human-readable message.
- Each API request is logged with a request ID, method, path, status, duration and user ID when available. Never log credentials, personal data, payment details or complete request payloads.
