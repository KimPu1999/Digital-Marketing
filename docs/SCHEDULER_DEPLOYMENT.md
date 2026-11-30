# Scheduler Deployment

Install `deploy/cron/northstar-scheduler` for one scheduler process per environment. Existing Laravel schedules include CRM overdue follow-ups and Phase 12 performance evaluation/retention. Monitor missed runs and use overlap locks when multiple instances exist.
