@props(['label', 'variant' => 'primary'])

{{-- Row dropdown like the old system's "Toggle Dropdown" menus. Teleported to <body> so the table's horizontal scroll does not clip it. --}}
<div x-data="{ open: false }" class="inline-block" @keydown.escape.window="open = false">
    <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="menu"
            @class([
                'inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold',
                'bg-brand text-white hover:bg-brand-hover' => $variant === 'primary',
                'border border-line bg-white text-ink hover:bg-surface' => $variant !== 'primary',
            ])>
        {{ $label }} <x-admin.icon name="chevron-down" class="size-3.5" />
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak x-anchor.bottom-start.offset.4="$refs.trigger" @click.outside="open = false" @click="open = false"
             role="menu" class="z-50 min-w-52 rounded-xl border border-line bg-white py-1.5 text-sm shadow-lg">
            {{ $slot }}
        </div>
    </template>
</div>
