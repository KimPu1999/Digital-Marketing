# Marketing Security

Marketing routes remain inside Sanctum administrator middleware and CSRF handling. Record scope is applied in campaign queries. Audit intake rejects private targets, webhook signatures are verified, event/execution mutations are idempotent, email suppression is enforced and credentials are never returned or accepted by local integration forms. External publication and paid activation remain approval/connection gated.
