# Order Management API

A small Order Management REST API built with **Laravel 11**, **PHP 8.2+**, **MySQL** and **Sanctum** token auth.

Features: register/login, admin product management, customer product listing with search, orders with stock locking, a queued confirmation email, a signed payment webhook, a top-products report and auto-cancelling of unpaid orders.

---

## Requirements

- PHP 8.2+
- MySQL

## Setup

```bash
git clone https://github.com/kavahemal/interview-laravel-order-api.git
cd interview-laravel-order-api

composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `order_api` (or change `DB_*` in `.env`), then set the webhook secret in `.env`:

```env
PAYMENT_WEBHOOK_SECRET=any-long-random-string
```

Run migrations with demo data:

```bash
php artisan migrate --seed
```

## Run

Use three terminals:

```bash
php artisan serve          # API at http://127.0.0.1:8000
php artisan queue:work     # sends order confirmation emails
php artisan schedule:work  # cancels pending orders older than 30 minutes
```

Emails use the `log` mailer, so they appear in `storage/logs/laravel.log`.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | password |
| Customer | customer@example.com | password |
| Customer | customer2@example.com | password |

The seeder also creates 20 products (2 inactive) and 3 orders per customer.

## Tests

```bash
php artisan test
```

Tests use an in-memory SQLite database, so the MySQL data is not touched.

---

## API

Base URL: `http://127.0.0.1:8000/api`

Send `Accept: application/json` on every request. Protected routes need `Authorization: Bearer <token>` (the token comes from register/login).

A Postman collection is included: **`postman_collection.json`**. Import it into Postman; login saves the token automatically.

### Auth

| Method | Endpoint | Auth | Body |
|---|---|---|---|
| POST | `/register` | - | `name`, `email`, `password`, `password_confirmation` |
| POST | `/login` | - | `email`, `password` |
| POST | `/logout` | Bearer | - |
| GET | `/me` | Bearer | - |

New users are always customers.

### Products

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| GET | `/products?search=&per_page=` | Bearer | Active products only, paginated, search by name or SKU |
| GET | `/admin/products?search=&per_page=` | Admin | All products |
| POST | `/admin/products` | Admin | `name`, `sku` (unique), `price`, `stock_quantity`, `status` (`active`/`inactive`, optional) |
| PUT | `/admin/products/{id}` | Admin | Any of the fields above |
| DELETE | `/admin/products/{id}` | Admin | Soft delete |

### Orders (customer)

| Method | Endpoint | Auth | Notes |
|---|---|---|---|
| POST | `/orders` | Customer | Place an order |
| GET | `/orders` | Customer | My orders, paginated |
| GET | `/orders/{id}` | Customer | Own orders only (403 otherwise) |

```json
{
    "items": [
        { "product_id": 1, "quantity": 2 },
        { "product_id": 5, "quantity": 1 }
    ]
}
```

Stock is checked and reduced inside a database transaction with row locking. Ordering more than the available stock returns `422`.

### Report (admin)

| Method | Endpoint | Auth |
|---|---|---|
| GET | `/admin/reports/top-products?from=2026-11-01&to=2026-11-30` | Admin |

Returns the top 5 products by quantity sold in the date range (cancelled orders excluded).

### Payment webhook

| Method | Endpoint | Auth |
|---|---|---|
| POST | `/webhooks/payment` | `X-Signature` header |

```json
{ "transaction_id": "txn_1001", "order_id": 5, "amount": "809.72" }
```

`X-Signature` must be the HMAC-SHA256 of the raw request body using `PAYMENT_WEBHOOK_SECRET`:

```bash
php -r "echo hash_hmac('sha256', '{\"transaction_id\":\"txn_1001\",\"order_id\":5,\"amount\":\"809.72\"}', 'your-secret');"
```

- Wrong or missing signature → `401`
- Valid → order marked `paid`
- Same `transaction_id` again → `200`, nothing changes

In Postman, set the collection variable `webhook_secret` to the same value as `PAYMENT_WEBHOOK_SECRET`; the request signs itself.

### Status codes

| Code | When |
|---|---|
| 200 / 201 | Success / created |
| 401 | Not logged in, or invalid webhook signature |
| 403 | Not allowed (wrong role, or someone else's order) |
| 404 | Resource not found |
| 422 | Validation error, not enough stock, wrong webhook amount |

Errors return JSON: `{ "message": "...", "errors": { ... } }` (`errors` only on 422).

---

## Scheduled command

```bash
php artisan orders:cancel-pending   # also runs every minute via the scheduler
```

Cancels pending orders older than 30 minutes and puts their stock back.

In production, add one cron entry:

```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

Design choices, possible improvements and AI tools used: see [NOTES.md](NOTES.md).
