# Finance Dashboard API Contract

## Request

\`GET /api/admin/finance/dashboard\`

Optional query parameters:

- \`from=YYYY-MM-DD\`
- \`to=YYYY-MM-DD\`
- \`currency=USD\`
- \`client_id=<authorized client id>\`

The route requires administrator authentication and \`finance.dashboard.read\`.

## Response shape

\`\`\`json
{
  "data": {
    "filters": { "from": "...", "to": "...", "currency": "...", "timezone": "..." },
    "by_currency": {},
    "aging": {},
    "kpis": {},
    "trends": [],
    "currency_warning": null,
    "definitions": {}
  }
}
\`\`\`

Monetary values are decimal strings. \`null\` means unavailable, not zero. A currency warning is returned when multiple currencies are present without a selected currency.

The dashboard currently uses one bounded overview response rather than one request per KPI. Resource lists continue to use the existing paginated finance endpoints.

Payment-proof submission uses POST /api/client/payment-proofs with an authenticated client, eligible invoice, active visible payment method, amount, currency, transfer date, transaction reference, and private image/PDF attachment. A successful submission returns status: submitted; it does not create a verified payment.

## Phase 13 additions

Fixed-asset reads use \`finance.assets.view\`; inventory reads use \`finance.inventory.view\`. Mutations require dedicated category, policy, capitalization, custody, receipt or issue permissions. Movement mutations require an idempotency key. Asset capitalization requires an active policy and evidence/reference. Asset and inventory records are paginated with a maximum page size of 100.
