# Authenticating requests

This API uses Laravel Sanctum personal access tokens. Register or log in to receive an access token. Include it on protected requests using the HTTP bearer authentication scheme:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

Tokens expire after one hour. `POST /api/v1/auth/refresh` revokes the current token and returns a replacement. `POST /api/v1/auth/logout` revokes the current token. The plain-text token is returned only once.

**Important:** Sanctum personal access tokens are opaque database-backed tokens, not JWTs. JWT structure, claims, signing and verification are covered conceptually in the course notes; this application does not issue JWTs.
