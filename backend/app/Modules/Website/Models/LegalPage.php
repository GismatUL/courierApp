<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Terms, privacy policy and data-processing consent. The fixed set in SLUGS is seeded and only edited.
 * Section bodies may use {company}, {tax_id}, {email}, {phone}, {address} (Services\SiteContacts).
 */
#[Fillable(['slug', 'title', 'lead', 'sections', 'revised_on'])]
class LegalPage extends Model
{
    public const SLUGS = ['terms', 'privacy', 'consent'];

    protected function casts(): array
    {
        return ['sections' => 'array', 'revised_on' => 'date'];
    }
}
