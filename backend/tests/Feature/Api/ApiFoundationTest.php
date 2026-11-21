<?php

namespace Tests\Feature\Api;

use App\Modules\Access\Models\User;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://localhost:3000';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->prefix('api/v1/_test')->group(function () {
            Route::get('me', fn (Request $request) => ['data' => ['id' => $request->user()->id]])->middleware('auth:sanctum');
            Route::post('validate', fn (Request $request) => $request->validate(['phone' => ['required']]));
            Route::get('missing', fn () => User::findOrFail(999_999));
            Route::get('paginated', fn () => TestItemResource::collection(
                new LengthAwarePaginator([['id' => 1], ['id' => 2]], 42, 2, 3),
            ));
        });
    }

    public function test_index_answers_with_json_under_v1(): void
    {
        $this->getJson('/api/v1')
            ->assertOk()
            ->assertExactJson(['data' => ['name' => config('app.name'), 'version' => 'v1']]);
    }

    public function test_website_origin_may_call_the_api_with_credentials(): void
    {
        $this->withHeaders([
            'Origin' => self::SITE,
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/v1')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', self::SITE)
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_other_origins_are_not_allowed(): void
    {
        $this->withHeaders([
            'Origin' => 'https://evil.example',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/v1')
            // A single allowed origin is always sent as is; the browser blocks any other page.
            ->assertHeader('Access-Control-Allow-Origin', self::SITE);
    }

    public function test_csrf_cookie_endpoint_sets_the_xsrf_cookie(): void
    {
        $this->withHeader('Origin', self::SITE)
            ->get('/sanctum/csrf-cookie')
            ->assertNoContent()
            ->assertCookie('XSRF-TOKEN', encrypted: false);
    }

    public function test_admin_session_does_not_authenticate_api_routes(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->withHeader('Origin', self::SITE)
            ->getJson('/api/v1/_test/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_validation_errors_use_the_spec_format(): void
    {
        $this->postJson('/api/v1/_test/validate', [])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['phone']]);
    }

    public function test_not_found_does_not_reveal_model_names(): void
    {
        $this->withHeader('Accept-Language', 'az')
            ->getJson('/api/v1/_test/missing')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Tapılmadı.']);

        // Unknown routes fail before the API middleware runs, so they use the app locale (az).
        $this->get('/api/v1/no-such-endpoint')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Tapılmadı.']);
    }

    public function test_locale_follows_accept_language(): void
    {
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->getJson('/api/v1/_test/missing')
            ->assertExactJson(['message' => 'Not found.']);

        $this->withHeader('Accept-Language', 'de-DE')
            ->getJson('/api/v1/_test/missing')
            ->assertExactJson(['message' => 'Tapılmadı.']);
    }

    public function test_paginated_collections_use_page_meta(): void
    {
        $this->getJson('/api/v1/_test/paginated')
            ->assertOk()
            ->assertExactJson([
                'data' => [['id' => 1], ['id' => 2]],
                'meta' => ['page' => 3, 'per_page' => 2, 'total' => 42, 'last_page' => 21],
            ]);
    }

    public function test_api_is_rate_limited(): void
    {
        $this->getJson('/api/v1')->assertHeader('X-RateLimit-Limit', '120');
    }
}

class TestItemResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource['id']];
    }
}
