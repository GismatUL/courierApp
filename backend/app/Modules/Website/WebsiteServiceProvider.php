<?php

namespace App\Modules\Website;

use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Public website (frontend/): cities, FAQ, business leads, courier applications and their admin screens. */
class WebsiteServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Website';
    }

    public function boot(): void
    {
        parent::boot();

        // Anonymous forms: a few per minute and per hour from one address.
        RateLimiter::for('website-forms', fn (Request $request) => [
            Limit::perMinute(5)->by('min:'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);
    }
}
