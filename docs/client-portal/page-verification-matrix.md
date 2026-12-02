# Client Portal page verification matrix

| Page | API source | Automated evidence | Browser |
|---|---|---|---|
| Dashboard | /api/client/dashboard | PhaseNineClientPortalTest | BLOCKED |
| Services | /api/client/services | PhaseNineClientPortalTest | BLOCKED |
| Orders | /api/client/orders | route/controller inspection | BLOCKED |
| Projects | /api/client/projects | PhaseNine + visibility tests | BLOCKED |
| Project detail | /api/client/projects/{id} | internal-document isolation test | BLOCKED |
| Campaigns/analytics | /api/client/campaigns, analytics | route/controller inspection | BLOCKED |
| Reports/documents | /api/client/reports, documents | scoped query inspection | BLOCKED |
| Quotations/contracts | /api/client/quotations, contracts | route/controller inspection | BLOCKED |
| Invoices/payments | /api/client/invoices, payments | PhaseNine invoice isolation | BLOCKED |
| Proofs/receipts/subscriptions/refunds | corresponding /api/client routes | controller validation inspection | BLOCKED |
| Approvals | /api/client/approvals | version check in controller | BLOCKED |
| Support | /api/client/support-tickets | scoped ticket test | BLOCKED |
