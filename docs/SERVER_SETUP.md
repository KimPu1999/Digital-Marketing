# Server Setup

Prepare an Ubuntu LTS host with a dedicated `northstar` account, SSH keys, firewall rules for HTTPS/SSH only, time synchronization, PHP 8.3-compatible extensions, Composer, Node.js for the frontend build, Nginx, Supervisor/systemd, PostgreSQL client tools, and log rotation.

Verify package versions against `backend/composer.lock` and `frontend/package-lock.json`. Do not run Laravel's development server in production.
