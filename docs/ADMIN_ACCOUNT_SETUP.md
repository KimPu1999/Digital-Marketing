# Administrator account setup

After migrations and role seeding, run:

```bash
php artisan app:create-admin
```

The command prompts for the name, email, and hidden password, refuses duplicate emails, hashes the password through Laravel, assigns `super-admin`, marks the initial account verified, and refuses to overwrite an existing account. Public administrator registration is disabled.
