# Client Portal Implementation Status

## Implemented and verified

- Shared responsive client shell retained as the single portal layout.
- Compact sticky header, full-width content area, attached desktop sidebar, and mobile horizontal navigation.
- Dedicated project list with status/search controls and project detail route.
- Explicit project publication/revocation action for authorized agency users.
- Client project reads now require client ownership, eligible lifecycle, and published/legacy visibility state.
- Cross-client project access remains rejected by the existing membership scope.

## Partial or remaining

- The remaining portal collections still use the existing generic data table where no dedicated workflow was justified in this slice.
- Theme persistence, full language switching, browser E2E, and screenshot comparison remain pending.
- Pagination controls are backed by Laravel pagination, while the current project table filters the loaded page client-side.
