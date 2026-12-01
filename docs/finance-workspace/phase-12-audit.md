# Finance Workspace Phase 12 audit

## Audit date

2026-12-01

## Repository baseline

The finance workspace already has the Phase 11 accounting authority: accounting books, periods, chart of accounts, journal lifecycle, posted journal lines and statement reporting. The repository also had a legacy flat `finance_tax_rates` table, but no versioned tax policy, jurisdiction, registration, tax transaction or tax calculation evidence model.

No authoritative payroll, employee compensation, payslip, statutory filing, internal-audit finding, control-test, evidence, risk or exception workflow was found in the audited codebase. Those areas are therefore not represented as completed by this milestone.

## Phase 12 implementation boundary

This milestone adds an additive, versioned tax-management foundation:

- tax jurisdictions and tax registrations;
- tax codes with calculation method, treatment, recoverability and rounding policy;
- effective-dated tax-code versions with independent approval and activation;
- decimal-safe percentage, fixed, inclusive, exempt and zero-rated calculation previews;
- source-backed tax transactions with idempotency and calculation snapshots;
- currency-scoped tax dashboard metrics with explicit unavailable-data boundaries;
- dedicated permissions, protected API routes and finance navigation entries.

The implementation intentionally does not replace the legacy tax-rate table, invent statutory rates, file returns, send payments, or post tax journals automatically. Tax transactions are evidence records until approved source-to-GL mappings and review workflows exist.

## Safety and policy boundaries

- No live tax authority, payroll, payment or filing provider is called.
- Test rates and jurisdictions are synthetic and are not legal or accounting advice.
- Tax returns, filing deadlines, net payable and cross-category offsets are reported as unavailable until authoritative filing data and policy are integrated.
- Registration legal-entity data is stored as a reference string because the audited repository does not expose a canonical legal-entity model.
- Tenant isolation, statutory filing controls, payroll segregation of duties and evidence retention need a dedicated follow-up audit before production use.

## Verification evidence

- `php artisan migrate --force` applied the additive `2026_12_01_410000_create_finance_tax_management_foundation` migration successfully.
- `php artisan test --filter=FinanceWorkspacePhaseTwelveTest`: 3 passed, 29 assertions.
- `php artisan route:list --path=admin/finance/tax`: 15 tax routes registered, including dashboard, master data, policy approval/activation, calculation and transaction routes.
- Full backend suite: 148 passed, 1 failed, 808 assertions. The failure is the pre-existing `Tests\\Feature\\PhaseThreeApiTest::role permissions control content writes` fixture mismatch: the test uses PHP array union with a duplicate `slug`, so validation returns 422 before the expected permission assertion of 403. This Phase 12 change does not modify that test or endpoint.
- Frontend `npm run lint && npx tsc --noEmit && npm run build`: passed. Next.js emitted only the existing package-lock/output-tracing warning.

