# Payment Verification

Manual payment proofs are listed through `/api/admin/finance/payment-proofs`. A reviewer submits `approved`, `rejected`, or `additional_evidence_required` with optional notes. The API records the reviewer and review time.

Approval creates or reuses the payment by transaction reference and sends it through the payment confirmation service. The endpoint prevents a second approval of an already approved proof. Evidence retention, malware scanning, external transfer matching, and bank confirmation remain deployment/configuration responsibilities.
