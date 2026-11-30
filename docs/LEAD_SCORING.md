# Lead scoring

The `lead_score` field is bounded to 0–100. Default enabled rules cover budget readiness, service interest, timeline, and engagement. `POST /api/admin/crm/leads/{id}/score` recalculates the score, returns the explainable breakdown, and records history. Rule weights are stored in `lead_score_rules` and can be managed by a future settings UI.
