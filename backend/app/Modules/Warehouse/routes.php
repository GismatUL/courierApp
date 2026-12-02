<?php

use App\Modules\Warehouse\Http\WarehouseFileController;
use App\Modules\Warehouse\Livewire;
use App\Modules\Warehouse\Services\PanelTabs;
use Illuminate\Support\Facades\Route;

// Kuryer Paneli (spec §5). Loaded by WarehouseServiceProvider under /admin, name "admin.", "web" middleware.
// "Sifarişlər" (§5.6) has no route: the spec could not observe where orders come from (§13.4).

Route::middleware(['auth', 'active'])->group(function () {
    foreach (PanelTabs::all() as $tab => $definition) {
        Route::livewire("/panel/{$tab}", Livewire\PanelList::class)->name("panel.{$tab}")->defaults('tab', $tab)->can($definition['permission']);
    }
    Route::get('/panel/{tab}/export', [WarehouseFileController::class, 'tab'])->name('panel.export')->whereIn('tab', array_keys(PanelTabs::all()));

    Route::livewire('/panel-boxes', Livewire\Boxes::class)->name('panel.boxes')->can('deliveryman_panel_read');
    Route::livewire('/panel-boxes/{shelf}', Livewire\BoxParcels::class)->name('panel.boxes.show')->can('deliveryman_panel_read');
    Route::get('/panel-boxes/{shelf}/export', [WarehouseFileController::class, 'box'])->name('panel.boxes.export')->can('deliveryman_panel_read');
    Route::livewire('/panel-zones', Livewire\Zoning::class)->name('panel.zones')->can('deliveryman_panel_read');
    Route::livewire('/panel-sorting', Livewire\Sorting::class)->name('panel.sorting')->can('sorting_read');
    Route::livewire('/panel-statistics', Livewire\Statistics::class)->name('panel.statistics')->can('deliveryman_panel_read');

    Route::livewire('/courier-documents', Livewire\CourierDocumentList::class)->name('courier-documents.index')->can('deliveryman_document_read');
    Route::get('/courier-documents/{courier}/{day}', [WarehouseFileController::class, 'document'])->name('courier-documents.show')
        ->where('day', '\d{4}-\d{2}-\d{2}')->can('deliveryman_document_read');
});
