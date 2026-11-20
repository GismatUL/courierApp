<?php

namespace App\Modules\Warehouse\Livewire;

use App\Modules\Network\Models\Shelf;
use App\Modules\Parcels\Models\Parcel;
use App\Modules\Parcels\Services\ParcelWorkflow;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Çeşidləmə (spec §5.4): scan a parcel and the screen shows the box it goes into (the first box of its zone
 * with room, see ParcelWorkflow::sort). The last scans stay listed so the operator can check them.
 */
#[Title('Çeşidləmə')]
class Sorting extends Component
{
    use Toasts;

    public string $scan = '';

    /** @var list<array{code: string, ok: bool, shelf: ?string, shelfCode: ?string, message: string}> */
    public array $recent = [];

    public function mount(): void
    {
        Gate::authorize('sorting_read');
    }

    public function sort(ParcelWorkflow $workflow): void
    {
        Gate::authorize('sorting_read');
        $code = strtoupper(trim($this->scan));
        $this->scan = '';

        if ($code === '') {
            return;
        }

        try {
            $parcel = Parcel::where('tracking_id', $code)->first() ?? throw ValidationException::withMessages(['tracking_id' => "{$code}: paket tapılmadı."]);
            $shelf = Shelf::findOrFail($workflow->sort($parcel, auth()->id())->meta['shelf_id']);
            $entry = ['code' => $code, 'ok' => true, 'shelf' => $shelf->name, 'shelfCode' => $shelf->code, 'message' => "{$code} → {$shelf->name}"];
        } catch (ValidationException $e) {
            $entry = ['code' => $code, 'ok' => false, 'shelf' => null, 'shelfCode' => null, 'message' => collect($e->errors())->flatten()->first()];
        }

        array_unshift($this->recent, $entry);
        $this->recent = array_slice($this->recent, 0, 20);
        $this->dispatch('scan-result', ok: $entry['ok']);
    }

    public function render()
    {
        return view('warehouse::sorting');
    }
}
