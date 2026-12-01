# Webhook Security

No provider webhook route was verified in this phase. Before activation, each provider must use raw-body signature verification, replay protection, merchant/environment validation, unique provider-event persistence, idempotent state transitions, and safe out-of-order handling. Secrets must remain server-side.
