<?php

namespace App\Services\Booking;

use App\Authorization\CompanyContextResolver;
use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\User;
use App\Services\Booking\Modes\BookingModeHandler;
use App\Services\Booking\Modes\HourlyHandler;
use App\Services\Booking\Modes\NightlyHandler;
use App\Services\Booking\Modes\ServiceHandler;
use App\Services\Booking\Modes\TimeslotHandler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pravila za oddajo, odpoved in upravljanje rezervacij – skupna vsem načinom rezervacije.
 * Način (termin, storitev, nočitve, urni najem) izračuna čas in vir; tu so skupna pravila
 * (gostje, potrjevanje, podvojene prijave, rok za odpoved) in zaklepanje proti dvojnim rezervacijam.
 */
class BookingService
{
    // Dovoljeni prehodi statusov, ki jih izvede osebje
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['completed', 'no_show', 'cancelled'],
        'completed' => ['confirmed', 'no_show'],
        'no_show' => ['confirmed', 'completed'],
        'cancelled' => [],
        'rejected' => [],
    ];

    public function __construct(private Availability $availability) {}

    public function handler(ResourceType $type): BookingModeHandler
    {
        return app(match ($type->booking_mode) {
            BookingMode::Timeslot => TimeslotHandler::class,
            BookingMode::Service => ServiceHandler::class,
            BookingMode::Nightly => NightlyHandler::class,
            BookingMode::Hourly => HourlyHandler::class,
        });
    }

    /**
     * Osebje podjetja s pravico za vnos rezervacij: rezervira za stranko, brez okna za
     * rezervacije vnaprej in brez potrjevanja.
     */
    public function privileged(ResourceType $type, ?User $actor): bool
    {
        if (! $actor) {
            return false;
        }

        $context = app(CompanyContextResolver::class)->for($actor);

        return $context->company?->id === $type->company_id && $context->allows('bookings.create');
    }

    /**
     * Pravila validacije za oddajo rezervacije (skupna + specifična za način).
     *
     * @return array<string, mixed>
     */
    public function rules(ResourceType $type, ?User $actor): array
    {
        $rules = $this->handler($type)->rules($type) + [
            'notes' => 'nullable|string|max:1000',
        ];

        if ($this->privileged($type, $actor)) {
            // Osebje vpiše podatke stranke
            $rules['customer_name'] = 'required|string|max:255';
            $rules['customer_email'] = 'required|email|max:255';
            $rules['customer_phone'] = 'nullable|string|max:40';
            $rules['internal_notes'] = 'nullable|string|max:1000';
        } elseif ($actor) {
            $rules['customer_phone'] = 'nullable|string|max:40';
        } else {
            $rules['customer_name'] = 'required|string|max:255';
            $rules['customer_email'] = 'required|email|max:255';
            $rules['customer_phone'] = 'required|string|max:40';
        }

        return $rules;
    }

    /**
     * $forCustomer: rezervacija na javni strani – tudi član osebja tam rezervira zase kot stranka.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BookingException
     */
    public function create(ResourceType $type, array $input, ?User $actor, bool $forCustomer = false): Booking
    {
        $privileged = ! $forCustomer && $this->privileged($type, $actor);

        if (! $type->is_active && ! $privileged) {
            throw new BookingException('resource_type', __('Rezervacije trenutno niso mogoče.'));
        }
        if (! $actor && ! $type->allow_guests) {
            throw new BookingException('auth', __('Za rezervacijo se prijavite.'));
        }

        $customer = $this->customer($input, $actor, $privileged);

        return DB::transaction(function () use ($type, $input, $privileged, $customer, $actor) {
            // Zaklepanje po tipu: hkratne rezervacije istega tipa se preverijo zaporedno,
            // tako da dva uporabnika ne moreta dobiti istega zadnjega mesta
            ResourceType::withoutGlobalScope('company')->whereKey($type->id)->lockForUpdate()->first();

            $draft = $this->handler($type)->draft($type, $input, $privileged);
            $this->ensureNotDuplicate($type, $draft, $customer);

            $status = $type->requires_approval && ! $privileged ? BookingStatus::Pending : BookingStatus::Confirmed;

            $booking = new Booking($draft->toAttributes() + $customer + [
                'resource_type_id' => $type->id,
                'status' => $status,
                'notes' => $input['notes'] ?? null,
                'internal_notes' => $privileged ? ($input['internal_notes'] ?? null) : null,
                'created_by_user_id' => $actor?->id,
                'confirmed_at' => $status === BookingStatus::Confirmed ? now() : null,
            ]);
            $booking->company_id = $type->company_id;
            $booking->save();

            $booking->recordEvent(BookingEvent::CREATED, $actor, ['status' => $status->value, 'for_customer' => $privileged]);

            return $booking;
        });
    }

    /**
     * Stranka vidi rezervacijo, če je njena (prijavljena) ali če ima povezavo s skrivnim žetonom.
     */
    public function isCustomerOf(Booking $booking, ?User $user, ?string $token): bool
    {
        if ($user && $booking->user_id === $user->id) {
            return true;
        }

        return is_string($token) && $token !== '' && hash_equals($booking->access_token, $token);
    }

    /** Razlog, zakaj stranka ne more odpovedati (ali null, če lahko). Osebje lahko vedno. */
    public function cancellationBlocker(Booking $booking, bool $privileged): ?string
    {
        if (! $booking->isActive()) {
            return __('Rezervacije ni več mogoče odpovedati.');
        }
        if ($privileged) {
            return null;
        }
        if ($booking->starts_at->lte(now())) {
            return __('Rezervacija se je že začela.');
        }

        $hours = $booking->type?->cancellation_hours;
        if ($hours !== null && now()->addHours($hours)->gt($booking->starts_at)) {
            return __('Rezervacijo je mogoče odpovedati najkasneje :hours h pred začetkom.', ['hours' => $hours]);
        }

        return null;
    }

    /**
     * Odpoved s strani stranke (v roku za odpoved).
     *
     * @throws BookingException
     */
    public function cancel(Booking $booking, ?User $actor, ?string $reason = null): Booking
    {
        if ($error = $this->cancellationBlocker($booking, false)) {
            throw new BookingException('booking', $error);
        }

        return $this->transition($booking, BookingStatus::Cancelled, $actor, $reason);
    }

    /**
     * Sprememba statusa s strani osebja (potrditev, zavrnitev, zaključek, neprihod, odpoved).
     *
     * @throws BookingException
     */
    public function changeStatus(Booking $booking, BookingStatus $status, User $actor, ?string $reason = null): Booking
    {
        if (! in_array($status->value, $this->allowedTransitions($booking), true)) {
            throw new BookingException('status', __('Ta sprememba statusa ni dovoljena.'));
        }

        return $this->transition($booking, $status, $actor, $reason);
    }

    /**
     * @return list<string> statusi, v katere lahko osebje premakne rezervacijo
     */
    public function allowedTransitions(Booking $booking): array
    {
        return self::TRANSITIONS[$booking->status->value];
    }

    /**
     * Dodelitev ali odstranitev vira (osebje). Vir mora biti istega tipa in v času aktivne
     * rezervacije prost (brez zaprtja, s prostorom).
     *
     * @throws BookingException
     */
    public function assignResource(Booking $booking, ?int $resourceId, User $actor): Booking
    {
        if ($resourceId === $booking->resource_id) {
            return $booking;
        }

        $previous = $booking->resource?->name;

        if ($resourceId === null) {
            $booking->update(['resource_id' => null]);
            $booking->recordEvent(BookingEvent::RESOURCE, $actor, array_filter(['from' => $previous]));
            $booking->unsetRelation('resource');

            return $booking;
        }

        $resource = Resource::withoutGlobalScope('company')
            ->where('resource_type_id', $booking->resource_type_id)
            ->find($resourceId);
        if (! $resource instanceof Resource) {
            throw new BookingException('resource_id', __('Neveljaven vir.'));
        }

        DB::transaction(function () use ($booking, $resource, $actor, $previous) {
            ResourceType::withoutGlobalScope('company')->whereKey($booking->resource_type_id)->lockForUpdate()->first();

            $type = $booking->type;
            $from = Carbon::instance($booking->starts_at);
            $to = Carbon::instance($booking->ends_at);
            $until = Carbon::instance($booking->blocks_until);

            if ($type && $booking->isActive()) {
                $bookings = $this->availability->bookings([$resource->id], $from, $until, $booking);
                $closures = $this->availability->closures($type, [$resource->id], $from, $to);

                if ($this->availability->isClosed($closures, $resource->id, $from, $to)
                    || ! $this->availability->hasRoom($bookings, $resource, $from, $until)) {
                    throw new BookingException('resource_id', __(':resource v tem času ni na voljo.', ['resource' => $resource->name]));
                }
            }

            $booking->update(['resource_id' => $resource->id]);
            $booking->recordEvent(BookingEvent::RESOURCE, $actor, array_filter(['from' => $previous, 'to' => $resource->name]));
        });
        $booking->unsetRelation('resource');

        return $booking;
    }

    /** Interna opomba osebja (stranka je ne vidi). */
    public function updateInternalNotes(Booking $booking, ?string $notes, User $actor): Booking
    {
        $notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        if ($notes !== $booking->internal_notes) {
            $booking->update(['internal_notes' => $notes]);
            $booking->recordEvent(BookingEvent::NOTES, $actor);
        }

        return $booking;
    }

    private function transition(Booking $booking, BookingStatus $status, ?User $actor, ?string $reason): Booking
    {
        $from = $booking->status->value;
        $ends = in_array($status, [BookingStatus::Cancelled, BookingStatus::Rejected], true);

        $booking->status = $status;
        if ($status === BookingStatus::Confirmed && ! $booking->confirmed_at) {
            $booking->confirmed_at = now();
        }
        if ($ends) {
            $booking->cancelled_at = now();
            $booking->cancellation_reason = $reason;
        }
        $booking->save();

        $booking->recordEvent(BookingEvent::STATUS, $actor, array_filter(['from' => $from, 'to' => $status->value, 'reason' => $reason]));

        return $booking;
    }

    /**
     * Podatki o stranki, shranjeni na rezervaciji.
     *
     * @param  array<string, mixed>  $input
     * @return array{user_id: ?int, customer_name: string, customer_email: string, customer_phone: ?string}
     */
    private function customer(array $input, ?User $actor, bool $privileged): array
    {
        if ($actor && ! $privileged) {
            return [
                'user_id' => $actor->id,
                'customer_name' => $actor->name,
                'customer_email' => $actor->email,
                'customer_phone' => $input['customer_phone'] ?? null,
            ];
        }

        return [
            'user_id' => null,
            'customer_name' => trim((string) $input['customer_name']),
            'customer_email' => mb_strtolower(trim((string) $input['customer_email'])),
            'customer_phone' => $input['customer_phone'] ?? null,
        ];
    }

    /**
     * Ista stranka se na isti termin (ali isti vir ob istem času) ne more prijaviti dvakrat.
     *
     * @param  array{user_id: ?int, customer_name: string, customer_email: string, customer_phone: ?string}  $customer
     */
    private function ensureNotDuplicate(ResourceType $type, BookingDraft $draft, array $customer): void
    {
        $exists = Booking::withoutGlobalScope('company')
            ->where('resource_type_id', $type->id)
            ->active()
            ->where('starts_at', $draft->startsAt)
            ->where(fn ($q) => $customer['user_id']
                ? $q->where('user_id', $customer['user_id'])
                : $q->where('customer_email', $customer['customer_email']))
            ->where(fn ($q) => $draft->timeslotId
                ? $q->where('timeslot_id', $draft->timeslotId)
                : $q->where('resource_id', $draft->resourceId))
            ->exists();

        if ($exists) {
            throw new BookingException('booking', __('Za ta čas že imate rezervacijo.'));
        }
    }
}
