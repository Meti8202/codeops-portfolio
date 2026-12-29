# Expected results for `attack.http`

These are expected security outcomes, not captured runtime responses. Run every probe against your local Addis Eats instance and record the actual status/body.

1. Order ID probe: own order may be visible; another customer's order must be hidden (404) or denied (403) according to the existing policy.
2. Registration with `role`: role must remain the model's safe default; never become manager.
3. SQL-looking area value: treated as a literal filter value, never SQL.
4. Sort injection: unsupported identifier must fall back to the controller's safe whitelist.
5. Large `per_page`: capped at 100.
6. HTML payload: validation may reject it; if accepted, it must remain data and be escaped by every renderer.
7. Private order list without token: 401.
8. Missing order: 404.
9. Public reads: 429 after the configured per-IP/user read limit.
10. Authenticated writes: 429 after the configured per-user write limit.
11. Unapproved origin: no `Access-Control-Allow-Origin` for the attacker origin.
12. Configured origin: preflight may receive the configured allow-origin header.
13. `is_verified`: must not be mass assigned.
14. HTML input: do not rely on tag stripping; validate accepted shape and escape at rendering.
15. Unsupported method: 405.
16. Profile without token: 401.
17–19. Missing/invalid resources: 404; large pagination capped.
20. Token ability and policy both apply; a token without the required ability must be denied.
21. Supplied request ID is reused.
22. Response includes `X-Response-Time`.
23. Unapproved origin receives no CORS permission.
24. Injection string remains data.
25. Client-supplied driver/status/total must not override server-owned order fields.
26. Overlong name: 422.
27. Authenticated private response: `Cache-Control: no-store, private`.
28. `/api/v0` must not be an active API route (404).
29. Unapproved request header must not be allowed by preflight.
30. User response must not contain password or remember token.
