# Day 61 — Authentication and JWT Notes

## 1. What problem does authentication solve?

HTTP is stateless: each request is independent. A server does not automatically know that two requests came from the same person. A session stores identity on the server and normally identifies it with a cookie. A bearer-token API has the client present a token in the `Authorization` header on each protected request. Tokens suit mobile apps and APIs; server-side sessions are often a good fit for traditional web applications.

Authentication answers **who are you?** A missing or invalid credential normally produces `401 Unauthenticated`. Authorization answers **what may you do?** A user who is authenticated but lacks permission normally receives `403 Forbidden` (or sometimes `404` to conceal a resource).

## 2. Password storage

Passwords must be hashed, never stored as plain text or reversibly encrypted. Laravel's `hashed` model cast hashes passwords on assignment; `Hash::check()` compares a submitted password to the stored hash. Password hashes are intentionally expensive to calculate. Do not use MD5 or SHA-1 for password storage. The API returns a generic credentials error so login does not disclose whether an email address exists.

## 3. JWT anatomy

A JSON Web Token (JWT) is made of three Base64URL-encoded segments separated by dots:

```text
header.payload.signature
```

### Header

```json
{ "typ": "JWT", "alg": "HS256" }
```

`typ` identifies the token type. `alg` identifies the signing algorithm. A verifier must enforce an expected algorithm and must not blindly trust an algorithm named by an untrusted token.

### Payload and claims

```json
{
  "iss": "addis-eats-api",
  "sub": "17",
  "aud": "addis-eats-mobile",
  "iat": 1760000000,
  "nbf": 1760000000,
  "exp": 1760003600,
  "jti": "8f14e45f-ea1a-4c6b-9c1d-000000000017",
  "role": "customer"
}
```

| Claim | Name | Meaning |
|---|---|---|
| `iss` | Issuer | System that issued the token. |
| `sub` | Subject | Identity the token represents, commonly the user ID. |
| `aud` | Audience | Intended recipient or service. |
| `exp` | Expiration | Unix time after which the token must be rejected. |
| `iat` | Issued at | Unix time when the token was created. |
| `nbf` | Not before | Token must not be accepted before this time. |
| `jti` | JWT ID | Unique token identifier; can support revocation tracking. |
| `role` | Custom claim | Application-defined information; not a registered JWT claim. |

Base64URL is encoding, **not encryption**. Anyone who obtains a JWT can decode and read its header and payload. Never put passwords, secrets, or sensitive personal information in claims. A client can edit an encoded payload, but the signature will no longer verify.

### Signature and algorithms

The signature protects the integrity of the header and payload and proves they were signed by a party holding the appropriate key. It does not hide the contents. A verifier must check both the signature and time-related claims such as `exp` (and `nbf` when present).

- **HS256:** HMAC using SHA-256 and one shared secret. Issuers and verifiers must protect the same secret.
- **RS256:** RSA with SHA-256. The issuer signs with a private key; verifiers use the corresponding public key. This is useful when multiple services need to verify tokens without sharing the signing private key.

### Tampering example

If someone changes `"sub":"17"` to `"sub":"1"` and re-encodes the payload, the original signature no longer matches. The token must be rejected. Decoding a JWT is not the same as verifying it.

**Illustrative only:** the JSON above is a teaching example, not a token issued by this project. The course-provided `sample_tokens.txt` was not included in the project ZIP supplied for this review, so its three sample tokens (including its tampered sample) cannot honestly be decoded here.

## 4. Access tokens and refresh tokens

An access token is short-lived and sent with normal API requests. A refresh token lasts longer and is sent only to obtain a new access/refresh pair after the access token expires. Rotation means each successful refresh invalidates the old refresh token and issues a replacement. Reuse of an old refresh token should be rejected.

A pure stateless JWT is difficult to revoke immediately: a valid signed token can remain usable until expiry unless the system adds state, such as a denylist keyed by `jti`, token-version checks, or short lifetimes combined with revocation infrastructure. A database-backed token can be revoked by deleting its record.

For clients, keep access tokens in memory where practical in browser applications; avoid browser storage that is easily read by injected JavaScript. Native mobile apps should use the operating system's secure keychain/keystore. Never commit tokens to source control or put them in URLs.

## 5. What this Laravel project actually implements

This capstone uses **Laravel Sanctum personal access tokens**, not JWTs and not a separate refresh-token store. Sanctum tokens are opaque: their hashes are stored in `personal_access_tokens`, and the plain-text token is shown only once. Sanctum authenticates the bearer token against its stored token record.

| Endpoint | Purpose | Expected result |
|---|---|---|
| `POST /api/v1/auth/register` | Create customer and issue token | 201 |
| `POST /api/v1/auth/login` | Verify credentials and issue token | 200 |
| `GET /api/v1/auth/me` | Return authenticated profile | 200 |
| `POST /api/v1/auth/refresh` | Revoke current token and issue replacement | 200 |
| `POST /api/v1/auth/logout` | Revoke current token | 204 |

The access token expires after one hour. Login replaces the previous token named `api`. Refresh deletes the current token before issuing another. Logout deletes the current token. This refresh endpoint is a Sanctum token-rotation mechanism; it is not a separate long-lived JWT refresh-token implementation.

## 6. Security checklist

- Passwords are hashed; never returned in API responses.
- `remember_token` is not returned.
- Registration validates name, unique email, TeleBirr number, and confirmed password.
- Registration does not accept a client-supplied role; new accounts use the model/database customer default.
- Login uses the same failure message for unknown email and incorrect password.
- Authentication endpoints are rate-limited to five requests per minute per IP.
- Protected routes use `auth:sanctum`.
- Requests send credentials as `Authorization: Bearer TOKEN`.
- Failed-login logs never include passwords or bearer tokens.

## 7. Day 61 verification checklist

- [x] Register, login, me, refresh and logout endpoints exist.
- [x] Password hashing and validation are configured.
- [x] UserResource omits password and remember token.
- [x] Authentication routes use the named auth limiter.
- [x] Protected routes use Sanctum.
- [x] Orders are associated with the authenticated user.
- [x] Authentication feature tests exist.
- [x] Sanctum is correctly distinguished from JWT in these notes.
- [ ] Run the full test suite and Pint in the working project.
- [ ] Regenerate Scribe docs after enabling bearer authentication.
- [ ] Verify all twelve requests in `auth_requests.http`.
