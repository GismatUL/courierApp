<?php

namespace App\Modules\Pricing;

use App\Modules\Pricing\Services\DistanceProvider;
use App\Modules\Pricing\Services\PostgisDistance;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Website delivery prices: vehicle tariffs, extras, pricing rules, promo codes, quotes. */
class PricingServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Pricing';
    }

    public function register(): void
    {
        parent::register();
        $this->app->bindIf(DistanceProvider::class, PostgisDistance::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Address suggestions while the visitor types (debounced): one Photon call per uncached query.
        RateLimiter::for('address-search', fn (Request $request) => [
            Limit::perMinute(60)->by('min:'.$request->ip()),
            Limit::perHour(1000)->by('hour:'.$request->ip()),
        ]);
    }
}
