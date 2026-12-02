# Banking implementation status

| Capability | Status | Evidence |
|---|---|---|
| Account registry and masked encrypted identifiers | Complete | Existing model/service and FinanceWorkspacePhaseEightTest |
| Account lifecycle and verification state | Complete | Migration 000800, verify endpoint, UI status |
| Bank institution directory | Complete | finance_bank_institutions and read/create endpoints |
| Account detail and lazy transaction loading | Complete | GET account and transaction endpoints, dedicated Next route |
| Manual bank transaction registry | Complete | Idempotent transaction identifier per account |
| Live bank connection | Not enabled | connection_status=manual and explicit UI boundary |
| Statement file import/parser | Not complete | Schema import record exists; parser/commit workflow remains pending |
| Matching and reconciliation finalization | Not complete | Reconciliation storage/read endpoint exists; approval workflow remains pending |
| Internal transfer workflow | Foundation only | Transfer record table/read endpoint; posting/approval remains pending |
| General Ledger integration | Preserved | Existing accounting engine remains authoritative; no duplicate ledger created |
| Browser verification | Blocked | No local app server was available during audit |
