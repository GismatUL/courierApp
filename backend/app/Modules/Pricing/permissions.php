<?php

use App\Shared\Support\Permissions;

// Pricing module rows. Website prices are not in the spec, so these keys are new.
return [
    'pricing' => ['label' => 'Sayt: tariflər və əlavə xidmətlər', 'keys' => Permissions::crud('pricing', ['read', 'update'])],
    'promo_code' => ['label' => 'Sayt: promokodlar', 'keys' => Permissions::crud('promo_code')],
];
