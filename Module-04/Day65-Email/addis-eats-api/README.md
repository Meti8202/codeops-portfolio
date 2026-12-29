# Day 62 — Authorization & Protected Routes

This is a patch for the Day 61 Addis Eats API project, not a complete Laravel project.
Copy the files into the matching paths in your existing `addis-eats-api` folder,
allowing the included files to replace their existing counterparts.

## Included

- Role-aware `OrderPolicy`, `DishPolicy`, and `RestaurantPolicy`.
- `authorizeResource()` wiring for order, dish and restaurant resource actions.
- `Order::visibleTo()` so customer/driver order lists are filtered in SQL.
- `driver_id` migration and relationship support for assigned-driver authorization.
- Manager-only dish/restaurant writes, customer-owned order updates, driver-assigned status updates.
- Cancellation policy: foreign orders return 404; an order in the wrong state returns 403 with a reason.
- Narrow Sanctum ability demonstration remains additive to role and policy checks.
- Warning-level authorization denial logging.
- Updated API authorization matrix and Scribe auth description.
- Feature tests for the main authorization boundaries.

## Apply and inspect

1. Copy the files into the matching project folders.
2. Run `php artisan migrate`.
3. Run `php artisan route:list --path=api/v1`.
4. Run `php artisan test`.

The migration adds nullable `orders.driver_id`; existing orders remain valid and are
not automatically assigned to a driver. Assign a seeded driver to an order before
testing the driver's assigned-order/status endpoints. Order writes also require the
matching Sanctum ability (`orders:write`, `orders:status` or `orders:cancel`); the
existing first-party `*` tokens satisfy these checks.

The lesson keeps OAuth conceptual: this capstone continues using Sanctum because
the first-party web/mobile clients do not need third-party consent delegation.
