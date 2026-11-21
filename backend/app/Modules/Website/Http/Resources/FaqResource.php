<?php

namespace App\Modules\Website\Http\Resources;

use App\Modules\Website\Models\Faq;
use App\Shared\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/** @mixin Faq */
class FaqResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'question_short' => $this->question_short,
            'answer' => $this->answer,
            'answer_short' => $this->answer_short,
        ];
    }
}
