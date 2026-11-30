# CMS architecture

Pages are editable drafts in `pages` and `page_sections`. Each save creates a `page_revisions` snapshot. Publishing creates an immutable published snapshot and points the page to it. Public delivery reads only that pointer, so editing a published page cannot change the live page until an authorized publish action occurs.

The section registry is allowlisted in `AdminPageRequest` and the controller filters configuration keys before persistence. Public rendering is a server-side registry with safe URL and background token handling.
