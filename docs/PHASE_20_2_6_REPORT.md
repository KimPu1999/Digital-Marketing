# Phase 20.2.6 — Admin CRUD and Resource Actions

## Audit result

The repository contains 56 admin page entry points, a Laravel admin API with 775 route declarations, and a 14-resource CMS registry. Existing specialized pages already own domain workflows for finance, support, CRM, marketing, projects, tenants, and operations.

## Delivered in this pass

- Added the shared `AdminRowActions` icon action component with accessible labels, tooltips, keyboard focus states, disabled states, theme-aware colors, and supported action typing.
- Added `AdminActionMenu` for tables with more than a few secondary actions.
- Re-exported the components from `admin-ui.tsx` so existing admin resource pages can adopt one action system without creating duplicate UI primitives.
- Documented the resource audit, action policy, permissions boundary, API conventions, and test status.

## Safety boundaries

Financial postings, verified payments, issued receipts, signed contracts, audit logs, system metrics, and tenant closure are not exposed as generic delete actions. Their existing domain-specific controllers and authorization rules remain authoritative.

## Verification

- Frontend contract tests: passed.
- TypeScript/build verification: run after this change; see handoff output.
- Browser verification: not run when no local application server is available.
- Full migration of all legacy inline tables is partial; the new component is ready for incremental adoption by each specialized resource page.
