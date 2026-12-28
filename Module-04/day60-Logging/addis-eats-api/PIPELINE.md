# Addis Eats API Middleware Pipeline

## Middleware order

| Position | Middleware | Registration | Purpose |
|---:|---|---|---|
| 1 | HandleCors | Framework | Handles browser CORS requests. |
| 2 | RequestId | Global | Generates or reuses a request ID and attaches it to logs and responses. |
| 3 | ForceJsonResponse | API group, prepended | Forces JSON content negotiation. |
| 4 | Framework API middleware | API group | Handles the framework's standard API request pipeline. |
| 5 | throttle:writes | Route | Limits write requests by authenticated user or anonymous IP. |
| 6 | Authentication | Route, added with Day 61 | Identifies the caller. |
| 7 | Authorization | Route, added with Day 62 | Checks permissions and ownership. |
| 8 | ResponseTime | API group | Adds the X-Response-Time header. |
| 9 | LogApiRequest | API group, terminable | Writes one structured record after the response. |
| 10 | Controller | Route action | Executes the endpoint. |

## Named write limiter

The `writes` limiter is registered in AppServiceProvider.

- Authenticated users: 30 requests per minute, keyed by user ID.
- Anonymous callers: 5 requests per minute, keyed by IP address.
- Exceeding the limit returns HTTP 429 using the API error envelope.

## Request ID

The RequestId middleware:

- Reuses a valid incoming X-Request-Id.
- Generates a UUID when one is missing or invalid.
- Adds the ID to the request attributes.
- Adds the ID to logging context.
- Returns the ID in the X-Request-Id response header.

The Day 58 error handler uses the same request ID as the reference for unexpected API errors.

## Structured request logging

LogApiRequest writes one record to the dedicated `api` logging channel.

Recorded fields:

- request_id
- method
- path
- status
- user_id
- duration_ms

Authentication credentials and request bodies are not logged.

## Response timing

ResponseTime measures the time spent processing the request and returns it in X-Response-Time.