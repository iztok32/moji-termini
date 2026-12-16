<?php

namespace App\Dashboard\Widgets;

use App\Dashboard\DashboardContext;
use App\Dashboard\Widget;
use App\Enums\BookingMode;
use App\Models\Booking;
use App\Models\Resource;
use App\Models\ResourcePhoto;
use App\Models\ResourceType;
use App\Models\WorkingHour;

/**
 * Koraki za začetek (ponudba, viri, delovni čas, fotografije, deljenje povezave, zaposleni).
 * Prikaže se urejevalcem ponudbe, dokler ni vse opravljeno.
 */
class Onboarding extends Widget
{
    /** @var list<array{key: string, label: string, hint: string, done: bool, href: string}>|null */
    private ?array $steps = null;

    public function key(): string
    {
        return 'onboarding';
    }

    public function applies(DashboardContext $context): bool
    {
        if (! $context->allows('services.edit')) {
            return false;
        }

        return collect($this->steps($context))->contains(fn (array $s) => ! $s['done']);
    }

    public function data(DashboardContext $context): array
    {
        return [
            'steps' => $this->steps($context),
            'public_url' => route('site.company', $context->company->slug),
        ];
    }

    /**
     * @return list<array{key: string, label: string, hint: string, done: bool, href: string}>
     */
    private function steps(DashboardContext $context): array
    {
        if ($this->steps !== null) {
            return $this->steps;
        }

        $types = $context->types();
        $firstType = $types->first();
        $offerHref = $firstType ? route('company.resource-types.edit', $firstType) : route('company.resource-types.create');

        // Viri: potrebni pri vseh načinih razen pri terminih (skupinske vadbe delujejo brez njih)
        $needResources = $types->reject(fn (ResourceType $t) => $t->booking_mode === BookingMode::Timeslot);
        $withResources = Resource::query()->active()->whereIn('resource_type_id', $needResources->pluck('id'))
            ->distinct()->pluck('resource_type_id');
        $missingResources = $needResources->first(fn (ResourceType $t) => ! $withResources->contains($t->id));

        // Delovni čas: storitve in urni najem
        $needHours = $types->filter(fn (ResourceType $t) => in_array($t->booking_mode, [BookingMode::Service, BookingMode::Hourly], true));
        $withHours = WorkingHour::query()->whereIn('resource_type_id', $needHours->pluck('id'))->distinct()->pluck('resource_type_id');
        $missingHours = $needHours->first(fn (ResourceType $t) => ! $withHours->contains($t->id));

        $steps = [
            [
                'key' => 'offer',
                'label' => __('Dodajte ponudbo'),
                'hint' => __('Kaj stranke rezervirajo: storitve, termine, sobe, igrišča …'),
                'done' => $types->isNotEmpty(),
                'href' => route('company.resource-types.create'),
            ],
            [
                'key' => 'resources',
                'label' => __('Dodajte vire'),
                'hint' => __('Izvajalce, sobe, vozila ali igrišča, ki jih stranke rezervirajo.'),
                'done' => $types->isNotEmpty() && $missingResources === null,
                'href' => $missingResources ? route('company.resource-types.edit', $missingResources) : $offerHref,
            ],
        ];

        if ($needHours->isNotEmpty()) {
            $steps[] = [
                'key' => 'hours',
                'label' => __('Nastavite delovni čas'),
                'hint' => __('Brez delovnega časa stranke ne vidijo prostih terminov.'),
                'done' => $missingHours === null,
                'href' => $missingHours ? route('company.resource-types.edit', $missingHours) : $offerHref,
            ];
        }

        $nightly = $context->typesOf(BookingMode::Nightly);

        if ($nightly->isNotEmpty()) {
            $steps[] = [
                'key' => 'photos',
                'label' => __('Dodajte fotografije in opis'),
                'hint' => __('Gostje se lažje odločijo, ko vidijo nastanitev in opremo.'),
                'done' => ResourcePhoto::query()->whereHas('resource', fn ($q) => $q->whereIn('resource_type_id', $nightly->pluck('id')))->exists(),
                'href' => route('company.resource-types.edit', $nightly->first()),
            ];
        }

        $steps[] = [
            'key' => 'share',
            'label' => __('Delite povezavo do svoje strani'),
            'hint' => __('Objavite jo na spletni strani, Facebooku ali v Google Business profilu.'),
            'done' => Booking::query()->exists(),
            'href' => route('site.company', $context->company->slug),
        ];

        if ($context->allows('members.invite')) {
            $steps[] = [
                'key' => 'members',
                'label' => __('Povabite sodelavce'),
                'hint' => __('Vsak dobi svoj dostop in vlogo s pravicami.'),
                'done' => $context->company->members()->count() > 1,
                'href' => route('company.members.index'),
            ];
        }

        return $this->steps = $steps;
    }
}
