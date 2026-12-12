<?php

declare(strict_types=1);

/**
 * EIA (US Energy Information Administration) API config for diesel prices.
 * Register for a free key: https://www.eia.gov/opendata/register.php
 */
return [
    'api_key'            => env('EIA_API_KEY'),
    'diesel_series_url'  => env('EIA_DIESEL_SERIES_URL', 'https://api.eia.gov/v2/petroleum/pri/fut/wklry/data/'),
    'cache_minutes'      => (int) env('EIA_DIESEL_CACHE_MINUTES', 10080), // 7 days
];
