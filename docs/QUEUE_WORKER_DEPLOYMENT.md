# Queue Worker Deployment

Use Supervisor or systemd with `deploy/supervisor/northstar-worker.conf`, explicit queue priorities, timeout/tries/memory limits, graceful restarts, and failed-job monitoring. Financial and external publishing jobs must remain idempotent. Do not rely on a terminal session.
