<?php

namespace App\Http\Controllers\Company;

use App\Models\Resource;
use App\Models\ResourcePhoto;
use App\Services\ImageResizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;

/**
 * Fotografije vira: nalaganje (pomanjšano v WebP), vrstni red in brisanje.
 */
class ResourcePhotoController extends Controller
{
    /** Daljša stranica pomanjšane slike in sličice v pikslih. */
    private const FULL_SIZE = 1920;

    private const THUMB_SIZE = 640;

    public function store(Request $request, Resource $resource, ImageResizer $resizer): RedirectResponse
    {
        $existing = $resource->photos()->count();
        $free = ResourcePhoto::MAX_PER_RESOURCE - $existing;

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.max(1, $free)],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360', 'dimensions:max_width=10000,max_height=10000'],
        ], [
            'photos.max' => __('Vir ima lahko največ :max fotografij.', ['max' => ResourcePhoto::MAX_PER_RESOURCE]),
        ]);

        if ($free < 1) {
            throw ValidationException::withMessages(['photos' => __('Vir ima lahko največ :max fotografij.', ['max' => ResourcePhoto::MAX_PER_RESOURCE])]);
        }

        // GD drži sliko nestisnjeno (4000×3000 px ≈ 48 MB), zato za obdelavo več pomnilnika
        $limit = (string) ini_get('memory_limit');
        $bytes = (int) $limit * match (strtoupper(substr($limit, -1))) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        };

        if ($bytes > 0 && $bytes < 512 * 1024 ** 2) {
            ini_set('memory_limit', '512M');
        }

        // Če brskalnik zahtevo prekine, naj se že začeto nalaganje vseeno dokonča (datoteke + zapisi)
        ignore_user_abort(true);

        $disk = Storage::disk('public');
        $dir = "companies/{$resource->company_id}/resources/{$resource->id}";
        $order = (int) $resource->photos()->max('display_order');

        foreach ($request->file('photos') as $file) {
            try {
                $image = $resizer->load($file);
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['photos' => __('Datoteke :name ni mogoče prebrati kot sliko.', ['name' => $file->getClientOriginalName()])]);
            }

            $full = $resizer->webp($image, self::FULL_SIZE);
            $thumb = $resizer->webp($image, self::THUMB_SIZE, 78);
            imagedestroy($image);

            $name = Str::random(32);
            $disk->put("{$dir}/{$name}.webp", $full['data']);
            $disk->put("{$dir}/{$name}-thumb.webp", $thumb['data']);

            $resource->photos()->create([
                'path' => "{$dir}/{$name}.webp",
                'thumb_path' => "{$dir}/{$name}-thumb.webp",
                'width' => $full['width'],
                'height' => $full['height'],
                'display_order' => ++$order,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fotografije so naložene.')]);

        return back();
    }

    /** Nov vrstni red (prva fotografija je naslovna). */
    public function reorder(Request $request, Resource $resource): RedirectResponse
    {
        $ids = $resource->photos()->pluck('id')->all();

        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', Rule::in($ids)],
        ]);

        foreach (array_values(array_unique($data['ids'])) as $i => $id) {
            ResourcePhoto::query()->whereKey($id)->update(['display_order' => $i + 1]);
        }

        return back();
    }

    public function destroy(ResourcePhoto $photo): RedirectResponse
    {
        $photo->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Fotografija je izbrisana.')]);

        return back();
    }
}
