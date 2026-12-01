# Test evidence

The focused `PlatformTenantManagementTest` covers platform tenant create/list/detail, lifecycle reason/audit behavior, non-platform authorization, legal-entity non-leakage, and the Phase 03 membership KPI/resource boundary contract.

The KPI test verifies active and pending membership counts, available user membership data, `not_configured` branches, `platform_only` roles, null capacity limit, and empty legal/workspace items.

Run from `backend/`:

```bash
php artisan test --filter=PlatformTenantManagementTest
```

The broader suite previously had one unrelated pre-existing failure in `PhaseThreeApiTest` caused by a duplicate slug fixture returning 422 instead of the expected authorization response; it is not attributed to this milestone.
