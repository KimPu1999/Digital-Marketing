# Monitoring

The Control Center provides request-time database connectivity evidence, queue backlog count, and failed-job count. It is not a monitoring replacement. Production monitoring must separately alert on API errors, worker heartbeat, failed jobs, posting exceptions, reconciliation discrepancies, webhook failures, backups, and restoration exercises without exposing secrets or stack traces.
