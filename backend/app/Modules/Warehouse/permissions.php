<?php

// Warehouse module rows (spec §9.1, §5). Keys stay as in sistem.kuryer.net, typos included ("assing").
return [
    'deliveryman_panel' => ['label' => 'Kuryer Paneli', 'keys' => [
        'deliveryman_panel_read' => 'Oxumaq', 'deliveryman_panel_parcel_return' => 'Paket qaytarmaq',
        'deliveryman_panel_change_deliveryman' => 'Kuryer dəyişmək', 'deliveryman_document_read' => 'Kuryer sənədi',
        'order_read' => 'Sifarişlər', 'customer_read' => 'Müştərilər',
    ]],
    'sorting' => ['label' => 'Çeşidləmə və qutular', 'keys' => [
        'sorting_read' => 'Çeşidləmə', 'sorted_packages' => 'Sıralanmış paketlər',
        'shelf_read' => 'Qutular: oxumaq', 'shelf_create' => 'Qutular: yaratmaq', 'shelf_edit' => 'Qutular: redaktə', 'shelf_delete' => 'Qutular: silmək',
        'parcel_shelf' => 'Paketi qutuya əlavə et', 'shelf_assing' => 'Qutunu kuryerə təyin et',
    ]],
];
