<?php

namespace App\Modules\Orders;

use App\Modules\Clients\Events\PaymentSucceeded;
use App\Modules\Orders\Console\IssueClientInvoices;
use App\Modules\Orders\Events\OrderStatusChanged;
use App\Modules\Orders\Listeners\SettleOrderPayment;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

/** On-demand website orders: placement, client list, admin dispatch and status workflow. */
class OrdersServiceProvider extends ModuleServiceProvider
{
    protected array $commands = [IssueClientInvoices::class];

    protected function module(): string
    {
        return 'Orders';
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(PaymentSucceeded::class, [SettleOrderPayment::class, 'paid']);
        Event::listen(OrderStatusChanged::class, [SettleOrderPayment::class, 'cancelled']);

        // Monthly statements of business accounts, for the previous month.
        $this->app->booted(fn () => $this->app->make(Schedule::class)
            ->command('orders:issue-invoices')->monthlyOn(1, '03:00')->timezone('Asia/Baku')->withoutOverlapping());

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
