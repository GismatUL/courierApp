<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\CourierApplication;
use Illuminate\Database\Eloquent\Builder;

class CourierApplicationForm extends InquiryForm
{
    protected function query(): Builder
    {
        return CourierApplication::query();
    }
}
