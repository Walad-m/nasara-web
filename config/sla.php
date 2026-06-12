<?php

return [
    'provider_assignment_minutes' => (int) env('SLA_PROVIDER_ASSIGNMENT_MINUTES', 2),
    'rider_assignment_minutes' => (int) env('SLA_RIDER_ASSIGNMENT_MINUTES', 10),
    'reassignment_queue' => env('SLA_REASSIGNMENT_QUEUE', 'orchestration'),
    'reassignment_tries' => (int) env('SLA_REASSIGNMENT_TRIES', 3),
    'reassignment_backoff_seconds' => [10, 30, 60],
    'reassignment_timeout_seconds' => (int) env('SLA_REASSIGNMENT_TIMEOUT_SECONDS', 30),
];
