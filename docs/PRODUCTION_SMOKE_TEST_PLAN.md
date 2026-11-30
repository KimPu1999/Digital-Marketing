# Production Smoke Test Plan

After an approved deployment, run safe checks only: HTTPS and redirect, public homepage, `/api/health`, database connectivity, admin/customer login, session persistence, admin/client dashboards, critical API reads, private file authorization, queue worker, scheduler, logs, monitoring, and backup status.

Do not reset data, create live charges, send bulk email, publish external posts, or run destructive tests.
