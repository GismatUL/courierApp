<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Clients\Services\Payments;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Http\Requests\CancelOrderRequest;
use App\Modules\Orders\Http\Requests\PlaceOrderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Orders\Services\OrderWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** /api/v1/orders: the signed-in client's own orders only (another client's tracking id → 404). */
class OrderController
{
    /** The most rows one export returns. */
    private const EXPORT_LIMIT = 5000;

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']])['per_page'] ?? 10;

        return OrderResource::collection($this->filtered($request)->with(['stops', 'courier.user'])->paginate($perPage));
    }

    /** The same list as index (same filters) as a CSV file for Excel: UTF-8 with BOM, ";" separated. */
    public function export(Request $request): StreamedResponse
    {
        $orders = $this->filtered($request)->with('stops')->limit(self::EXPORT_LIMIT)->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['Sifariş', 'Tarix', 'Status', 'Nəqliyyat', 'Götürmə ünvanı', 'Çatdırılma ünvanları', 'Məsafə, km', 'Məbləğ, AZN', 'Ödəniş'], ';');

            foreach ($orders as $order) {
                fputcsv($out, array_map($this->csvCell(...), [
                    $order->tracking_id,
                    $order->created_at->timezone('Asia/Baku')->format('d.m.Y H:i'),
                    $order->status->label(),
                    $order->vehicle->label(),
                    $order->stops->firstWhere('kind', 'pickup')?->address,
                    $order->stops->where('kind', 'dropoff')->pluck('address')->implode(' | '),
                    $order->distance_km,
                    $order->total,
                    $order->payment_method,
                ]), ';');
            }

            fclose($out);
        }, 'sifarisler-'.now('Asia/Baku')->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Dashboard metrics: today (delivered / open) and this month, in Baku time. */
    public function stats(Request $request): JsonResponse
    {
        $today = $this->own($request)->where('created_at', '>=', $this->since('today'));

        return response()->json(['data' => [
            'today' => (clone $today)->count(),
            'today_delivered' => (clone $today)->where('status', OrderStatus::Delivered)->count(),
            'today_open' => (clone $today)->whereIn('status', [OrderStatus::Searching, OrderStatus::Assigned, OrderStatus::PickedUp])->count(),
            'month' => $this->own($request)->where('created_at', '>=', $this->since('month'))->count(),
        ]]);
    }

    /** Start of the Baku-time period, in UTC (the stored time zone; query bindings are not converted). */
    private function since(string $period): CarbonImmutable
    {
        $baku = CarbonImmutable::now('Asia/Baku');

        $start = match ($period) {
            'today' => $baku->startOfDay(),
            'week' => $baku->startOfWeek(),
            'month' => $baku->startOfMonth(),
        };

        return $start->utc();
    }

    public function store(PlaceOrderRequest $request, OrderPlacement $placement): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        $key = is_string($key) && preg_match('/^[A-Za-z0-9_-]{8,100}$/', $key) ? $key : null;

        [$order, $created] = $placement->place($request->user(), $request->validated(), $key);

        return (new OrderResource($order->load(['stops', 'courier.user'])))->response()->setStatusCode($created ? 201 : 200);
    }

    /** A card checkout for an order waiting for its card payment (called right after placing it, or to retry). */
    public function pay(Request $request, string $trackingId, Payments $payments): JsonResponse
    {
        $order = $this->find($request, $trackingId);

        if ($order->payment_status !== 'pending' || $order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['payment' => __('Bu sifariş üçün ödəniş tələb olunmur.')]);
        }

        [$payment, $url] = $payments->forOrder($order);

        return response()->json(['data' => ['id' => $payment->uuid, 'checkout_url' => $url]], 201);
    }

    public function show(Request $request, string $trackingId): OrderResource
    {
        return new OrderResource($this->find($request, $trackingId)->load(['stops', 'courier.user']));
    }

    public function cancel(CancelOrderRequest $request, string $trackingId, OrderWorkflow $workflow): OrderResource
    {
        $order = $workflow->cancelByClient($this->find($request, $trackingId), $request->user(), $request->validated('reason'));

        return new OrderResource($order->load(['stops', 'courier.user']));
    }

    /** The client's own orders, newest first, narrowed by the list filters (status, search, period). */
    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', Rule::in(['today', 'week', 'month'])],
        ]);

        return $this->own($request)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->search($term))
            ->when($filters['period'] ?? null, fn ($q, $period) => $q->where('created_at', '>=', $this->since($period)))
            ->latest('id');
    }

    /** Text a spreadsheet would run as a formula (=, +, -, @, tab, CR) is kept as text. */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) && ! is_numeric($value) ? "'".$value : $value;
    }

    private function own(Request $request): Builder
    {
        return Order::query()->where('client_account_id', $request->user()->accountId());
    }

    private function find(Request $request, string $trackingId): Order
    {
        return $this->own($request)->where('tracking_id', mb_strtoupper(ltrim($trackingId, '#')))->firstOrFail();
    }
}
