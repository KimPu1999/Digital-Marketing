# Phase 27 — Website builder and CRO foundation

## Delivered

- Added website projects with client association, website type, status, theme tokens, domains, language, timezone, and visibility settings.
- Attached builder pages to the existing CMS `pages`, `page_sections`, and immutable `page_revisions` source of truth.
- Added schema validation for a controlled component set, nesting depth, component count, and executable-markup rejection.
- Added page draft, submit-for-review, and approval-gated publication states.
- Added website form definitions and experiment plans with website ownership checks.
- Added website permissions, APIs, navigation, dashboard, tests, and `/admin/websites`.

## Deliberate boundaries

Drag-and-drop editor interactions, AI website generation, personalization, live form delivery, experiment traffic allocation, custom-domain activation, and production publication remain configuration-required or approval-gated. Arbitrary JavaScript is rejected, no production content is overwritten, and no conversion or experiment results are fabricated.
