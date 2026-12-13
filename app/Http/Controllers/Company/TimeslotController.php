<?php

namespace App\Http\Controllers\Company;

use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Timeslot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Ponavljajoči se termini s kapaciteto (način "timeslot").
 */
class TimeslotController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string', 'max:5000'],
        'weekdays' => ['required', 'array', 'min:1'],
        'weekdays.*' => ['integer', 'between:1,7'],
        'start_time' => ['required', 'date_format:H:i'],
        'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        'valid_from' => ['nullable', 'date_format:Y-m-d'],
        'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        'is_active' => ['boolean'],
        'resource_ids' => ['nullable', 'array'],
        'resource_ids.*' => ['integer'],
        'staff_ids' => ['nullable', 'array'],
        'staff_ids.*' => ['integer'],
    ];

    public function store(Request $request, ResourceType $resourceType): RedirectResponse
    {
        $data = $request->validate(self::RULES);

        $timeslot = new Timeslot($this->attributes($data));
        $timeslot->resource_type_id = $resourceType->id;
        $timeslot->display_order = (int) Timeslot::query()->where('resource_type_id', $resourceType->id)->max('display_order') + 1;
        $timeslot->save();
        $this->syncRelations($request, $timeslot, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Termin je dodan.')]);

        return back();
    }

    public function update(Request $request, Timeslot $timeslot): RedirectResponse
    {
        $data = $request->validate(self::RULES);

        // Sprememba ure pri prihodnjih prijavah bi prijave "izgubila" iz termina
        $timeChanged = substr($timeslot->start_time, 0, 5) !== $data['start_time'];
        if ($timeChanged && Booking::query()->where('timeslot_id', $timeslot->id)->active()->where('starts_at', '>=', now())->exists()) {
            return back()->withErrors(['start_time' => __('Začetka ni mogoče spremeniti, dokler so na termin prijave. Ustvarite nov termin.')]);
        }

        $timeslot->update($this->attributes($data));
        $this->syncRelations($request, $timeslot, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Termin je shranjen.')]);

        return back();
    }

    public function destroy(Timeslot $timeslot): RedirectResponse
    {
        if (Booking::query()->where('timeslot_id', $timeslot->id)->active()->where('starts_at', '>=', now())->exists()) {
            return back()->withErrors(['timeslot' => __('Na termin so prihodnje prijave. Namesto izbrisa ga izklopite ali mu nastavite končni datum.')]);
        }

        $timeslot->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Termin je izbrisan.')]);

        return back();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = collect($data)->except(['resource_ids', 'staff_ids'])->all();
        $weekdays = array_values(array_unique(array_map('intval', $data['weekdays'])));
        sort($weekdays);
        $attributes['weekdays'] = $weekdays;

        return $attributes;
    }

    /**
     * Samo viri istega tipa in zaposleni podjetja.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncRelations(Request $request, Timeslot $timeslot, array $data): void
    {
        $timeslot->resources()->sync(
            Resource::query()->where('resource_type_id', $timeslot->resource_type_id)->whereIn('id', $data['resource_ids'] ?? [])->pluck('id'),
        );
        $timeslot->staff()->sync(
            $this->company($request)->members()->whereIn('users.id', $data['staff_ids'] ?? [])->pluck('users.id'),
        );
    }
}
