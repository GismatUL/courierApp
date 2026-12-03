@php
    $linkLabels = ['app_store' => 'App Store', 'google_play' => 'Google Play', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'];
    $readonly = ! $this->can('update');
@endphp
<div class="flex flex-col gap-5">
    <x-admin.page-header description="Saytın altbilgisində, Əlaqə səhifəsində və hüquqi mətnlərdə göstərilən məlumatlar. Linki boş qalan düymələr Əlaqə səhifəsinə aparır." />

    <form wire:submit="save" class="flex flex-col gap-5">
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <h2 class="text-base font-bold sm:col-span-2">Şirkət</h2>
            <x-admin.field label="Şirkətin adı" for="site-company" error="values.site_company" required>
                <x-admin.input id="site-company" wire:model="values.site_company" :disabled="$readonly" :invalid="$errors->has('values.site_company')" />
            </x-admin.field>
            <x-admin.field label="VÖEN" for="site-tax" error="values.site_tax_id">
                <x-admin.input id="site-tax" wire:model="values.site_tax_id" :disabled="$readonly" :invalid="$errors->has('values.site_tax_id')" />
            </x-admin.field>
            <x-admin.field label="Biznes email" for="site-biz-email" error="values.site_business_email">
                <x-admin.input id="site-biz-email" type="email" wire:model="values.site_business_email" :disabled="$readonly" :invalid="$errors->has('values.site_business_email')" />
            </x-admin.field>
            <x-admin.field label="Dəstək iş saatları" for="site-hours" error="values.site_hours">
                <x-admin.input id="site-hours" wire:model="values.site_hours" placeholder="09:00–19:00" :disabled="$readonly" :invalid="$errors->has('values.site_hours')" />
            </x-admin.field>
            <p class="text-sm text-muted sm:col-span-2">
                Telefon: <b>{{ $general['phone'] ?: '—' }}</b> · Email: <b>{{ $general['email'] ?: '—' }}</b> · Ünvan: <b>{{ $general['address'] ?: '—' }}</b>
                @can('general_settings_read') — <a href="{{ route('admin.settings.general') }}" class="font-semibold text-brand hover:underline">Ümumi Tənzimləmələrdə dəyişin</a>@endcan
            </p>
        </section>

        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <h2 class="text-base font-bold sm:col-span-2">Tətbiq mağazaları və sosial şəbəkələr</h2>
            @foreach ($links as $link)
                <x-admin.field :label="$linkLabels[$link]" for="site-{{ $link }}" error="values.site_{{ $link }}_url">
                    <x-admin.input id="site-{{ $link }}" type="url" placeholder="https://" wire:model="values.site_{{ $link }}_url" :disabled="$readonly" :invalid="$errors->has('values.site_'.$link.'_url')" />
                </x-admin.field>
            @endforeach
        </section>

        @unless ($readonly)
            <div class="flex justify-end">
                <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="save">Yadda saxla</x-admin.button>
            </div>
        @endunless
    </form>
</div>
