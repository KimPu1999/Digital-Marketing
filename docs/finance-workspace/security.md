# Finance Security

- Admin finance routes require Sanctum authentication plus granular \`finance.*\` permissions.
- State-changing operations are separated by capability: create, issue, confirm, allocate, verify, approve, request, and manage.
- Payment proof approval is transactionally locked and records reviewer identity.
- Invoice totals are server-calculated.
- Refund requests are bounded by confirmed payment amount and prior refund requests.
- Sensitive billing settings are returned without their stored value.
- Currency values are not silently combined.

Before production enablement, add immutable audit-event retention, object-storage malware scanning for payment evidence, secret-manager-backed provider credentials, webhook signature verification, rate limits, and operational alerting.

## Phase 13 additions

The new asset/inventory endpoints use existing admin authentication and permission middleware. QR tokens are opaque and do not bypass authorization. Custody is separate from legal ownership. Tenant, legal-entity, warehouse membership, private attachment downloads and field-level financial masking need a dedicated follow-up implementation before production activation.
# Phase 15 security boundary

The new Control Center endpoint is protected by the existing Sanctum administrator guard and `finance.dashboard.read` permission. It returns aggregate and status evidence only, never credentials, account numbers, stack traces, raw SQL, or unrestricted server commands. A database connection marked healthy is operational evidence only and is not a financial integrity assertion.
