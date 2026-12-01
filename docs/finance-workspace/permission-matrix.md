# Finance Permission Matrix

The backend permission middleware is authoritative. The new Control Center reuses `finance.dashboard.read`.

| Operation | Control Center | Existing source workflows |
|---|---|---|
| View aggregate status | `finance.dashboard.read` | module-specific `*.read`/`*.view` |
| Create or edit drafts | Not available | module-specific create/manage permissions |
| Approve | Not available | module-specific approve permissions |
| Post | Not available | `finance.accounting.post` |
| Reconcile/close | Not available from this page | module-specific controls where implemented |
| Export/download | Not added | must revalidate authorization at download time |

Frontend visibility is convenience only; backend middleware remains the security boundary.
