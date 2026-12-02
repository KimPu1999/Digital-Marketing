# API performance

The API has request correlation via X-Request-Id and sampled records in performance_request_metrics. The admin dashboard calculates average, p50, p95, p99, error rate, response bytes, and peak memory from recorded samples.

The Phase 09 change makes exception paths observable without exposing exception text. Metrics remain sampled by PERFORMANCE_METRICS_SAMPLE_RATE; production should be tuned for traffic volume and retention.
