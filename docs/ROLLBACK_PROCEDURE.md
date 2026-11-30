# Rollback Procedure

Stop new deployment activity, capture logs, identify the last verified compatible release, set `PREVIOUS_RELEASE`, and run `CONFIRM_ROLLBACK=YES deploy/rollback.sh`. Verify health, auth, queues, and monitoring. Do not reverse migrations automatically; assess data/schema compatibility and restore only through an separately authorized recovery process.
