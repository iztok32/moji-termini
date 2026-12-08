<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Izjema od paketa: modul je podjetju vklopljen ali izklopljen ne glede na paket.
 *
 * @property int $id
 * @property int $company_id
 * @property string $module
 * @property bool $enabled
 */
#[Fillable(['module', 'enabled'])]
class CompanyModule extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
