# CDN Configuration

No CDN is configured in the local environment. Public static assets may use a versioned HTTPS CDN in deployment; administrator, customer, financial, authentication, and private document responses must remain origin-protected.
# Phase 14 deployment note

CDN is optional and must cache only versioned public assets. Never cache admin/client/authenticated responses, private documents, invoices, payment proofs, or reports. Invalidation must follow CMS publication and release activation.
