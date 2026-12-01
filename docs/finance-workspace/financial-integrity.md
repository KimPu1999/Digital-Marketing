# Financial Integrity

The Phase 15 read model checks:

- posted journal debit/credit equality by currency;
- pending and failed accounting source events;
- account records without statement-section metadata;
- permission denial on the Control Center endpoint.

Findings are read-only. They do not create corrective journals, clear exceptions, or modify historical records. Complete entity ownership, closed-period, statement-equation, duplicate-effect, and reconciliation checks remain follow-up work.
