<?php

namespace App\Http\Controllers\Company;

use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\WorkingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Delovni čas tipa (privzeto) ali posameznega vira – za storitve in urni najem.
 */
class WorkingHoursController extends Controller
{
    public function update(Request $request, ResourceType $resourceType): RedirectResponse
    {
        $data = $request->validate([
            'resource_id' => ['nullable', 'integer'],
            'hours' => ['present', 'array', 'max:70'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.start_time' => ['required', 'date_format:H:i'],
            'hours.*.end_time' => ['required', 'date_format:H:i'],
        ]);

        $resourceId = $data['resource_id'] ?? null;
        if ($resourceId && ! Resource::query()->where('resource_type_id', $resourceType->id)->whereKey($resourceId)->exists()) {
            abort(404);
        }

        $this->ensureValid($data['hours']);

        DB::transaction(function () use ($resourceType, $resourceId, $data) {
            WorkingHour::query()
                ->where('resource_type_id', $resourceType->id)
                ->where('resource_id', $resourceId)
                ->delete();

            foreach ($data['hours'] as $hour) {
                WorkingHour::create([
                    'resource_type_id' => $resourceType->id,
                    'resource_id' => $resourceId,
                    'weekday' => $hour['weekday'],
                    'start_time' => $hour['start_time'],
                    'end_time' => $hour['end_time'],
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Delovni čas je shranjen.')]);

        return back();
    }

    /**
     * Konec po začetku in brez prekrivanja intervalov istega dne.
     *
     * @param  array<int, array{weekday: int, start_time: string, end_time: string}>  $hours
     */
    private function ensureValid(array $hours): void
    {
        $byDay = [];
        foreach ($hours as $i => $hour) {
            if ($hour['end_time'] <= $hour['start_time']) {
                throw ValidationException::withMessages(["hours.{$i}.end_time" => __('Konec mora biti po začetku.')]);
            }
            $byDay[$hour['weekday']][] = [$hour['start_time'], $hour['end_time'], $i];
        }

        foreach ($byDay as $intervals) {
            usort($intervals, fn ($a, $b) => strcmp($a[0], $b[0]));
            for ($k = 1; $k < count($intervals); $k++) {
                if ($intervals[$k][0] < $intervals[$k - 1][1]) {
                    throw ValidationException::withMessages(["hours.{$intervals[$k][2]}.start_time" => __('Intervali istega dne se ne smejo prekrivati.')]);
                }
            }
        }
    }
}
