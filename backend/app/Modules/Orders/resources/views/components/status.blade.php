@props(['status'])

<span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $status->badge() }}">{{ $status->label() }}</span>
