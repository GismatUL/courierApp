<?php

// Orders module rows. Website on-demand orders are not in the spec, so these keys are new.
return [
    'website_order' => ['label' => 'Sayt sifarişləri', 'keys' => [
        'website_order_read' => 'Oxumaq',
        'website_order_create' => 'Telefonla sifariş yaratmaq',
        'website_order_dispatch' => 'Kuryer təyin etmək və status dəyişmək',
        'website_order_cancel' => 'Ləğv etmək',
    ]],
    'website_invoice' => ['label' => 'Sayt: biznes hesab-fakturaları', 'keys' => [
        'website_invoice_read' => 'Oxumaq',
        'website_invoice_create' => 'Aylıq hesab-faktura yaratmaq',
    ]],
];
