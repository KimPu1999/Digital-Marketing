# Tenant management audit

## Scope

This audit covers the platform administrator tenant list, detail, billing, lifecycle, identity, workspace, security, and finance-boundary surfaces.

## Current source of truth

- Tenant-like records are `clients`; no duplicate tenant table was introduced.
- `clients.user_id` is the optional linked portal account.
- `client_memberships` is the tenant membership source.
- `tenant_branding`, `tenant_domains`, and `tenant_localization` are client-linked configuration tables.
- `finance_subscriptions` is the platform SaaS subscription source.

## Important boundary findings

- `finance_legal_entities` has no `client_id`/tenant foreign key. Tenant detail therefore returns an explicit unavailable state and never lists all legal entities for a tenant.
- There is no authoritative tenant workspace entitlement registry. Workspace access is reported as `configuration_required`; the read-only endpoint does not grant access.
- The create flow creates a prospect and primary contact fields. It does not silently invite an owner, charge a subscription, or provision entitlements.
- Tenant internal finance activity is distinct from platform SaaS billing. Tenant billing only includes subscription-linked platform invoices.

## Implemented administrator surfaces

- Searchable, filterable, sortable, paginated tenant registry.
- Dashboard counts for lifecycle and subscription states.
- Tenant detail overview, business profile editing, subscription summary, platform billing, domains, security activity, and explicit unavailable boundaries.
- Activate, suspend, restore, and archive lifecycle actions with required reasons and security audit metadata.
- No delete action or destructive tenant operation.
