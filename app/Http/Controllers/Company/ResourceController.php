<?php

namespace App\Http\Controllers\Company;

use App\Models\Resource;
use App\Models\ResourceType;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Viri tipa ponudbe (frizer, konj, soba, igrišče …).
 */
class ResourceController extends Controller
{
    public function store(Request $request, ResourceType $resourceType): RedirectResponse
    {
        $resource = new Resource($this->validated($request));
        $resource->resource_type_id = $resourceType->id;
        $resource->display_order = (int) Resource::query()->where('resource_type_id', $resourceType->id)->max('display_order') + 1;
        $resource->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vir je dodan.')]);

        return back();
    }

    public function update(Request $request, Resource $resource): RedirectResponse
    {
        $resource->update($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vir je shranjen.')]);

        return back();
    }

    public function destroy(Resource $resource): RedirectResponse
    {
        if (ResourceTypeController::hasUpcoming('resource_id', $resource->id)) {
            return back()->withErrors(['resource' => __(':resource ima prihodnje rezervacije. Namesto izbrisa ga izklopite.', ['resource' => $resource->name])]);
        }

        $resource->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Vir je izbrisan.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $memberIds = $this->company($request)->members()->pluck('users.id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Oblikovano besedilo (HTML iz urejevalnika), pred shranjevanjem očiščeno
            'description' => ['nullable', 'string', 'max:'.RichText::MAX_LENGTH],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'max_guests' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            // Zaposleni mora biti član podjetja
            'user_id' => ['nullable', 'integer', Rule::in($memberIds)],
            'properties' => ['nullable', 'array', 'max:20'],
            'properties.*.label' => ['required', 'string', 'max:60'],
            'properties.*.value' => ['required', 'string', 'max:255'],
            // Ključi iz kataloga opreme ali lastne postavke
            'amenities' => ['nullable', 'array', 'max:60'],
            'amenities.*' => ['required', 'string', 'max:80'],
            'is_active' => ['boolean'],
        ]);

        $data['description'] = RichText::clean($data['description'] ?? null);
        $data['properties'] = array_values($data['properties'] ?? []);
        $data['amenities'] = collect($data['amenities'] ?? [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $data;
    }
}
