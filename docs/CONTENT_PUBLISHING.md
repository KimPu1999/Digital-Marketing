# Content publishing — Phase 04

## Current workflow

Legacy content records use draft/published/archived states where supported. New pages use draft snapshots and immutable published revisions. Public page delivery reads only `published_revision_id`; saving a draft cannot alter the live revision.

## Homepage settings

Homepage settings remain validated against a fixed registry in `site_settings`. The new page builder uses the same allowlist approach for page sections.

## Safety rules

- Never publish preview fixtures as verified client results.
- Keep private attachments outside public media storage.
- Sanitize any future rich-text field on the server before persistence or rendering.
- Scheduled publishing, review states, preview tokens, and background workers are deferred until configured and tested.
