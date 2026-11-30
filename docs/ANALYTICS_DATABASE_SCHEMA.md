# Analytics Database Schema

Migration `2026_11_30_130000_create_business_intelligence_foundation.php` adds `analytics_sources`, `kpi_definitions`, `kpi_targets`, `bi_dashboards`, `bi_dashboard_widgets`, `bi_report_definitions`, `bi_report_runs`, and `analytics_quality_issues`.

Operational records remain the source of truth. Dashboard and report tables contain configuration and execution metadata, never duplicated invoice, payment, lead, project, or campaign facts.
