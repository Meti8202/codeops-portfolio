# Addis Eats API Security Review

## OWASP API Security Top 10 mapping

| OWASP category | Status | Evidence in this repository | Remaining work |
|---|---|---|---|
| API1: Broken Object Level Authorization | Closed by Day 62 | `OrderPolicy`, `Order::visibleTo()`, `AuthorizationTest` | Keep testing every new object endpoint |
| API2: Broken Authentication | Partly closed | Sanctum tokens, hashed passwords, auth limiter | Review password strength and token lifecycle |
| API3: Broken Object Property Level Authorization | Partly closed | `$fillable`, validated Form Requests, explicit resources | Audit every field in every resource; add conditional fields where needed |
| API4: Unrestricted Resource Consumption | Partly closed | Pagination caps, named read/write/global limiters | Day 64 upload limits remain |
| API5: Broken Function Level Authorization | Closed by Day 62 | Policies and protected write routes | Recheck new routes against role matrix |
| API6: Unrestricted Access to Sensitive Business Flows | Partly closed | Per-user write limiter | Add business-specific abuse controls and monitoring |
| API7: Server Side Request Forgery | Not applicable / verify | No user-controlled outbound URL feature identified | Reassess when outbound integrations are added |
| API8: Security Misconfiguration | In progress | Security headers and named CORS origins | Verify production HTTPS, APP_DEBUG=false, trusted proxies, secrets |
| API9: Improper Inventory Management | Closed by design / verify | Versioned `/api/v1` routes | Review route list and deprecation policy |
| API10: Unsafe Consumption of APIs | Not applicable / verify | No external API consumption identified | Reassess when integrations are added |

## Ten-row control checklist

| Control | Check | Evidence / status |
|---|---|---|
| Transport | HTTPS enforced; HSTS set | HSTS header configured; enforce HTTPS at production proxy |
| Headers | nosniff, frame options, referrer policy, CSP, private no-store | `SecurityHeaders` middleware |
| CORS | Named origins; no wildcard with credentials | `config/cors.php` |
| Authentication | Hashed passwords, expiring tokens, throttled login, revoked logout | Auth controller, Sanctum, `auth` limiter |
| Authorization | Policy per model, scope per list, matrix enforced | Day 62 policies and tests |
| Input | Form Requests; no interpolated raw SQL | Existing Form Requests; audit `raw(` |
| Mass assignment | Explicit fillable; validated input | Models and controllers; registration probe |
| Output | Resource class for every response; sensitive fields conditional | Dish, Restaurant and User resources; audit order responses |
| Limits | Per-page cap and endpoint limiters | Controllers, `auth`, `reads`, `writes`, `global` |
| Configuration | APP_DEBUG false, no committed secrets, clean dependency audit | Run the commands in `NOTES.md`; verify per environment |

## Addis Eats threat model

| Who | Wants | Would try | Stopped by |
|---|---|---|---|
| Curious customer | See another customer's order | Change an order ID | Policies and SQL scopes |
| Competitor | Scrape catalogue at scale | Loop over public reads | Read and global rate limits |
| Data broker | Customer names, addresses and phone numbers | Enumerate order IDs | Object policies and restricted resources |
| Disgruntled ex-driver | Disrupt deliveries | Reuse an old token | Token revocation and assignment checks |
| Automated scanner | Find exposed internals | Probe default paths, debug and old versions | Configuration hygiene and route inventory |
| Careless partner | Trigger errors | Send malformed data repeatedly | Form Requests, JSON error shape and rate limits |

This is a working assessment, not a claim that the API is fully secure. Update statuses only after collecting evidence.
