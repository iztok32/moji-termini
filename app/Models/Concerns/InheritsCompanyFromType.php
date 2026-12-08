<?php

namespace App\Models\Concerns;

use App\Models\ResourceType;
use Illuminate\Database\Eloquent\Model;

/**
 * Zapis, vezan na tip ponudbe, dobi company_id vedno od tipa (ne od aktivnega podjetja), tako da
 * vir, storitev, termin ali rezervacija ne more pristati v drugem podjetju kot njihov tip.
 *
 * @mixin Model
 */
trait InheritsCompanyFromType
{
    public static function bootInheritsCompanyFromType(): void
    {
        static::creating(function ($model) {
            if ($model->resource_type_id !== null) {
                $model->company_id = ResourceType::withoutGlobalScopes()
                    ->withTrashed()
                    ->whereKey($model->resource_type_id)
                    ->value('company_id') ?? $model->company_id;
            }
        });
    }
}
