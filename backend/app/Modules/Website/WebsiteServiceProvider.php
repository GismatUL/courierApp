<?php

namespace App\Modules\Website;

use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/** Public website (frontend/): cities, FAQ, business leads, courier applications and their admin screens. */
class WebsiteServiceProvider extends ModuleServiceProvider
{
    /** Any one of these keys opens the website guide. */
    private const GUIDE_READERS = ['website_content_read', 'pricing_read', 'promo_code_read', 'website_order_read'];

    protected function module(): string
    {
        return 'Website';
    }

    public function boot(): void
    {
        parent::boot();

        // The website guide (Sayt › Təlimat) is for anyone who works on the website part of the admin.
        Gate::define('website_guide_read', fn ($user) => collect(self::GUIDE_READERS)->contains(fn (string $key) => $user->hasPermission($key)));

        // Anonymous forms: a few per minute and per hour from one address.
        RateLimiter::for('website-forms', fn (Request $request) => [
            Limit::perMinute(5)->by('min:'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);
    }
}
