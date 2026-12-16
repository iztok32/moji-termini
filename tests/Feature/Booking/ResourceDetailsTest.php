<?php

namespace Tests\Feature\Booking;

use App\Authorization\RoleTemplates;
use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourcePhoto;
use App\Models\ResourceType;
use App\Models\User;
use App\Support\BookingPresets;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCompanies;
use Tests\TestCase;

/**
 * Predstavitev virov: oblikovan opis (HTML), oprema in fotografije – urejanje in javni prikaz.
 */
class ResourceDetailsTest extends TestCase
{
    use CreatesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    private ResourceType $type;

    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->company = $this->createCompany(name: 'Apartmaji Morje');
        $this->owner = $this->ownerOf($this->company);
        $this->type = BookingPresets::apply($this->company, 'hotel');
        $this->resource = Resource::withoutGlobalScopes()->where('resource_type_id', $this->type->id)->orderBy('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return $extra + ['name' => 'Apartma A1', 'capacity' => 1, 'max_guests' => 4, 'price' => 90];
    }

    public function test_description_is_sanitized_and_amenities_are_saved(): void
    {
        $this->actingAs($this->owner)
            ->put(route('company.resources.update', $this->resource), $this->payload([
                'description' => '<h2>Pogled</h2><p onclick="x()">Na <strong>morje</strong><script>alert(1)</script></p>'
                    .'<p><a href="https://example.com">splet</a> <a href="javascript:alert(1)">zlo</a></p><img src="x">',
                'amenities' => ['wifi', ' Savna ', 'wifi', 'sea_view'],
            ]))
            ->assertSessionHasNoErrors();

        $resource = $this->resource->fresh();
        $this->assertStringContainsString('<h2>Pogled</h2>', $resource->description);
        $this->assertStringContainsString('<strong>morje</strong>', $resource->description);
        $this->assertStringNotContainsString('script', $resource->description);
        $this->assertStringNotContainsString('onclick', $resource->description);
        $this->assertStringNotContainsString('javascript', $resource->description);
        $this->assertStringNotContainsString('<img', $resource->description);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $resource->description);
        $this->assertSame(['wifi', 'Savna', 'sea_view'], $resource->amenities);

        // Prazen urejevalnik pomeni brez opisa
        $this->actingAs($this->owner)
            ->put(route('company.resources.update', $this->resource), $this->payload(['description' => '<p></p>']));
        $this->assertNull($this->resource->fresh()->description);
    }

    public function test_photos_are_resized_reordered_and_deleted(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.resource-photos.store', $this->resource), [
                'photos' => [
                    UploadedFile::fake()->image('soba.jpg', 2400, 1600),
                    UploadedFile::fake()->image('kopalnica.png', 800, 600),
                ],
            ])
            ->assertSessionHasNoErrors();

        $photos = $this->resource->photos()->get();
        $this->assertCount(2, $photos);
        $this->assertSame([1920, 1280], [$photos[0]->width, $photos[0]->height]);
        $this->assertSame([800, 600], [$photos[1]->width, $photos[1]->height]);
        $this->assertSame($this->company->id, $photos[0]->company_id);
        Storage::disk('public')->assertExists([$photos[0]->path, $photos[0]->thumb_path]);
        $this->assertStringEndsWith('.webp', $photos[0]->path);

        $this->actingAs($this->owner)
            ->put(route('company.resource-photos.reorder', $this->resource), ['ids' => [$photos[1]->id, $photos[0]->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$photos[1]->id, $photos[0]->id], $this->resource->photos()->pluck('id')->all());

        $this->actingAs($this->owner)->delete(route('company.resource-photos.destroy', $photos[0]))->assertRedirect();
        $this->assertSame(1, $this->resource->photos()->count());
        Storage::disk('public')->assertMissing([$photos[0]->path, $photos[0]->thumb_path]);
    }

    public function test_photo_upload_rejects_non_images_and_respects_limit(): void
    {
        $this->actingAs($this->owner)
            ->post(route('company.resource-photos.store', $this->resource), [
                'photos' => [UploadedFile::fake()->create('cenik.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('photos.0');

        foreach (range(1, ResourcePhoto::MAX_PER_RESOURCE) as $i) {
            ResourcePhoto::create(['resource_id' => $this->resource->id, 'path' => "p{$i}", 'thumb_path' => "t{$i}", 'width' => 1, 'height' => 1]);
        }

        $this->actingAs($this->owner)
            ->post(route('company.resource-photos.store', $this->resource), [
                'photos' => [UploadedFile::fake()->image('ena.jpg')],
            ])
            ->assertSessionHasErrors('photos');
    }

    public function test_photos_of_another_company_are_not_reachable(): void
    {
        $other = $this->createCompany(name: 'Druga');
        $otherType = BookingPresets::apply($other, 'hotel');
        $otherResource = Resource::withoutGlobalScopes()->where('resource_type_id', $otherType->id)->firstOrFail();
        $photo = ResourcePhoto::create(['resource_id' => $otherResource->id, 'path' => 'a', 'thumb_path' => 'b', 'width' => 1, 'height' => 1]);

        $this->actingAs($this->owner)->delete(route('company.resource-photos.destroy', $photo))->assertNotFound();
        $this->actingAs($this->owner)
            ->post(route('company.resource-photos.store', $otherResource), ['photos' => [UploadedFile::fake()->image('x.jpg')]])
            ->assertNotFound();

        // Zaposleni (brez urejanja ponudbe) fotografij ne nalaga
        $staff = $this->memberOf($this->company, RoleTemplates::STAFF);
        $this->actingAs($staff)
            ->post(route('company.resource-photos.store', $this->resource), ['photos' => [UploadedFile::fake()->image('x.jpg')]])
            ->assertForbidden();
    }

    public function test_public_page_and_api_show_details(): void
    {
        $this->resource->update([
            'description' => '<p>Svetel apartma.</p><ul><li>Klima</li></ul>',
            'amenities' => ['wifi', 'Savna'],
        ]);
        ResourcePhoto::create(['resource_id' => $this->resource->id, 'path' => 'p.webp', 'thumb_path' => 't.webp', 'width' => 1920, 'height' => 1280]);

        $this->get("/apartmaji-morje/{$this->type->slug}")
            ->assertInertia(fn ($page) => $page
                ->component('site/book')
                ->where('resources.0.description_html', '<p>Svetel apartma.</p><ul><li>Klima</li></ul>')
                ->where('resources.0.amenities.0', ['key' => 'wifi', 'label' => 'Wi-Fi'])
                ->where('resources.0.amenities.1', ['key' => null, 'label' => 'Savna'])
                ->has('resources.0.photos', 1)
                ->where('resources.0.photos.0.width', 1920));

        // Mobilna aplikacija dobi opis tudi kot navadno besedilo
        $this->getJson("/api/v1/companies/apartmaji-morje/offers/{$this->type->slug}")
            ->assertOk()
            ->assertJsonPath('resources.0.description', "Svetel apartma.\n\n• Klima")
            ->assertJsonPath('resources.0.photos.0.height', 1280);
    }

    public function test_plain_text_conversion(): void
    {
        $this->assertSame('<p>Prva vrstica<br>druga &amp; tretja</p><p>Nov odstavek</p>', RichText::fromPlain("Prva vrstica\ndruga & tretja\n\nNov odstavek"));
        $this->assertNull(RichText::fromPlain('  '));
        $this->assertSame("Naslov\n\nBesedilo", RichText::toPlain('<h2>Naslov</h2><p>Besedilo</p>'));
    }
}
