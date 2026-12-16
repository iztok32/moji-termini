<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Fotografija vira (soba, hiška, avto …). Datoteki sta na disku public; prva po vrstnem redu je naslovna.
 *
 * @property int $id
 * @property int $company_id
 * @property int $resource_id
 * @property string $path
 * @property string $thumb_path
 * @property int $width
 * @property int $height
 * @property int $display_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['company_id', 'resource_id', 'path', 'thumb_path', 'width', 'height', 'display_order'])]
class ResourcePhoto extends Model
{
    use BelongsToCompany;

    public const MAX_PER_RESOURCE = 20;

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'display_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Podjetje fotografije je vedno podjetje vira
        static::creating(function (ResourcePhoto $photo) {
            $photo->company_id = Resource::withoutGlobalScopes()->withTrashed()
                ->whereKey($photo->resource_id)->value('company_id') ?? $photo->company_id;
        });

        static::deleted(function (ResourcePhoto $photo) {
            Storage::disk('public')->delete([$photo->path, $photo->thumb_path]);
        });
    }

    /**
     * @return BelongsTo<\App\Models\Resource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class)->withoutGlobalScope('company');
    }

    /**
     * @return array{id: int, url: string, thumb_url: string, width: int, height: int}
     */
    public function present(): array
    {
        $disk = Storage::disk('public');

        return [
            'id' => $this->id,
            'url' => $disk->url($this->path),
            'thumb_url' => $disk->url($this->thumb_path),
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
