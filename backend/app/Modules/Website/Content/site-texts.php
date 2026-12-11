<?php

/*
 * Texts of the website's marketing pages, edited on Sayt məzmunu › Səhifə mətnləri (Services\SiteTexts) and served by
 * GET /api/v1/texts. Each field: key => [label, type, default, hint].
 *   line — one line; text — several lines (a line break is kept); list — one item per line, fields split by " | ".
 * The defaults are the site's original copy (Figma); the frontend keeps the same copy as its fallback.
 * A key added here appears in the admin with its default; values saved in the admin win.
 */

$icons = 'İkon: box, bag, food, doc, flower, shield, money, clock, car, moto, foot, truck.';

return [
    'home' => ['label' => 'Ana səhifə', 'fields' => [
        'home_hero_badge' => ['Hero: nişan', 'line', 'KURYER.NET  /  BÜTÜN AZƏRBAYCAN ÜZRƏ'],
        'home_hero_badge_m' => ['Hero: nişan (mobil)', 'line', '●  BÜTÜN AZƏRBAYCAN ÜZRƏ'],
        'home_hero_title' => ['Hero: başlıq', 'text', "Sevgi ilə\nçatdırırıq."],
        'home_hero_lead' => ['Hero: mətn', 'text', "Bir sənəddən böyük bağlamaya qədər.\nİndi göndərin, bu gün ünvanına çatsın."],
        'home_hero_lead_m' => ['Hero: mətn (mobil)', 'text', 'Bir sənəddən böyük bağlamaya. İndi göndərin, bu gün ünvanına çatsın.'],
        'home_hero_tags' => ['Hero: alt sətir', 'line', 'Sənədlər  ·  Bağlamalar  ·  Biznes sifarişləri'],

        'home_categories_title' => ['Kateqoriyalar: başlıq', 'text', "Siz göndərin.\nBiz çatdıraq.", 'Kartlar «Həllər» bölməsindən gəlir.'],
        'home_categories_lead' => ['Kateqoriyalar: mətn', 'line', 'Hər bağlama üçün uyğun kuryer və nəqliyyat.'],
        'home_categories_other' => ['Kateqoriyalar: son kart', 'list', 'Başqa bir şey? | Sizin üçün həll tapaq', 'başlıq | mətn — kart Əlaqə səhifəsinin formuna aparır.'],

        'home_stat_value' => ['Göstərici: rəqəm', 'line', '50 000+'],
        'home_stat_label' => ['Göstərici: izah', 'line', 'çatdırılma / ay'],
        'home_stat_note' => ['Göstərici: qeyd', 'text', "Azərbaycanın hər yerində bizneslər üçün.\nNümunə göstərici və tərəfdaş adları."],
        'home_stat_region_m' => ['Göstərici: ikinci sətir (mobil)', 'line', 'Azərbaycanın hər yerində'],
        'home_stat_note_m' => ['Göstərici: qeyd (mobil)', 'line', 'Nümunə göstərici və tərəfdaşlar'],
        'home_partners' => ['Tərəfdaşlar (loqo zolağı)', 'list', "ALMA market\nkitab.az\nBLOOM\nevim\nurban.store\nlocal coffee\nNOVA shop\nflora\nBakı print\nfreshbox", 'Hər sətirdə bir ad. Kompüterdə iki sıraya bölünür, mobildə ilk 4-ü görünür.'],

        'home_benefits' => ['Üstünlüklər', 'list', implode("\n", [
            'money | Ədalətli qiymət | Yalnız məsafə, çəki və seçdiyiniz xidmət üçün ödəyin. Gizli ödəniş yoxdur.',
            'clock | 24/7 yanınızdayıq | Sifarişdən təhvilədək dəstək komandamız hər zaman əlçatandır.',
            'shield | Bağlamanız qorunur | Bəyan edilmiş dəyərə uyğun sığorta və şəffaf kompensasiya şərtləri.',
        ]), 'ikon | başlıq | mətn. '.$icons],

        'home_control_eyebrow' => ['İzləmə: üst yazı', 'line', 'NƏZARƏT HƏMİŞƏ SİZDƏDİR'],
        'home_control_title' => ['İzləmə: başlıq', 'text', "Bağlamanız hardadır?\nBir baxışda bilin."],
        'home_control_text' => ['İzləmə: mətn', 'text', 'Kuryeri xəritədə canlı izləyin. Statuslardan xəbərdar olun, ünvan və qeydləri yolda dəyişin.'],
        'home_control_text_m' => ['İzləmə: mətn (mobil)', 'text', 'Canlı xəritə, statuslar və yolda redaktə. Nəzarət həmişə sizdədir.'],
        'home_control_points' => ['İzləmə: bəndlər', 'list', "Kuryerinizin canlı mövqeyi\nHər mərhələdə status bildirişi\nSifarişi yolda redaktə edin", 'Hər sətirdə bir bənd; nömrələr avtomatik qoyulur.'],
        'home_control_button' => ['İzləmə: düymə', 'line', 'Çatdırılmaya başla'],

        'home_recipients_title' => ['Alıcılar: başlıq', 'text', "Alıcılarınız da\nrahat olsun."],
        'home_recipients_text' => ['Alıcılar: mətn', 'text', 'Brendinizin adı ilə SMS, canlı izləmə linki və rahat vaxt dəyişmə. “Kuryer hardadır?” suallarına son.'],
        'home_recipients_text_m' => ['Alıcılar: mətn (mobil)', 'text', 'Brendli SMS, canlı izləmə linki və asan vaxt dəyişmə.'],
        'home_recipients_sms_title' => ['Alıcılar: SMS başlığı', 'line', 'Bağlamanız yoldadır! 📦'],
        'home_recipients_sms_text' => ['Alıcılar: SMS mətni', 'text', 'Salam, Aysel! Kuryer.net kuryeri təxminən 14:42-də gələcək. Canlı izləyin və ya vaxtı dəyişin.'],
        'home_recipients_sms_text_m' => ['Alıcılar: SMS mətni (mobil)', 'text', 'Salam, Aysel! Bağlamanız 14:42-də gələcək. İzləyin və ya vaxtı dəyişin.'],
        'home_recipients_link' => ['Alıcılar: izləmə linki', 'line', 'kuryer.net/izle/AZ2048'],

        'home_cash_eyebrow' => ['Nağd ödəniş: üst yazı', 'line', 'MƏHSULUN ÖDƏNİŞİNİ DƏ BİZƏ ETİBAR EDİN'],
        'home_cash_title' => ['Nağd ödəniş: başlıq', 'text', "Çatdıraq.\nÖdənişi də alaq."],
        'home_cash_text' => ['Nağd ödəniş: mətn', 'text', 'Kuryer malın pulunu əvvəlcədən ödəyə və ya alıcıdan nağd ödənişi toplaya bilər. Məbləği sifarişdə qeyd edin.'],
        'home_cash_text_m' => ['Nağd ödəniş: mətn (mobil)', 'text', 'Kuryer məhsulun pulunu ödəsin və ya alıcıdan nağd ödənişi toplasın. Məbləği sifarişdə qeyd edin.'],
        'home_cash_order' => ['Nağd ödəniş: kartın başlığı', 'line', 'SİFARİŞ #AZ-2050'],
        'home_cash_rows' => ['Nağd ödəniş: sətirlər', 'list', "Məhsulun dəyəri | 45,00 ₼\nÇatdırılma | 8,40 ₼", 'ad | məbləğ'],
        'home_cash_total' => ['Nağd ödəniş: yekun', 'list', 'Alıcıdan alınacaq | 53,40 ₼', 'ad | məbləğ'],
        'home_cash_note' => ['Nağd ödəniş: qeyd', 'line', '✓ Məbləğ hesabınıza köçürülür'],

        'home_app_eyebrow' => ['Tətbiq: üst yazı', 'line', 'BÜTÜN ÇATDIRILMALAR CİBİNİZDƏ'],
        'home_app_title' => ['Tətbiq: başlıq', 'text', "Bir tətbiq.\nMin bir rahatlıq."],
        'home_app_text' => ['Tətbiq: mətn', 'text', "Sifariş verin, kuryeri izləyin, təkrar göndərin.\nHər şey bir toxunuş uzaqlığında."],
        'home_app_text_m' => ['Tətbiq: mətn (mobil)', 'text', 'Sifariş verin, izləyin, təkrar göndərin.'],
        'home_app_rating' => ['Tətbiq: reytinq', 'line', '★ 4,9 / 5  ·  Nümunə tətbiq reytinqi', 'Boş qoysanız göstərilmir.'],
        'home_app_rating_m' => ['Tətbiq: reytinq (mobil)', 'line', '★ 4,9 / 5 · Nümunə reytinq'],
        'home_app_qr_note' => ['Tətbiq: QR altında yazı', 'line', 'Nümunə QR · tətbiq linki ilə əvəz edin', 'Boş qoysanız göstərilmir.'],

        'home_courier_eyebrow' => ['Kuryer ol: üst yazı', 'line', 'ŞƏHƏRİ TANIYIRSAN? QAZANMAĞA BAŞLA.'],
        'home_courier_title' => ['Kuryer ol: başlıq', 'text', "Sənin vaxtın.\nSənin qazancın."],
        'home_courier_text' => ['Kuryer ol: mətn', 'text', '10 dəqiqəyə onlayn qeydiyyat. Sərbəst qrafik. Gündəlik qazanc.'],
        'home_courier_button' => ['Kuryer ol: düymə', 'line', 'Qazanmağa başla'],

        'home_payments_title' => ['Ödəniş üsulları: başlıq', 'line', 'Sizə rahat olan üsulla ödəyin.'],
        'home_payments_title_m' => ['Ödəniş üsulları: başlıq (mobil)', 'line', 'Rahat üsulla ödəyin.'],
        'home_payments' => ['Ödəniş üsulları', 'list', "₼  Nağd ödəniş\n▰  Bank kartı\n↔  Şirkətlər üçün köçürmə", 'Hər sətirdə bir üsul.'],
        'home_payments_note' => ['Ödəniş üsulları: qeyd', 'line', 'Hüquqi şəxslər üçün müqavilə və hesab-faktura təqdim olunur.'],
        'home_payments_note_m' => ['Ödəniş üsulları: qeyd (mobil)', 'line', 'Şirkətlər üçün müqavilə və hesab-faktura.'],

        'home_faq_title' => ['FAQ: başlıq', 'line', 'Sualınız var? Cavabımız hazırdır.', 'Suallar «FAQ» bölməsindən gəlir.'],
        'home_faq_title_m' => ['FAQ: başlıq (mobil)', 'line', 'Sualınız var?'],

        'home_cities_title' => ['Şəhərlər: başlıq', 'text', "Təkcə Bakıda yox.\nHər yerdə.", 'Linklər «Şəhərlər» bölməsində «Populyar» işarələnmiş şəhərlərdir.'],
        'home_cities_lead' => ['Şəhərlər: mətn', 'line', 'Şəhərinizi seçin, uyğun xidməti və çatdırılma vaxtını görün.'],

        'home_news_title' => ['Xəbərlər: başlıq', 'text', "Biznes üçün\nfaydalı xəbərlər"],
        'home_news_text' => ['Xəbərlər: mətn', 'line', 'Yeni tariflər, inteqrasiyalar və çatdırılma məsləhətləri.'],
        'home_news_text_m' => ['Xəbərlər: mətn (mobil)', 'line', 'Tariflər, inteqrasiyalar və çatdırılma məsləhətləri.'],
    ]],

    'blocks' => ['label' => 'Ümumi bloklar', 'fields' => [
        'lead_eyebrow' => ['Biznes müraciəti: üst yazı', 'line', 'BİZNESİNİZİN SÜRƏTİNƏ UYĞUN', 'Ana səhifə, Biznes üçün, Əlaqə, Hüquqi şəxslər, İnteqrasiyalar və şəhər səhifələrindəki forma bloku.'],
        'lead_title' => ['Biznes müraciəti: başlıq', 'text', "Daim göndərirsiniz?\nBirlikdə böyüyək."],
        'lead_text' => ['Biznes müraciəti: mətn', 'text', 'Ayda 30 çatdırılmadan başlayaraq biznesinizə özəl tariflər.'],
        'lead_text_m' => ['Biznes müraciəti: mətn (mobil)', 'text', 'Ayda 30 çatdırılmadan xüsusi tarif. Şəxsi menecer, sonradan ödəniş və artırılmış bəyan edilmiş dəyər.'],
        'lead_points' => ['Biznes müraciəti: bəndlər', 'list', "Şəxsi menecer\nSonradan ödəniş və vahid hesab-faktura\nArtırılmış bəyan edilmiş dəyər"],
        'lead_button' => ['Biznes müraciəti: düymə', 'line', 'Birdəfəlik sifariş et'],

        'integrations_title' => ['İnteqrasiyalar bloku: başlıq', 'text', "Sizin sisteminizlə\nbir addımda.", 'Ana səhifədə və Biznes üçün səhifəsində.'],
        'integrations_cards' => ['İnteqrasiyalar bloku: kartlar', 'list', implode("\n", [
            '{ } | API inteqrasiyası | Sifarişləri və statusları mövcud sisteminizdən idarə edin. | API sənədləri | /developers',
            '↔ | E-ticarət plaginləri | WooCommerce, OpenCart, Shopify və fərdi həllər. | İnteqrasiyaları gör | /integrations',
            '↗ | Sayt və tətbiq | İstənilən cihazdan, əlavə quraşdırma olmadan sifariş. | Sifariş yarat | /order',
        ]), 'nişan | başlıq | mətn | link yazısı | link'],
    ]],

    'business' => ['label' => 'Biznes üçün', 'fields' => [
        'business_hero_eyebrow' => ['Hero: üst yazı', 'line', 'SADƏCƏ KURYER DEYİL — BİZNESİNİZİN BİR HİSSƏSİ'],
        'business_hero_title' => ['Hero: başlıq', 'text', "Çatdırılmanı bizə,\nböyüməyi özünüzə\nhəvalə edin."],
        'business_hero_text' => ['Hero: mətn', 'text', 'Onlayn mağazalardan böyük şirkətlərə. Bütün Azərbaycan üzrə bir müqavilə, bir hesab, etibarlı logistika.'],
        'business_hero_button' => ['Hero: düymə', 'line', 'Biznes təklifi al'],
        'business_hero_tags' => ['Hero: alt sətir', 'line', '30+ çatdırılma / ay  ·  Fərdi tarif  ·  Şəxsi menecer'],
        'business_included_title' => ['Daxildir: başlıq', 'line', 'Biznes hesabınıza daxildir'],
        'business_included' => ['Daxildir: bəndlər', 'list', "Elektron müqavilə və hesab-faktura\nAy sonunda vahid ödəniş\nArtırılmış bəyan edilmiş dəyər\nAPI və komanda üzvləri\nNağd ödənişin toplanması"],
        'business_tiers_title' => ['Tariflər: başlıq', 'line', 'Həcm artır. Tarif azalır.'],
        'business_tiers_note' => ['Tariflər: qeyd', 'line', 'Aşağıdakı endirimlər nümunədir. Dəqiq təklif marşrut və həcmə görə hazırlanır.'],
        'business_tiers' => ['Tariflər: kartlar', 'list', implode("\n", [
            '<30 çatdırılma / ay | Başlanğıc | Standart tarif | Müqaviləsiz birdəfəlik göndərişlər',
            '30–300 çatdırılma / ay | Böyüyən biznes | −10%-dək | Şəxsi menecer və sonradan ödəniş | +',
            '300+ çatdırılma / ay | Fərdi həll | Xüsusi təklif | API, SLA və xüsusi əməliyyat dəstəyi',
        ]), 'həcm | ad | qiymət | qeyd | + (seçilmiş kart üçün)'],
        'business_cases_title' => ['Hekayələr: başlıq', 'line', 'Hər biznesə uyğun çatdırılma.'],
        'business_cases_note' => ['Hekayələr: qeyd', 'line', 'Nümunə müştəri hekayələri · təqdimat məqsədli göstəricilər', 'Boş qoysanız göstərilmir.'],
        'business_cases' => ['Hekayələr: kartlar', 'list', implode("\n", [
            'ALMA market | −28% | Əməliyyat vaxtına qənaət | Gündəlik sifarişləri API ilə avtomatik ötürən yerli market.',
            'BLOOM | 96% | Vaxtında çatdırılma | Bayram günlərində də hər ünvana vaxtında çatan gül mağazası.',
            'urban.store | 2× | Daha çox göndəriş | Sınaq və geri qaytarma xidməti ilə daha rahat alış-veriş.',
        ]), 'brend | göstərici | başlıq | mətn'],
    ]],

    'courier' => ['label' => 'Kuryer ol', 'fields' => [
        'courier_hero_eyebrow' => ['Hero: üst yazı', 'line', 'AZƏRBAYCANIN HƏR YERİNDƏ KURYER OL'],
        'courier_hero_title' => ['Hero: başlıq', 'text', "Şəhər hərəkətdə.\nQazanc səndə."],
        'courier_hero_text' => ['Hero: mətn', 'text', 'Piyada, avtomobillə və ya yük maşını ilə çatdır. Öz qrafikini qur, hər gün qazan.'],
        'courier_hero_button' => ['Hero: düymə', 'line', 'Qazanmağa başla'],
        'courier_hero_tags' => ['Hero: alt sətir', 'line', '10 dəqiqəyə onlayn qeydiyyat  ·  Sərbəst qrafik'],
        'courier_calc_title' => ['Kalkulyator: başlıq', 'line', 'Vaxtını seç. Qazancını gör.'],
        'courier_rates' => ['Kalkulyator: saatlıq qazanc', 'list', "Bakı · Piyada | 4\nBakı · Avtomobil | 5.5\nBakı · Yük maşını | 8\nSumqayıt · Avtomobil | 5\nGəncə · Avtomobil | 5", 'şəhər və nəqliyyat | ₼ / saat. İkinci sətir standart seçilir.'],
        'courier_calc_formula' => ['Kalkulyator: hesablama sətri', 'line', 'Nümunə: {hours} saat × {days} gün × {rate} ₼ / saat', '{hours}, {days}, {rate} avtomatik doldurulur.'],
        'courier_calc_result' => ['Kalkulyator: nəticə başlığı', 'line', 'TƏXMİNİ HƏFTƏLİK QAZANC'],
        'courier_calc_note' => ['Kalkulyator: qeyd', 'text', 'Gəlir sifariş sayı, məsafə və işlədiyiniz vaxtdan asılıdır. Nümunə hesablama, zəmanətli qazanc deyil.'],
        'courier_req_title' => ['Tələblər: başlıq', 'line', 'Başlamaq üçün nə lazımdır?'],
        'courier_requirements' => ['Tələblər', 'list', "18 yaş və şəxsiyyət vəsiqəsi | Qeydiyyatda məlumatlarını təsdiqlə.\nSmartfon və internet | Sifarişləri tətbiqdən qəbul et və idarə et.\nİstədiyin nəqliyyat | Piyada başla və ya şəxsi avtomobilindən istifadə et.", 'başlıq | mətn — nömrələr avtomatik.'],
        'courier_payout_title' => ['Ödənişlər: başlıq', 'text', "Gündəlik qazanc.\nAydın hesablaşma."],
        'courier_payout_text' => ['Ödənişlər: mətn', 'text', 'Tamamlanmış çatdırılmaları və balansını tətbiqdən izlə. Qazancını qeyd etdiyin bank hesabına çıxar.'],
        'courier_payout_points' => ['Ödənişlər: bəndlər', 'list', "Hər sifarişin qiyməti əvvəlcədən görünür\nÇıxarış şərtləri tətbiqdə şəffaf göstərilir\nDəstək komandası 24/7 yanındadır"],
        'courier_today_label' => ['Bugünkü qazanc: başlıq', 'line', 'BUGÜNKÜ QAZANC'],
        'courier_today_amount' => ['Bugünkü qazanc: məbləğ', 'line', '38,50 ₼'],
        'courier_today_note' => ['Bugünkü qazanc: qeyd', 'line', '7 tamamlanmış çatdırılma · nümunə'],
        'courier_today_button' => ['Bugünkü qazanc: düymə', 'line', 'İndi qeydiyyatdan keç'],
        'courier_faq_title' => ['FAQ: başlıq', 'line', 'İlk sifarişdən əvvəl'],
        'courier_faq' => ['FAQ', 'list', implode("\n", [
            'Təcrübə tələb olunur? | Xeyr. Tətbiq sizə hər addımda kömək edəcək.',
            'Öz iş saatlarımı seçə bilərəm? | Bəli. Uyğun sifarişləri istədiyiniz vaxt qəbul edin.',
            'Hansı şəhərlərdə kuryer ola bilərəm? | Bütün Azərbaycan üzrə qeydiyyat açıqdır. Aktiv sifarişlər şəhərə görə dəyişir.',
            'Qazancımı necə alıram? | Təsdiqlənmiş qazancı tətbiqdəki qaydalara uyğun bank hesabınıza çıxara bilərsiniz.',
        ]), 'sual | cavab'],
    ]],

    'pricing' => ['label' => 'Tariflər', 'fields' => [
        'pricing_hero_title' => ['Hero: başlıq', 'text', "Aydın tarif.\nSürprizsiz çatdırılma."],
        'pricing_hero_text' => ['Hero: mətn', 'text', 'Məsafənizə, bağlamanıza və seçdiyiniz nəqliyyata uyğun qiymət.'],
        'pricing_hero_note' => ['Hero: şəhərin yanında qeyd', 'line', '', 'Məs.: «Qiymətlərə ƏDV daxildir». Boş qoysanız göstərilmir.'],
        'pricing_explainer_title' => ['İzah: başlıq', 'line', 'Yekun qiymət necə yaranır?'],
        'pricing_explainer_text' => ['İzah: mətn', 'text', 'Başlanğıc tarif + məsafə + əlavə xidmətlər. İlk 5 kq daxildir; əlavə çəki haqqı seçilmiş nəqliyyatın tutumu daxilində hesablanır.'],
        'pricing_explainer_note' => ['İzah: qeyd', 'text', 'İlk 10 dəqiqə gözləmə pulsuzdur. Planlı 4 saatlıq interval daha sərfəli ola bilər. Şəhərlərarası sifarişlər ayrıca hesablanır.'],
        'pricing_example_km' => ['Nümunə hesablama: km', 'line', '5.5', 'Avtomobil tarifi və «Qapıdan qapıya» xidməti ilə hesablanır.'],
        'pricing_faq_title' => ['FAQ: başlıq', 'line', 'Tariflər haqqında'],
        'pricing_faq' => ['FAQ', 'list', implode("\n", [
            'Qiymət nə vaxt dəyişə bilər? | Ünvan, çəki, nəqliyyat və ya əlavə xidmətlər dəyişəndə qiymət yenidən hesablanır. Təsdiqlənmiş sifarişin qiyməti dəyişmir.',
            'Sığorta qiymətə daxildirmi? | Bəli. 100 ₼-dək bəyan edilmiş dəyər qiymətə daxildir.',
            'Daimi biznes müştərilərinə endirim varmı? | Bəli. Ayda 30 çatdırılmadan başlayaraq biznesinizə özəl tariflər təklif edirik.',
        ]), 'sual | cavab'],
        'pricing_footer_note' => ['FAQ altında qeyd', 'text', 'Yekun qiymət məsafə, çəki, nəqliyyat və əlavə xidmətlərdən asılıdır. Sifarişi təsdiqləməzdən əvvəl bütün xərcləri görəcəksiniz.'],
    ]],

    'contacts' => ['label' => 'Əlaqə', 'fields' => [
        'contacts_hero_eyebrow' => ['Hero: üst yazı', 'line', 'HƏR ZAMAN ƏLAQƏDƏYİK'],
        'contacts_hero_title' => ['Hero: başlıq', 'text', "Sualınız var?\nYazın və ya zəng edin."],
        'contacts_hero_text' => ['Hero: mətn', 'text', 'Dəstək komandası {hours} arası zənglərə cavab verir, mesajlara isə gün ərzində.', '{hours} — «Əlaqə və linklər»dəki iş saatları.'],
        'contacts_teams_title' => ['Komandalar: başlıq', 'line', 'Kimə müraciət edək?'],
        'contacts_support' => ['Müştəri dəstəyi kartı', 'list', 'Müştəri dəstəyi | Sifariş, ödəniş və çatdırılma ilə bağlı suallar.', 'başlıq | mətn — telefon və email «Əlaqə və linklər»dən.'],
        'contacts_business' => ['Biznes kartı', 'list', 'Biznes üçün | Müqavilə, fərdi tarif, API qoşulması və hesab-fakturalar.', 'başlıq | mətn'],
        'contacts_couriers' => ['Kuryerlər kartı', 'list', 'Kuryerlər üçün | Qeydiyyat, qrafik və ödənişlər barədə.', 'başlıq | mətn'],
        'contacts_messengers_title' => ['Messencerlər: başlıq', 'line', 'Messencerlər və sosial şəbəkələr'],
        'contacts_messengers_text' => ['Messencerlər: mətn', 'text', 'Sifariş nömrənizi yazın, operator çat vasitəsilə kömək etsin.'],
        'contacts_app_title' => ['Mobil tətbiq: başlıq', 'line', 'Mobil tətbiq'],
        'contacts_app_text' => ['Mobil tətbiq: mətn', 'text', 'Sifariş verin, kuryeri izləyin, ünvanları yadda saxlayın. Tətbiq mağazalarda yayımlanana qədər bütün imkanlar saytda və {dashboard} mövcuddur.', '{dashboard} — «şəxsi kabinetdə» linki.'],
    ]],

    'legals' => ['label' => 'Hüquqi şəxslər', 'fields' => [
        'legals_hero_eyebrow' => ['Hero: üst yazı', 'line', 'MÜQAVİLƏ · HESAB-FAKTURA · BANK KÖÇÜRMƏSİ'],
        'legals_hero_title' => ['Hero: başlıq', 'text', "Hüquqi şəxslər üçün\nşəffaf sənədləşmə."],
        'legals_hero_text' => ['Hero: mətn', 'text', 'Şirkətiniz adına çatdırılma sifariş edin, bank köçürməsi ilə ödəyin, ay sonunda bütün sənədləri bir yerdə alın.'],
        'legals_new_title' => ['Yeni şirkətlər: başlıq', 'line', 'Yeni şirkətlər üçün'],
        'legals_new_text' => ['Yeni şirkətlər: mətn', 'text', 'Qeydiyyatdan sonra ilk sifarişə promokodla endirim. Promokodu menecerinizdən alın.'],
        'legals_steps_title' => ['Addımlar: başlıq', 'line', 'Necə başlamaq olar?'],
        'legals_steps' => ['Addımlar', 'list', implode("\n", [
            'Biznes hesabı yaradın | Telefonla qeydiyyatdan keçin və hesab növü olaraq «Biznes» seçin.',
            'Müqavilə bağlayın | Rekvizitləri göndərin — elektron müqaviləni 1 iş günü ərzində hazırlayırıq.',
            'Balansı artırın və ya sonradan ödəyin | Bank köçürməsi ilə balansı doldurun; ayda 30+ çatdırılmada sonradan ödəniş mümkündür.',
            'Sifariş verin | Saytdan, komanda üzvlərinin hesablarından və ya API ilə. Hər şey bir hesabda.',
        ]), 'başlıq | mətn — nömrələr avtomatik.'],
        'legals_docs_title' => ['Sənədlər: başlıq', 'line', 'Hesabat sənədləri'],
        'legals_docs' => ['Sənədlər', 'list', implode("\n", [
            'Müqavilə | Xidmət göstərilməsi haqqında elektron müqavilə.',
            'Aylıq hesab-faktura | Hər ayın 1-də kabinetdə: bütün çatdırılmalar bir sənəddə, çap və PDF.',
            'Təhvil-təslim aktı | Ay üzrə göstərilmiş xidmətlərin aktı (sorğu ilə).',
            'Sifarişlər reyestri | Kabinetdən CSV ixracı: marşrut, status, məbləğ, ödəniş üsulu.',
        ]), 'ad | izah'],
        'legals_payment_title' => ['Ödəniş: başlıq', 'line', 'Ödəniş üsulları'],
        'legals_payment' => ['Ödəniş üsulları', 'list', implode("\n", [
            'Bank köçürməsi | Müqavilə əsasında hesab-faktura ilə.',
            'Şirkət balansı | Sifariş verildikdə balansdan avtomatik silinir; qalığı kabinetdə görürsünüz.',
            'Korporativ kart | Hər sifarişi kartla onlayn ödəyin.',
        ]), 'ad | izah'],
    ]],

    'integrations' => ['label' => 'İnteqrasiyalar', 'fields' => [
        'integrations_hero_eyebrow' => ['Hero: üst yazı', 'line', 'SİZİN SİSTEMİNİZLƏ BİR ADDIMDA'],
        'integrations_hero_title' => ['Hero: başlıq', 'text', "Çatdırılmanı\navtomatlaşdırın."],
        'integrations_hero_text' => ['Hero: mətn', 'text', 'Sifarişlər öz sisteminizdən gəlsin, statuslar geri qayıtsın, alıcı SMS ilə izləmə linki alsın.'],
        'integrations_ways_title' => ['Qoşulma üsulları: başlıq', 'line', 'Qoşulma üsulları'],
        'integrations_ways' => ['Qoşulma üsulları', 'list', implode("\n", [
            '{ } | REST API | Sifarişləri, qiyməti və statusları öz saytınızdan, CRM və ya ERP sisteminizdən idarə edin. | API sənədləri | /developers | Mövcuddur',
            '↗ | Sayt və kabinet | Əlavə quraşdırma olmadan: sifariş, izləmə, ünvanlar kitabçası, CSV ixracı, aylıq hesab-faktura. | Sifariş yarat | /order | Mövcuddur',
            '☺ | Komanda hesabları | Operatorlarınızı rolla dəvət edin: sifariş verən, maliyyə, administrator. | Kabinetə keç | /dashboard | Mövcuddur',
            '▤ | Toplu sifariş (CSV) | Çoxlu ünvanı bir dəfəyə yükləyin — menecer faylı sizin üçün qəbul edir. | Menecerə yaz | #lead | Menecer vasitəsilə',
        ]), 'nişan | başlıq | mətn | link yazısı | link | status'],
        'integrations_platforms_title' => ['Platformalar: başlıq', 'line', 'E-ticarət platformaları'],
        'integrations_platforms_text' => ['Platformalar: mətn', 'text', 'Hazır modullar hazırlanır. İndi API ilə və ya bizim komandamızın köməyi ilə qoşulun — platformanızı yazın, prioritet veririk.'],
        'integrations_platforms' => ['Platformalar', 'list', "WooCommerce\nOpenCart\nShopify\nTilda\n1C\nBitrix24", 'Hər sətirdə bir platforma.'],
    ]],
];
