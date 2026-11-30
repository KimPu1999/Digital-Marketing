# AI security

Secrets stay in environment or secret-manager configuration. Provider responses expose only credential environment names and configured status.

Controls include permission middleware, private conversation ownership, client scope checks, approval payload hashes, audit events, request limits, idempotency fields, and failed provider states. Production review should also cover network egress, logging redaction, dependency updates, rate limits, abuse monitoring, and incident response.

