# Analytics Architecture

The workspace reads authoritative CRM, project, marketing, finance, subscription, and support tables through `BusinessIntelligenceService`. Metric definitions are centralized and report/dashboard configuration stores metric keys only. No user supplied SQL or executable configuration is accepted.

Live queries are used for the current foundation. The persistence layer is ready for source status, quality issues, KPI targets, saved dashboards, report definitions, and report runs; expensive provider synchronization and large exports should be moved to queues when those integrations are enabled.
