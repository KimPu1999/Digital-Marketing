# Phase 23 — CDP & Omnichannel Foundation

## Delivered

- Tenant/client-scoped CDP data sources with explicit configuration-required and active states.
- Unified customer profiles with deterministic exact email/phone identity resolution.
- Identifier provenance and verified-identifier support without name-only merging.
- Idempotent normalized customer-event ingestion with allowlisted event types and consent checks.
- Channel- and purpose-specific consent records with withdrawal support.
- Consent-checked omnichannel message drafts with idempotency keys; no live provider sending.
- CDP dashboard, secured API routes, permission entries, admin navigation, and tests.

## Reuse and safety boundaries

Existing website analytics ingestion, CRM contacts, campaign analytics, email subscribers, and client tenant boundaries remain authoritative. This phase adds the cross-source customer projection needed for CDP workflows without replacing financial or CRM records.

Identity resolution is deterministic and tenant-scoped. Names are never sufficient for merging, sensitive device fingerprinting is not used, and imported values do not overwrite verified CRM attributes. Declined collection is rejected, and withdrawn consent blocks new omnichannel drafts for that channel and purpose.

Provider credentials, delivery callbacks, SMS/business messaging, push delivery, frequency caps, journey execution, and live sending remain configuration-required. Messages are drafts only until those controls and approved providers are configured.
