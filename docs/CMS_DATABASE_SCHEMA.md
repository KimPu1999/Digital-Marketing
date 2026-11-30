# CMS database schema

Phase 04 adds:

- `pages`: identity, slug, template, visibility, status, authors, scheduling fields, and published revision pointer.
- `page_sections`: ordered, enabled section instances with JSON configuration and schema version.
- `page_revisions`: immutable title/description/section snapshots, editor, revision number, status, and publication timestamp.

Existing content, media, settings, navigation, users, roles, and audit tables remain in place. The migration is additive and does not reset data.
