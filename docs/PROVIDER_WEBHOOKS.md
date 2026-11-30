# Provider Webhooks

Webhook requests require an HMAC SHA-256 signature over the raw request body using `MARKETING_WEBHOOK_SECRET`. Provider and event ID are unique, so retries are recorded as duplicates. Processing is intentionally asynchronous/future; unverified payloads are rejected.
