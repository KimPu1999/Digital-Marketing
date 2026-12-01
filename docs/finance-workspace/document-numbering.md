# Document Numbering

Invoice numbers use the existing `finance_invoice_sequences` table and are allocated inside the invoice service transaction. Invoice issuance now locks the invoice row, preventing repeated issuance from creating a second financial document.

Quotation, contract, and order numbers still use the existing random/date format in their current controllers. A legal-entity-scoped, concurrency-safe numbering service for every commercial document is not yet verified and remains a release blocker for jurisdictions requiring formal numbering policy.
