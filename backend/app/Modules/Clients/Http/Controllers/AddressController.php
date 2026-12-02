<?php

namespace App\Modules\Clients\Http\Controllers;

use App\Modules\Clients\Http\Requests\AddressRequest;
use App\Modules\Clients\Http\Resources\AddressResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** /api/v1/addresses: saved addresses, always scoped to the signed-in account (another account's id → 404). */
class AddressController
{
    public const LIMIT = 50;

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection($request->user()->account()->addresses()->latest('id')->get());
    }

    public function store(AddressRequest $request)
    {
        if ($request->user()->account()->addresses()->count() >= self::LIMIT) {
            throw ValidationException::withMessages(['address' => __('Ən çox :count ünvan saxlamaq olar.', ['count' => self::LIMIT])]);
        }

        return (new AddressResource($request->user()->account()->addresses()->create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(AddressRequest $request, int $address): AddressResource
    {
        $record = $request->user()->account()->addresses()->findOrFail($address);
        // PUT replaces the address: optional fields left out are cleared.
        $record->update([...array_fill_keys(array_keys($request->rules()), null), ...$request->validated()]);

        return new AddressResource($record);
    }

    public function destroy(Request $request, int $address): Response
    {
        $request->user()->account()->addresses()->findOrFail($address)->delete();

        return response()->noContent();
    }
}
