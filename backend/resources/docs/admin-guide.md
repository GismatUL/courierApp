# Admin panel bələdçisi

Bu bələdçi Kuryer.net admin panelində məlumatların necə əlavə edildiyini və hər bölmənin nə üçün olduğunu izah edir. Panelin özündə **Bələdçi** menyusundan (sol menyunun ən aşağısı) açılır; mətn `backend/resources/docs/admin-guide.md` faylındadır.

## Panelə giriş və ümumi qaydalar

**Giriş.** `/admin/login` ünvanında email və şifrə ilə daxil olun. Şifrəni dəyişmək üçün sağ yuxarıdakı profil menyusu › **Şifrəni Dəyiş**. Çıxış da həmin menyudadır.

**Menyu.** Sol menyu iki hissədən ibarətdir:

- **Kuryer.net sayt** — saytdan gələn sifarişlər, sayt müştəriləri, qiymətlər və saytın mətnləri.
- **Kuryer CRM** — paketlər, kuryerlər, partnyorlar (merçantlar), maliyyə, işçilər və tənzimləmələr.

Menyunu `☰` düyməsi ilə yığıb yalnız ikonlara endirmək olar; seçim yadda qalır. Sağ yuxarıda dil (AZ / EN / RU / TR) seçilir.

**İcazələr.** Hər kəs yalnız rolunun icazə verdiyi bölmələri görür. Menyuda bölmə yoxdursa, ya da «Əlavə et», «Redaktə», «Sil» düymələri görünmürsə, bu xəta deyil — rolunuza həmin icazə verilməyib. İcazələri **İstifadəçilər və Rollar** bölməsində Super Admin dəyişir.

**Boz (aktiv olmayan) menyu bəndləri** hələ hazır olmayan bölmələrdir; üzərinə gəldikdə «Tezliklə» yazılır. Hazırda bunlardır: Kuryer Paneli › Sifarişlər, İdarəetmə › Xəritə və Xəritə Yüklə, İstifadəçilər və Rollar › Müştəri, Hesabatlar bölməsinin bəndləri və Tənzimləmələr › Aktiv Gündəliklər.

**Hər siyahı səhifəsi eyni cür işləyir:**

1. Yuxarıda axtarış və filtrlər var; **Sıfırla** filtrləri təmizləyir. Filtrlər ünvan sətrində saxlanır, ona görə linki başqasına göndərmək olar.
2. Yeni qeyd **Əlavə et** (və ya `+`) düyməsi ilə açılan pəncərədə və ya ayrıca səhifədə doldurulur.
3. Məcburi xanalar boş qalarsa, saxlanmır və xananın altında qırmızı izah çıxır.
4. Uğurlu əməliyyatdan sonra sağ aşağıda yaşıl bildiriş görünür, xəta olarsa qırmızı.
5. Silmə həmişə təsdiq istəyir. Başqa qeydlərin istifadə etdiyi qeydi silmək əvəzinə **Status: Passiv** etmək daha təhlükəsizdir — passiv qeyd yeni seçimlərdə görünmür, köhnə məlumatlar isə toxunulmaz qalır.

**Telefon formatı** bütün formalarda `994XXXXXXXXX`-dir (məs. `994501234567`). **Vaxtlar** Bakı vaxtı ilə daxil edilir.

## Haradan başlamalı: ilk quraşdırma ardıcıllığı

Bəzi məlumatlar digərlərindən asılıdır (məsələn, kuryer filiala bağlanır, paket zona və paket növü tələb edir). Sistemi sıfırdan doldurarkən bu ardıcıllıqla gedin:

| # | Bölmə | Niyə əvvəlcə |
|---|---|---|
| 1 | Tənzimləmələr › Ümumi, Valyuta | Şirkətin adı, valyuta, izləmə kodu prefiksi bütün sənədlərdə istifadə olunur |
| 2 | İstifadəçilər və Rollar › Rollar, Şöbələr, Vəzifələr | İşçi əlavə etməzdən əvvəl rol lazımdır |
| 3 | İdarəetmə › Filiallar | Kuryer, zona və partnyor filiala bağlanır |
| 4 | İdarəetmə › Paket Növləri | Zonanın tarif cədvəli paket növlərindən qurulur |
| 5 | İdarəetmə › Zona (və hər zonanın tarif cədvəli) | Paket yaradarkən qiymət buradan hesablanır |
| 6 | İdarəetmə › Qutular, Geri Qaytarma səbəbləri | Anbar və qaytarma əməliyyatları üçün |
| 7 | Partnyor İdarəetməsi › Partnyor növləri, Partnyorlar | Paket partnyorun adına yaradılır |
| 8 | İdarəetmə › Kuryer, İstifadəçilər | Paketləri və sifarişləri kuryerə təyin etmək üçün |
| 9 | Hesablar › Hesablar | Gəlir, xərc və maaş ödənişləri hesab tələb edir |
| 10 | Qiymətlər › Ümumi tariflər, Qiymət zonaları | Saytdakı kalkulyatorun qiymətləri |
| 11 | Sayt məzmunu | Saytın mətnləri, şəhərlər, FAQ, əlaqə |

---

## Kuryer.net sayt

Bu hissə kuryer.net saytını idarə edir: saytda verilən sifarişlər, saytda qeydiyyatdan keçmiş müştərilər, kalkulyatorun qiymətləri və saytdakı bütün mətnlər.

## Sayt sifarişləri

Müştərilərin kuryer.net saytında (və ya tətbiqdə) verdiyi sifarişlər. Bu siyahıya sifariş əl ilə əlavə edilmir — sifarişi müştəri saytda yaradır, operator isə onu icra edir.

**Statuslar və icazə verilən keçidlər:**

| Status | Mənası | Növbəti addım |
|---|---|---|
| Kuryer axtarılır | Sifariş verilib, kuryer yoxdur | Kuryer təyin et, və ya ləğv et |
| Kuryer təyin edildi | Kuryer götürmə ünvanına gedir | Götürüldü, növbəyə qaytar, və ya ləğv et |
| Yoldadır | Bağlama kuryerdədir | Çatdırıldı, və ya ləğv et |
| Çatdırılıb | Tamamlanıb | — |
| Ləğv edilib | Bağlanıb | — |

**Sifarişi icra etmək** (sifarişin üzərinə klikləyin):

1. **Kuryer təyin et** — siyahıdan aktiv kuryeri seçin və təsdiqləyin. Bu yalnız «Kuryer axtarılır» statusunda mümkündür.
2. Lazım olsa **Növbəyə qaytar** ilə kuryeri götürün (qeyd yazmaq olar); sifariş yenidən «Kuryer axtarılır» olur.
3. Kuryer bağlamanı götürəndə **Götürüldü** — status «Yoldadır» olur.
4. Təhvil zamanı **Çatdırıldı** — istəyə görə «Təhvil alan» şəxsin adını və təhvil fotosunu (JPG, PNG, WEBP, 5 MB-a qədər) əlavə edin. Foto sonra sifariş səhifəsindən açılır.
5. **Ləğv et** səbəb tələb edir; səbəb sifarişin tarixçəsində qalır. Müştəri özü yalnız bağlama kuryerə verilənə qədər ləğv edə bilər.

Sifariş səhifəsində marşrut, ünvanlar, qiymətin tərkibi, istifadə olunan promokod, müştərinin qiyməti və bütün status tarixçəsi görünür.

## Müştərilər və müraciətlər

**Müştəri hesabları** — saytda qeydiyyatdan keçmiş fərdi və biznes hesablar. Hesabın məlumatlarını (ad, ünvanlar, üzvlər) müştəri özü saytda dəyişir; admin burada:

- növə, statusa görə süzür və ad, telefon, email ilə axtarır;
- hesabı **aktiv / deaktiv** edir — deaktiv edilən hesab növbəti sorğuda saytdan çıxarılır;
- **Balans** düyməsi ilə fərdi hesabın balansını düzəldir: müsbət məbləğ balansı artırır (məs. bank köçürməsi ilə ödəniş), mənfi məbləğ azaldır. Səbəb məcburidir, balans sıfırdan aşağı düşə bilməz;
- biznes hesabını **partnyora bağlayır** — bundan sonra həmin biznesin sifarişləri seçilmiş partnyorun hesabına yazılır. Boş seçim əlaqəni silir.

**Biznes müraciətləri** — saytdakı «Biznes üçün» formasından gələn müraciətlər (ad, şirkət, telefon, aylıq çatdırılma sayı). **Kuryer müraciətləri** — «Kuryer ol» formasından gələnlər. Hər ikisində iş qaydası eynidir: müraciəti açın, əlaqə saxlayın, statusu dəyişin və qeyd yazın.

| Status | Nə vaxt |
|---|---|
| Yeni | Saytdan təzə gəlib |
| Əlaqə saxlanıldı | Zəng edilib, danışıq gedir |
| Qəbul edildi | Müqavilə bağlanıb / kuryer işə götürülüb |
| İmtina edildi | Uyğun gəlmir |

Qəbul edilən kuryer müraciəti avtomatik kuryer yaratmır — kuryeri **İdarəetmə › Kuryer** bölməsində əlavə edin.

## Qiymətlər: Ümumi tariflər

Saytdakı kalkulyatorun əsas qiymətləri. Hər nəqliyyat növü üçün bir sətir var: **Piyada, Moto, Avtomobil, Yük maşını**. Yeni nəqliyyat növü əlavə edilmir, mövcudlar redaktə olunur. Hələ heç bir qiymət zonası çəkilməyibsə, sayt qiyməti birbaşa bu tariflərlə hesablayır.

| Xana | Mənası |
|---|---|
| Başlanğıc tarif | Hər sifarişin minimal qiyməti |
| Hər km | Hər kilometr üçün |
| Hər əlavə ünvan | İkinci və sonrakı çatdırılma ünvanlarının hər biri üçün |
| Gözləmə (dəq) | Kuryerin gözlədiyi hər dəqiqə üçün |
| Pulsuz çəki | Bu çəkiyə qədər çəkiyə görə pul alınmır |
| Hər əlavə kq | Pulsuz çəkidən artıq hər kq üçün |
| Maksimum çəki | Bu nəqliyyatla daşınan ən ağır yük; pulsuz çəkidən az ola bilməz |

**Status: Passiv** edilən nəqliyyat saytda təklif olunmur.

Eyni səhifədə daha iki blok var:

- **Əlavə xidmətlər** — saytdakı ödənişli əlavələr (adı, qiyməti, aktiv / passiv). Yalnız redaktə olunur.
- **Qaydalar** — bütün sifarişlərə aid dəyərlər:
  - *Planlı çatdırılma endirimi, %* — müştəri çatdırılmanı əvvəlcədən planlaşdıranda tətbiq olunan endirim;
  - *Sığortaya daxil olan dəyər, ₼* — bu məbləğə qədər bəyan edilmiş dəyər pulsuz sığortalanır;
  - *Əlavə sığorta, dəyərin %-i* — ondan artıq hissə üçün faiz;
  - *Yol əmsalı* — iki nöqtə arasındakı düz xətt məsafəsi bu ədədə vurulur (yollar düz xəttdən uzundur; adətən 1.2–1.4).

## Qiymətlər: Qiymət zonaları

Zonalar xəritədə çəkilmiş ərazilərdir; hər zonanın öz tarifləri olur. Sifarişin götürmə nöqtəsi hansı zonaya düşürsə, qiymət o zonanın tarifi ilə hesablanır. Zonalar üst-üstə düşərsə, **səviyyəsi (level) daha yüksək olan** qalib gəlir — məsələn, Bakı üçün səviyyə 1, mərkəz üçün səviyyə 2.

**Yeni zona əlavə etmək:**

1. **Qiymət zonaları** › **Əlavə et**. Ad, səviyyə və xəritədəki rəngi yazın, **Yadda saxla**. Zonanın öz səhifəsi açılır.
2. Xəritədə zonanın ərazisini çəkin. Digər zonalar xəritədə rəngləri ilə göstərilir ki, sərhədləri uyğunlaşdırasınız.
3. Aşağıdakı cədvəldə hər nəqliyyat növünü açın (keçid düyməsi) və qiymətlərini yazın. Sahələr «Ümumi tariflər» ilə eynidir, üstəlik **Daxil olan km** — başlanğıc tarifə daxil olan məsafə. Tez başlamaq üçün **Ümumi tarifləri köçür** düyməsi bütün sətirləri ümumi tariflərlə doldurur; sonra yalnız fərqli olanları dəyişin.
4. **Yadda saxla**.

Qaydalar: aktiv zonanın xəritədə ərazisi olmalıdır və ən azı bir nəqliyyat növü açıq olmalıdır. Bağlanan nəqliyyatın qiymətləri silinmir — yenidən açanda geri gəlir. Zonanı müvəqqəti dayandırmaq üçün silmək əvəzinə **Status: Passiv** edin.

## Qiymətlər: Promokodlar

Saytda sifariş verərkən daxil edilən endirim kodları.

| Xana | Mənası |
|---|---|
| Kod | Yalnız latın hərfləri, rəqəmlər, `-` və `_`; avtomatik BÖYÜK hərfə çevrilir |
| Növ | Faiz (%) və ya sabit məbləğ (₼) |
| Endirim | Faiz üçün 100-ə qədər |
| Minimum sifariş | Kodun işləməsi üçün sifarişin minimal məbləği (0 = limitsiz) |
| Ümumi limit | Kod cəmi neçə dəfə istifadə oluna bilər (boş = limitsiz) |
| Müştəri limiti | Bir müştəri neçə dəfə istifadə edə bilər (boş = limitsiz) |
| Başlama / Bitmə | Kodun etibarlı olduğu dövr (Bakı vaxtı); bitmə başlamadan sonra olmalıdır |
| Status | Passiv kod qəbul edilmir |

## Hesab-fakturalar

Biznes hesablarının aylıq hesab-fakturaları (sifarişlərin aylıq çıxarışı). Fakturalar hər ayın 1-də avtomatik yaradılır; lazım olsa, bu səhifədən istənilən ay üçün əl ilə də yaratmaq olar. Siyahıda biznesə görə axtarış və fakturaya baxış var.

## Sayt məzmunu

Saytdakı mətnlər kod dəyişmədən buradan idarə olunur. Dəyişikliklər saytda **5 dəqiqə ərzində** görünür.

**Səhifə mətnləri.** Yuxarıdakı tablardan saytın səhifəsini seçin (Ana səhifə və s.), xanalardakı mətnləri dəyişin və **Yadda saxla**. Hər xananın yanında **Bərpa et** düyməsi orijinal mətni geri qaytarır (yadda saxladıqdan sonra tətbiq olunur). Boş qalan xana saytda göstərilmir.

**Şəhərlər.** Saytın «Hər yerdə» bölməsindəki şəhərlər.

| Xana | Mənası |
|---|---|
| Ad, Region | Məcburi; ad təkrarlanmamalıdır |
| Populyar | Seçilsə, şəhər əsas siyahıda göstərilir |
| Sıra | Kiçik rəqəm əvvəl gəlir |
| Çatdırılma müddəti | Məs. «1–2 gün» |
| Müddət haqqında qeyd, Nəqliyyat | Şəhər səhifəsində göstərilən əlavə məlumat |

**FAQ.** Sual və cavab məcburidir. *Qısa sual* və *Qısa cavab* kiçik bloklarda (məs. ana səhifədə) uzun mətn əvəzinə göstərilir; boş qalarsa, uzun variant istifadə olunur. *Sıra* sualların ardıcıllığını təyin edir.

**Həllər.** Saytdakı sahələr üzrə xidmət səhifələri (Onlayn mağazalar, Restoranlar və s.).

- **URL** — səhifənin ünvanı: kiçik latın hərfləri, rəqəmlər və `-` (məs. `onlayn-magazalar`). Sonradan dəyişmək köhnə linkləri qırır.
- **İkon, Başlıq, Qısa təsvir, Giriş mətni, Nəqliyyat** — məcburidir.
- **Üstünlüklər** — hər sətirdə bir üstünlük, `Başlıq | mətn` şəklində. Məsələn:

  ```
  Qapıda ödəniş | Kuryer alıcıdan nağd pulu toplayır
  Sınaq və geri qaytarma | Alıcı məhsulu yerində yoxlayır
  ```

- **Əlavə xidmətlər** — hər sətirdə bir xidmət.
- **Biznes üçün** — seçilsə, həll biznes səhifəsində də göstərilir.

**Hüquqi səhifələr.** Məxfilik siyasəti, istifadə şərtləri və s. Bu səhifələr əlavə edilmir və silinmir, yalnız redaktə olunur. Hər səhifədə başlıq, giriş, yenilənmə tarixi və bölmələr var. Bölmə əlavə etmək üçün **Bölmə əlavə et**; hər bölmənin *lövbəri* (ünvandakı `#` hissəsi; kiçik latın hərfləri, rəqəmlər və `-`, təkrarlanmamalı), başlığı və mətni olur. Hüquqi mətni dəyişəndə yenilənmə tarixini də dəyişin.

**Əlaqə və linklər.** Şirkətin adı (məcburi), VÖEN, biznes email, iş saatları və xarici linklər: App Store, Google Play, Telegram, WhatsApp, Instagram, Facebook, TikTok. Linklər `https://` ilə başlamalıdır; boş qalan link saytda gizlənir. Əsas telefon, email və ünvan isə **Tənzimləmələr › Ümumi** bölməsindən götürülür — onları orada dəyişin.

---

## Kuryer CRM

Bu hissə partnyorların (merçantların) paketlərini, kuryerləri, anbarı, maliyyəni və işçiləri idarə edir.

## Paketlər

**Paketlər** siyahısı bütün paketləri izləmə kodu, partnyor, müştəri, zona və status ilə göstərir. Buradan:

- **İxrac** — süzülmüş siyahını Excel faylına yükləyir;
- **Etiketlər** — seçilmiş paketlər üçün çap etiketləri;
- paketin üzərinə klik — paket səhifəsi: bütün məlumatlar, status tarixçəsi və statusu dəyişən əməliyyatlar (kuryerə təyin, anbara qəbul, çatdırılma, qaytarma və s.).

**Yeni paket (Paketlər › Əlavə et):**

1. **Partnyor** seçin. Partnyorun əsas mağazası avtomatik seçilir; lazım olsa başqasını seçin. Götürmə ünvanı mağazadan gəlir.
2. Lazım olsa **Götürən kuryer** və partnyorun öz faktura nömrəsini yazın.
3. **Alıcı**: ad, telefon, ünvan (xəritədən nöqtə seçmək koordinatları doldurur).
4. **Zona, Paket növü, Tarif** (Təcili, Gün ərzində, Regular, Ekspress) — sağdakı **Qiymət Detalları** paneli dərhal qiyməti göstərir. Qiymət görünmürsə, həmin zonada bu paket növü və tarif üçün qiymət yazılmayıb (bax: İdarəetmə › Zona).
5. **Say, Çəki**, **Nağd toplama** (kuryerin alıcıdan alacağı məhsul pulu; yoxdursa 0), **Gediş-dönüş**, **Kövrək / maye**, **Prioritet**, **Qeyd**.
6. **Yadda saxla** — paket «Gözləmədə» statusu ilə yaranır və izləmə kodu bildirişdə göstərilir.

Paketi yalnız **«Gözləmədə»** statusunda redaktə etmək olar. Sonrakı statuslarda dəyişikliklər paket səhifəsindəki əməliyyatlarla aparılır.

**Çoxlu paket (İdxal).** Paketlər səhifəsində **İdxal** › **Şablonu yüklə** düyməsi ilə Excel şablonunu endirin, sütunları doldurun və faylı geri yükləyin. Sistem hər sətri yoxlayır və xətalı sətirləri sətir nömrəsi ilə göstərir — onları düzəldib yenidən yükləyin.

## Kuryer Paneli

Anbar və kuryer işinin gündəlik ekranları. Hər tab paketləri statusa görə qruplaşdırır; hamısında izləmə kodu, kuryer, status və tarix ilə süzmək və Excel ixracı var.

| Tab | Nə göstərir |
|---|---|
| Paketlər | Yeni paketlər və götürülməsi kuryerə tapşırılanlar |
| Qutular | Anbardakı rəflər/qutular və içindəki paketlər |
| Kuryerdədir | Çatdırılmaq üçün kuryerə verilənlər |
| Çatdırıldı | Tam və qismən çatdırılanlar (çatdırılma tarixinə görə) |
| Qaytarıldı | Geri qaytarılma mərhələsində olanlar |
| İtirilmiş | İtirilmiş kimi qeyd olunanlar |
| Anbar | Anbara və ya filiala qəbul edilənlər |
| Kuryer Sənədi | Hər kuryer üçün gündəlik təhvil sənədi (çap üçün) |
| Hesabatlar | Kuryer panelinin statistikası |

## Partnyor İdarəetməsi

**Partnyorlar** — paket göndərən bizneslər (merçantlar).

**Yeni partnyor (Partnyorlar › Əlavə et):**

| Xana | Qeyd |
|---|---|
| Biznes adı | Məcburi; bütün siyahılarda və fakturalarda görünür |
| Növ | «Partnyor növləri»ndən |
| Filiallar | Məcburi, ən azı bir filial |
| Əlaqə şəxsi, Email, Telefon, Şifrə | Partnyorun öz kabinetinə girişi üçün; şifrə ən azı 10 simvol |
| Açılış balansı | **Yalnız yaradılarkən** yazılır; sonradan balans yalnız əməliyyatlarla dəyişir |
| ƏDV, Geri qaytarma haqqı (%) | Faizlə |
| Nağd toplama haqqı (%) | Şəhər daxili, Ətraf, Şəhərkənarı üçün ayrıca |
| Ödəmə müddəti (gün) | Partnyora ödənişin neçə gündən bir edildiyi |
| Pul kisəsi, OTP | Kabinet funksiyaları |
| Sənədlər | Şəxsiyyət vəsiqəsi və müqavilə (PDF/JPG/PNG, 5 MB), loqo (2 MB) |

Partnyorun səhifəsində (siyahıda adına klikləyin) tablar var:

- **Şirkət Məlumatı** — əsas məlumatlar və göstəricilər;
- **Çatdırılma Ödənişi** — bu partnyor üçün xüsusi qiymətlər: zona, paket növü, xidmət növü, müddətlər və qiymət. Burada yazılmayan kombinasiyalar üçün zonanın ümumi tarif cədvəli işləyir;
- **Filiallar** — partnyorun götürmə nöqtələri (mağazaları); biri «əsas» olur və paket yaradarkən avtomatik seçilir;
- **Ödəniş Hesabı** — partnyora pul köçürülən hesablar;
- **Faktura** — partnyorun hesab-fakturaları.

**Partnyor növləri** — partnyorları qruplaşdırmaq üçün sadə siyahı (məs. Onlayn mağaza, Restoran).

## İdarəetmə

**Filiallar.** Ad, ünvan və koordinatlar (enlik/uzunluq) məcburidir; telefon və əlaqədar işçi istəyə görə.

**Kuryer.** **Kuryer › Əlavə et** iki hissədən ibarətdir:

- *Giriş hesabı*: ad, email, telefon (`994XXXXXXXXX`), şifrə (ən azı 10 simvol; redaktədə boş qalsa dəyişmir), status. Kuryer bu məlumatlarla tətbiqə daxil olur.
- *Profil*: filial (məcburi), kuryer növü, nəqliyyat növü və nömrəsi, VÖEN (10 rəqəm), minimum paket sayları, çatdırılma / yığma / geri qaytarma haqları, bonus növü, maaş, iş günü, açılış balansı (yalnız yaradılarkən), ünvan (ünvan yazılıbsa koordinatlar da lazımdır), şəkil və sürücülük vəsiqəsi.

**Zona.** CRM-in çatdırılma zonaları (sayt kalkulyatorunun «Qiymət zonaları» ilə qarışdırmayın). Ad, filial, qeyd və status yazın. Sonra zonanın **Tarif cədvəli** düyməsinə basın: hər **paket növü × tarif** (Təcili, Gün ərzində, Regular, Ekspress) üçün götürülmə müddəti, çatdırılma müddəti və qiymət yazın. **Qiyməti boş qalan xana təklif olunmur** — həmin kombinasiya ilə paket yaratmaq mümkün olmayacaq. Müddət yazılıbsa, qiymət də yazılmalıdır.

**Paket Növləri.** Ad, minimal və maksimal çəki (kq), təsvir. Aktiv növlərin çəki aralıqları üst-üstə düşməməlidir: `0–0.5` və `0.5–10` olar, `0–1` və `0.5–10` olmaz. Maksimal çəki boş qalarsa, aralıq yuxarıdan açıqdır (məs. «30 kq-dan çox»).

**Qutular.** Anbardakı rəf və qutular. Hər qutunun etiketini çap edib rəfə yapışdırmaq olar; anbara qəbul olunan paketlər qutulara yerləşdirilir.

**Geri Qaytarma səbəbləri.** Kuryerin paketi çatdıra bilməyəndə seçdiyi səbəblər (məs. «Alıcı cavab vermir»).

## Hesablar (maliyyə)

**Hesablar.** Pulun saxlandığı yerlər: kassa (nağd), bank, POS, kart. Növ, ödəniş üsulu, hesab sahibi yazılır; bank / POS / kart üçün hesab nömrəsi, bank üçün bankın adı məcburidir. Açılış balansı **yalnız yaradılarkən** yazılır — sonra balans yalnız gəlir, xərc və köçürmələrlə dəyişir.

**Gəlir və Xərc.** Hər qeyd üçün **Hesab başlığı** seçin; başlıq hansı əlavə xanaların lazım olduğunu müəyyən edir:

- «Kuryerdən alındı» — kuryer və onun hansı balansından alındığı məcburidir;
- «Partnyordan alındı» / «Partnyora ödəniş» — partnyor məcburidir.

Sonra tarix, məbləğ, hansı hesaba (gəlir) və ya hansı hesabdan (xərc) seçin; lazım olsa izləmə kodu ilə paketi bağlayın və qeyd yazın. Yadda saxlanılan qeyddə **yalnız başlıq, tarix, qeyd və qəbz dəyişir** — məbləğ və hesab dəyişmir. Səhv məbləğ üçün qeydi silib yenisini yaradın.

**Bank Əməliyyatları.** Bütün hesablar üzrə hərəkətlərin çıxarışı; tarix və hesaba görə süzülür və Excel-ə ixrac olunur.

## İstifadəçilər və Rollar

Bu bölmədə doldurma ardıcıllığı: **Rollar → Şöbələr → Vəzifələr → İstifadəçilər**.

- **Rollar** — icazə dəstləri (məs. Operator, Anbar, Mühasib). Rol yaradarkən icazə matrisində hər bölmə üçün baxmaq / yaratmaq / redaktə / silmə icazələrini seçin. Rolun icazələri dəyişəndə həmin roldakı bütün istifadəçilərə tətbiq olunur.
- **Şöbələr**, **Vəzifələr** — işçilərin təşkilati quruluşu üçün sadə siyahılar.
- **İstifadəçilər** — panelə girən işçilər. Ad, email, telefon, şifrə, rol, şöbə, vəzifə, filial və maaş yazılır. **İcazələr** düyməsi ilə bir istifadəçiyə rolundan əlavə və ya fərqli icazə vermək olar.

## Maaş Cədvəli

1. **Əmək haqqı yaradın** › **Avtomatik** — ayı seçin; sistem həmin ay üçün maaşı təyin olunmuş bütün işçilərə maaş yaradır (artıq olanlar təkrarlanmır). Kuryerlərin bonusu da hesablanır.
2. Bir nəfər üçün **Əl ilə** əlavə etmək və ya ödənilməmiş maaşı redaktə etmək olar.
3. **Əməkhaqqı** səhifəsində yaradılmış maaşı ödəyin: işçini, ayı, tarixi, məbləği və hansı hesabdan ödəndiyini seçin. Ödəniş həmin hesabın balansından çıxılır; maaşı hissə-hissə ödəmək də olar.

Ödənişi olan maaş silinmir.

## Tənzimləmələr

**Ümumi.** Tətbiq adı, telefon, email, ünvan (saytın əlaqə məlumatları da buradan gəlir), vergi faizi, valyuta, **izləmə kodu prefiksi** (1–5 böyük latın hərfi, məs. `KN`), faktura prefiksi, copyright, əsas rənglər və loqolar (PNG/JPG/WEBP, 2 MB; favicon PNG/ICO).

**Google Xəritə.** Admin paneldə və saytda xəritə və ünvan axtarışı üçün Google Maps brauzer açarı.

**Valyuta.** Sistemdə istifadə olunan valyutalar; «Ümumi» səhifəsində yalnız aktiv valyutalar seçilə bilər.

---

## Tez-tez rast gəlinən problemlər

| Problem | Səbəb və həll |
|---|---|
| Menyuda bölmə görünmür | Rolunuzda icazə yoxdur — Super Admin-ə müraciət edin |
| Paket yaradarkən qiymət göstərilmir | Seçilmiş zonanın tarif cədvəlində bu paket növü və tarif üçün qiymət yazılmayıb |
| Paket növü saxlanmır: «üst-üstə düşür» | Çəki aralığı başqa aktiv növlə kəsişir — aralıqları düzəldin |
| Saytda yeni mətn görünmür | 5 dəqiqə gözləyin; yadda saxladığınızdan əmin olun |
| Qiymət zonası saxlanmır | Aktiv zonanın xəritədə ərazisi və ən azı bir açıq nəqliyyatı olmalıdır |
| Paketi redaktə etmək olmur | Yalnız «Gözləmədə» statusunda olan paket redaktə olunur |
| Açılış balansını dəyişmək olmur | Açılış balansı yalnız yaradılarkən yazılır; sonra gəlir/xərc qeydi ilə düzəldin |
| Telefon qəbul edilmir | Format `994XXXXXXXXX` olmalıdır |
| Qeydi silmək olmur | Ona bağlı məlumat var — silmək əvəzinə passiv edin |
