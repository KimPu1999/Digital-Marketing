# Dependency Security Report

The repository has `backend/composer.lock` and `frontend/package-lock.json`. CI now runs `composer audit --locked --no-interaction` and `npm ci` from the lockfile. The local audit command was attempted with PHP on PATH but could not resolve the configured Composer mirror; CI must record the networked audit result before release.

No forced major-version upgrade was performed. Findings must be reviewed from the CI command output before release.
