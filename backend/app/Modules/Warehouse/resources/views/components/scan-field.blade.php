@props(['id', 'label' => 'Barkod / izləmə kodu (Enter)', 'model' => 'scan', 'action'])

{{-- Barcode scanner input (spec §5 "Skaner prinsipi"): autofocus, Enter submits, green / red flash and a beep. --}}
<div x-data="{
        flash: null,
        beep(ok) { try { const c = new AudioContext(), o = c.createOscillator(); o.frequency.value = ok ? 880 : 220; o.connect(c.destination); o.start(); o.stop(c.currentTime + 0.12); } catch (e) {} },
     }"
     x-on:scan-result.window="flash = $event.detail.ok ? 'ok' : 'bad'; beep($event.detail.ok); setTimeout(() => flash = null, 600); $refs.input.focus()"
     {{ $attributes->merge(['class' => 'w-full sm:w-72']) }}>
    <x-admin.field :label="$label" :for="$id">
        <x-admin.input :id="$id" x-ref="input" wire:model="{{ $model }}" wire:keydown.enter.prevent="{{ $action }}" autocomplete="off" autofocus
                       class="font-mono uppercase" x-bind:class="flash === 'ok' ? '!border-emerald-500 !bg-emerald-50' : (flash === 'bad' ? '!border-brand !bg-brand-surface' : '')" />
    </x-admin.field>
</div>
