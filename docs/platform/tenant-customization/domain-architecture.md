# Domain architecture

`tenant_domains` remains the authoritative registry. `domain_verification_challenges` records bounded, expiring ownership challenges. `domain_lifecycle_events` records state transitions and evidence. Ownership verification does not imply routing readiness, certificate readiness, or activation. A hostname is never an authorization credential.
