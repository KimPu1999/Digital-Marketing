# Infrastructure Inventory

| Component | Local evidence | Status |
|---|---|---|
| Laravel API | backend/Dockerfile, Compose service, health routes | Prepared; not deployed |
| Frontend | Next.js build and frontend image definition | Locally buildable; not deployed |
| Database | PostgreSQL examples and CI service | Configured by example; live endpoint not verified |
| Cache/queue | Redis production example; database test defaults | Production prepared; live Redis not verified |
| Workers | Compose worker, Supervisor config | Prepared; worker heartbeat not verified |
| Scheduler | Compose scheduler and cron alternative | Prepared; execution not verified |
| Object storage | S3 production example | Configuration only; bucket not verified |
| Edge/TLS | Nginx configuration and deployment docs | Prepared; DNS/LB/certificates not verified |
| Backups | Backup and restore scripts/docs | Procedure exists; restore drill not verified |
| Monitoring | Application telemetry and operations endpoints | Application-level only; infrastructure monitoring not verified |

No provider, host, instance count, region, certificate, or cost is inferred from repository configuration.

