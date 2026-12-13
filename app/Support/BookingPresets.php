<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Resource;
use App\Models\ResourceType;
use App\Models\Service;
use App\Models\Timeslot;
use App\Models\WorkingHour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Predloge tipov ponudbe za hiter začetek. Predloga nastavi način rezervacije in smiselna pravila;
 * z $withSamples doda še vzorčne vire, storitve, termine in delovni čas.
 */
class BookingPresets
{
    /**
     * @return array<string, array{label: string, type: array<string, mixed>, resources?: list<array<string, mixed>>, services?: list<array<string, mixed>>, timeslots?: list<array<string, mixed>>, hours?: list<array{0: int, 1: string, 2: string}>}>
     */
    public static function all(): array
    {
        $weekdays = fn (string $from, string $to) => array_map(fn (int $day) => [$day, $from, $to], [1, 2, 3, 4, 5]);

        return [
            'riding' => [
                'label' => __('Jahanje (termini s konji)'),
                'type' => [
                    'name' => __('Jahanje'),
                    'description' => __('Ure jahanja v skupinah. Izberite termin in konja.'),
                    'icon' => 'paw-print',
                    'color' => '#a16207',
                    'booking_mode' => 'timeslot',
                    'resource_label' => __('Konj'),
                    'resource_selection' => 'customer',
                    'cancellation_hours' => 48,
                    'max_advance_days' => 14,
                ],
                'resources' => [
                    ['name' => __('Bela'), 'properties' => [['label' => __('Starost'), 'value' => __('12 let')]]],
                    ['name' => __('Luna'), 'properties' => [['label' => __('Starost'), 'value' => __('9 let')]]],
                    ['name' => __('Max'), 'properties' => [['label' => __('Starost'), 'value' => __('15 let')]]],
                ],
                'timeslots' => [
                    ['name' => __('Začetniki'), 'weekdays' => [2, 4], 'start_time' => '17:00', 'end_time' => '18:00', 'capacity' => 3, 'price' => 25],
                    ['name' => __('Nadaljevalni'), 'weekdays' => [2, 4], 'start_time' => '18:00', 'end_time' => '19:00', 'capacity' => 3, 'price' => 25],
                    ['name' => __('Vikend izjah'), 'weekdays' => [6], 'start_time' => '10:00', 'end_time' => '12:00', 'capacity' => 3, 'price' => 45],
                ],
            ],

            'group_classes' => [
                'label' => __('Skupinska vadba (joga, fitnes …)'),
                'type' => [
                    'name' => __('Skupinska vadba'),
                    'description' => __('Prijavite se na vadbo. Število mest je omejeno.'),
                    'icon' => 'users',
                    'color' => '#7c3aed',
                    'booking_mode' => 'timeslot',
                    'resource_label' => __('Dvorana'),
                    'resource_selection' => 'staff',
                    'allow_guests' => true,
                    'cancellation_hours' => 6,
                    'max_advance_days' => 21,
                    'max_quantity_per_booking' => 2,
                ],
                'timeslots' => [
                    ['name' => __('Jutranja joga'), 'weekdays' => [1, 3, 5], 'start_time' => '07:00', 'end_time' => '08:00', 'capacity' => 12, 'price' => 10],
                    ['name' => __('Pilates'), 'weekdays' => [2, 4], 'start_time' => '19:00', 'end_time' => '20:00', 'capacity' => 10, 'price' => 12],
                ],
            ],

            'hairdresser' => [
                'label' => __('Frizerski / kozmetični salon (storitve)'),
                'type' => [
                    'name' => __('Frizerski salon'),
                    'description' => __('Izberite storitev, frizerja in prost termin.'),
                    'icon' => 'scissors',
                    'color' => '#db2777',
                    'booking_mode' => 'service',
                    'resource_label' => __('Frizer'),
                    'resource_selection' => 'auto',
                    'allow_guests' => true,
                    'cancellation_hours' => 24,
                    'min_advance_minutes' => 60,
                    'max_advance_days' => 60,
                    'slot_interval_minutes' => 15,
                ],
                'resources' => [
                    ['name' => __('Maja')],
                    ['name' => __('Tina')],
                ],
                'services' => [
                    ['name' => __('Moško striženje'), 'duration_minutes' => 30, 'buffer_minutes' => 0, 'price' => 18],
                    ['name' => __('Žensko striženje'), 'duration_minutes' => 45, 'buffer_minutes' => 15, 'price' => 30],
                    ['name' => __('Barvanje'), 'duration_minutes' => 90, 'buffer_minutes' => 15, 'price' => 55],
                ],
                'hours' => [
                    [1, '08:00', '16:00'], [2, '12:00', '20:00'], [3, '08:00', '16:00'],
                    [4, '12:00', '20:00'], [5, '08:00', '14:00'], [6, '08:00', '12:00'],
                ],
            ],

            'consulting' => [
                'label' => __('Posveti, terapije, pregledi (storitve)'),
                'type' => [
                    'name' => __('Posveti'),
                    'description' => __('Izberite vrsto obravnave in prost termin.'),
                    'icon' => 'stethoscope',
                    'color' => '#0891b2',
                    'booking_mode' => 'service',
                    'resource_label' => __('Terapevt'),
                    'resource_selection' => 'customer',
                    'allow_guests' => true,
                    'cancellation_hours' => 24,
                    'min_advance_minutes' => 120,
                    'max_advance_days' => 60,
                    'slot_interval_minutes' => 30,
                ],
                'resources' => [
                    ['name' => __('Terapevt 1')],
                ],
                'services' => [
                    ['name' => __('Prvi pregled'), 'duration_minutes' => 60, 'buffer_minutes' => 10, 'price' => 50],
                    ['name' => __('Kontrolna obravnava'), 'duration_minutes' => 30, 'buffer_minutes' => 10, 'price' => 35],
                ],
                'hours' => $weekdays('08:00', '15:00'),
            ],

            'car_rental' => [
                'label' => __('Najem avtomobilov (dnevi)'),
                'type' => [
                    'name' => __('Najem avtomobilov'),
                    'description' => __('Izberite avto in obdobje najema.'),
                    'icon' => 'car',
                    'color' => '#2563eb',
                    'booking_mode' => 'nightly',
                    'resource_label' => __('Avto'),
                    'resource_selection' => 'customer',
                    'allow_guests' => true,
                    'requires_approval' => true,
                    'cancellation_hours' => 48,
                    'max_advance_days' => 365,
                    'nightly_unit' => 'day',
                    'check_in_time' => '08:00',
                    'check_out_time' => '18:00',
                    'min_units' => 1,
                    'max_units' => 30,
                ],
                'resources' => [
                    ['name' => __('VW Golf'), 'max_guests' => 5, 'price' => 45, 'properties' => [['label' => __('Menjalnik'), 'value' => __('ročni')], ['label' => __('Gorivo'), 'value' => 'dizel']]],
                    ['name' => __('Škoda Octavia Combi'), 'max_guests' => 5, 'price' => 55, 'properties' => [['label' => __('Menjalnik'), 'value' => 'samodejni'], ['label' => __('Gorivo'), 'value' => 'bencin']]],
                    ['name' => __('Renault Trafic'), 'max_guests' => 9, 'price' => 85, 'properties' => [['label' => __('Sedeži'), 'value' => '9']]],
                ],
            ],

            'glamping' => [
                'label' => __('Glamping / počitniške hiške (nočitve)'),
                'type' => [
                    'name' => __('Glamping hiške'),
                    'description' => __('Izberite hiško in datume bivanja.'),
                    'icon' => 'tent',
                    'color' => '#15803d',
                    'booking_mode' => 'nightly',
                    'resource_label' => __('Hiška'),
                    'resource_selection' => 'customer',
                    'allow_guests' => true,
                    'requires_approval' => true,
                    'cancellation_hours' => 168,
                    'max_advance_days' => 365,
                    'nightly_unit' => 'night',
                    'check_in_time' => '15:00',
                    'check_out_time' => '10:00',
                    'min_units' => 2,
                    'max_units' => 14,
                ],
                'resources' => [
                    ['name' => __('Gozdna hiška'), 'max_guests' => 2, 'price' => 120, 'properties' => [['label' => __('Postelja'), 'value' => __('1 × 180 cm')], ['label' => __('Masažna kad'), 'value' => 'da']]],
                    ['name' => __('Travniška hiška'), 'max_guests' => 4, 'price' => 150, 'properties' => [['label' => __('Postelji'), 'value' => __('2 × 160 cm')]]],
                ],
            ],

            'hotel' => [
                'label' => __('Sobe / apartmaji (nočitve)'),
                'type' => [
                    'name' => __('Sobe'),
                    'description' => __('Izberite datume bivanja in sobo.'),
                    'icon' => 'bed-double',
                    'color' => '#0f766e',
                    'booking_mode' => 'nightly',
                    'resource_label' => __('Soba'),
                    'resource_selection' => 'customer',
                    'allow_guests' => true,
                    'cancellation_hours' => 72,
                    'max_advance_days' => 365,
                    'nightly_unit' => 'night',
                    'check_in_time' => '14:00',
                    'check_out_time' => '11:00',
                    'min_units' => 1,
                ],
                'resources' => [
                    ['name' => __('Dvoposteljna soba 101'), 'max_guests' => 2, 'price' => 89],
                    ['name' => __('Dvoposteljna soba 102'), 'max_guests' => 2, 'price' => 89],
                    ['name' => __('Družinska soba 201'), 'max_guests' => 4, 'price' => 139],
                ],
            ],

            'court' => [
                'label' => __('Najem igrišča / dvorane (ure)'),
                'type' => [
                    'name' => __('Teniška igrišča'),
                    'description' => __('Rezervirajte igrišče po urah.'),
                    'icon' => 'trophy',
                    'color' => '#ea580c',
                    'booking_mode' => 'hourly',
                    'resource_label' => __('Igrišče'),
                    'resource_selection' => 'customer',
                    'cancellation_hours' => 12,
                    'max_advance_days' => 14,
                    'slot_interval_minutes' => 60,
                    'min_duration_minutes' => 60,
                    'max_duration_minutes' => 180,
                ],
                'resources' => [
                    ['name' => __('Igrišče 1'), 'price' => 15],
                    ['name' => __('Igrišče 2'), 'price' => 15],
                ],
                'hours' => [
                    [1, '07:00', '22:00'], [2, '07:00', '22:00'], [3, '07:00', '22:00'],
                    [4, '07:00', '22:00'], [5, '07:00', '22:00'], [6, '08:00', '20:00'], [7, '08:00', '20:00'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string, mode: string}>
     */
    public static function options(): array
    {
        return array_values(collect(self::all())
            ->map(fn (array $preset, string $key) => [
                'value' => $key,
                'label' => $preset['label'],
                'mode' => (string) $preset['type']['booking_mode'],
            ])
            ->all());
    }

    /**
     * Ustvari tip ponudbe po predlogi (in po želji vzorčne vire, storitve, termine, delovni čas).
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function apply(Company $company, string $key, bool $withSamples = true, array $overrides = []): ResourceType
    {
        $preset = self::all()[$key] ?? throw new \InvalidArgumentException("Neznana predloga: {$key}");

        return DB::transaction(function () use ($company, $preset, $withSamples, $overrides) {
            $attributes = array_merge($preset['type'], $overrides);

            $type = new ResourceType($attributes);
            $type->company_id = $company->id;
            $type->slug = self::uniqueSlug($company, (string) $attributes['name']);
            $type->display_order = self::nextOrder($company);
            $type->save();

            if (! $withSamples) {
                return $type;
            }

            // company_id izrecno: predloge se uporabljajo tudi v seederju, kjer dogodki modelov ne tečejo
            $owner = ['company_id' => $company->id, 'resource_type_id' => $type->id];

            foreach ($preset['resources'] ?? [] as $i => $resource) {
                Resource::create($resource + $owner + ['display_order' => $i]);
            }
            foreach ($preset['services'] ?? [] as $i => $service) {
                Service::create($service + $owner + ['display_order' => $i]);
            }
            foreach ($preset['timeslots'] ?? [] as $i => $timeslot) {
                Timeslot::create($timeslot + $owner + ['display_order' => $i]);
            }
            foreach ($preset['hours'] ?? [] as [$day, $from, $to]) {
                WorkingHour::create($owner + ['weekday' => $day, 'start_time' => $from, 'end_time' => $to]);
            }

            return $type;
        });
    }

    /** Slug, edinstven znotraj podjetja (tudi med izbrisanimi tipi). */
    public static function uniqueSlug(Company $company, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'ponudba';
        $slug = $base;
        $i = 2;

        while (ResourceType::withoutGlobalScope('company')
            ->withTrashed()
            ->where('company_id', $company->id)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public static function nextOrder(Company $company): int
    {
        return (int) ResourceType::withoutGlobalScope('company')->where('company_id', $company->id)->max('display_order') + 1;
    }
}
