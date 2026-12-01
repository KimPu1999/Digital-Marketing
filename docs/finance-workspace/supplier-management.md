# Supplier management foundation

Supplier records remain in finance_vendors, the existing table referenced by finance expenses. The Phase 06 fields are additive and preserve the original name/contact/currency data.

Lifecycle:

draft -> pending_verification -> approved

An approved supplier may later be suspended; an archived supplier is terminal. Suspension or archival changes future purchasing eligibility only and does not erase expense history or outstanding obligations.

API endpoints are under /api/admin/finance and require the existing finance.vendors.manage authorization:

- GET /vendors?search=&status=&include_archived=
- POST /vendors
- PUT /vendors/{id}
- POST /vendors/{id}/status

Supplier references are generated as SUP-XXXXXXXX unless an authorized caller supplies a unique reference. Duplicate names or email addresses are rejected case-insensitively. Sensitive payment destinations are intentionally not represented by this milestone; no bank details are accepted or exposed.
