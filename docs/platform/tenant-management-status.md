# Tenant management status

| Area | Status | Evidence / boundary |
| --- | --- | --- |
| Tenant registry | Implemented | Existing `clients` model and `/api/admin/platform/tenants` |
| List filters and pagination | Implemented | Search, lifecycle/trial, type, country, dates, sort, 10/25/50/100 rows |
| Tenant detail | Implemented | `/api/admin/platform/tenants/{client}` and detail UI |
| Lifecycle controls | Implemented | Activate, suspend, restore, archive; reason and audit required |
| Platform SaaS billing | Implemented | Subscription-linked billing only; no cross-currency conversion |
| Owner invitation | Partial | Existing linked account is displayed; no invitation is fabricated |
| Workspace entitlements | Partial | Read-only configuration-required boundary; no entitlement grant |
| Features/modules | Partial | No tenant feature registry is currently authoritative |
| Legal entities | Partial | Explicit unavailable state because current schema has no tenant link |
| Usage/limits | Partial | Metered usage exists, but no authoritative tenant limit policy is exposed here |
| E2E/performance validation | Not run | No claim is made for browser E2E or load testing |
