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



## Authentication

The API uses Laravel Sanctum for token-based authentication.

### Authentication endpoints

| Method | Endpoint | Authentication | Description |
|---|---|---|---|
| POST | `/api/v1/auth/register` | Public | Register a user and issue an access token |
| POST | `/api/v1/auth/login` | Public | Authenticate a user and issue an access token |
| GET | `/api/v1/auth/me` | Required | Return the authenticated user's profile |
| POST | `/api/v1/auth/refresh` | Required | Revoke the current token and issue a replacement |
| POST | `/api/v1/auth/logout` | Required | Revoke the current access token |

### Token behavior

- Tokens are issued using Laravel Sanctum.
- Tokens are stored as hashes in the `personal_access_tokens` table.
- The plain-text token is returned only when it is created.
- Tokens expire after one hour.
- Only one active token named `api` is maintained per user when logging in.
- Refreshing a token revokes the current token and issues a replacement.
- Logging out revokes the current token.

**Note:** These are Sanctum personal access tokens, not JWTs. The refresh endpoint performs token rotation; it is not a separate refresh-token implementation.

### Registration requirements

- `name`: required string.
- `email`: required valid email address and unique.
- `telebirr_number`: required Ethiopian mobile number in `09XXXXXXXX` format and unique.
- `password`: required, minimum 8 characters, and must be confirmed.

### Security and rate limiting

- Registration, login, and refresh are limited to 5 requests per minute per IP address.
- Failed login attempts return the same credentials error message.
- Failed authentication attempts are logged with the email address, never the password.
- Protected endpoints require a valid Sanctum bearer token.
- User responses exclude password and remember-token fields.

### Protected resources

The following operations require authentication:

- Viewing the authenticated user's orders.
- Creating and viewing the user's orders.
- Creating, updating, and deleting dishes.
- Creating, updating, and deleting restaurants.
- Creating dishes under a restaurant.
- Viewing the authenticated user's profile.


## Authorization matrix (Day 62)

| Endpoint | Anonymous | Customer | Driver | Manager |
|---|---|---|---|---|
| GET `/dishes`, `/restaurants` | Yes | Yes | Yes | Yes |
| POST/PATCH/DELETE `/dishes` | No | No | No | Yes |
| POST `/orders` | No | Yes | No | Yes |
| GET `/orders` | No | Own only | Assigned only | All |
| GET `/orders/{order}` | No | Own only | Assigned only | All |
| PATCH `/orders/{order}` | No | Own, while placed | No | All |
| PATCH `/orders/{order}/status` | No | No | Assigned only | All |
| GET `/auth/me` | No | Yes | Yes | Yes |

Every order detail is checked by `OrderPolicy`; every order list is constrained by
`Order::visibleTo()` before pagination. Managers are granted access through each
policy's `before()` method. Restaurant and dish writes are manager-only.
A foreign order is deliberately reported as 404 on cancellation so its existence
is not disclosed. A caller attempting to cancel their own order after preparation
receives 403 with an actionable message.

Sanctum token abilities (`orders:write`, `orders:status`, `orders:cancel`) narrow what one token may do; they never override a
user's role or a policy. The first-party clients continue to receive `*`.


## Notification matrix (Day 65)

| Event | Customer | Restaurant | Driver | Manager |
|---|---|---|---|---|
| Order placed | Mail + in-app | In-app + SMS | — | — |
| Order accepted by restaurant | In-app | — | — | — |
| Driver assigned | In-app + SMS | — | In-app + SMS | — |
| Order delivered | Mail + in-app | In-app | — | — |
| Order cancelled | Mail + in-app | In-app + SMS | In-app | In-app |
| Payment failed | Mail + SMS | — | — | In-app |
| Account registered | Mail | — | — | — |
| Password reset requested | Mail | — | — | — |

Implementation note: this project currently has no restaurant-user association, SMS provider, payment workflow, driver-assignment endpoint, or password-reset endpoint. Those matrix cells are documented design decisions and their named notification classes are supplied, but sending to those recipients must wait for the corresponding domain workflow and provider integration. Customer order placement and status/cancellation notifications, plus account-registration email, are wired into existing flows.
