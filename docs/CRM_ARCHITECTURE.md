# CRM architecture

The CRM is a protected `/api/admin/crm` Laravel boundary consumed by the existing credentialed frontend API client. Public inquiry routes remain `/api/leads` and `/api/quote-requests`.

The data model separates lead lifecycle from deal pipeline stages. Clients, companies, and contacts are independent records with nullable relationships. Deal stage changes write an immutable history row. Lead conversion runs in a database transaction and reuses an existing client by email.

The frontend uses one typed, permission-protected CRM workspace with dashboard and record list views. Queries are server-side and the existing CSRF/session handling is reused.
