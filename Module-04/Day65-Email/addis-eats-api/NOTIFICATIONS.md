# Day 65 — Email & Notifications

## Local email preview with Mailpit

From the project root:

```bash
docker compose -f docker-compose.mailpit.yml up -d
```

Set these values in `.env` (do not commit your real credentials):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=orders@addiseats.et
MAIL_FROM_NAME="Addis Eats"
QUEUE_CONNECTION=database
```

Open the Mailpit inbox at `http://localhost:8025`. Mailpit accepts local mail and does not deliver it to real recipients.

## Queue

Notifications implement `ShouldQueue`, use five attempts, increasing backoff, a one-hour retry deadline, and log terminal failures. For local development, `QUEUE_CONNECTION=database` stores jobs in the existing `jobs` table. Run a worker when you want to process queued email:

```bash
php artisan queue:work
```

`QUEUE_CONNECTION=sync` is useful for quick local experiments but sends inline and is not a production queue strategy.

## Notification preferences

`notification_preferences` is JSON. Defaults are:
- `order_updates.mail`: enabled
- `order_updates.sms`: disabled
- `account.mail`: enabled

The database channel is always used for order updates. SMS remains opt-in but is not activated until a provider, consent flow, credentials and billing are configured.

Example:

```json
{
  "order_updates": {
    "mail": false,
    "sms": false
  }
}
```

## API

All endpoints require Sanctum authentication.

| Method | Endpoint | Behaviour |
|---|---|---|
| GET | `/api/v1/notifications/unread` | Paginated unread notifications for the signed-in user |
| PATCH | `/api/v1/notifications/{uuid}/read` | Mark one of the caller's notifications as read |
| PATCH | `/api/v1/notifications/read-all` | Mark all of the caller's unread notifications as read |

A user cannot read or update another user's notification.

## Notification matrix

| Event | Customer | Restaurant | Driver | Manager |
|---|---|---|---|---|
| Order placed | Mail + in-app | In-app + SMS | — | — |
| Order accepted | In-app | — | — | — |
| Driver assigned | In-app + SMS | — | In-app + SMS | — |
| Order delivered | Mail + in-app | In-app | — | — |
| Order cancelled | Mail + in-app | In-app + SMS | In-app | In-app |
| Payment failed | Mail + SMS | — | — | In-app |
| Account registered | Mail | — | — | — |
| Password reset requested | Mail | — | — | — |

The order and account notification classes for the supported flows are present. Restaurant-user routing, SMS delivery, payment processing, driver assignment workflow, and password-reset endpoints require those corresponding domain workflows/provider credentials before they can send to those recipients. Do not silently invent recipients or charge for SMS.

## Deliverability checklist

- Use a transactional sending provider in production, not a personal Gmail account.
- Publish SPF and DKIM records for the sending domain.
- Configure DMARC and monitor its reports.
- Use a monitored support/from address.
- Handle bounces and suppress invalid addresses.
- Keep transactional messages separate from marketing messages.
- Never include passwords, tokens or full payment phone numbers in email.
- Dispatch only after a successful database commit. OrderPlaced is dispatched after the order transaction completes.

## Tests

```bash
php artisan test --filter=NotificationTest
php artisan test
```
