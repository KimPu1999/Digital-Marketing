# Expense Management

The Phase 05 milestone keeps finance_expenses as the authoritative operating expense table and adds FinanceExpenseService for server-side calculations and lifecycle enforcement.

Expense total is calculated as normalized net amount plus normalized tax amount. Frontend totals are not trusted.

Lifecycle:

draft -> submitted -> approved

The creator cannot approve their own expense. Company-paid expenses are explicitly distinguished from employee-paid expenses. Approval does not imply payment or reimbursement.

Endpoints:

- GET /api/admin/finance/expenses
- POST /api/admin/finance/expenses
- POST /api/admin/finance/expenses/{id}/submit
- POST /api/admin/finance/expenses/{id}/approve
- GET /api/admin/finance/expense-categories
- POST /api/admin/finance/expense-categories

Reimbursement, receipts, employee claims, budgets, and accounting posting require later verified milestones.
