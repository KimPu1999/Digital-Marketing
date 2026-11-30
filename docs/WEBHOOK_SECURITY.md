# Webhook Security

Webhook endpoints remain throttled and provider-specific validation belongs in the integration controller. Production providers must add signature verification, timestamp/replay protection, idempotency keys, bounded payload validation, and secret rotation.
