<?php

namespace App\Modules\Payroll;

use App\Shared\Providers\ModuleServiceProvider;

/** Maaş cədvəli: salary generation and salary payments (spec §8.5). */
class PayrollServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Payroll';
    }
}
