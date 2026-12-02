<?php

use App\Shared\Support\Permissions;

// Payroll module rows (spec §9.1).
return [
    'salary' => ['label' => 'Maaş', 'keys' => Permissions::crud('salary') + Permissions::crud('salary_generate')],
];
