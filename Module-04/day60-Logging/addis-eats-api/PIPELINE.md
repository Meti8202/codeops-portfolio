# Addis Eats API Middleware Pipeline

## Request and response flow

The request travels through middleware before reaching the route action. Response processing then unwinds back through middleware. `LogApiRequest` is terminable and writes its record after the response has been sent.

| Stage | Middleware / component | Registration | Purpose |
|---:|---|---|---|
| 1 | HandleCors | Framework | Handles CORS and preflight requests. |
| 2 | RequestId | Global | Reuses a valid `X-Request-Id` or creates a UUID; attaches it to the request and response. |
| 3 | ForceJsonResponse | API group, prepended | Enforces JSON API response negotiation. |
| 4 | Framework API middleware | API group | Runs Laravel's standard API middleware. |
| 5 | throttle:writes | Selected write routes | Applies the named write rate limiter. |
| 6 | Route action / controller | Route | Validates input, runs application logic and returns the response. |
| 7 | ResponseTime | API group, response phase | Adds the `X-Response-Time` header. |
| 8 | LogApiRequest | API group, terminable | Writes one structured API request log record after response handling. |

Authentication and authorization are future pipeline additions and are not described as active middleware in this Day 60 version.

## Named write limiter

The `writes` limiter is registered in `AppServiceProvider`. Authenticated users are limited to 30 write requests per minute by user ID; anonymous callers are limited to 5 per minute by IP address. Exceeding the limit returns HTTP 429 with the `rate_limited` error code.

## Request ID

- Reuses a valid incoming `X-Request-Id`.
- Generates a UUID when the header is missing or invalid.
- Stores the ID in request attributes and logging context.
- Returns the ID in the `X-Request-Id` response header.
- Unexpected API errors use the same ID as `meta.ref` so the response can be correlated with logs.

## Structured request logging

The `api` channel writes JSON-formatted daily log files and retains 14 days. Each API request record includes `request_id`, `method`, `path`, `status`, `duration_ms` and `user_id` when available. Credentials, personal data, payment details and complete request payloads are never logged.

## Domain events

- `order.placed` is logged at `info` after the order transaction succeeds.
- `dish.updated` is logged at `notice` after the dish update succeeds.
- `payment.retry` is not emitted because this project version has no payment retry workflow. Do not create a fabricated event just to populate a log.
