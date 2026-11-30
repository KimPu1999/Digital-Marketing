# Email configuration

Local development uses Laravel's `MAIL_MAILER=log` by default, so verification and reset messages are written to the Laravel log and are not delivered externally. Configure a real SMTP or provider mailer in the environment before claiming delivery in production. Never commit `MAIL_USERNAME` or `MAIL_PASSWORD`.
