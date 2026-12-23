@php
    $azn = fn ($v) => $v === null ? '—' : number_format((float) $v, 2, ',', ' ');
    $num = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
    $link = fn (string $route, string $label) => \Illuminate\Support\Facades\Route::has($route)
        ? '<a href="'.route($route).'" class="font-semibold text-brand hover:underline" wire:navigate>'.e($label).'</a>'
        : '<b>'.e($label).'</b>';
    $card = 'flex flex-col gap-4 rounded-2xl border border-line bg-white p-6 text-sm leading-relaxed text-ink scroll-mt-24';
    $h2 = 'text-lg font-bold';
    $h3 = 'mt-2 text-base font-bold';
    $table = 'w-full min-w-[560px] border-collapse text-left text-sm';
    $th = 'border-b border-line bg-surface px-3 py-2 text-xs font-semibold uppercase tracking-wide text-muted';
    $td = 'border-b border-line px-3 py-2 align-top';
    $note = 'rounded-xl bg-brand-surface px-4 py-3 text-sm text-ink';
    $ol = 'flex list-decimal flex-col gap-1.5 pl-5';
    $ul = 'flex list-disc flex-col gap-1.5 pl-5';
@endphp

<div class="flex flex-col gap-5">
    <x-admin.page-header description="Sayt bölməsinin hər səhifəsində nə doldurulmalı olduğu və bunun kuryer.net saytında harada görünəcəyi. Qiymət dəyişiklikləri dərhal, məzmun dəyişiklikləri təxminən 5 dəqiqəyə saytda görünür." />

    <nav class="flex flex-wrap gap-2 rounded-2xl border border-line bg-white p-4 text-sm" aria-label="Təlimatın bölmələri">
        @foreach ([
            'xulase' => 'Xülasə',
            'hesablama' => 'Qiymət necə hesablanır',
            'zonalar' => 'Qiymət zonaları',
            'tarifler' => 'Ümumi tariflər',
            'promokodlar' => 'Promokodlar',
            'mezmun' => 'Sayt məzmunu',
            'sifarisler' => 'Sifarişlər və müraciətlər',
            'yoxlama' => 'Yoxlama və problemlər',
        ] as $anchor => $title)
            <a href="#{{ $anchor }}" class="rounded-xl bg-surface px-3 py-1.5 font-semibold text-ink hover:bg-brand-surface hover:text-brand">{{ $title }}</a>
        @endforeach
    </nav>

    {{-- ── Xülasə ── --}}
    <section id="xulase" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Hansı bölmə saytda nəyi dəyişir</h2>
        <p>Saytdakı qiyməti <b>Qiymətlər</b> bölməsi, mətnləri və siyahıları <b>Sayt məzmunu</b> bölməsi müəyyən edir.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Admin paneldə</th><th class="{{ $th }}">Saytda harada görünür</th><th class="{{ $th }}">Nə vaxt</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">{!! $link('admin.pricing-zones.index', 'Qiymət zonaları') !!}</td><td class="{{ $td }}">Ana səhifədəki kalkulyator və sifariş formasının <b>real qiyməti</b></td><td class="{{ $td }}">Dərhal</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.tariffs.index', 'Ümumi tariflər') !!} › nəqliyyat cədvəli</td><td class="{{ $td }}">«Tariflər» səhifəsinin kartları; kalkulyator və sifariş formasında nəqliyyat siyahısı və «200 kq-dək» yazısı</td><td class="{{ $td }}">Səhifə yenilənəndə</td></tr>
                    <tr><td class="{{ $td }}">Ümumi tariflər › əlavə xidmətlər</td><td class="{{ $td }}">Sifariş formasının «04 Əlavə xidmətlər» addımı və yekun qiymət</td><td class="{{ $td }}">Səhifə yenilənəndə</td></tr>
                    <tr><td class="{{ $td }}">Ümumi tariflər › sifariş qaydaları</td><td class="{{ $td }}">Planlı çatdırılma endirimi, sığorta, məsafənin hesablanması</td><td class="{{ $td }}">Dərhal</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.promo-codes.index', 'Promokodlar') !!}</td><td class="{{ $td }}">Sifariş formasının «Promokod» xanası</td><td class="{{ $td }}">Dərhal</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.texts', 'Səhifə mətnləri') !!}</td><td class="{{ $td }}">Ana səhifə, Biznes üçün, Kuryer ol, Tariflər, Əlaqə və digər səhifələrin mətnləri</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.cities', 'Şəhərlər') !!}</td><td class="{{ $td }}">Yuxarıdakı şəhər seçimi, şəhər səhifələri, kuryer qeydiyyatı</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.faq', 'FAQ') !!}</td><td class="{{ $td }}">Ana səhifədəki suallar</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.solutions', 'Həllər') !!}</td><td class="{{ $td }}">«Həllər» səhifələri və ana səhifənin kateqoriya kartları</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.legal', 'Hüquqi səhifələr') !!}</td><td class="{{ $td }}">Şərtlər, Məxfilik, Razılıq</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                    <tr><td class="{{ $td }}">{!! $link('admin.website.contacts', 'Əlaqə və linklər') !!}</td><td class="{{ $td }}">Saytın altbilgisi, Əlaqə səhifəsi, hüquqi mətnlər</td><td class="{{ $td }}">5 dəqiqəyə</td></tr>
                </tbody>
            </table>
        </div>
        <h3 class="{{ $h3 }}">Doldurma ardıcıllığı</h3>
        <ol class="{{ $ol }}">
            <li><b>Ümumi tariflər</b>: nəqliyyat qiymətləri, əlavə xidmətlər, sifariş qaydaları.</li>
            <li><b>Qiymət zonaları</b>: hər zonanın sərhədi və tarifləri.</li>
            <li><b>Promokodlar</b>: yalnız kampaniya olanda.</li>
            <li><b>Əlaqə və linklər</b>, sonra <b>Şəhərlər</b>, <b>FAQ</b>, <b>Həllər</b>.</li>
            <li><b>Səhifə mətnləri</b> və <b>Hüquqi səhifələr</b>.</li>
            <li>Saytda sınaq hesablaması (sonuncu bölmədəki siyahı).</li>
        </ol>
    </section>

    {{-- ── Qiymət necə hesablanır ── --}}
    <section id="hesablama" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Qiymət necə hesablanır</h2>
        <p>Müştərinin gördüyü qiymət ünvanların düşdüyü zonanın tarifindən hesablanır. Aktiv zona olduqda «Ümumi tariflər»dəki nəqliyyat qiymətləri hesablamada iştirak etmir.</p>

        <h3 class="{{ $h3 }}">Hansı tarif seçilir</h3>
        <ol class="{{ $ol }}">
            <li>Aktiv və xəritədə çəkilmiş zona yoxdursa, <b>Ümumi tariflər</b> işləyir və ünvan məhdudiyyəti olmur.</li>
            <li>Ünvanlardan biri heç bir aktiv zonaya düşmürsə, sifariş olmur: <i>«Bu ünvana hələ çatdırılma xidməti göstərilmir.»</i></li>
            <li>Ünvanlar fərqli zonalardadırsa, marşrutun qiyməti hər zonanın tarifi ilə hesablanır və <b>ən baha olan</b> tətbiq olunur. Qiymətlər bərabərdirsə, səviyyəsi böyük olan zona seçilir.</li>
            <li>Seçilmiş nəqliyyat bu zonalardan birində söndürülübsə, sifariş olmur: <i>«Piyada bu zonada (Abşeron) mövcud deyil.»</i></li>
            <li>Çəki «Maks. kq» həddini aşırsa, sifariş olmur: <i>«Avtomobil üçün maksimum çəki 150 kq-dır.»</i></li>
            <li>Qalan hallarda qiymət bu zonanın tarifi ilə hesablanır.</li>
        </ol>
        <p>Məsələn, Bakı mərkəzdən Sumqayıta (Abşeron) sifariş Abşeron tarifi ilə daha baha çıxırsa, bütün marşrut Abşeron tarifi ilə hesablanır.</p>

        <h3 class="{{ $h3 }}">Hesablama ardıcıllığı</h3>
        <ol class="{{ $ol }}">
            <li><b>Başlanğıc tarif</b>: hər sifarişdə alınan sabit məbləğ.</li>
            <li><b>Məsafə</b>: (məsafə − daxil olan km) × hər km. Məsafə daxil olan km-dən azdırsa, bu sətir 0 ₼ olur.</li>
            <li><b>Əlavə ünvanlar</b>: ikinci çatdırılma ünvanından başlayaraq hər ünvan üçün.</li>
            <li><b>Əlavə çəki</b>: (çəki − pulsuz kq) × əlavə kq qiyməti.</li>
            <li><b>Əlavə xidmətlər</b>: qapıdan qapıya, yükdaşıyan, termoçanta, SMS.</li>
            <li><b>Əlavə sığorta</b>: bəyan edilmiş dəyərin daxil olan həddən artıq hissəsinin faizi.</li>
            <li><b>Planlı çatdırılma endirimi</b>: 1–6-cı sətirlərin cəmindən faiz çıxılır. «Dəqiq vaxt» rejimi «Sürətli» ilə eyni qiymətdədir.</li>
            <li><b>Promokod</b>: planlı endirimdən sonra qalan məbləğdən çıxılır.</li>
        </ol>
        <p>Məsafə xəritədəki düz xəttin <b>yol əmsalına</b> vurulması ilə tapılır və 0,1 km-ə yuvarlaqlaşdırılır. Bu, naviqatorun göstərdiyi dəqiq yol deyil, ona yaxın təxmindir.</p>

        <h3 class="{{ $h3 }}">Nümunə: 28 May küçəsi → Sumqayıt, Avtomobil, 25 kq</h3>
        <p class="text-muted">Şərtlər: 32,6 km, Abşeron tarifi (9,00 ₼ / 5 km daxil / 0,60 ₼ hər km, 10 kq pulsuz, 0,10 ₼ əlavə kq), planlı rejim (15%), bəyan edilmiş dəyər 500 ₼, 10%-lik promokod. Rəqəmlər nümunədir.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Sətir</th><th class="{{ $th }}">Hesablama</th><th class="{{ $th }} text-right">Məbləğ, ₼</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">Başlanğıc tarif</td><td class="{{ $td }}">sabit</td><td class="{{ $td }} text-right">9,00</td></tr>
                    <tr><td class="{{ $td }}">Məsafə</td><td class="{{ $td }}">(32,6 − 5) × 0,60</td><td class="{{ $td }} text-right">16,56</td></tr>
                    <tr><td class="{{ $td }}">Əlavə çəki</td><td class="{{ $td }}">(25 − 10) × 0,10</td><td class="{{ $td }} text-right">1,50</td></tr>
                    <tr><td class="{{ $td }}">Əlavə sığorta</td><td class="{{ $td }}">(500 − 100) × 0,5%</td><td class="{{ $td }} text-right">2,00</td></tr>
                    <tr><td class="{{ $td }}">Aralıq cəm</td><td class="{{ $td }}"></td><td class="{{ $td }} text-right">29,06</td></tr>
                    <tr><td class="{{ $td }}">Planlı endirim</td><td class="{{ $td }}">29,06 × 15%</td><td class="{{ $td }} text-right">−4,36</td></tr>
                    <tr><td class="{{ $td }}">Promokod</td><td class="{{ $td }}">24,70 × 10%</td><td class="{{ $td }} text-right">−2,47</td></tr>
                    <tr><td class="{{ $td }} font-bold">Yekun</td><td class="{{ $td }}"></td><td class="{{ $td }} text-right font-bold">22,23</td></tr>
                </tbody>
            </table>
        </div>
        <p class="{{ $note }}">Sifariş verildikdən sonra qiymət həmin sifarişdə sabit qalır. Tarifi sonradan dəyişmək köhnə sifarişlərə təsir etmir.</p>
    </section>

    {{-- ── Qiymət zonaları ── --}}
    <section id="zonalar" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Qiymət zonaları</h2>
        <p>Hər zona xəritədə çəkilmiş ərazidir və hər nəqliyyat növü üçün öz tarifi var. Kalkulyator və sifariş forması qiyməti buradan götürür. Səhifə: {!! $link('admin.pricing-zones.index', 'Qiymətlər › Qiymət zonaları') !!}.</p>

        <h3 class="{{ $h3 }}">Yeni zona yaratmaq</h3>
        <ol class="{{ $ol }}">
            <li><b>Yeni zona</b> düyməsini basın.</li>
            <li>Ad, səviyyə və rəng yazıb <b>Davam et</b> basın. Zonanın öz səhifəsi açılır.</li>
            <li>Xəritədə ərazini çəkin.</li>
            <li>Aşağıdakı cədvəldə lazım olan nəqliyyat növlərini işarələyin və qiymətləri yazın.</li>
            <li><b>Yadda saxla</b> basın. Bunu etmədən səhifədən çıxsanız, xəritə və qiymətlər itir.</li>
        </ol>
        <p>Mövcud zonanı dəyişmək üçün siyahıda adına və ya xəritə işarəsinə basın.</p>

        <h3 class="{{ $h3 }}">Zonanın əsas məlumatları</h3>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xana</th><th class="{{ $th }}">Nə yazılır</th><th class="{{ $th }}">Saytda təsiri</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Ad</td><td class="{{ $td }}">Təkrarlanmayan ad, məsələn «Bakı mərkəz»</td><td class="{{ $td }}">Müştəri bunu xəta mesajında görür: «Piyada bu zonada (Abşeron) mövcud deyil»</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Səviyyə</td><td class="{{ $td }}">1–1000 arası tam ədəd, böyük olan üstündür</td><td class="{{ $td }}">Zonalar üst-üstə düşəndə ünvanın hansı zonaya aid olduğunu müəyyən edir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Rəng</td><td class="{{ $td }}">İstənilən</td><td class="{{ $td }}">Yalnız admin xəritəsində görünür</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Aktiv</td><td class="{{ $td }}">İşarəli və ya boş</td><td class="{{ $td }}">Boşdursa zona hesablamada iştirak etmir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Qeyd</td><td class="{{ $td }}">Daxili qeyd</td><td class="{{ $td }}">Saytda görünmür</td></tr>
                </tbody>
            </table>
        </div>

        <h3 class="{{ $h3 }}">Səviyyəni necə seçməli</h3>
        <p>Səviyyə zonaların üst-üstə düşdüyü yerdə işləyir: ünvan səviyyəsi böyük olan zonaya aid edilir. Fərqli zonalar arasında marşrutda isə səviyyə yox, qiymət həlledicidir: ən baha çıxan tarif tətbiq olunur. Aşağıdakı nümunədə uzaq zonanın tarifi daha bahadır. Rəqəmlər arasında boşluq saxlayın (10, 20, 30): sonradan iki zonanın arasına yenisini əlavə etmək asan olur.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Haradan → haraya</th><th class="{{ $th }}">İşləyən tarif</th><th class="{{ $th }}">Səbəb</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">Mərkəz (10) → mərkəz (10)</td><td class="{{ $td }}">Bakı mərkəz</td><td class="{{ $td }}">Hər iki ünvan eyni zonadadır</td></tr>
                    <tr><td class="{{ $td }}">Mərkəz (10) → Əhmədli (20)</td><td class="{{ $td }}">Bakı şəhər</td><td class="{{ $td }}">Bakı şəhər tarifi ilə daha baha çıxır</td></tr>
                    <tr><td class="{{ $td }}">Mərkəz (10) → Sumqayıt (30)</td><td class="{{ $td }}">Abşeron</td><td class="{{ $td }}">Abşeron tarifi ilə daha baha çıxır</td></tr>
                    <tr><td class="{{ $td }}">Sumqayıt (30) → mərkəz (10)</td><td class="{{ $td }}">Abşeron</td><td class="{{ $td }}">İstiqamət fərq etmir</td></tr>
                    <tr><td class="{{ $td }}">Mərkəz (10) → Gəncə</td><td class="{{ $td }}">Sifariş qəbul olunmur</td><td class="{{ $td }}">Gəncə heç bir zonada deyil</td></tr>
                </tbody>
            </table>
        </div>

        <h3 class="{{ $h3 }}">Xəritədə ərazini çəkmək</h3>
        <ul class="{{ $ul }}">
            <li><b>Nöqtələrlə çək</b>: xəritəyə nöqtələr qoyun, lazım olsa sürüşdürün və ya «×» ilə silin. Sonra onları növbə ilə klikləyib birləşdirin və birinci nöqtəyə qayıdın. <b>Hamısını birləşdir</b> nöqtələri qoyulduğu ardıcıllıqla birləşdirir.</li>
            <li><b>Düzbucaqlı</b>: iki əks künc göstərin.</li>
            <li><b>Redaktə</b>: nöqtələri sürüşdürərək sərhədi düzəldin. Nöqtəyə klikləyib <b>Nöqtəni sil</b> basın, yeni nöqtə üçün xəttin ortasındakı işarəni çəkin.</li>
            <li><b>Yerini dəyiş</b>: sahəni bütövlükdə sürüşdürün.</li>
            <li><b>Kəs</b>: ərazinin içindən hissə çıxarın (məsələn, Abşeron zonasının ortasından Bakını).</li>
            <li><b>Sahəni sil</b>: kliklədiyiniz sahəni silir. <b>Hamısını təmizlə</b> bütün çəkilişi silir.</li>
            <li><b>Geri al</b> (Ctrl+Z) və <b>Təkrarla</b> (Ctrl+Y): son dəyişikliyi ləğv edir və ya qaytarır.</li>
            <li><b>GeoJSON idxal et</b>: rayon sərhədini OpenStreetMap-dan mətn kimi yapışdırıb <b>Xəritəyə əlavə et</b> basın.</li>
        </ul>
        <p class="{{ $note }}">Qırıq xətlər digər zonalardır. Zonalar arasında boşluq qoymayın: boşluğa düşən ünvana sifariş vermək olmur. Kiçik üst-üstə düşmə problem deyil, orada səviyyəsi böyük olan zona işləyir.</p>

        <h3 class="{{ $h3 }}">Nəqliyyat üzrə tariflər</h3>
        <p>Nümunə sütunu «Bakı mərkəz» zonasının Avtomobil sətridir.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Sütun</th><th class="{{ $th }} text-right">Nümunə</th><th class="{{ $th }}">Qiymətə təsiri</th><th class="{{ $th }}">Məcburidir</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Nəqliyyatın işarəsi</td><td class="{{ $td }} text-right">açıq</td><td class="{{ $td }}">Söndürülsə, bu zonanın tarifi işləyəndə həmin nəqliyyatla sifariş verilmir</td><td class="{{ $td }}">Ən azı biri</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Başlanğıc, ₼</td><td class="{{ $td }} text-right">5,00</td><td class="{{ $td }}">Hər sifarişə əlavə olunan sabit məbləğ</td><td class="{{ $td }}">Bəli</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Daxil olan km</td><td class="{{ $td }} text-right">3</td><td class="{{ $td }}">Bu qədər km başlanğıc tarifin içindədir</td><td class="{{ $td }}">Boş = 0</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Hər km, ₼</td><td class="{{ $td }} text-right">0,70</td><td class="{{ $td }}">Daxil olan km-dən sonrakı hər km</td><td class="{{ $td }}">Bəli</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Əlavə ünvan, ₼</td><td class="{{ $td }} text-right">2,00</td><td class="{{ $td }}">2-ci və sonrakı hər çatdırılma ünvanı</td><td class="{{ $td }}">Boş = 0</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Gözləmə, ₼/dəq</td><td class="{{ $td }} text-right">0,15</td><td class="{{ $td }}"><b>Avtomatik hesablanmır</b>, yalnız məlumat kimi saxlanılır</td><td class="{{ $td }}">Boş = 0</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Əlavə kq, ₼</td><td class="{{ $td }} text-right">0,10</td><td class="{{ $td }}">Pulsuz kq-dan artıq hər kq</td><td class="{{ $td }}">Boş = 0</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Pulsuz kq</td><td class="{{ $td }} text-right">10</td><td class="{{ $td }}">Bu çəkiyə qədər əlavə ödəniş yoxdur</td><td class="{{ $td }}">Boş = 0</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Maks. kq</td><td class="{{ $td }} text-right">150</td><td class="{{ $td }}">Bundan ağır bağlama üçün sifariş qəbul olunmur</td><td class="{{ $td }}">Bəli, pulsuz kq-dan az ola bilməz</td></tr>
                </tbody>
            </table>
        </div>
        <p>«Başlanğıc» və «Daxil olan km» birlikdə minimum qiyməti yaradır. 5,00 ₼ və 3 km yazılıbsa, 1 km-lik sifariş də 5,00 ₼ olur, 4,5 km-lik sifariş isə 5,00 + 1,5 × 0,70 = 6,05 ₼.</p>
        <p><b>Ümumi tariflərdən köçür</b> düyməsi qiymətləri «Ümumi tariflər» səhifəsindən gətirir. «Daxil olan km» orada yoxdur, ona görə 0 olur. Köçürdükdən sonra yoxlayıb <b>Yadda saxla</b> basın. Nəqliyyatı söndürüb yadda saxlasanız, onun əvvəl saxlanmış qiymətləri itmir və yenidən yandıranda qayıdır.</p>

        <h3 class="{{ $h3 }}">Hazırda daxil edilmiş tariflər</h3>
        @if ($zones === [])
            <p class="text-muted">Hələ heç bir zona yaradılmayıb. Bu halda saytda «Ümumi tariflər» işləyir.</p>
        @else
            <p class="text-muted">Format: başlanğıc ₼ / daxil olan km / hər km ₼ · maks. kq. Cədvəl canlıdır və hər açılışda yenilənir.</p>
            <div class="overflow-x-auto">
                <table class="{{ $table }}">
                    <thead><tr>
                        <th class="{{ $th }}">Zona</th><th class="{{ $th }} text-right">Səviyyə</th>
                        @foreach ($vehicles as $vehicle)<th class="{{ $th }}">{{ $vehicle->label() }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($zones as $zone)
                            <tr wire:key="zone-{{ $zone['id'] }}" @class(['opacity-50' => ! $zone['status']])>
                                <td class="{{ $td }}">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="inline-block size-3 rounded-full" style="background: {{ $zone['color'] }}"></span>
                                        @if (\Illuminate\Support\Facades\Route::has('admin.pricing-zones.edit'))
                                            <a href="{{ route('admin.pricing-zones.edit', $zone['id']) }}" class="font-semibold text-brand hover:underline" wire:navigate>{{ $zone['name'] }}</a>
                                        @else
                                            <b>{{ $zone['name'] }}</b>
                                        @endif
                                    </span>
                                    @unless ($zone['status'])<span class="ml-1 text-xs text-muted">(passiv)</span>@endunless
                                </td>
                                <td class="{{ $td }} text-right">{{ $zone['level'] }}</td>
                                @foreach ($vehicles as $vehicle)
                                    @php $t = $zone['tariffs'][$vehicle->value] ?? null; @endphp
                                    <td class="{{ $td }} whitespace-nowrap">
                                        @if ($t && $t->status)
                                            {{ $azn($t->base) }} / {{ $num($t->included_km) }} / {{ $azn($t->per_km) }} · {{ $num($t->max_kg) }} kq
                                        @else
                                            <span class="text-muted">söndürülüb</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="{{ $h3 }}">Zonanı dayandırmaq və ya silmək</h3>
        <p>Müvəqqəti dayandırmaq üçün <b>Aktiv</b> işarəsini götürün. Silmək geri qaytarılmır. Bütün zonalar passiv olsa və ya silinsə, sayt avtomatik olaraq «Ümumi tariflər»ə keçir və ünvan məhdudiyyəti qalxır.</p>
    </section>

    {{-- ── Ümumi tariflər ── --}}
    <section id="tarifler" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Ümumi tariflər</h2>
        <p>Səhifə: {!! $link('admin.tariffs.index', 'Qiymətlər › Ümumi tariflər') !!}. Üç hissədən ibarətdir: nəqliyyat qiymətləri, əlavə xidmətlər və sifariş qaydaları. Zonalar aktiv olanda birinci hissə yalnız saytda göstərilən məlumatı dəyişir, digər ikisi isə hər sifarişin qiymətinə təsir edir.</p>

        <h3 class="{{ $h3 }}">Nəqliyyat qiymətləri</h3>
        <p>Dörd sətir var: Piyada, Moto, Avtomobil, Yük maşını. Dəyişmək üçün sətirdəki qələm işarəsinə basın. Yeni nəqliyyat növü əlavə etmək və ya silmək mümkün deyil, yalnız söndürmək olar.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xana</th><th class="{{ $th }}">Saytda harada görünür</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Başlanğıc tarif</td><td class="{{ $td }}">«Tariflər» səhifəsində kartın böyük rəqəmi</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Hər km, əlavə ünvan, gözləmə, əlavə kq</td><td class="{{ $td }}">Həmin kartın sətirləri</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Pulsuz çəki</td><td class="{{ $td }}">Saytda ayrıca göstərilmir, yalnız zona olmayanda hesablamada işləyir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Maksimum çəki</td><td class="{{ $td }}">Nəqliyyatın altındakı «200 kq-dək» yazısı və sifariş formasındakı çəki sürüngəcinin son həddi</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Aktiv</td><td class="{{ $td }}">Söndürülsə, nəqliyyat «Tariflər» səhifəsindən, kalkulyatordan və sifariş formasından çıxır</td></tr>
                </tbody>
            </table>
        </div>
        <p>«Tariflər» səhifəsindəki nümunə hesablama da bu cədvəldən gəlir: Avtomobil başlanğıcı + nümunə km × hər km + «Qapıdan qapıya». Nümunə km «Səhifə mətnləri › Tariflər» bölməsində dəyişir.</p>
        <div class="{{ $note }}">
            <p class="font-semibold">Zonalarla uyğun saxlayın. Müştəri «Tariflər» səhifəsində bir qiymət görüb sifarişdə başqasını alırsa, etibar itir:</p>
            <ul class="{{ $ul }} mt-2">
                <li>Ümumi tarifləri əsas zonanın («Bakı mərkəz») qiymətləri ilə eyni yazın.</li>
                <li>«Maksimum çəki»ni bütün zonalardakı ilə eyni yazın. Burada 200, zonada 150 olsa, müştəri 160 kq seçə bilir, amma sifariş verəndə xəta alır.</li>
                <li>«Tariflər» səhifəsi «daxil olan km»-i göstərmir. Bunu «Səhifə mətnləri › Tariflər › Hero: şəhərin yanında qeyd» xanasında yazın, məsələn: «Bakı mərkəz üzrə qiymətlər, ilk 3 km daxildir».</li>
            </ul>
        </div>

        <h3 class="{{ $h3 }}">Əlavə xidmətlər</h3>
        <p>Dörd hazır xidmət var və qiymətləri bütün zonalarda eynidir. Qələm işarəsi ilə qiyməti və statusu dəyişin.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xidmət</th><th class="{{ $th }}">Necə hesablanır</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Qapıdan qapıya</td><td class="{{ $td }}">Sifariş başına bir dəfə; formada əvvəlcədən işarəlidir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Yükdaşıyan köməkçi</td><td class="{{ $td }}">Hər köməkçi üçün</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Termoçanta</td><td class="{{ $td }}">Sifariş başına bir dəfə</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Alıcıya SMS</td><td class="{{ $td }}">0 olsa «Pulsuz» görünür, qiymət yazılsa sifarişə əlavə olunur</td></tr>
                </tbody>
            </table>
        </div>
        <p>Xidməti söndürsəniz, o, sifariş formasından çıxır və qiymətə əlavə olunmur. «Ad» xanası yalnız admin üçündür, saytdakı ad sabitdir. «Qapıdan qapıya» əvvəlcədən işarəli olduğu üçün onun qiyməti demək olar ki, hər sifarişin yekununu artırır; ana səhifədəki kalkulyator isə əlavə xidmətləri nəzərə almır, ona görə orada qiymət bu məbləğ qədər az görünür.</p>

        <h3 class="{{ $h3 }}">Sifariş qaydaları</h3>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Qayda</th><th class="{{ $th }} text-right">Hazırda</th><th class="{{ $th }}">Nə edir</th><th class="{{ $th }}">Hədd</th></tr></thead>
                <tbody>
                    @php
                        $explain = [
                        'pricing_scheduled_discount_pct' => ['Müştəri «Planlı» rejimi seçəndə cəmdən çıxılır. 0 yazsanız, endirim olmur', '0–100'],
                        'pricing_insurance_included_value' => ['Bu dəyərə qədər sığorta pulsuzdur. Formadakı «100 ₼-dək» yazısı da buradan gəlir', '0–100 000'],
                        'pricing_insurance_rate_pct' => ['Daxil olan dəyərdən artıq hissəyə tətbiq olunur', '0–100'],
                        'pricing_road_factor' => ['Düz xətt məsafəsi bu rəqəmə vurulur', '1–3'],
                    ];
                    @endphp
                    @foreach ($rules as $key => [$label, $value])
                        <tr><td class="{{ $td }} font-semibold">{{ $label }}</td><td class="{{ $td }} text-right">{{ $num($value) }}</td><td class="{{ $td }}">{{ $explain[$key][0] ?? '' }}</td><td class="{{ $td }}">{{ $explain[$key][1] ?? '' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="{{ $note }}"><b>Yol əmsalı bütün qiymətlərə təsir edir.</b> Onu 1,3-dən 1,4-ə qaldırmaq hər marşrutun km-ini təxminən 7,7% artırır. Dəyişməzdən əvvəl 5–10 real marşrutu naviqatorla müqayisə edin. Sistem davamlı olaraq az km göstərirsə, əmsalı artırın.</p>
        <p>Qaydaları yazdıqdan sonra həmin blokun öz <b>Yadda saxla</b> düyməsini basın. «Tariflər» səhifəsinin FAQ-ında «100 ₼-dək» cümləsi adi mətndir: sığorta həddini dəyişəndə onu «Səhifə mətnləri»ndə ayrıca düzəldin.</p>
    </section>

    {{-- ── Promokodlar ── --}}
    <section id="promokodlar" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Promokodlar</h2>
        <p>Promokodu müştəri sifariş formasının «05 Ödəniş» addımında yazıb <b>Tətbiq et</b> basır. Endirim yekun qiymətdə ayrıca sətir kimi görünür. Yeni kod üçün {!! $link('admin.promo-codes.index', 'Qiymətlər › Promokodlar') !!} səhifəsində <b>Əlavə et</b> basın.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xana</th><th class="{{ $th }}">Nə yazılır</th><th class="{{ $th }}">Saytda təsiri</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Kod</td><td class="{{ $td }}">Latın hərfi, rəqəm, «-» və «_», ən çox 40 simvol. Məsələn YENI10</td><td class="{{ $td }}">Müştəri kiçik hərflə də yaza bilər</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Növ</td><td class="{{ $td }}">Faiz və ya sabit məbləğ</td><td class="{{ $td }}">Endirimin faizlə, yoxsa manatla çıxılması</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Endirim</td><td class="{{ $td }}">Faizdə ən çox 100</td><td class="{{ $td }}">Sabit məbləğ sifarişdən böyükdürsə, yekun 0 ₼ olur</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Minimum sifariş, ₼</td><td class="{{ $td }}">0 = məhdudiyyət yoxdur</td><td class="{{ $td }}">Planlı endirimdən sonrakı məbləğ ilə müqayisə olunur</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Ümumi limit</td><td class="{{ $td }}">Boş = limitsiz</td><td class="{{ $td }}">Kodun cəmi neçə dəfə işləyəcəyi</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Müştəri başına limit</td><td class="{{ $td }}">Boş = limitsiz</td><td class="{{ $td }}">Bir müştərinin neçə dəfə istifadə edə biləcəyi</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Başlama, Bitmə</td><td class="{{ $td }}">Bakı vaxtı ilə, boş qala bilər</td><td class="{{ $td }}">Bu aralıqdan kənarda kod işləmir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Aktiv</td><td class="{{ $td }}">İşarəli və ya boş</td><td class="{{ $td }}">Boşdursa kod işləmir</td></tr>
                </tbody>
            </table>
        </div>
        <p><b>Nümunə.</b> Yeni müştərilərə ilk sifarişdə 10% endirim üçün: Kod YENI10, Növ Faiz, Endirim 10, Minimum sifariş 5, Müştəri başına limit 1.</p>

        <h3 class="{{ $h3 }}">Müştərinin gördüyü mesajlar</h3>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Mesaj</th><th class="{{ $th }}">Səbəb</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">Promokod tətbiq edildi.</td><td class="{{ $td }}">Kod işləyir</td></tr>
                    <tr><td class="{{ $td }}">Promokod etibarsızdır və ya müddəti bitib.</td><td class="{{ $td }}">Kod yoxdur, passivdir, hələ başlamayıb və ya bitib</td></tr>
                    <tr><td class="{{ $td }}">Promokodun istifadə limiti dolub.</td><td class="{{ $td }}">Ümumi limit bitib</td></tr>
                    <tr><td class="{{ $td }}">Bu promokoddan artıq istifadə etmisiniz.</td><td class="{{ $td }}">Müştəri başına limit bitib</td></tr>
                    <tr><td class="{{ $td }}">Promokod 5,00 ₼-dən baha sifarişlərə şamil olunur.</td><td class="{{ $td }}">Məbləğ minimum sifarişdən azdır</td></tr>
                </tbody>
            </table>
        </div>
        <p>Müştəri başına limit yalnız hesabına daxil olmuş müştəri üçün yoxlanılır. Daxil olmayan müştəri endirimi görə bilər, amma sifariş verəndə hesab tələb olunur və limit onda yoxlanılır. İstifadə olunmuş kodu silmək olmur: dayandırmaq üçün <b>Aktiv</b> işarəsini götürün. Cədvəldəki «İstifadə» sütunu kodun neçə dəfə işləndiyini göstərir.</p>
    </section>

    {{-- ── Sayt məzmunu ── --}}
    <section id="mezmun" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Sayt məzmunu</h2>
        <p>Bu bölmədə saytın mətnləri və siyahıları idarə olunur. Yadda saxladıqdan sonra 5 dəqiqə gözləyib saytda səhifəni yeniləyin.</p>

        <h3 class="{{ $h3 }}">Səhifə mətnləri</h3>
        <p>{!! $link('admin.website.texts', 'Səhifə mətnləri') !!} səhifəsində yuxarıda hər səhifə üçün ayrıca tab var. Hər tab ayrıca saxlanılır: digər taba keçməzdən əvvəl <b>Yadda saxla</b> basın.</p>
        <ul class="{{ $ul }}">
            <li><b>Boş xana</b>: həmin mətn saytda görünmür.</li>
            <li><b>«(mobil)» yazılan xana</b>: yalnız telefonda görünür. İki variantı birlikdə dəyişin.</li>
            <li><b>Siyahı xanası</b>: hər sətir bir elementdir, hissələr « | » işarəsi ilə ayrılır. Hissələrin sırası xananın altında yazılıb.</li>
            <li><b>{hours}, {days}, {rate}</b> kimi işarələr avtomatik doldurulur, onları silməyin.</li>
            <li><b>İlkin mətni qaytar</b>: xananı ilk variantına qaytarır, sonra yadda saxlamaq lazımdır.</li>
        </ul>
        <p>Məsələn, «Tariflər › FAQ» xanasında bir sual belə yazılır:</p>
        <pre class="overflow-x-auto rounded-xl bg-surface px-4 py-3 font-mono text-[13px]">Sığorta qiymətə daxildirmi? | Bəli. 100 ₼-dək bəyan edilmiş dəyər qiymətə daxildir.</pre>
        <p>Bu mətnlər əl ilə yazılıb və qiymət dəyişəndə özü yenilənmir:</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Tab › xana</th><th class="{{ $th }}">İçindəki rəqəm</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">Tariflər › İzah: mətn</td><td class="{{ $td }}">«İlk 5 kq daxildir»</td></tr>
                    <tr><td class="{{ $td }}">Tariflər › İzah: qeyd</td><td class="{{ $td }}">«İlk 10 dəqiqə gözləmə pulsuzdur»</td></tr>
                    <tr><td class="{{ $td }}">Tariflər › FAQ</td><td class="{{ $td }}">«100 ₼-dək bəyan edilmiş dəyər»</td></tr>
                    <tr><td class="{{ $td }}">Ana səhifə › Nağd ödəniş: sətirlər</td><td class="{{ $td }}">«Çatdırılma 8,40 ₼»</td></tr>
                    <tr><td class="{{ $td }}">Biznes üçün › Tariflər: kartlar</td><td class="{{ $td }}">«−10%-dək»</td></tr>
                    <tr><td class="{{ $td }}">Kuryer ol › Kalkulyator: saatlıq qazanc</td><td class="{{ $td }}">Şəhər və nəqliyyat üzrə saatlıq məbləğ</td></tr>
                </tbody>
            </table>
        </div>

        <h3 class="{{ $h3 }}">Şəhərlər</h3>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xana</th><th class="{{ $th }}">Saytda təsiri</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Ad</td><td class="{{ $td }}">Şəhər seçimində və şəhər səhifəsinin başlığında görünür</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Region</td><td class="{{ $td }}">Seçim pəncərəsində şəhərləri qruplayan başlıq</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Sıra</td><td class="{{ $td }}">Kiçik rəqəm yuxarıda görünür</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Çatdırılma müddəti, qeyd, nəqliyyat</td><td class="{{ $td }}">Şəhər səhifəsinin mətnləri. Boş qalsa regionun standart mətni göstərilir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Populyar</td><td class="{{ $td }}">Şəhər seçimində ilk sırada və ana səhifənin şəhər linklərində görünür</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Aktiv</td><td class="{{ $td }}">Söndürülsə, şəhər seçimdən çıxır və səhifəsi açılmır</td></tr>
                </tbody>
            </table>
        </div>
        <p class="{{ $note }}">Şəhər əlavə etmək orada çatdırılma açmır. Sifarişin qəbul olunması üçün həmin ərazi <b>Qiymət zonaları</b>nda çəkilməlidir. Siyahı tam boş olanda sayt özündəki hazır şəhər siyahısını göstərir; ilk şəhəri əlavə edən kimi yalnız admin siyahısı görünür, ona görə bütün şəhərləri birlikdə daxil edin.</p>

        <h3 class="{{ $h3 }}">FAQ</h3>
        <p>{!! $link('admin.website.faq', 'FAQ') !!} ana səhifədəki suallardır. Sual və cavab məcburidir, qısa variantlar telefonda göstərilir. Aktiv sual yoxdursa, bütün FAQ bloku ana səhifədən çıxır. Tariflər və Kuryer ol səhifələrinin öz FAQ-ları var, onlar «Səhifə mətnləri»ndə dəyişir.</p>

        <h3 class="{{ $h3 }}">Həllər</h3>
        <p>{!! $link('admin.website.solutions', 'Həllər') !!}: hər həll ana səhifədə bir kart və ayrıca bir səhifədir.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Xana</th><th class="{{ $th }}">Saytda təsiri</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }} font-semibold">Başlıq, qısa təsvir, ikon</td><td class="{{ $td }}">Ana səhifədəki kart</td></tr>
                    <tr><td class="{{ $td }} font-semibold">URL (slug)</td><td class="{{ $td }}">Səhifənin ünvanı, məsələn /solutions/geyim. Kiçik latın hərfi, rəqəm və «-»</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Giriş mətni, üstünlüklər</td><td class="{{ $td }}">Səhifənin mətni. Üstünlüklər hər sətirdə «Başlıq | mətn» şəklində yazılır</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Tövsiyə olunan nəqliyyat, əlavə xidmətlər</td><td class="{{ $td }}">Səhifədə məlumat kimi görünür, qiymətə təsir etmir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Biznes üçün</td><td class="{{ $td }}">Səhifədə biznes müraciət formasını göstərir</td></tr>
                    <tr><td class="{{ $td }} font-semibold">Sıra, Aktiv</td><td class="{{ $td }}">Kartın yeri və görünməsi</td></tr>
                </tbody>
            </table>
        </div>
        <p>Mövcud slug-ı dəyişməyin: köhnə linklər işləməyəcək.</p>

        <h3 class="{{ $h3 }}">Hüquqi səhifələr</h3>
        <p>{!! $link('admin.website.legal', 'Hüquqi səhifələr') !!}: üç sabit səhifə var (/terms, /privacy, /consent). Yeni səhifə yaradılmır, mövcudların başlığı, girişi, tarixi və bölmələri dəyişir.</p>
        <ul class="{{ $ul }}">
            <li>Abzasları boş sətirlə ayırın.</li>
            <li>Şirkət məlumatını əl ilə yazmayın. {company}, {tax_id}, {email}, {phone}, {address} yazsanız, dəyərlər avtomatik yerləşir.</li>
            <li>Mətn dəyişəndə «Yenilənmə tarixi»ni də yeniləyin.</li>
        </ul>

        <h3 class="{{ $h3 }}">Əlaqə və linklər</h3>
        <p>{!! $link('admin.website.contacts', 'Əlaqə və linklər') !!}: şirkətin adı, VÖEN, biznes email, iş saatları və sosial şəbəkə linkləri. Linklər https:// ilə başlamalıdır. Boş link saytda Əlaqə səhifəsinə aparır. Telefon, əsas email və ünvan başqa yerdədir: {!! $link('admin.settings.general', 'Tənzimləmələr › Ümumi') !!}.</p>
    </section>

    {{-- ── Sifarişlər ── --}}
    <section id="sifarisler" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Sifarişlər, müştərilər və hesab-fakturalar</h2>
        <p>Bu bölmələr saytdan gələn məlumatı göstərir. Burada yeni qeyd yaradılmır, gələn qeydlər işlənir.</p>

        <h3 class="{{ $h3 }}">Sayt sifarişləri</h3>
        <p>{!! $link('admin.website-orders.index', 'Sayt sifarişləri') !!}: sifarişi açanın «Qiymət» blokunda bütün hesablama sətirləri görünür. Müştəri qiyməti soruşanda buradan izah edin.</p>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Status</th><th class="{{ $th }}">Admin nə edir</th><th class="{{ $th }}">Növbəti status</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">Kuryer axtarılır</td><td class="{{ $td }}">Kuryeri seçib <b>Təyin et</b> basır</td><td class="{{ $td }}">Kuryer təyin edildi</td></tr>
                    <tr><td class="{{ $td }}">Kuryer təyin edildi</td><td class="{{ $td }}"><b>Bağlamanı götürdü</b> basır və ya kuryeri götürür</td><td class="{{ $td }}">Yoldadır və ya Kuryer axtarılır</td></tr>
                    <tr><td class="{{ $td }}">Yoldadır</td><td class="{{ $td }}">Təhvil alanı və fotoşəkli əlavə edib <b>Çatdırıldı</b> basır</td><td class="{{ $td }}">Çatdırılıb</td></tr>
                    <tr><td class="{{ $td }}">Çatdırılıb, Ləğv edilib</td><td class="{{ $td }}">Son statusdur, dəyişmir</td><td class="{{ $td }}">—</td></tr>
                </tbody>
            </table>
        </div>
        <ul class="{{ $ul }}">
            <li>Müştəri statusu öz kabinetində və izləmə səhifəsində görür.</li>
            <li>Ləğv səbəbi məcburidir və müştəriyə görünür.</li>
            <li>Ödənilmiş sifariş ləğv olunanda məbləğ müştərinin saytdakı balansına qayıdır.</li>
            <li>Kartla ödəniş gözlənirsə, kuryer ödənişdən sonra təyin edilir.</li>
        </ul>

        <h3 class="{{ $h3 }}">Müştəri hesabları</h3>
        <p>{!! $link('admin.client-accounts.index', 'Müştəri hesabları') !!}: saytda qeydiyyatdan keçənlərin siyahısı. «Əlavə et» ilə telefonla sifariş verən müştəriyə hesab açmaq olar (şifrə boş qalsa, müştəri SMS kodu ilə daxil olur). Admin hesabı deaktiv edə, biznes hesabını partnyora bağlaya və balansı düzəldə bilər. Balansda müsbət məbləğ artırır, mənfi məbləğ azaldır, səbəb məcburidir. Deaktiv edilən müştəri saytdan avtomatik çıxarılır.</p>

        <h3 class="{{ $h3 }}">Biznes və kuryer müraciətləri</h3>
        <p>{!! $link('admin.business-leads.index', 'Biznes müraciətləri') !!} və {!! $link('admin.courier-applications.index', 'Kuryer müraciətləri') !!} saytdakı formalardan gəlir. Statusu (Yeni, Əlaqə saxlanıldı, Qəbul edildi, İmtina edildi) və daxili qeydi dəyişin. Hər ikisi yalnız admində görünür.</p>

        <h3 class="{{ $h3 }}">Hesab-fakturalar</h3>
        <p>{!! $link('admin.website-invoices.index', 'Hesab-fakturalar') !!} hər ayın 1-də biznes hesabları üçün avtomatik yaradılır və əvvəlki ay çatdırılmış sifarişləri əhatə edir. Lazım olsa ayı seçib <b>Hesab-faktura yarat</b> basın. Müştəri fakturanı kabinetində görür. Bir müştəri üçün bir aya bir faktura yaradılır: cari ayı vaxtından əvvəl yaratsanız, ayın qalan sifarişləri həmin fakturaya düşməyəcək.</p>
    </section>

    {{-- ── Yoxlama ── --}}
    <section id="yoxlama" class="{{ $card }}">
        <h2 class="{{ $h2 }}">Yoxlama və problemin həlli</h2>
        <p>Qiyməti hər dəyişdikdən sonra saytda sifariş formasını açıb aşağıdakıları yoxlayın. Sifarişi göndərmək lazım deyil: sağdakı «Sifarişiniz» bloku hesablamanı dərhal göstərir.</p>
        <ul class="{{ $ul }}">
            <li>Hər zonanın daxilində bir marşrut</li>
            <li>İki fərqli zona arasında marşrut (daha baha zonanın tarifi çıxmalıdır)</li>
            <li>Zonadan kənar ünvan (xəta mesajı çıxmalıdır)</li>
            <li>Hər nəqliyyat növü</li>
            <li>Pulsuz kq-dan ağır bağlama</li>
            <li>«Planlı» rejim və promokod</li>
            <li>«Tariflər» səhifəsindəki qiymətin sifariş forması ilə uyğunluğu</li>
        </ul>
        <div class="overflow-x-auto">
            <table class="{{ $table }}">
                <thead><tr><th class="{{ $th }}">Problem</th><th class="{{ $th }}">Səbəb</th><th class="{{ $th }}">Nə etməli</th></tr></thead>
                <tbody>
                    <tr><td class="{{ $td }}">«Bu ünvana hələ çatdırılma xidməti göstərilmir»</td><td class="{{ $td }}">Ünvan heç bir aktiv zonada deyil</td><td class="{{ $td }}">Zonanı genişləndirin və ya yenisini çəkin</td></tr>
                    <tr><td class="{{ $td }}">«Ünvan xəritədə tapılmadı»</td><td class="{{ $td }}">Müştəri ünvanı siyahıdan seçməyib</td><td class="{{ $td }}">Təklif olunan siyahıdan seçsin</td></tr>
                    <tr><td class="{{ $td }}">«Piyada bu zonada mövcud deyil»</td><td class="{{ $td }}">Nəqliyyat həmin zonada söndürülüb</td><td class="{{ $td }}">Zonanın cədvəlində yandırın və qiymət yazın</td></tr>
                    <tr><td class="{{ $td }}">Xəta var, amma köhnə qiymət görünür</td><td class="{{ $td }}">Forma son uğurlu hesablamanı ekranda saxlayır</td><td class="{{ $td }}">Xətanın səbəbini aradan qaldırın, qiymət yenilənəcək</td></tr>
                    <tr><td class="{{ $td }}">Ümumi tarifi dəyişdim, sifariş qiyməti dəyişmədi</td><td class="{{ $td }}">Aktiv zona var, qiymət oradan gəlir</td><td class="{{ $td }}">Qiyməti zonanın özündə dəyişin</td></tr>
                    <tr><td class="{{ $td }}">İdarəetmə › Zona-da dəyişdim, saytda təsir yoxdur</td><td class="{{ $td }}">O zonalar kuryer CRM-inə aiddir</td><td class="{{ $td }}"><b>Qiymətlər › Qiymət zonaları</b>ndan istifadə edin</td></tr>
                    <tr><td class="{{ $td }}">Mətn saytda dəyişməyib</td><td class="{{ $td }}">Məzmun 5 dəqiqə yaddaşda saxlanılır</td><td class="{{ $td }}">Gözləyin, səhifəni yenidən yeniləyin</td></tr>
                    <tr><td class="{{ $td }}">Düymə görünmür</td><td class="{{ $td }}">Rolda icazə yoxdur</td><td class="{{ $td }}">İstifadəçilər və Rollar › Rollar bölməsində «Sayt: …» icazələrini verin</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
