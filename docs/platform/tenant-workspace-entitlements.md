# Tenant workspace and entitlement boundary

The current system contains client portal, CRM, project, marketing, and finance surfaces, but it does not contain a single authoritative tenant workspace entitlement registry. Tenant management therefore uses conservative states:

- `configuration_required`: the surface is known but no authoritative entitlement decision can be made.
- `unavailable`: the source schema cannot establish a safe tenant relationship, as with finance legal entities.
- No read-only endpoint grants access or mutates feature flags.

Future entitlement work should add an explicit client/tenant-linked registry with versioned grants, effective dates, audit events, and limits before showing a feature as enabled.
