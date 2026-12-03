# Client Portal Layout

`ClientPortalLayout` owns the persistent shell around `PortalView`.

- Sticky 60px header with breadcrumb context, approvals shortcut, theme control, profile menu, and logout.
- Desktop sidebar is independently scrollable and collapses from 256px to 80px. The preference is stored under `northstar.client-sidebar`.
- Mobile navigation is a modal drawer with backdrop dismissal and close button.
- Navigation groups are collapsible and route-aware. Existing `/dashboard`, `/portal/*`, and `/account/*` paths are reused.
- The shell is client-authenticated by the existing `ClientPortalPage`; data authorization remains server-side in Laravel.

The legacy inline shell remains unreachable behind the new wrapper during this migration and can be removed after visual verification of the remaining portal modules.
