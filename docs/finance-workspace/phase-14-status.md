# Finance Workspace Phase 14 Status

## Implemented in this milestone

- Safe additive migration `2026_12_01_430000_create_finance_multi_entity_foundation.php`.
- Legal entities and user memberships with active-scope filtering.
- Versioned ownership relationships with self-ownership and cycle protection.
- Reporting groups and versioned group membership methods (`full`, `proportionate`, `equity`).
- Group Chart of Accounts records and entity-account-to-group-account mapping drafts.
- Independent-approval guards for ownership, mappings, intercompany agreements, intercompany transactions, and exchange rates.
- Intercompany agreement and transaction registries with common identifiers and idempotency keys.
- Currency conversion preview using only approved direct or inverse rates, preserving rate direction and version.
- Nullable link from existing accounting books to a legal entity; no historical book or posted journal was rewritten.
- Permission registry, API routes, group-finance navigation, legal-entity create flow, dashboards, list states, and honest unavailable metrics.
- Synthetic feature coverage for entity scope, independent approvals, intercompany idempotency, and currency conversion.

## Deliberately not production-ready in this milestone

- Entity reporting packages, consolidation calculation runs, translation journals, elimination journals, NCI, acquisition accounting, and immutable consolidated statements.
- Intercompany invoice/bill posting into both entity ledgers. The registry does not authorize or duplicate Phase 2/6/11 accounting effects.
- FX settlement/revaluation posting, automated provider synchronization, treasury transfers, cash pooling, financing execution, or bank credential handling.
- Full tenant identifier migration, branch/business-unit dimensions, exports, queues, notifications, and AI finance assistance.

These modules are not represented as verified zero balances. The group, consolidation, currency, and treasury dashboards return `null`/`Unavailable` values with data-quality explanations until authoritative inputs exist.

## Test evidence

- Phase 14 targeted feature tests: **3 passed, 30 assertions**.
- Full backend suite: **154 passed, 1 pre-existing unrelated failure, 877 assertions**. The remaining failure is `PhaseThreeApiTest::role permissions control content writes`, where a duplicate PHP array-union slug is validated before the expected 403 permission response (`422` vs `403`).
- Frontend lint: passed with no errors after removing the unused import.
- TypeScript check: passed.
- Production frontend build: passed; Next.js emitted the repository’s existing output-tracing warning about the parent `/Users/kimpu/package-lock.json`.
- `git diff --check`: run before handoff.
