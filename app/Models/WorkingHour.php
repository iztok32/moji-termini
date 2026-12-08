<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\InheritsCompanyFromType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Interval delovnega časa za dan v tednu. resource_id = null → privzeto za cel tip.
 *
 * @property int $id
 * @property int $company_id
 * @property int $resource_type_id
 * @property int|null $resource_id
 * @property int $weekday
 * @property string $start_time
 * @property string $end_time
 */
#[Fillable(['company_id', 'resource_type_id', 'resource_id', 'weekday', 'start_time', 'end_time'])]
class WorkingHour extends Model
{
    use BelongsToCompany, InheritsCompanyFromType;

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<\App\Models\Resource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }
}
