# Security architecture

Global user identity, sessions, MFA, tenant membership, lifecycle, entitlements, and permissions remain separate authorities. A valid session or active subscription does not grant tenant access by itself. Lifecycle suspension restricts ordinary access and revokes member sessions, while preserving records and authorized maintenance boundaries.
