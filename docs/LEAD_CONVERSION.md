# Lead conversion

`POST /api/admin/crm/leads/{id}/convert` uses a transaction and row lock. It creates or reuses a client, preserves source and notes, marks the lead converted, and returns the existing client on repeated requests. It does not create invoices, payments, or projects.
