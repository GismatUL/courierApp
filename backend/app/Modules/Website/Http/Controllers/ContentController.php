<?php

namespace App\Modules\Website\Http\Controllers;

use App\Modules\Website\Http\Resources\CityResource;
use App\Modules\Website\Http\Resources\FaqResource;
use App\Modules\Website\Http\Resources\LegalPageResource;
use App\Modules\Website\Http\Resources\SolutionResource;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\Faq;
use App\Modules\Website\Models\LegalPage;
use App\Modules\Website\Models\Solution;
use App\Modules\Website\Services\AboutPage;
use App\Modules\Website\Services\CityPages;
use App\Modules\Website\Services\SiteContacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Read-only website content: GET /api/v1/cities, /faq, /site, /solutions, /legal/{slug}, /about. */
class ContentController
{
    public function cities(): AnonymousResourceCollection
    {
        return CityResource::collection(City::active()->ordered()->get());
    }

    public function city(string $slug, CityPages $pages): JsonResponse
    {
        $page = $pages->find($slug);
        abort_if($page === null, 404);

        return response()->json(['data' => $page]);
    }

    public function faq(): AnonymousResourceCollection
    {
        return FaqResource::collection(Faq::active()->ordered()->get());
    }

    public function site(SiteContacts $contacts): JsonResponse
    {
        return response()->json(['data' => $contacts->toArray()]);
    }

    public function solutions(): AnonymousResourceCollection
    {
        return SolutionResource::collection(Solution::active()->ordered()->get());
    }

    public function solution(string $slug): SolutionResource
    {
        return new SolutionResource(Solution::active()->where('slug', $slug)->firstOrFail());
    }

    public function legalPage(string $slug): LegalPageResource
    {
        return new LegalPageResource(LegalPage::where('slug', $slug)->firstOrFail());
    }

    public function about(AboutPage $page): JsonResponse
    {
        return response()->json(['data' => $page->toArray()]);
    }
}
