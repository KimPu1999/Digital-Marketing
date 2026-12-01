# Finance Dashboard API Contract

## Request

`GET /api/admin/finance/dashboard`

Optional query parameters:

- `from=YYYY-MM-DD`
- `to=YYYY-MM-DD`
- `currency=USD`
- `client_id=<authorized client id>`

The route requires administrator authentication and `finance.dashboard.read`.

## Response shape

```json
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
```

Monetary values are decimal strings. `null` means unavailable, not zero. A currency warning is returned when multiple currencies are present without a selected currency.

The dashboard currently uses one bounded overview response rather than one request per KPI. Resource lists continue to use the existing paginated finance endpoints.
