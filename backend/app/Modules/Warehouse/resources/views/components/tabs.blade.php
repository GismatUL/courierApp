{{-- Common top navigation of the Courier Panel (spec §5). Tabs without a route or permission are left out. --}}
@php
    $tabs = [
        'admin.panel.parcels' => ['Paketlər', 'deliveryman_panel_read'],
        'admin.panel.boxes' => ['Qutular', 'deliveryman_panel_read'],
        'admin.panel.assigned' => ['Kuryerdədir', 'deliveryman_panel_read'],
        'admin.panel.delivered' => ['Çatdırıldı', 'deliveryman_panel_read'],
        'admin.panel.returned' => ['Qaytarıldı', 'deliveryman_panel_read'],
        'admin.panel.lost' => ['İtirilmiş', 'deliveryman_panel_read'],
        'admin.panel.warehouse' => ['Anbar', 'deliveryman_panel_read'],
        'admin.panel.zones' => ['Zonalama', 'deliveryman_panel_read'],
        'admin.panel.sorting' => ['Çeşidləmə', 'sorting_read'],
        'admin.panel.sorted' => ['Sıralanmış', 'sorted_packages'],
        'admin.courier-documents.index' => ['Kuryer Sənədi', 'deliveryman_document_read'],
        'admin.panel.statistics' => ['Hesabatlar', 'deliveryman_panel_read'],
    ];
@endphp
<nav aria-label="Kuryer Paneli" class="-mx-1 flex gap-1 overflow-x-auto pb-1">
    @foreach ($tabs as $route => [$label, $permission])
        @if (Route::has($route) && auth()->user()?->can($permission))
            @php($active = request()->routeIs($route, str_replace('.index', '', $route).'.*'))
            <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif
               @class(['shrink-0 rounded-xl px-3 py-2 text-sm font-semibold', 'bg-brand text-white' => $active, 'text-muted hover:bg-surface hover:text-ink' => ! $active])>{{ $label }}</a>
        @endif
    @endforeach
</nav>
