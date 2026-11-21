<?php

use App\Shared\Support\Permissions;

// Clients module rows. Website accounts are not in the spec, so these keys are new.
return [
    'client_account' => ['label' => 'Sayt: müştəri hesabları', 'keys' => Permissions::crud('client_account', ['read', 'update'])],
];
