<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Settings\Services\Settings;
use App\Modules\Website\Services\SiteContacts;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Company details and outside links of the website (GET /api/v1/site). */
#[Title('Əlaqə və linklər')]
class SiteContactsPage extends Component
{
    use HasAbilities, Toasts;

    /** @var array<string, ?string> */
    public array $values = [];

    protected function abilities(): array
    {
        return ['update' => 'website_content_update'];
    }

    public function mount(SiteContacts $contacts): void
    {
        $this->values = array_map(fn ($v) => (string) $v, $contacts->values());
    }

    protected function rules(): array
    {
        $url = ['nullable', 'url:https', 'max:255'];

        return [
            'values.site_business_email' => ['nullable', 'email', 'max:255'],
            'values.site_hours' => ['nullable', 'string', 'max:60'],
            'values.site_company' => ['required', 'string', 'max:150'],
            'values.site_tax_id' => ['nullable', 'string', 'max:40'],
            ...array_combine(array_map(fn ($l) => "values.site_{$l}_url", SiteContacts::LINKS), array_fill(0, count(SiteContacts::LINKS), $url)),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'values.site_business_email' => 'Biznes email', 'values.site_hours' => 'İş saatları',
            'values.site_company' => 'Şirkətin adı', 'values.site_tax_id' => 'VÖEN',
            'values.site_app_store_url' => 'App Store', 'values.site_google_play_url' => 'Google Play',
            'values.site_telegram_url' => 'Telegram', 'values.site_whatsapp_url' => 'WhatsApp',
            'values.site_instagram_url' => 'Instagram', 'values.site_facebook_url' => 'Facebook', 'values.site_tiktok_url' => 'TikTok',
        ];
    }

    public function save(SiteContacts $contacts): void
    {
        $this->authorizeAction('update');
        $data = $this->validate()['values'];
        $contacts->save(array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->toast('Yadda saxlanıldı.');
    }

    public function render(Settings $settings)
    {
        return view('website::site-contacts', [
            'general' => ['phone' => $settings->get('phone'), 'email' => $settings->get('email'), 'address' => $settings->get('address')],
            'links' => SiteContacts::LINKS,
        ]);
    }
}
