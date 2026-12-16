<?php

namespace App\Support;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Resource;
use App\Models\ResourcePhoto;
use App\Models\ResourceType;
use App\Services\Booking\Availability;
use App\Services\Booking\Modes\NightlyHandler;

/**
 * Pretvorba rezervacij v podatke za Inertia strani (samo polja, ki jih vmesnik potrebuje).
 */
class BookingPresenter
{
    /**
     * Vir za javno rezervacijo (splet in API): opis kot HTML in navadno besedilo, oprema, fotografije.
     * Fotografije naj bodo naložene vnaprej (->load('photos')).
     *
     * @return array<string, mixed>
     */
    public static function resource(Resource $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'description' => RichText::toPlain($r->description),
            'description_html' => $r->description,
            'color' => $r->color,
            'price' => Availability::price($r->price),
            'capacity' => $r->capacity,
            'max_guests' => $r->max_guests,
            'properties' => $r->properties ?? [],
            'amenities' => Amenities::present($r->amenities),
            'photos' => $r->photos->map(fn (ResourcePhoto $p) => $p->present())->values()->all(),
        ];
    }

    /**
     * Tip ponudbe za izbirnik termina.
     *
     * @return array<string, mixed>
     */
    public static function type(ResourceType $type): array
    {
        return [
            'id' => $type->id,
            'name' => $type->name,
            'slug' => $type->slug,
            'description' => $type->description,
            'icon' => $type->icon,
            'color' => $type->color,
            'booking_mode' => $type->booking_mode->value,
            'resource_label' => $type->resourceLabel(),
            'resource_selection' => $type->resource_selection->value,
            'allow_guests' => $type->allow_guests,
            'requires_approval' => $type->requires_approval,
            'max_quantity_per_booking' => max(1, $type->max_quantity_per_booking),
            'cancellation_hours' => $type->cancellation_hours,
            'min_advance_minutes' => $type->min_advance_minutes,
            'max_advance_days' => $type->max_advance_days,
            'slot_interval_minutes' => $type->slot_interval_minutes,
            'min_duration_minutes' => $type->min_duration_minutes,
            'max_duration_minutes' => $type->max_duration_minutes,
            'nightly_unit' => $type->countsDays() ? 'day' : 'night',
            'check_in_time' => NightlyHandler::checkIn($type),
            'check_out_time' => NightlyHandler::checkOut($type),
            'min_units' => max(1, $type->min_units),
            'max_units' => $type->max_units,
            'is_active' => $type->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function booking(Booking $b, bool $forStaff = false): array
    {
        $b->loadMissing(['type', 'resource', 'service', 'timeslot']);

        $data = [
            'id' => $b->id,
            'reference' => $b->reference,
            'title' => $b->title(),
            'status' => $b->status->value,
            'status_label' => $b->status->label(),
            'starts_at' => $b->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $b->ends_at->format('Y-m-d\TH:i'),
            'quantity' => $b->quantity,
            'total_price' => $b->total_price !== null ? (float) $b->total_price : null,
            'notes' => $b->notes,
            'customer_name' => $b->customer_name,
            'customer_email' => $b->customer_email,
            'customer_phone' => $b->customer_phone,
            'created_at' => $b->created_at?->format('Y-m-d\TH:i'),
            'cancelled_at' => $b->cancelled_at?->format('Y-m-d\TH:i'),
            'cancellation_reason' => $b->cancellation_reason,
            'type' => $b->type ? [
                'id' => $b->type->id,
                'name' => $b->type->name,
                'slug' => $b->type->slug,
                'icon' => $b->type->icon,
                'color' => $b->type->color,
                'booking_mode' => $b->type->booking_mode->value,
                'resource_label' => $b->type->resourceLabel(),
                'nightly_unit' => $b->type->countsDays() ? 'day' : 'night',
            ] : null,
            'resource' => $b->resource ? ['id' => $b->resource->id, 'name' => $b->resource->name, 'color' => $b->resource->color] : null,
            'service' => $b->service ? ['id' => $b->service->id, 'name' => $b->service->name] : null,
            'timeslot' => $b->timeslot ? ['id' => $b->timeslot->id, 'name' => $b->timeslot->name] : null,
        ];

        if ($forStaff) {
            $b->loadMissing(['user:id,name,email', 'createdBy:id,name']);
            $data += [
                'internal_notes' => $b->internal_notes,
                'user' => $b->user ? ['id' => $b->user->id, 'name' => $b->user->name, 'email' => $b->user->email] : null,
                'created_by' => $b->createdBy?->name,
                'confirmed_at' => $b->confirmed_at?->format('Y-m-d\TH:i'),
            ];
        }

        return $data;
    }

    /** Berljiv čas rezervacije, npr. "12. 3. 2027 10:00–11:00" ali "12. 3. – 15. 3. 2027". */
    public static function when(Booking $b): string
    {
        $start = $b->starts_at;
        $end = $b->ends_at;

        if ($b->type?->booking_mode === BookingMode::Nightly) {
            return $start->format('j. n.').' – '.$end->format('j. n. Y');
        }

        if ($start->isSameDay($end)) {
            return $start->format('j. n. Y H:i').'–'.$end->format('H:i');
        }

        return $start->format('j. n. Y H:i').' – '.$end->format('j. n. Y H:i');
    }

    /**
     * Zgodovina rezervacije: kdaj, kdo in kaj se je zgodilo.
     *
     * @return list<array{id: int, event: string, at: string|null, actor: string, text: string, note: ?string}>
     */
    public static function history(Booking $booking): array
    {
        return array_values($booking->events()
            ->with('user:id,name')
            ->get()
            ->map(fn (BookingEvent $e) => [
                'id' => $e->id,
                'event' => $e->event,
                'at' => $e->created_at?->format('Y-m-d\TH:i'),
                'actor' => $e->user->name ?? __(':name (stranka)', ['name' => $booking->customer_name]),
                'text' => self::eventText($e),
                'note' => isset($e->data['reason']) ? (string) $e->data['reason'] : null,
            ])
            ->all());
    }

    private static function eventText(BookingEvent $e): string
    {
        $data = $e->data ?? [];
        $status = fn (mixed $value) => is_string($value) ? (BookingStatus::tryFrom($value)?->label() ?? $value) : '—';

        return match ($e->event) {
            BookingEvent::CREATED => ($data['for_customer'] ?? false)
                ? __('Rezervacijo je vnesel član osebja (:status)', ['status' => $status($data['status'] ?? null)])
                : __('Rezervacija oddana (:status)', ['status' => $status($data['status'] ?? null)]),
            BookingEvent::STATUS => __('Status: :from → :to', ['from' => $status($data['from'] ?? null), 'to' => $status($data['to'] ?? null)]),
            BookingEvent::RESOURCE => isset($data['to'])
                ? __('Vir: :from → :to', ['from' => $data['from'] ?? '—', 'to' => $data['to']])
                : __('Vir odstranjen (:from)', ['from' => $data['from'] ?? '—']),
            BookingEvent::NOTES => __('Interne opombe posodobljene'),
            default => $e->event,
        };
    }
}
