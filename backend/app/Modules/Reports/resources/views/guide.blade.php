<div class="flex flex-col gap-6 lg:flex-row lg:items-start">
    <nav class="rounded-2xl border border-line bg-white p-5 text-sm lg:sticky lg:top-24 lg:w-64 lg:shrink-0" aria-label="Bələdçinin mündəricatı">
        <p class="mb-2 text-xs font-semibold uppercase text-muted">Mündəricat</p>
        <ol class="flex flex-col gap-1">
            @foreach ($contents as $item)
                <li><a href="#{{ $item['id'] }}" class="block rounded-md px-2 py-1 text-ink hover:bg-surface hover:text-brand">{{ $item['title'] }}</a></li>
            @endforeach
        </ol>
    </nav>

    <article class="guide min-w-0 flex-1 rounded-2xl border border-line bg-white p-6 lg:p-8">
        {!! $html !!}
    </article>
</div>
