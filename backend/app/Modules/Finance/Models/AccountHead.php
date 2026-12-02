<?php

namespace App\Modules\Finance\Models;

use App\Modules\Finance\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;

/** Hesab başlığı (spec §8.2–8.3): "Kuryerdən alındı", "Partnyordan alındı", "Hesabdan çıxarış", … Seeded by the migration. */
class AccountHead extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => TransactionType::class];
    }
}
