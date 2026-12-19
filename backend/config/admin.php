<?php

/*
| Admin sidebar (spec §1 "Menyu strukturu"). Each item names a route; items whose route
| does not exist yet render as disabled, so a module appears in the menu once its routes land.
| Items whose `permission` key (spec §9.1) the user lacks are hidden, and so are groups left empty.
| A ['heading' => …] entry starts a section (new website / courier CRM); it is hidden when nothing below it is visible.
*/

return [
    'menu' => [
        // Open to every signed-in user (it is where login lands); its cards will check their own keys.
        ['label' => 'İdarə Paneli', 'icon' => 'layout-dashboard', 'route' => 'admin.dashboard'],

        // ── New website (kuryer.net): on-demand orders, website clients, prices and content ──
        ['heading' => 'Kuryer.net sayt'],

        ['label' => 'Sayt sifarişləri', 'icon' => 'list-todo', 'route' => 'admin.website-orders.index', 'permission' => 'website_order_read'],

        ['label' => 'Müştərilər və müraciətlər', 'icon' => 'user', 'items' => [
            ['label' => 'Müştəri hesabları', 'route' => 'admin.client-accounts.index', 'permission' => 'client_account_read'],
            ['label' => 'Biznes müraciətləri', 'route' => 'admin.business-leads.index', 'permission' => 'business_lead_read'],
            ['label' => 'Kuryer müraciətləri', 'route' => 'admin.courier-applications.index', 'permission' => 'courier_application_read'],
        ]],

        ['label' => 'Qiymətlər', 'icon' => 'map-pin', 'items' => [
            ['label' => 'Qiymət zonaları', 'route' => 'admin.pricing-zones.index', 'permission' => 'pricing_read'],
            ['label' => 'Ümumi tariflər', 'route' => 'admin.tariffs.index', 'permission' => 'pricing_read'],
            ['label' => 'Promokodlar', 'route' => 'admin.promo-codes.index', 'permission' => 'promo_code_read'],
        ]],

        ['label' => 'Hesab-fakturalar', 'icon' => 'printer', 'route' => 'admin.website-invoices.index', 'permission' => 'website_invoice_read'],

        ['label' => 'Sayt məzmunu', 'icon' => 'globe', 'items' => [
            ['label' => 'Səhifə mətnləri', 'route' => 'admin.website.texts', 'permission' => 'website_content_read'],
            ['label' => 'Şəhərlər', 'route' => 'admin.website.cities', 'permission' => 'website_content_read'],
            ['label' => 'FAQ', 'route' => 'admin.website.faq', 'permission' => 'website_content_read'],
            ['label' => 'Həllər', 'route' => 'admin.website.solutions', 'permission' => 'website_content_read'],
            ['label' => 'Hüquqi səhifələr', 'route' => 'admin.website.legal', 'permission' => 'website_content_read'],
            ['label' => 'Əlaqə və linklər', 'route' => 'admin.website.contacts', 'permission' => 'website_content_read'],
        ]],

        ['label' => 'Təlimat', 'icon' => 'book-open', 'route' => 'admin.website.guide', 'permission' => 'website_guide_read'],

        // ── Courier CRM (spec menu): parcels, couriers, merchants, finance, staff, settings ──
        ['heading' => 'Kuryer CRM'],

        ['label' => 'Paketlər', 'icon' => 'package', 'items' => [
            ['label' => 'Paketlər', 'route' => 'admin.parcels.index', 'permission' => 'parcel_read'],
            ['label' => 'Əlavə et', 'route' => 'admin.parcels.create', 'permission' => 'parcel_create'],
        ]],

        ['label' => 'Kuryer Paneli', 'icon' => 'scan-barcode', 'items' => [
            ['label' => 'Sifarişlər', 'route' => 'admin.panel.orders', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Paketlər', 'route' => 'admin.panel.parcels', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Qutular', 'route' => 'admin.panel.boxes', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Kuryerdədir', 'route' => 'admin.panel.assigned', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Çatdırıldı', 'route' => 'admin.panel.delivered', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Qaytarıldı', 'route' => 'admin.panel.returned', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'İtirilmiş', 'route' => 'admin.panel.lost', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Anbar', 'route' => 'admin.panel.warehouse', 'permission' => 'deliveryman_panel_read'],
            ['label' => 'Kuryer Sənədi', 'route' => 'admin.courier-documents.index', 'permission' => 'deliveryman_document_read'],
            ['label' => 'Hesabatlar', 'route' => 'admin.panel.statistics', 'permission' => 'deliveryman_panel_read'],
        ]],

        ['label' => 'Partnyor İdarəetməsi', 'icon' => 'briefcase', 'items' => [
            ['label' => 'Partnyorlar', 'route' => 'admin.merchants.index', 'permission' => 'merchant_read'],
            ['label' => 'Partnyor növləri', 'route' => 'admin.merchant-types.index', 'permission' => 'merchant_read'],
        ]],

        ['label' => 'İdarəetmə', 'icon' => 'settings-2', 'items' => [
            ['label' => 'Filiallar', 'route' => 'admin.hubs.index', 'permission' => 'hub_read'],
            ['label' => 'Kuryer', 'route' => 'admin.couriers.index', 'permission' => 'delivery_man_read'],
            ['label' => 'Zona', 'route' => 'admin.zones.index', 'permission' => 'zone'],
            ['label' => 'Paket Növləri', 'route' => 'admin.package-types.index', 'permission' => 'zone'],
            ['label' => 'Xəritə', 'route' => 'admin.map', 'permission' => 'delivery_man_read'],
            ['label' => 'Xəritə Yüklə', 'route' => 'admin.map.upload', 'permission' => 'zone'],
            ['label' => 'Qutular', 'route' => 'admin.shelves.index', 'permission' => 'shelf_read'],
            ['label' => 'Geri Qaytarma səbəbləri', 'route' => 'admin.reject-reasons.index', 'permission' => 'zone'],
        ]],

        ['label' => 'Hesablar', 'icon' => 'wallet', 'items' => [
            ['label' => 'Hesablar', 'route' => 'admin.accounts.index', 'permission' => 'account_read'],
            ['label' => 'Gəlir', 'route' => 'admin.incomes.index', 'permission' => 'income_read'],
            ['label' => 'Xərc', 'route' => 'admin.expenses.index', 'permission' => 'expense_read'],
            ['label' => 'Bank Əməliyyatları', 'route' => 'admin.bank-transactions.index', 'permission' => 'bank_transaction_read'],
        ]],

        ['label' => 'İstifadəçilər və Rollar', 'icon' => 'users', 'items' => [
            ['label' => 'Rollar', 'route' => 'admin.roles.index', 'permission' => 'role_read'],
            ['label' => 'Vəzifələr', 'route' => 'admin.designations.index', 'permission' => 'designation_read'],
            ['label' => 'Şöbələr', 'route' => 'admin.departments.index', 'permission' => 'department_read'],
            ['label' => 'İstifadəçilər', 'route' => 'admin.users.index', 'permission' => 'user_read'],
            ['label' => 'Müştəri', 'route' => 'admin.customers.index', 'permission' => 'customer_read'],
        ]],

        ['label' => 'Maaş Cədvəli', 'icon' => 'banknote', 'items' => [
            ['label' => 'Əmək haqqı yaradın', 'route' => 'admin.salary-generates.index', 'permission' => 'salary_generate_read'],
            ['label' => 'Əməkhaqqı', 'route' => 'admin.salary-payments.index', 'permission' => 'salary_read'],
        ]],

        ['label' => 'Hesabatlar', 'icon' => 'chart-column', 'items' => [
            ['label' => 'Paket Statusu', 'route' => 'admin.reports.parcel-status', 'permission' => 'parcel_status_reports'],
            ['label' => 'Maaş', 'route' => 'admin.reports.salary', 'permission' => 'salary_reports'],
            ['label' => 'Kuryer', 'route' => 'admin.reports.entity', 'permission' => 'merchant_hub_deliveryman'],
            ['label' => 'Ümumi Xülasə', 'route' => 'admin.reports.summary', 'permission' => 'parcel_total_summery'],
        ]],

        ['label' => 'Tənzimləmələr', 'icon' => 'sliders-horizontal', 'items' => [
            ['label' => 'Ümumi', 'route' => 'admin.settings.general', 'permission' => 'general_settings_read'],
            ['label' => 'Google Xəritə', 'route' => 'admin.settings.map', 'permission' => 'general_settings_read'],
            ['label' => 'Aktiv Gündəliklər', 'route' => 'admin.activity-logs.index', 'permission' => 'log_read'],
            ['label' => 'Valyuta', 'route' => 'admin.currencies.index', 'permission' => 'currency_read'],
            ['label' => 'Sistem jurnalı', 'route' => 'admin.settings.logs', 'permission' => 'system_log_read'],
        ]],
    ],

    'locales' => ['az' => 'Azərbaycan', 'en' => 'English', 'ru' => 'Русский', 'tr' => 'Türkçe'],
];
