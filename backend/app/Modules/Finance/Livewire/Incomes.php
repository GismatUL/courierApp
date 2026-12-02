<?php

namespace App\Modules\Finance\Livewire;

use Livewire\Attributes\Title;

#[Title('Gəlir')]
class Incomes extends Entries
{
    protected function kind(): string
    {
        return 'income';
    }
}
