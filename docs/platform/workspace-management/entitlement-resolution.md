# Entitlement resolution

The current resolver evaluates, in order: registered feature existence, implemented platform availability, tenant lifecycle eligibility, tenant workspace preference, and provisioning status. Membership permissions and subscription plan snapshots remain separate authorities and must be applied by the consuming domain operation. A workspace preference cannot grant a role or bypass those authorities.
