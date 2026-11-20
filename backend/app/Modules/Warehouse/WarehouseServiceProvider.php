<?php

namespace App\Modules\Warehouse;

use App\Shared\Providers\ModuleServiceProvider;

/** Kuryer Paneli (spec §5): scanning, boxes, zoning, sorting, courier documents and the panel reports. */
class WarehouseServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Warehouse';
    }
}
