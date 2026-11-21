<?php

namespace App\Modules\Website\Models;

use App\Modules\Access\Models\User;
use App\Modules\Website\Enums\InquiryStatus;
use App\Modules\Website\Enums\Vehicle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Kuryer qeydiyyatı" from the website; staff call the applicant and create the courier in Kuryerlər. */
#[Fillable(['name', 'phone', 'city_id', 'vehicle', 'status', 'note', 'handled_by'])]
class CourierApplication extends Model
{
    protected $attributes = ['status' => 'new'];

    protected function casts(): array
    {
        return ['vehicle' => Vehicle::class, 'status' => InquiryStatus::class, 'phone_verified_at' => 'datetime'];
    }

    /** The newest application of this number from the last day whose phone is not confirmed yet. */
    public function scopeAwaitingVerification(Builder $query, string $phone): Builder
    {
        return $query->where('phone', $phone)->whereNull('phone_verified_at')->where('created_at', '>', now()->subDay())->latest('id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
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
