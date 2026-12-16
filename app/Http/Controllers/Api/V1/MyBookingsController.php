<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rezervacije prijavljenega uporabnika pri vseh podjetjih: seznam, ogled in odpoved.
 */
class MyBookingsController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $base = Booking::withoutGlobalScope('company')
            ->with(['type', 'resource', 'service', 'timeslot', 'company:id,name,slug'])
            ->where('user_id', $user->id);

        $upcoming = (clone $base)->where('ends_at', '>=', now())->orderBy('starts_at')->limit(100)->get();
        $past = (clone $base)->where('ends_at', '<', now())->orderByDesc('starts_at')->limit(50)->get();

        return response()->json([
            'upcoming' => $upcoming->map(fn (Booking $b) => ApiPresenter::customerBooking($b))->values(),
            'past' => $past->map(fn (Booking $b) => ApiPresenter::customerBooking($b))->values(),
        ]);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $booking = $this->booking($request, $reference);

        return response()->json([
            'booking' => ApiPresenter::customerBooking($booking),
            'cancel_blocker' => $this->bookings->cancellationBlocker($booking, false),
            'cancellation_hours' => $booking->type?->cancellation_hours,
        ]);
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $booking = $this->booking($request, $reference);

        /** @var User $user */
        $user = $request->user();
        $this->bookings->cancel($booking, $user, $validated['reason'] ?? null);

        return response()->json([
            'booking' => ApiPresenter::customerBooking($booking->refresh()),
            'message' => __('Rezervacija je odpovedana.'),
        ]);
    }

    /** Rezervacija, ki pripada uporabniku; tuja je 404, da oznaka ne razkrije ničesar. */
    private function booking(Request $request, string $reference): Booking
    {
        /** @var User $user */
        $user = $request->user();
        $booking = Booking::withoutGlobalScope('company')->where('reference', $reference)->first();

        abort_unless($booking && $this->bookings->isCustomerOf($booking, $user, null), 404);

        return $booking;
    }
}
