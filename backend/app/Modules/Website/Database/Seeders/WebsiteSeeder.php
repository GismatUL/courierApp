<?php

namespace App\Modules\Website\Database\Seeders;

use App\Modules\Website\Models\City;
use App\Modules\Website\Models\Faq;
use App\Modules\Website\Services\SiteTexts;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Starting content of the website, taken from its copy: Azerbaijan's places by the 14 economic regions,
 * the homepage FAQ, (content/*.json) the industry solutions and legal pages, and the marketing page texts. Idempotent: existing rows are left as edited.
 */
class WebsiteSeeder extends Seeder
{
    private const REGIONS = [
        'Bakı' => ['Bakı'],
        'Abşeron-Xızı' => ['Sumqayıt', 'Xırdalan', 'Abşeron', 'Xızı'],
        'Dağlıq Şirvan' => ['Şamaxı', 'Ağsu', 'İsmayıllı', 'Qobustan'],
        'Gəncə-Daşkəsən' => ['Gəncə', 'Naftalan', 'Daşkəsən', 'Göygöl', 'Goranboy', 'Samux'],
        'Qarabağ' => ['Xankəndi', 'Şuşa', 'Ağcabədi', 'Ağdam', 'Bərdə', 'Füzuli', 'Xocalı', 'Xocavənd', 'Tərtər'],
        'Qazax-Tovuz' => ['Qazax', 'Ağstafa', 'Gədəbəy', 'Şəmkir', 'Tovuz'],
        'Quba-Xaçmaz' => ['Quba', 'Qusar', 'Xaçmaz', 'Siyəzən', 'Şabran'],
        'Lənkəran-Astara' => ['Lənkəran', 'Astara', 'Cəlilabad', 'Lerik', 'Masallı', 'Yardımlı'],
        'Mərkəzi Aran' => ['Mingəçevir', 'Yevlax', 'Ağdaş', 'Göyçay', 'Kürdəmir', 'Ucar', 'Zərdab'],
        'Mil-Muğan' => ['Beyləqan', 'İmişli', 'Saatlı', 'Sabirabad'],
        'Şəki-Zaqatala' => ['Şəki', 'Zaqatala', 'Balakən', 'Qax', 'Qəbələ', 'Oğuz'],
        'Şərqi Zəngəzur' => ['Cəbrayıl', 'Kəlbəcər', 'Laçın', 'Qubadlı', 'Zəngilan'],
        'Şirvan-Salyan' => ['Şirvan', 'Salyan', 'Biləsuvar', 'Hacıqabul', 'Neftçala'],
        'Naxçıvan' => ['Naxçıvan', 'Babək', 'Culfa', 'Kəngərli', 'Ordubad', 'Sədərək', 'Şahbuz', 'Şərur'],
    ];

    /** Quick picks of the Figma city dialog. */
    private const POPULAR = ['Bakı', 'Sumqayıt', 'Xırdalan', 'Gəncə', 'Lənkəran', 'Mingəçevir', 'Naxçıvan', 'Qəbələ', 'Quba', 'Şəki', 'Şamaxı', 'Şirvan'];

    /** [question, mobile wording, answer] */
    private const FAQ = [
        ['Necə sifariş verə bilərəm?', 'Necə sifariş verə bilərəm?', 'Ünvanları daxil edin, nəqliyyat seçin və qiyməti hesablayın. Sifarişi təsdiq etdikdən sonra uyğun kuryer tapacağıq.'],
        ['Çatdırılmanı konkret vaxta sifariş etmək olar?', 'Konkret vaxta sifariş olar?', 'Bəli. «Dəqiq vaxt» rejimində kuryer göstərdiyiniz vaxtda gəlir. «Planlı» rejimində 4 saatlıq interval seçirsiniz — bu, daha ucuzdur.'],
        ['Çatdırılma nə qədər vaxt aparır?', 'Çatdırılma nə qədər vaxt aparır?', 'Ekspress çatdırılma şəhər daxilində 30–60 dəqiqə, şəhərlərarası çatdırılma isə məsafədən asılı olaraq həmin gün ərzində həyata keçirilir.'],
        ['Qiymət necə hesablanır?', 'Qiymət necə hesablanır?', 'Yekun qiymət məsafə, nəqliyyat növü, çəki, əlavə ünvanların sayı, gözləmə vaxtı və əlavə xidmətlərdən asılıdır.'],
        ['Biznes üçün müqavilə bağlamaq mümkündür?', 'Biznes müqaviləsi mümkündür?', 'Bəli. Ayda 30+ çatdırılma üçün xüsusi tariflər, şəxsi menecer, post-ödəniş və hesab-faktura ilə iş təklif edirik.'],
        ['Hansı ödəniş üsulları var?', 'Necə ödəyə bilərəm?', 'Nağd, bank kartı və şirkətlər üçün bank köçürməsi (müqavilə əsasında).'],
        ['Hansı şəhərlərdə işləyirsiniz?', 'Hansı şəhərlərdə işləyirsiniz?', 'Bakı, Sumqayıt, Gəncə, Mingəçevir, Lənkəran, Şəki və Azərbaycanın digər şəhərlərində.'],
        ['Bağlamam sığortalanırmı?', 'Bağlamam sığortalanırmı?', 'Elan olunmuş dəyər çərçivəsində tam kompensasiya ödəyirik. Sığorta sifariş zamanı avtomatik aktivləşir.'],
    ];

    public function run(): void
    {
        $position = 0;

        foreach (self::REGIONS as $region => $places) {
            foreach ($places as $name) {
                City::firstOrCreate(['name' => $name], [
                    'region' => $region,
                    'is_popular' => in_array($name, self::POPULAR, true),
                    'position' => ++$position,
                ]);
            }
        }

        $this->seedFaq();
        (new SiteContentSeeder)->run();
        // Also run from migrations; the texts table may not exist yet at that point.
        if (Schema::hasTable('site_texts')) {
            app(SiteTexts::class)->seedDefaults();
        }
    }

    private function seedFaq(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        foreach (self::FAQ as $i => [$question, $short, $answer]) {
            Faq::create(['question' => $question, 'question_short' => $short, 'answer' => $answer, 'position' => $i + 1]);
        }

        // The mobile frame shortens only the first answer.
        Faq::where('position', 1)->update(['answer_short' => 'Ünvanları daxil edin, nəqliyyat seçin və qiyməti hesablayın.']);
    }
}
