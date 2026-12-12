<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Theme helper — exposes a tiny `theme()` facade used by the layout to decide
 * the initial dark-mode class on <html> (rendered server-side before Alpine
 * takes over). Actual switching is done client-side via window.toggleTheme().
 */
class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('theme', function () {
            return new class {
                public function isDark(): bool
                {
                    if (! request()?->hasCookie('theme')) {
                        return false; // fallback; client prefers-color-scheme wins after paint
                    }
                    return request()->cookie('theme') === 'dark';
                }

                public function preferred(): ?string
                {
                    return request()?->cookie('theme');
                }
            };
        });
    }
}
