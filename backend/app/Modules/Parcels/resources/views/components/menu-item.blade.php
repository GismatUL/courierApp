@props(['href' => null, 'disabled' => false, 'danger' => false])

@php($classes = ['block w-full px-3.5 py-2 text-left', 'text-muted/60 cursor-not-allowed' => $disabled, 'hover:bg-surface' => ! $disabled, 'text-brand' => $danger && ! $disabled])
@if ($disabled)
    <span role="menuitem" aria-disabled="true" {{ $attributes->class($classes) }}>{{ $slot }}</span>
@elseif ($href)
    <a role="menuitem" href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="button" role="menuitem" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
