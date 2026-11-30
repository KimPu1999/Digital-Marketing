# Deployment Procedure

1. Review Phase 13/14 readiness and blockers.
2. Verify backup and target environment.
3. Validate the protected env file with `deploy/validate-env.sh`.
4. Build/test the locked release.
5. Run `deploy/deploy.sh` in dry-run first, then only after approval with `DRY_RUN=false`.
6. Apply migrations once, restart workers gracefully, and run `deploy/smoke-test.sh`.
7. Record release, migration, smoke, and monitoring evidence.

The script does not provision DNS, hosts, or secrets.
