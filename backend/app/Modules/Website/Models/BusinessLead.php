<?php

namespace App\Modules\Website\Models;

use App\Modules\Access\Models\User;
use App\Modules\Website\Enums\InquiryStatus;
use App\Modules\Website\Enums\MonthlyVolume;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Sizinlə əlaqə saxlayaq" request from the homepage / business page. */
#[Fillable(['name', 'company', 'phone', 'monthly_volume', 'status', 'note', 'handled_by'])]
class BusinessLead extends Model
{
    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return ['monthly_volume' => MonthlyVolume::class, 'status' => InquiryStatus::class];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function deletionBlocker(): ?string
    {
        return null;
    }
}
