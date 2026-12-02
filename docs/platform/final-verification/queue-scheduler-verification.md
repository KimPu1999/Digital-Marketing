# Queue and scheduler verification

Database queue and scheduler configuration are present, with scheduled performance alert and telemetry commands. Deployment uses supervised Redis workers and a scheduler service. Worker heartbeat, tenant-context replay, financial-job idempotency under real workers, and failed-job recovery remain staging requirements.
