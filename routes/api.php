<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('api/v1')->group(function () {
    // Public command-palette index uses web auth for simplicity — see routes/web.php.
    // Future: typed JSON resources for loads, brokers, drivers, market rates.
});
