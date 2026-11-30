# Super Administrator Setup

Run these commands from `backend`:

```bash
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:sync-permissions
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:inspect-admin admin@example.test
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:grant-super-admin existing@example.com
PATH=/usr/local/opt/php/bin:$PATH php artisan auth:create-super-admin new@example.com --name="Named Administrator"
```

`auth:grant-super-admin` requires an exact existing account email and confirmation. `auth:create-super-admin` asks for the password through a hidden prompt and never accepts a hardcoded project password. Do not promote all users. The final Super Administrator cannot be deleted, demoted or suspended through the admin API.
