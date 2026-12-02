<?php

namespace App\Modules\Website\Http\Resources;

use App\Modules\Website\Models\LegalPage;
use App\Modules\Website\Services\SiteContacts;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin LegalPage — company placeholders filled in, each section body split into paragraphs. */
class LegalPageResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        $contacts = app(SiteContacts::class);

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'lead' => $this->lead,
            'revised_on' => $this->revised_on->toDateString(),
            'sections' => array_map(fn ($s) => [
                'anchor' => $s['anchor'],
                'title' => $s['title'],
                'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', $contacts->fill($s['body']))))),
            ], $this->sections ?? []),
        ];
    }
}
