<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Support\BookingPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ogled in odpoved rezervacije za stranko: prijavljenega lastnika ali gosta s povezavo z žetonom.
 * Brez pravice je odgovor 404, tako da oznaka rezervacije ne razkrije ničesar.
 */
class ManageBookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function show(Request $request, string $reference): Response
    {
        $token = $request->query('token');
        $booking = $this->booking($request, $reference, is_string($token) ? $token : null);
        $company = $booking->company()->firstOrFail();

        return Inertia::render('site/booking', [
            'booking' => BookingPresenter::booking($booking),
            'company' => ['name' => $company->name, 'slug' => $company->slug],
            'token' => is_string($token) ? $token : null,
            'cancel_blocker' => $this->bookings->cancellationBlocker($booking, false),
            'cancellation_hours' => $booking->type?->cancellation_hours,
        ]);
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['nullable', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = $this->booking($request, $reference, $validated['token'] ?? null);

        /** @var User|null $user */
        $user = $request->user();
        $this->bookings->cancel($booking, $user, $validated['reason'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Rezervacija je odpovedana.')]);

        return back();
    }

    private function booking(Request $request, string $reference, ?string $token): Booking
    {
        $booking = Booking::withoutGlobalScope('company')->where('reference', $reference)->first();

        /** @var User|null $user */
        $user = $request->user();
        abort_unless($booking && $this->bookings->isCustomerOf($booking, $user, $token), 404);

        return $booking;
    }
}
