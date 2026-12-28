# Addis Eats API — Design

## Overview

The API is a JSON REST API. Version 1 routes are under `/api/v1`. Resources are identified by URI and manipulated with HTTP methods. Monetary amounts are integer santim (100 santim = 1 ETB).

## Resource endpoints

### Dishes

| Method | URI | Success | Common failures |
|---|---|---:|---|
| GET | `/api/v1/dishes` | 200 | — |
| POST | `/api/v1/dishes` | 201 | 422 |
| GET | `/api/v1/dishes/{dish}` | 200 | 404 |
| PUT/PATCH | `/api/v1/dishes/{dish}` | 200 | 404, 422 |
| DELETE | `/api/v1/dishes/{dish}` | 204 | 404 |

List filters: `area`, `max_price`, `fasting`, `q`, `sort`, `page`, `per_page`.

### Restaurants

| Method | URI | Success | Common failures |
|---|---|---:|---|
| GET | `/api/v1/restaurants` | 200 | — |
| POST | `/api/v1/restaurants` | 201 | 422 |
| GET | `/api/v1/restaurants/{restaurant}` | 200 | 404 |
| PUT/PATCH | `/api/v1/restaurants/{restaurant}` | 200 | 404, 422 |
| DELETE | `/api/v1/restaurants/{restaurant}` | 204 | 404 |

List filters: `area`, `include=dishes`, `sort`, `page`, `per_page`. The route parameter is the restaurant slug.

### Restaurant dishes

| Method | URI | Success | Common failures |
|---|---|---:|---|
| GET | `/api/v1/restaurants/{restaurant}/dishes` | 200 | 404 |
| POST | `/api/v1/restaurants/{restaurant}/dishes` | 201 | 404, 422 |

List filters: `area`, `max_price`, `fasting`, `q`, `sort`, `page`, `per_page`.

### Orders

| Method | URI | Success | Common failures |
|---|---|---:|---|
| GET | `/api/v1/orders` | 200 | — | Cursor-paginated. |
| POST | `/api/v1/orders` | 201 | 422 | Places an order and its items in a database transaction. |
| GET | `/api/v1/orders/{order}` | 200 | 404 | Returns the order with items and dishes. |

### Menu

| Method | URI | Success | Common failures |
|---|---|---:|---|
| GET | `/api/v1/menu` | 200 | 422 | Query parameters: `area` (default `Bole`) and `budget` in santim (default `100000`). |

## Pagination and filtering

List endpoints default to 15 results per page and cap `per_page` at 100. Dishes and restaurants use page-based pagination. Orders use cursor pagination. Sort fields are allow-listed per resource; prefix a field with `-` for descending order. Unknown query parameters are ignored.

## Errors

All API errors use the envelope documented in [ERRORS.md](ERRORS.md). Client behavior should depend on the stable `error.code`, not the message text.

## Request tracing

The `RequestId` middleware accepts a valid incoming `X-Request-Id` or generates a UUID, then returns it in the response header. `LogApiRequest` writes a structured record containing request ID, method, path, status, duration and user ID when available. Sensitive data and complete payloads are not logged.
