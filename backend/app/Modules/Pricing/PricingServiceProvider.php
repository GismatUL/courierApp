<?php

namespace App\Modules\Pricing;

use App\Modules\Pricing\Services\DistanceProvider;
use App\Modules\Pricing\Services\PlaceholderDistance;
use App\Shared\Providers\ModuleServiceProvider;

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
        // No maps provider chosen yet; replace with a real DistanceProvider when it is.
        $this->app->bindIf(DistanceProvider::class, PlaceholderDistance::class);
    }
}
