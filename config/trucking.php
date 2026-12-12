<?php

declare(strict_types=1);

/**
 * Trucking-specific config.
 * Fleet mpg used for fuel cost projection on the load form.
 * Max file size for rate_con / BOL / POD uploads.
 */
return [
    'fleet_mpg'    => (float) env('FLEET_MPG', 6.5),
    'max_file_mb'  => (int) env('LOAD_MAX_FILES_MB', 15),
    'allowed_mime' => env('LOAD_ALLOWED_MIME', 'pdf,jpg,jpeg,png'),
];
