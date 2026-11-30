# Environment Configuration

Use `backend/.env.staging.example`, `backend/.env.production.example`, and matching frontend examples as templates. Store real values in a secret manager or protected host files. Production requires `APP_DEBUG=false`, secure cookies, explicit CORS, non-sync queues, authenticated mail, and a preserved `APP_KEY`.

Frontend variables prefixed `NEXT_PUBLIC_` are public by design; backend credentials are never placed there.
