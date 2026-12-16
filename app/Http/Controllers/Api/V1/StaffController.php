<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Http\Controllers\Company\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Support\BookingPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Rezervacije aktivnega podjetja za osebje: dnevni/obdobni pregled, podrobnosti in sprememba statusa.
 * Kdor ima samo bookings.view, vidi le svoje rezervacije (Booking::visibleTo).
 */
class StaffController extends Controller
{
    /** Najdaljše obdobje enega pregleda. */
    private const MAX_DAYS = 62;

    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', Rule::in(array_merge(['active'], array_column(BookingStatus::cases(), 'value')))],
        ]);

        $from = Carbon::parse($filters['from'])->startOfDay();
        $to = Carbon::parse($filters['to'])->addDay()->startOfDay();
        abort_if($from->diffInDays($to) > self::MAX_DAYS, 422, __('Obdobje je predolgo.'));

        $bookings = Booking::query()
            ->visibleTo($this->actor($request))
            ->with(['type', 'resource', 'service', 'timeslot'])
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->when($filters['status'] ?? null, fn ($q, $status) => $status === 'active' ? $q->active() : $q->where('status', $status))
            ->orderBy('starts_at')
            ->limit(500)
            ->get();

        return response()->json([
            'data' => $bookings->map(fn (Booking $b) => BookingPresenter::booking($b, true))->values(),
            'statuses' => BookingStatus::options(),
        ]);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        $context = $this->actor($request);
        abort_unless($booking->isVisibleTo($context), 403);

        return response()->json($this->detail($booking, $context->allows('bookings.edit')));
    }

    public function status(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->isVisibleTo($this->actor($request)), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $this->bookings->changeStatus($booking, BookingStatus::from($validated['status']), $user, $validated['reason'] ?? null);

        return response()->json($this->detail($booking->refresh(), true) + [
            'message' => __('Status: :status.', ['status' => $booking->status->label()]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Booking $booking, bool $canEdit): array
    {
        return [
            'booking' => BookingPresenter::booking($booking, true),
            'transitions' => $canEdit
                ? array_map(fn (string $s) => ['value' => $s, 'label' => BookingStatus::from($s)->label()], $this->bookings->allowedTransitions($booking))
                : [],
            'can_edit' => $canEdit,
        ];
    }
}
