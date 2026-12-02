<?php

namespace App\Modules\Website\Services;

use App\Modules\Settings\Services\Settings;

/**
 * The company details and outside links the website shows (footer, contacts, legal pages, store badges).
 * Phone, email and address are the general settings (Ümumi Tənzimləmələr); the rest are site_* rows written
 * here through the Settings service.
 */
class SiteContacts
{
    /** Keys edited on Sayt › Əlaqə və linklər, with their defaults. */
    public const DEFAULTS = [
        'site_business_email' => 'biznes@kuryer.net',
        'site_hours' => '09:00–19:00',
        'site_company' => '«Kuryer.net» MMC',
        'site_tax_id' => 'VÖEN 0000000000',
        'site_app_store_url' => null,
        'site_google_play_url' => null,
        'site_telegram_url' => null,
        'site_whatsapp_url' => 'https://wa.me/994124000000',
        'site_instagram_url' => null,
        'site_facebook_url' => null,
        'site_tiktok_url' => null,
    ];

    public const ADDRESS_PLACEHOLDER = 'Bakı şəhəri, Nizami küçəsi 203 (nümunə ünvan)';

    public const LINKS = ['app_store', 'google_play', 'telegram', 'whatsapp', 'instagram', 'facebook', 'tiktok'];

    public function __construct(private Settings $settings) {}

    /** @return array<string, ?string> the editable site_* values */
    public function values(): array
    {
        $all = $this->settings->all();

        // A saved empty value stays empty (e.g. a link removed in the admin); only unsaved keys use the default.
        return array_combine(array_keys(self::DEFAULTS), array_map(
            fn ($key) => array_key_exists($key, $all) ? $all[$key] : self::DEFAULTS[$key],
            array_keys(self::DEFAULTS),
        ));
    }

    /** @param array<string, ?string> $values site_* keys only */
    public function save(array $values): void
    {
        $this->settings->set(array_intersect_key($values, self::DEFAULTS));
    }

    /** The public shape (GET /api/v1/site). Links without a URL are null; the website then points to /contacts. */
    public function toArray(): array
    {
        $v = $this->values();
        $phone = (string) $this->settings->get('phone');
        $digits = preg_replace('/\D+/', '', $phone);

        return [
            'phone' => $phone,
            'phone_href' => $digits ? 'tel:+'.$digits : null,
            'email' => $this->settings->get('email'),
            'business_email' => $v['site_business_email'],
            'hours' => $v['site_hours'],
            'company' => $v['site_company'],
            'tax_id' => $v['site_tax_id'],
            // Shown in the legal texts, so it is never empty; the general settings have no address by default.
            'address' => $this->settings->get('address') ?: self::ADDRESS_PLACEHOLDER,
            'links' => array_combine(self::LINKS, array_map(fn ($l) => $v["site_{$l}_url"] ?: null, self::LINKS)),
        ];
    }

    /** Fills {company}, {tax_id}, {email}, {phone}, {address}, {business_email} in legal texts. */
    public function fill(string $text): string
    {
        $c = $this->toArray();

        return strtr($text, [
            '{company}' => (string) $c['company'], '{tax_id}' => (string) $c['tax_id'], '{email}' => (string) $c['email'],
            '{phone}' => (string) $c['phone'], '{address}' => (string) $c['address'], '{business_email}' => (string) $c['business_email'],
        ]);
    }
}
