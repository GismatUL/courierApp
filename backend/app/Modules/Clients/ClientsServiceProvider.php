<?php

namespace App\Modules\Clients;

use App\Modules\Clients\Http\Middleware\ClientCan;
use App\Modules\Clients\Payments\PaymentProvider;
use App\Modules\Clients\Payments\TestPaymentProvider;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Sms\LogSmsGateway;
use App\Shared\Sms\SmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/** Website accounts (guard "client"): SMS / password sign-in, profile, saved addresses, admin list. */
class ClientsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Clients';
    }

    public function register(): void
    {
        parent::register();
        // No SMS provider chosen yet: codes go to the log (storage/logs) until a real gateway is bound.
        $this->app->bindIf(SmsGateway::class, LogSmsGateway::class);

        // No card gateway chosen yet: the test provider (refuses to run in production).
        $this->app->singletonIf(PaymentProvider::class, fn ($app) => match (config('services.payments.provider')) {
            'test' => new TestPaymentProvider((string) config('services.payments.return_url'), $app->isProduction()),
            default => throw new RuntimeException('Unknown PAYMENT_PROVIDER: '.config('services.payments.provider')),
        });
    }

    public function boot(): void
    {
        parent::boot();

        $this->app['router']->aliasMiddleware('client.can', ClientCan::class);

        // Per address, on top of the per-number limits in OneTimeCodes and ClientAuth.
        RateLimiter::for('client-otp', fn (Request $request) => [
            Limit::perMinute(3)->by('min:'.$request->ip()),
            Limit::perHour(15)->by('hour:'.$request->ip()),
        ]);
        RateLimiter::for('client-auth', fn (Request $request) => [
            Limit::perMinute(10)->by('min:'.$request->ip()),
            Limit::perHour(60)->by('hour:'.$request->ip()),
        ]);
    }
}
