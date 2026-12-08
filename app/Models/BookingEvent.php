<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dogodek v zgodovini rezervacije.
 *
 * @property int $id
 * @property int $booking_id
 * @property int|null $user_id
 * @property string $event
 * @property array<string, mixed>|null $data
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['booking_id', 'user_id', 'event', 'data'])]
class BookingEvent extends Model
{
    public const CREATED = 'created';

    public const STATUS = 'status';

    public const RESOURCE = 'resource';

    public const NOTES = 'notes';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
