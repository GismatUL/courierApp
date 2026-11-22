<?php

namespace App\Modules\Orders;

use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** On-demand website orders: placement, client list, admin dispatch and status workflow. */
class OrdersServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Orders';
    }

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('client-orders', fn (Request $request) => [
            Limit::perMinute(10)->by('min:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
            Limit::perHour(100)->by('hour:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);

        // Public tracking polls every 15 s; this also slows down guessing tracking ids.
        RateLimiter::for('tracking', fn (Request $request) => [
            Limit::perMinute(30)->by('min:'.$request->ip()),
            Limit::perHour(600)->by('hour:'.$request->ip()),
        ]);
    }
}
