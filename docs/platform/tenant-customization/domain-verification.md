# Domain verification

Custom hostname creation creates a cryptographically random TXT challenge with a 24-hour expiry and five-attempt bound. The challenge is tenant-domain scoped and hashed at rest. Verification records ownership evidence only; routing and TLS remain separate deployment-controlled states.
