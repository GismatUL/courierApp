<?php

namespace App\Modules\Clients\Models;

use App\Modules\Clients\Enums\OtpPurpose;
use Illuminate\Database\Eloquent\Model;

/** One SMS code; only its HMAC is stored. Managed by Services\OneTimeCodes. */
class OtpCode extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['purpose' => OtpPurpose::class, 'expires_at' => 'datetime', 'consumed_at' => 'datetime', 'attempts' => 'integer'];
    }
}
