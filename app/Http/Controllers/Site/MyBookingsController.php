<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Support\BookingPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Moje rezervacije: rezervacije prijavljenega uporabnika pri vseh podjetjih.
 */
class MyBookingsController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $base = Booking::withoutGlobalScope('company')
            ->with(['type', 'resource', 'service', 'timeslot', 'company:id,name,slug'])
            ->where('user_id', $user->id);

        $upcoming = (clone $base)->where('ends_at', '>=', now())->orderBy('starts_at')->limit(100)->get();
        $past = (clone $base)->where('ends_at', '<', now())->orderByDesc('starts_at')->limit(50)->get();

        $present = fn (Booking $b) => BookingPresenter::booking($b) + [
            'company' => $b->company ? ['name' => $b->company->name, 'slug' => $b->company->slug] : null,
        ];

        return Inertia::render('my-bookings', [
            'upcoming' => $upcoming->map($present)->values(),
            'past' => $past->map($present)->values(),
        ]);
    }
}
