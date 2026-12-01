# Finance Route Matrix

All routes below are under `/api/admin/finance`, require Sanctum administrator authentication, and additionally require the listed permission.

| Method | Path | Permission | Purpose |
|---|---|---|---|
| GET | `/dashboard` | `finance.dashboard.read` | KPI, trend, aging, and profitability summary |
| GET | `/pricing` | `finance.pricing.manage` | Package and service pricing catalogue |
| GET/POST/PATCH | `/packages`, `/packages/{id}` | `finance.packages.read/manage` | Package catalogue and price versions |
| GET/POST/PATCH | `/quotations`, `/quotations/{id}` | `finance.quotations.read/create/manage` | Quote lifecycle |
| GET/POST | `/contracts`, `/orders` | `finance.contracts.read/create`, `finance.orders.read/create` | Contract and order records |
| GET/POST | `/invoices` | `finance.invoices.read/create` | Invoice listing and server-side creation |
| POST | `/invoices/{id}/issue` | `finance.invoices.issue` | Issue an invoice |
| GET/POST | `/payments` | `finance.payments.read/create` | Record payments |
| POST | `/payments/{id}/confirm` | `finance.payments.confirm` | Confirm a payment |
| POST | `/payments/{id}/allocate` | `finance.payments.allocate` | Allocate payment to invoice |
| GET/POST | `/payment-methods` | `finance.payment_methods.manage` | Payment method configuration |
| GET/POST | `/payment-proofs`, `/payment-proofs/{id}/verify` | `finance.payment_proofs.read/verify` | Manual proof review |
| GET | `/receipts`, `/subscriptions`, `/refunds` | respective `read` permissions | Financial record retrieval |
| POST | `/subscriptions`, `/refunds` | `finance.subscriptions.manage`, `finance.refunds.request` | Create subscription/refund request |
| GET/POST | `/expenses` | `finance.expenses.read/create` | Expense capture |
| POST | `/expenses/{id}/approve` | `finance.expenses.approve` | Expense approval |
| GET/POST | `/currencies`, `/taxes`, `/discounts`, `/vendors` | respective `manage` permissions | Finance configuration |
| GET | `/reports`, `/transactions`, `/settings` | respective `read/manage` permissions | Reporting, transaction history, settings |
| PUT | `/settings/{key}` | `finance.settings.manage` | Update a billing setting |

The exact middleware and route definitions are maintained in `backend/routes/api.php`.
