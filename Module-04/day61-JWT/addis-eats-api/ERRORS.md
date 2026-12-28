# Addis Eats API — Errors

Every API error uses this envelope:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "meta": {}
  }
}
```

## Error codes

| Code | HTTP status | Meaning | When it occurs |
|---|---:|---|---|
| `validation_failed` | 422 | Request data is invalid. | A Form Request rejects the submitted data. `meta` contains field errors. |
| `outside_delivery_zone` | 422 | Delivery is unavailable for the area. | The requested area is not in the configured delivery zones. |
| `not_found` | 404 | Resource does not exist. | Route model binding cannot find a dish, restaurant or order. |
| `route_not_found` | 404 | API route does not exist. | No route matches the requested API URI. |
| `method_not_allowed` | 405 | HTTP method is unsupported. | The URI exists but does not accept the requested method. |
| `rate_limited` | 429 | Too many write requests. | The write throttle is exceeded. `meta.retry_after` may contain seconds until retry. |
| `server_error` | 500 | Unexpected server failure. | An unhandled exception occurs. `meta.ref` contains the request reference for log correlation. |
| `http_error` | Varies | Other HTTP exception. | A framework HTTP exception not covered by a more specific handler. |

| HTTP Status | Error Code | Description |
|---|---|---|
| 401 | `unauthenticated` | Authentication is required or the supplied token is invalid. |
| 422 | `validation_failed` | The submitted data failed validation or login credentials were incorrect. |
| 429 | `rate_limited` | The request limit has been exceeded. |


## Client handling

Clients should branch on `error.code`, never on `error.message`. Codes are stable API identifiers and should not be translated. Messages are for people, may change, and may be localized. Validation errors should be presented beside the relevant fields. A 429 response should respect `Retry-After` when present.

## Logging and privacy

Do not log credentials or tokens, personal data, payment details, or entire request/response payloads. Use the request ID (`meta.ref` on unexpected server errors) to correlate a failure with the structured API log.
