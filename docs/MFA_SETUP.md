# MFA Setup

Authenticated users can request a TOTP secret from `/api/account/security/mfa/setup`, confirm a six-digit code at `/api/account/security/mfa/confirm`, and receive recovery codes once. The secret is encrypted at rest and recovery codes are hashed. Global MFA enforcement is not enabled until a challenge flow and recovery policy are approved.
