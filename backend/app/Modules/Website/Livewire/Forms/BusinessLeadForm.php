<?php

namespace App\Modules\Website\Livewire\Forms;

use App\Modules\Website\Models\BusinessLead;
use Illuminate\Database\Eloquent\Builder;

class BusinessLeadForm extends InquiryForm
{
    protected function query(): Builder
    {
        return BusinessLead::query();
    }
}
