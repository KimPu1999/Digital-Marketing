# Admin design system — Phase 03

The admin workspace uses the shared emerald/midnight token layer in `frontend/src/app/globals.css`. The shell uses compact 16px header height, a 256px expanded sidebar, a 80px collapsed sidebar, 1px borders, emerald active states, visible keyboard focus, responsive drawer behavior, and a theme switcher persisted in local storage.

Reusable primitives are in `frontend/src/components/admin-ui.tsx`: page layout, statistic cards, table toolbars, status indicators, loading skeletons, empty states, and retryable error states.
