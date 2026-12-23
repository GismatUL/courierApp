<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Services\ClientAuth;
use App\Modules\Orders\Http\Resources\TrackingResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderRatings;
use App\Modules\Orders\Services\OrderWorkflow;
use App\Shared\Http\PrivateFile;
use App\Shared\Maps\RoadRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrackingController
{
    /** Public: GET /track/{trackingId}. The signed-in owner gets the full details. */
    public function show(Request $request, string $trackingId, ClientAuth $auth): TrackingResource
    {
        $order = $this->load(Order::query(), $trackingId);
        $client = $request->user('sanctum');
        $owner = $client instanceof ClientAccount
            && $client->status
            && $client->accountId() === $order->client_account_id
            && (! $request->hasSession() || $auth->sessionMatchesPassword($request, $client));

        return new TrackingResource($order, $owner);
    }

    /**
     * Public: GET /track/{trackingId}/route, the same shape as POST /route. The points the order was priced with and
     * the road between them. Apart from show(), which the page asks for every 15 seconds, because the route does not change.
     */
    public function route(string $trackingId, RoadRoute $road): JsonResponse
    {
        $stops = $this->load(Order::query(), $trackingId)->stops()
            ->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')
            ->get()
            ->map(fn ($s) => $s->lat === null ? null : ['lat' => (float) $s->lat, 'lng' => (float) $s->lng])
            ->all();

        return response()->json(['data' => ['stops' => $stops, 'path' => in_array(null, $stops, true) ? null : $road->path($stops)]]);
    }

    /** The owner's delivery photo. */
    public function proof(Request $request, string $trackingId): StreamedResponse
    {
        $order = $this->load(Order::query()->where('client_account_id', $request->user()->accountId()), $trackingId);

        return PrivateFile::response(OrderWorkflow::PROOF_DISK, $order->proof_photo_path, "teslim-{$order->tracking_id}");
    }

    public function rate(Request $request, string $trackingId, OrderRatings $ratings): JsonResponse
    {
        $data = $request->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        $order = $this->load(Order::query()->where('client_account_id', $request->user()->accountId()), $trackingId);

        $ratings->rate($order, $request->user(), $data['stars'], $data['comment'] ?? null);

        return (new TrackingResource($order->fresh(['stops', 'courier.user', 'rating']), true))->response()->setStatusCode(201);
    }

    private function load($query, string $trackingId): Order
    {
        return $query->with(['stops', 'courier.user', 'rating'])
            ->where('tracking_id', mb_strtoupper(ltrim($trackingId, '#')))
            ->firstOrFail();
    }
}
