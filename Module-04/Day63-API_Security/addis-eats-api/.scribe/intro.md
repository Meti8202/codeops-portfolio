# Introduction

Version 1 REST API for Addis Eats dishes, restaurants, menus and orders.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

# Addis Eats API v1

A REST API for dishes, restaurants, menus and food orders in Addis Ababa. All API routes are prefixed with `/api/v1`. Requests and responses use JSON. Monetary values are integers in santim (100 santim = 1 ETB).

## Filter contract

| Parameter | Type | Default | Maximum / accepted values | Applies to |
|---|---|---:|---|---|
| `area` | string | none | Configured delivery zone | Dishes, restaurants, nested dishes, menu |
| `max_price` | integer (santim) | none | Inclusive upper price bound | Dishes, nested dishes |
| `fasting` | boolean | false | `1`, `true`, `on`, `yes` are true | Dishes, nested dishes |
| `q` | string | none | Name substring | Dishes, nested dishes |
| `sort` | string | `price` for dishes; `name` for restaurants | Dishes: `name`, `price`, `created_at`; restaurants: `name`, `area`, `created_at`; prefix `-` for descending | Dishes, restaurants, nested dishes |
| `page` | integer | 1 | Standard Laravel page number | Offset-paginated lists |
| `per_page` | integer | 15 | Maximum 100 | Dishes, restaurants, nested dishes, orders |
| `include` | string | none | `dishes` | Restaurants |
| `budget` | integer (santim) | 100000 | Non-negative integer | Menu |

Unknown query parameters are ignored. Orders use cursor pagination; the cursor is opaque and is returned by Laravel's cursor paginator.

## Error contract

Errors use this envelope:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "meta": {}
  }
}
```

| Error code | HTTP | Meaning |
|---|---:|---|
| `validation_failed` | 422 | Request validation failed; `meta` contains field errors. |
| `outside_delivery_zone` | 422 | The requested area is not a configured delivery zone. |
| `not_found` | 404 | A bound resource does not exist. |
| `route_not_found` | 404 | No API route matches the URI. |
| `method_not_allowed` | 405 | The URI exists but does not support the HTTP method. |
| `rate_limited` | 429 | The write request limit was exceeded; `meta.retry_after` may be present. |
| `server_error` | 500 | An unexpected server error; `meta.ref` is the request reference. |
| `http_error` | Other HTTP status | A framework HTTP exception not covered above. |

Clients should branch on the stable `error.code`, not the human-readable `error.message`. Messages may be revised or localized; codes should remain stable.

## Logging and sensitive data

Each API request is written to the structured `api` log channel with request ID, method, path, status, duration and authenticated user ID when available. Credentials, personal data, payment details and complete request payloads must never be logged.


