# Observability Architecture

The application currently provides structured request telemetry, protected system overview/health, queue/scheduler views, security audit records, and launch-readiness evidence. Public health endpoints expose minimal status; detailed operational responses require administrator authorization.

External collection remains a deployment responsibility: Prometheus/Grafana, OpenTelemetry, alert routing, infrastructure metrics, log retention, and paging are not claimed as active. Proposed initial SLOs are 99.9% core API availability and p95 latency below 500ms; they remain targets until measured.

