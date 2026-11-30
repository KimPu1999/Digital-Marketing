# Backup and Restore Procedure

`deploy/backup.sh` supports PostgreSQL and MySQL only after `CONFIRM_BACKUP=YES` and requires a protected destination. Restore into an isolated environment, verify database/files/auth/private access, record duration and evidence, and never overwrite live production during a drill.
