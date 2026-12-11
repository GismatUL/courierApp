<?php

namespace App\Modules\Website\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One text of the website's marketing pages; the set of keys, labels and defaults is Content/site-texts.php. */
#[Fillable(['key', 'value'])]
class SiteText extends Model
{
    public function deletionBlocker(): ?string
    {
        return null;
    }
}
