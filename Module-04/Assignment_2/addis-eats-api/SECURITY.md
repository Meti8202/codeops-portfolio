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

## Day 64 — File upload controls

| Control | Implementation |
|---|---|
| Size limits | Nginx `client_max_body_size 12M`; PHP `post_max_size=10M`, `upload_max_filesize=8M`; Laravel `max:5120` (5 MB). |
| Type validation | `file`, `image`, and `mimetypes:image/jpeg,image/png,image/webp`; the server sniffs bytes and the image rule requires a decodable image. |
| Dimensions | Minimum 400×400 and maximum 4000×4000 pixels. |
| Filename | Laravel `store()` generates a random filename; the original filename is retained only as display data. |
| Storage | `public` filesystem disk under `storage/app/public/dishes/{dish_id}`; never write directly into `public/`. |
| Authorization | Both image routes require Sanctum authentication and the parent dish `update` policy (manager-only). |
| Rate limit | Upload route is limited to ten requests per minute per authenticated user (or IP when unauthenticated). |
| Replacement/deletion | New file is written before the database reference changes; the previous file is removed after a successful update. DELETE clears metadata and removes the file. |
| Dish deletion | The Dish model deleting event removes `dishes/{dish_id}`. `storage:prune-dish-image-orphans` runs weekly and deletes files not referenced by any dish. This project currently hard-deletes dishes; if soft deletes are introduced, move cleanup to `forceDeleting`. |
| Logging | `dish.image.uploaded` logs dish id and byte count only; it never logs the original filename or file contents. |

Dish photographs are public menu assets, so the public disk is appropriate. The database stores `image_path`, not a URL; `image_url` is generated from the current disk configuration in `DishResource`.
