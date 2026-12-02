<?php

namespace App\Modules\Warehouse\Http;

use App\Http\Controllers\Controller;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Network\Models\Shelf;
use App\Modules\Parcels\Services\ParcelExport;
use App\Modules\Warehouse\Livewire\BoxParcels;
use App\Modules\Warehouse\Services\CourierDocuments;
use App\Modules\Warehouse\Services\PanelTabs;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Courier Panel files: Excel of a tab (spec §5 "Export") or a box (§5.2), and the printable courier document (§5.5). */
class WarehouseFileController extends Controller
{
    public function tab(Request $request, string $tab): StreamedResponse
    {
        Gate::authorize(PanelTabs::get($tab)['permission']);

        return ParcelExport::download(PanelTabs::query($tab, $request->query()), "kuryer-paneli-{$tab}");
    }

    public function box(Request $request, Shelf $shelf): StreamedResponse
    {
        return ParcelExport::download(BoxParcels::query($shelf->id, (string) $request->query('map_status', '')), "qutu-{$shelf->code}");
    }

    public function document(Courier $courier, string $day): View
    {
        $parcels = CourierDocuments::parcels($courier->id, $day);
        abort_if($parcels->isEmpty(), 404);

        return view('warehouse::courier-document', [
            'courier' => $courier->load('user:id,name'),
            'day' => Carbon::parse($day),
            'parcels' => $parcels,
        ]);
    }
}
