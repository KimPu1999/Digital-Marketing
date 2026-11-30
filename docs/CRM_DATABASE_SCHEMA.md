# CRM database schema

The Phase 05 migrations add `companies`, `clients`, `contacts`, `lead_sources`, `pipelines`, `pipeline_stages`, `deals`, `deal_stage_histories`, `crm_activities`, `follow_ups`, `communications`, `crm_notes`, `crm_tags`, `crm_taggables`, `lead_conversions`, `consultations`, `lead_score_rules`, `lead_score_histories`, `crm_attachments`, `crm_settings`, `crm_segments`, `crm_quotations`, `crm_quotation_items`, and the Laravel `notifications` table. They extend `leads` with attribution, score, priority, qualification, and conversion fields, `clients` with an explicit verified account link, and `follow_ups` with reminder delivery state.

Foreign keys use nullable ownership relationships where historical records must survive deletion. CRM records use soft deletion where appropriate. Deal values store a currency code and decimal amount; dashboard weighted values use the stage probability and are not revenue.

Quotation items preserve their description, quantity, unit price, and currency at draft creation time. Quotation totals are estimates for the later sales/finance phase and do not create invoices or payments.
