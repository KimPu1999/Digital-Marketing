# Finance Security

- Admin finance routes require Sanctum authentication plus granular `finance.*` permissions.
- State-changing operations are separated by capability: create, issue, confirm, allocate, verify, approve, request, and manage.
- Payment proof approval is transactionally locked and records reviewer identity.
- Invoice totals are server-calculated.
- Refund requests are bounded by confirmed payment amount and prior refund requests.
- Sensitive billing settings are returned without their stored value.
- Currency values are not silently combined.

Before production enablement, add immutable audit-event retention, object-storage malware scanning for payment evidence, secret-manager-backed provider credentials, webhook signature verification, rate limits, and operational alerting.
