<?php

namespace App\Modules\Orders\Http\Controllers;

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

/** /api/v1/orders: the signed-in client's own orders only (another client's tracking id → 404). */
class OrderController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', Rule::in(['today', 'week', 'month'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $orders = $this->own($request)
            ->with(['stops', 'courier.user'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->search($term))
            ->when($filters['period'] ?? null, fn ($q, $period) => $q->where('created_at', '>=', $this->since($period)))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 10);

        return OrderResource::collection($orders);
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

    public function show(Request $request, string $trackingId): OrderResource
    {
        return new OrderResource($this->find($request, $trackingId)->load(['stops', 'courier.user']));
    }

    public function cancel(CancelOrderRequest $request, string $trackingId, OrderWorkflow $workflow): OrderResource
    {
        $order = $workflow->cancelByClient($this->find($request, $trackingId), $request->user(), $request->validated('reason'));

        return new OrderResource($order->load(['stops', 'courier.user']));
    }

    private function own(Request $request): Builder
    {
        return Order::query()->where('client_account_id', $request->user()->id);
    }

    private function find(Request $request, string $trackingId): Order
    {
        return $this->own($request)->where('tracking_id', mb_strtoupper(ltrim($trackingId, '#')))->firstOrFail();
    }
}
