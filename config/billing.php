<?php

return [
    'plan_cache_ttl' => (int) env('PLAN_CACHE_TTL', 3600),
    'usage_rate_limit_per_minute' => (int) env('USAGE_RATE_LIMIT_PER_MINUTE', 120),
];
