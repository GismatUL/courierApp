<?php

namespace Tests\Feature\Website;

use App\Modules\Access\Models\User;
use App\Modules\Website\Livewire\SiteTextsPage;
use App\Modules\Website\Models\SiteText;
use App\Modules\Website\Services\SiteTexts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteTextsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_migration_writes_every_default(): void
    {
        $fields = app(SiteTexts::class)->fields();

        $this->assertSame(count($fields), SiteText::count());
        $this->assertSame($fields['home_hero_badge'][2], SiteText::where('key', 'home_hero_badge')->value('value'));
    }

    public function test_api_returns_strings_and_list_rows(): void
    {
        $this->getJson('/api/v1/texts')
            ->assertOk()
            ->assertJsonPath('data.home_stat_value', '50 000+')
            ->assertJsonPath('data.home_hero_title', "Sevgi ilə\nçatdırırıq.")
            ->assertJsonPath('data.home_benefits.0', ['money', 'Ədalətli qiymət', 'Yalnız məsafə, çəki və seçdiyiniz xidmət üçün ödəyin. Gizli ödəniş yoxdur.'])
            ->assertJsonPath('data.business_tiers.1.4', '+')
            ->assertJsonPath('data.pricing_hero_note', '');
    }

    public function test_a_key_without_a_row_uses_its_default_and_seeding_keeps_edits(): void
    {
        SiteText::where('key', 'home_stat_value')->delete();
        SiteText::where('key', 'home_stat_label')->update(['value' => 'sifariş / ay']);
        app(SiteTexts::class)->save([]); // drops the cache

        $this->getJson('/api/v1/texts')->assertJsonPath('data.home_stat_value', '50 000+')->assertJsonPath('data.home_stat_label', 'sifariş / ay');

        app(SiteTexts::class)->seedDefaults();
        $this->assertSame('sifariş / ay', SiteText::where('key', 'home_stat_label')->value('value'));
        $this->assertSame('50 000+', SiteText::where('key', 'home_stat_value')->value('value'));
    }

    public function test_page_needs_the_content_read_permission(): void
    {
        $this->get('/admin/website/texts')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get('/admin/website/texts')->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['website_content_read'])->create());
        $this->get('/admin/website/texts')->assertOk()->assertSee('Səhifə mətnləri')->assertSee('KURYER.NET');
    }

    public function test_admin_edits_a_group_and_the_api_follows(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(SiteTextsPage::class)
            ->call('show', 'business')
            ->assertSet('group', 'business')
            ->set('values.business_cases', "Real brend | 30% | Qənaət | Mətn  \r\n\r\nİkinci | 2× | Artım | Mətn 2")
            ->set('values.business_cases_note', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->getJson('/api/v1/texts')
            ->assertJsonPath('data.business_cases', [['Real brend', '30%', 'Qənaət', 'Mətn'], ['İkinci', '2×', 'Artım', 'Mətn 2']])
            ->assertJsonPath('data.business_cases_note', '');

        Livewire::test(SiteTextsPage::class)
            ->call('show', 'business')
            ->call('restore', 'business_cases_note')
            ->call('save');

        $this->getJson('/api/v1/texts')->assertJsonPath('data.business_cases_note', 'Nümunə müştəri hekayələri · təqdimat məqsədli göstəricilər');
    }

    public function test_too_long_text_is_refused_and_readers_cannot_save(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(SiteTextsPage::class)
            ->set('values.home_hero_badge', str_repeat('a', 301))
            ->call('save')
            ->assertHasErrors(['values.home_hero_badge']);

        $this->actingAs(User::factory()->withPermissions(['website_content_read'])->create());
        Livewire::test(SiteTextsPage::class)
            ->set('values.home_hero_badge', 'Yeni')
            ->call('save')
            ->assertForbidden();
    }
}
