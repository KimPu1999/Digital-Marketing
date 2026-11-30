# Content publishing — Phase 02

## Current workflow

Content records use draft/published/archived states where supported. Public controllers filter to published records and detail endpoints reject unpublished content. Admin publish/unpublish mutations set `published_at` for services, packages, portfolio projects, case studies, and blog posts and create audit entries.

## Homepage settings

Homepage sections are validated against a fixed registry. The admin API stores enabled state, order, copy, and featured IDs in `site_settings`. Public rendering still needs to consume all of those values before this workflow is production complete.

## Safety rules

- Never publish preview fixtures as verified client results.
- Keep private attachments outside public media storage.
- Sanitize any future rich-text field on the server before persistence or rendering.
- Add revision and preview-token support before introducing scheduled or staged publishing.
