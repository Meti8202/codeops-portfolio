# Addis Eats API — Errors

Every error returned by the API uses the following envelope:
```json
{
  "error": {
    "code": "error_code_here",
    "message": "A human-readable explanation of the error.",
    "meta": {}
  }
}
```

## Error Codes

| Code                    | HTTP Status | Meaning                                   | When it occurs                                                                               |
| ----------------------- | ----------- | ----------------------------------------- | -------------------------------------------------------------------------------------------- |
| `validation_failed`     | 422         | The given data was invalid.               | A Form Request rejected the payload. `meta` contains the field errors.                       |
| `not_found`             | 404         | The requested resource does not exist.    | Route model binding found no matching record (e.g., invalid dish ID or restaurant slug).     |
| `route_not_found`       | 404         | The requested route does not exist.       | No route matched the URI at all.                                                             |
| `method_not_allowed`    | 405         | The HTTP method is not allowed.           | The URI exists, but the verb (GET, POST, etc.) is not supported.                             |
| `outside_delivery_zone` | 422         | Addis Eats does not deliver to that area. | The area provided is not in the configured delivery zones.                                   |
| `server_error`          | 500         | Something went wrong.                     | An unexpected exception occurred. `meta` contains a ref string for support to trace the log. |
