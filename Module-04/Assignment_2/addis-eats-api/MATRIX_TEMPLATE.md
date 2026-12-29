# Addis Eats notification matrix — Day 65

| Event | Customer | Restaurant | Driver | Manager |
|---|---|---|---|---|
| Order placed | Mail + in-app | In-app + SMS | — | — |
| Order accepted by restaurant | In-app | — | — | — |
| Driver assigned | In-app + SMS | — | In-app + SMS | — |
| Order delivered | Mail + in-app | In-app | — | — |
| Order cancelled | Mail + in-app | In-app + SMS | In-app | In-app |
| Payment failed | Mail + SMS | — | — | In-app |
| Account registered | Mail | — | — | — |
| Password reset requested | Mail | — | — | — |

Implementation note: this project currently has no restaurant-user association, SMS provider, payment workflow, driver-assignment endpoint, or password-reset endpoint. Those matrix cells are documented design decisions and their named notification classes are supplied, but sending to those recipients must wait for the corresponding domain workflow and provider integration. Customer order placement and status/cancellation notifications, plus account-registration email, are wired into existing flows.
