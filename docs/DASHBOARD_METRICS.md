# Dashboard metrics — Phase 03

## Current real metrics

The dashboard endpoint currently returns total inquiries, new inquiries, qualified inquiries, published services, published blog posts, published portfolio projects, lead/quote status totals, quote service totals, follow-ups due, and a bounded recent-inquiry list.

## Calculation rules

- Total inquiries = non-filtered lead count plus quote-request count returned by the current models.
- New and qualified inquiries = matching status counts across leads and quote requests.
- Published content = records whose status is `published`.
- Follow-ups due = records with a non-null follow-up time at or before the current server time.
- Recent inquiries = five latest leads and five latest quotes, merged and capped at eight records.

Revenue, expenses, active clients, campaigns, projects, tasks, invoices, appointments, traffic, and channel performance are unavailable because their models or integrations do not exist. The dashboard must not display those metrics as zero.
