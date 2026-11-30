# CRM security

CRM routes require Sanctum, administrator access, and permissions. CSRF protection remains enabled. Conversion is transactional and idempotent. Sales Representative access is owner-scoped across the core CRM list, detail, timeline, and export resources through backend queries and model scopes. Private CRM schema records are API protected, attachments use private local storage and protected download routes, and database notifications contain only record IDs and safe event text. No predictable public document URLs were added. Passwords, tokens, and credentials are not logged.
