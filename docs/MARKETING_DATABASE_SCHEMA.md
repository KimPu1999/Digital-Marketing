# Marketing Database Schema

Migration `2026_11_30_100128_create_marketing_workspace_foundation.php` creates campaign tables, SEO projects/keywords/rankings/audits, integrations/sync logs, social accounts/posts/metrics, content calendar records, audiences, experiments, conversions, UTM links, email subscribers/templates/campaigns/events/suppressions, automation workflows/executions, reports, settings and provider webhook events.

External IDs and metric dimensions are retained for idempotent synchronization. Monetary values use decimal columns and include currency. Credentials are intentionally absent from these tables; provider credentials must be stored through a future encrypted credential service.
