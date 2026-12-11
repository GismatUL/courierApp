<?php

namespace App\Modules\Parcels;

use App\Modules\Parcels\Events\ParcelStatusChanged;
use App\Modules\Parcels\Http\ParcelLocationController;
use App\Modules\Parcels\Listeners\SendParcelSms;
use App\Modules\Parcels\Livewire\ParcelActionPanel;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Sms\LogSmsGateway;
use App\Shared\Sms\SmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/** Parcels, pricing and the status workflow (spec §3, §4). */
class ParcelsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Parcels';
    }

    public function register(): void
    {
        parent::register();
        $this->app->bindIf(SmsGateway::class, LogSmsGateway::class);
    }

    public function boot(): void
    {
        parent::boot();
        Livewire::component('parcels-action-panel', ParcelActionPanel::class);
        Event::listen(ParcelStatusChanged::class, SendParcelSms::class);

        // Public "Change Location" page sent to recipients (old system: /v/{code}); the signature makes the link unguessable.
        RateLimiter::for('parcel-location', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        if (! $this->app->routesAreCached()) {
            Route::middleware(['web', 'signed'])->group(function () {
                Route::get('/v/{parcel:tracking_id}', [ParcelLocationController::class, 'show'])->name('parcel.location');
                Route::post('/v/{parcel:tracking_id}', [ParcelLocationController::class, 'update'])->middleware('throttle:parcel-location')->name('parcel.location.update');
            });
        }
    }
}
