# PHP-FPM Configuration

Use a PHP runtime compatible with `composer.json` (`^8.3`), OPcache, measured worker counts, bounded memory/upload/execution limits, and a private Unix socket where possible. Validate with `php -v`, `php -m`, `composer check-platform-reqs`, and a staging request before reload.
