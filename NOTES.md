# Notes

## Design choices

- Controllers are kept small. Business logic is in service classes.
- Orders use a DB transaction and `lockForUpdate()` so two customers can't buy the last item at the same time.
- Order items store the price at the time of order, so later price changes don't affect old orders.
- Order status, product status and user role use PHP enums.
- Admin routes are protected by a role middleware, and `OrderPolicy` lets customers see only their own orders.
- The confirmation email is a queued job, dispatched after the transaction commits, with 3 tries.
- The webhook checks the HMAC signature and uses the unique `transaction_id` to ignore duplicates.
- The report uses one query with join and group by.

## What I would improve with more time

- Rate limiting on login and the webhook.
- Let customers cancel their own pending orders, and add admin order management (list).

## AI tools used

- **Claude Code**: planning the phases, generating (Form Requests, Resources, services), writing the tests, the README and the Postman collection, and explaining concepts (row locking, HMAC).
- Every change was reviewed, run and tested by me (Postman + `php artisan test`).
