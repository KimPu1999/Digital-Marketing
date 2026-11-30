# Admin components — Phase 03

## Shared shell

`AdminShell` handles authentication restoration, mobile navigation, collapsed sidebar preference, active route highlighting, theme preference, public-site access, account summary, and logout.

## Shared primitives

`AdminPageLayout`, `StatCard`, `TableToolbar`, `StatusIndicator`, `LoadingSkeleton`, `EmptyState`, and `ErrorState` are available for feature pages. Existing specialized pages continue to use their current controls until they are migrated without changing API behavior.

## Component gaps

Confirmation dialogs, detail drawers, media pickers, chart containers, and bulk-action toolbars require the corresponding backend workflows before they should be exposed broadly.
