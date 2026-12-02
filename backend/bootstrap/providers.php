<?php

use App\Modules\Access\AccessServiceProvider;
use App\Modules\Clients\ClientsServiceProvider;
use App\Modules\Couriers\CouriersServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Merchants\MerchantsServiceProvider;
use App\Modules\Network\NetworkServiceProvider;
use App\Modules\Orders\OrdersServiceProvider;
use App\Modules\Parcels\ParcelsServiceProvider;
use App\Modules\Payroll\PayrollServiceProvider;
use App\Modules\Pricing\PricingServiceProvider;
use App\Modules\Reports\ReportsServiceProvider;
use App\Modules\Settings\SettingsServiceProvider;
use App\Modules\Warehouse\WarehouseServiceProvider;
use App\Modules\Website\WebsiteServiceProvider;
use App\Providers\AppServiceProvider;

// Module order is also the order of rows in the permission matrix.
return [
    AppServiceProvider::class,
    ReportsServiceProvider::class,
    AccessServiceProvider::class,
    MerchantsServiceProvider::class,
    NetworkServiceProvider::class,
    CouriersServiceProvider::class,
    ParcelsServiceProvider::class,
    WarehouseServiceProvider::class,
    FinanceServiceProvider::class,
    PayrollServiceProvider::class,
    SettingsServiceProvider::class,
    ClientsServiceProvider::class,
    PricingServiceProvider::class,
    OrdersServiceProvider::class,
    WebsiteServiceProvider::class,
];
