# Tenant management architecture

```text
Platform administrator
        |
        v
/api/admin/platform/*  -- administrator + platform permission middleware
        |
        +--> clients -------------------- tenant registry
        |      +--> user_id ------------- optional linked portal owner
        |      +--> client_memberships -- tenant users and roles
        |      +--> companies ------------ business profile
        |      +--> tenant_* ------------- branding, domains, localization
        |
        +--> finance_subscriptions ------ platform SaaS billing
        +--> finance_invoices ------------ only subscription-linked invoices
        +--> security_events ------------- tenant-scoped lifecycle audit
```

The design deliberately keeps platform administration and tenant internal finance separate. A legal entity is not treated as a tenant unless an authoritative foreign-key relationship exists.
