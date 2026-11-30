# Threat Model

Primary threats are credential stuffing, session theft, privilege escalation, cross-client data access, token leakage, unsafe uploads, SSRF through integrations, webhook replay, and accidental exposure in logs. Controls include throttled login routes, verified administrator email, role permissions, client membership scoping, private storage, redacted security metadata, and session revocation.

Provider-specific threats such as OAuth misuse and WebAuthn ceremony validation require production provider configuration and are not represented as passing checks by the local application.
