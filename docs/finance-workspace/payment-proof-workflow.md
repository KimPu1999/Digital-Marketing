# Payment Proof Workflow

Client proof submission validates client-scoped invoice access, currency, outstanding balance, active payment method, supported currency, amount bounds, and private attachment storage. New proofs remain submitted until an authorized review operation changes their state.

The review API supports approved, rejected, and additional-evidence-required outcomes. Independent settlement evidence, assignment/claiming, versioned resubmission, and maker-checker controls remain incomplete.
