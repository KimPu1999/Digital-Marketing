# Marketing API

Protected routes are under `/api/admin/marketing` and require Sanctum, administrator middleware and `marketing.read` plus the mutation permission for the operation. Main resources include `/dashboard`, `/campaigns`, `/seo/projects`, `/seo/keywords`, `/seo/audits`, `/integrations`, `/social/posts`, `/email/subscribers`, `/email/templates`, `/email/campaigns`, `/audiences`, `/conversions`, `/utm-links`, `/automations`, `/reports` and `/settings`.

`POST /api/marketing/webhooks/{provider}` is signature-protected with `X-Marketing-Signature` and `MARKETING_WEBHOOK_SECRET`; it stores a deduplicated event and does not trust or execute the payload synchronously.
