<?php

return [
    'enabled' => (bool) env('PERFORMANCE_METRICS_ENABLED', true),
    'sample_rate' => min(max((float) env('PERFORMANCE_METRICS_SAMPLE_RATE', 1), 0), 1),
    'slow_query_logging' => (bool) env('PERFORMANCE_SLOW_QUERY_LOGGING', true),
    'slow_query_threshold_ms' => (float) env('PERFORMANCE_SLOW_QUERY_THRESHOLD_MS', 250),
    'retention_days' => max((int) env('PERFORMANCE_METRICS_RETENTION_DAYS', 30), 1),
    'default_window_days' => min(max((int) env('PERFORMANCE_DEFAULT_WINDOW_DAYS', 1), 1), 30),
];
