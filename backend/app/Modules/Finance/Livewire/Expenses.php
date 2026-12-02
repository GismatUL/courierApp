<?php

namespace App\Modules\Finance\Livewire;

use Livewire\Attributes\Title;

#[Title('Xərc')]
class Expenses extends Entries
{
    protected function kind(): string
    {
        return 'expense';
    }
}
