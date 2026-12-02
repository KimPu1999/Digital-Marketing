# Rollback runbook

Stop activation, preserve logs, disable traffic or workers as appropriate, restore the last approved application artifact, run the documented reversible migration policy, verify health/readiness and authorization, then reconcile queues and financial events. Do not use destructive database reset commands in production.
