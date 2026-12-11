<?php

use App\Shared\Support\Permissions;

// Website module rows. The spec has no keys for the public site, so these are new (not in sistem.kuryer.net).
return [
    'website_content' => ['label' => 'Sayt: məzmun (səhifə mətnləri, şəhərlər, FAQ, həllər, hüquqi səhifələr, əlaqə)', 'keys' => Permissions::crud('website_content')],
    'business_lead' => ['label' => 'Sayt: biznes müraciətləri', 'keys' => Permissions::crud('business_lead', ['read', 'update', 'delete'])],
    'courier_application' => ['label' => 'Sayt: kuryer müraciətləri', 'keys' => Permissions::crud('courier_application', ['read', 'update', 'delete'])],
];
