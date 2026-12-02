# Client Portal UI/UX Audit

Updated: 2026-12-02 Asia/Yangon

The portal used one shared `client-portal.tsx` shell, but it was a legacy centered layout with a 72px header, a max-width container, a long ungrouped text navigation list, and a generic collection renderer for most pages. This made every empty collection look identical and left projects without a purpose-built workflow.

The redesign keeps one shared shell, changes the header to a compact 60px bar, uses a full-width responsive workspace, adds a scrollable desktop sidebar, and provides a dedicated project list/detail view. Existing API-backed page routes remain unchanged.
