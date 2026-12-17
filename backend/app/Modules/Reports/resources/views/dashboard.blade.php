<div class="flex flex-col gap-6">
    @if ($cards)
    <section class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-7" aria-label="Göstəricilər">
        @foreach ($cards as $card)
            <div class="flex flex-col gap-2 rounded-2xl border border-line bg-white p-5">
                <span class="text-xs font-semibold uppercase text-muted">{{ $card['label'] }}</span>
                <span class="text-2xl font-bold">{{ number_format($card['value'], 0, ',', ' ') }}</span>
            </div>
        @endforeach
    </section>
    @endif

    <section class="rounded-2xl border border-line bg-white p-6">
        <h2 class="text-base font-semibold">Xoş gəldiniz, {{ auth()->user()->name }}</h2>
        <p class="mt-1 text-sm text-muted">
            Soldakı menyudan paketləri, sayt sifarişlərini və sayt məzmununu idarə edin. Saytın mətnləri: Sayt məzmunu › Səhifə mətnləri.
            Hər bölmənin necə işlədiyi və məlumatların hansı ardıcıllıqla əlavə edildiyi <a href="{{ route('admin.guide') }}" wire:navigate class="font-medium text-brand hover:underline">Bələdçi</a> səhifəsində izah olunub.
        </p>
    </section>
</div>
