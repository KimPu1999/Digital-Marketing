# Final integration issue register

| ID | Area | Severity | Finding | Status / action |
|---|---|---:|---|---|
| FI-001 | Provider integrations | P1 | Live advertising, SEO, social, commerce and AI accounts are environment-specific | Requires Configuration; keep modules disabled/configuration-required until verified |
| FI-002 | Operations | P1 | Real queue workers, scheduler, storage and alert delivery were not measurable in this local audit | Implemented but Not Verified; verify in deployment environment |
| FI-003 | Recovery | P1 | Isolated backup restore timing and RPO/RTO evidence were not available | Implemented but Not Verified; run controlled restore drill |
| FI-004 | Reporting | P2 | Advanced scheduled reporting and PDF/XLSX export remain partial | Partially Implemented; existing JSON/CSV/report foundation remains available |
| FI-005 | Settings | P2 | Tenant and workspace settings precedence is documented but not a complete mutation surface | Partially Implemented; extend only after authoritative tenancy scope is selected |

No unresolved local test failure was observed in the full regression run.
