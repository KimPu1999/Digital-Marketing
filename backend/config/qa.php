<?php

return [
    'enabled' => (bool) env('QA_CENTER_ENABLED', true),
    'artifact_path' => env('QA_ARTIFACT_PATH', 'qa'),
    'critical_tables' => [
        'users',
        'roles',
        'permissions',
        'clients',
        'projects',
        'finance_invoices',
        'finance_payments',
        'security_events',
        'performance_request_metrics',
    ],
];
