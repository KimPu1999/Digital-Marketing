# Production Architecture

Recommended first deployment: one hardened Ubuntu LTS host running Nginx, PHP-FPM/Laravel API, and the existing Next.js runtime or a separately hosted frontend; managed PostgreSQL; private Redis only when validated; supervised queue workers; cron scheduler; and off-server encrypted backups.

This is a recommendation based on the current local stack, not a measured capacity guarantee. Split frontend/API, multi-instance, CDN, and container options remain future decisions.
