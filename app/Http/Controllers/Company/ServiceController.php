<?php

namespace App\Http\Controllers\Company;

use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Storitve s trajanjem (način "service").
 */
class ServiceController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string', 'max:5000'],
        'duration_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        'buffer_minutes' => ['required', 'integer', 'min:0', 'max:480'],
        'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        'is_active' => ['boolean'],
        'resource_ids' => ['nullable', 'array'],
        'resource_ids.*' => ['integer'],
    ];

    public function store(Request $request, ResourceType $resourceType): RedirectResponse
    {
        $data = $request->validate(self::RULES);

        $service = new Service(collect($data)->except('resource_ids')->all());
        $service->resource_type_id = $resourceType->id;
        $service->display_order = (int) Service::query()->where('resource_type_id', $resourceType->id)->max('display_order') + 1;
        $service->save();
        $this->syncResources($service, $data['resource_ids'] ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storitev je dodana.')]);

        return back();
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate(self::RULES);

        $service->update(collect($data)->except('resource_ids')->all());
        $this->syncResources($service, $data['resource_ids'] ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storitev je shranjena.')]);

        return back();
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Storitev je izbrisana.')]);

        return back();
    }

    /**
     * Samo viri istega tipa.
     *
     * @param  array<int, int>  $ids
     */
    private function syncResources(Service $service, array $ids): void
    {
        $service->resources()->sync(
            Resource::query()->where('resource_type_id', $service->resource_type_id)->whereIn('id', $ids)->pluck('id'),
        );
    }
}
