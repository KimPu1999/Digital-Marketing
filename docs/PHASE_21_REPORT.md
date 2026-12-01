# Phase 21 — Growth, White-label, Partners & Global Expansion

## Delivered

- Tenant-scoped branding with publish history and public domain lookup.
- Custom-domain registration and one-time token verification records.
- Tenant language, currency, timezone, supported-language, translation, and exchange-rate foundations.
- Idempotent usage metering for subscription and feature-limit enforcement.
- Partner, referral-link, referral-event, and commission-record foundations with deduplicated events.
- Growth overview with currency-preserving subscription metrics and explicit metric definitions.
- Permission registry entries, admin routes, navigation, and read-only admin surfaces for the new capabilities.

## Safety boundaries

This phase does not activate live DNS/TLS provisioning, payment-provider charging, affiliate payouts, marketplace settlement, OAuth installation, external FX synchronization, or automated translation completeness. Those integrations remain setup-required and must be enabled only with provider credentials, infrastructure ownership, approval workflows, and operational runbooks.

The implementation uses the existing `clients` and `client_id` tenant boundary so it composes with the CRM, finance, analytics, security, and deployment work already present in the application. A future tenant-directory migration can introduce a separate agency/workspace aggregate without invalidating these records.

## Verification focus

The Phase 21 feature tests cover published branding versioning, one-time domain verification, idempotent usage records, supported localization, partner onboarding, and idempotent referral events. Run the normal backend and frontend verification commands before promoting to staging.
