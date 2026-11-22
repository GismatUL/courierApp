<?php

namespace App\Modules\Clients\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * /api/v1/api-keys: Bearer keys of a business account (Sanctum tokens on the business, prefix "kn_").
 * A key places and reads the business's orders (/orders, /track); the plain key is shown only once.
 */
class ApiKeyController
{
    public const LIMIT = 10;

    public function index(Request $request): JsonResponse
    {
        $keys = $request->user()->account()->tokens()->latest('id')->get();

        return response()->json(['data' => $keys->map(fn (PersonalAccessToken $t) => $this->present($t))->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:60']])['name'];
        $business = $request->user()->account();

        if ($business->tokens()->count() >= self::LIMIT) {
            throw ValidationException::withMessages(['name' => __('Ən çox :limit API açarı yaratmaq olar.', ['limit' => self::LIMIT])]);
        }

        $token = $business->createToken($name, ['orders']);

        return response()->json(['data' => [...$this->present($token->accessToken), 'token' => $token->plainTextToken]], 201);
    }

    public function destroy(Request $request, int $key): Response
    {
        $request->user()->account()->tokens()->whereKey($key)->firstOrFail()->delete();

        return response()->noContent();
    }

    private function present(PersonalAccessToken $t): array
    {
        return [
            'id' => $t->id,
            'name' => $t->name,
            // The stored value is a hash; only the database id and a hint of the key are shown later.
            'hint' => 'kn_…'.$t->id,
            'last_used_at' => $t->last_used_at?->timezone('Asia/Baku')->toIso8601String(),
            'created_at' => $t->created_at?->timezone('Asia/Baku')->toIso8601String(),
        ];
    }
}
