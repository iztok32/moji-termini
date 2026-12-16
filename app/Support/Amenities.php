<?php

namespace App\Support;

/**
 * Katalog opreme virov (nastanitve, vozila, igrišča …). Ključ je stalen; ikono mu določi React
 * (resources/js/lib/amenity-icons.ts). Vir ima lahko tudi lastne postavke (poljubno besedilo).
 */
class Amenities
{
    /**
     * @return array<string, string> ključ => slovensko ime (ključ prevoda)
     */
    public static function catalog(): array
    {
        return [
            'wifi' => 'Wi-Fi',
            'parking' => 'Parkirišče',
            'air_conditioning' => 'Klimatska naprava',
            'heating' => 'Ogrevanje',
            'kitchen' => 'Kuhinja',
            'fridge' => 'Hladilnik',
            'microwave' => 'Mikrovalovna pečica',
            'coffee_machine' => 'Kavni aparat',
            'dishwasher' => 'Pomivalni stroj',
            'washing_machine' => 'Pralni stroj',
            'tv' => 'Televizija',
            'workspace' => 'Delovni prostor',
            'bathtub' => 'Kad',
            'shower' => 'Tuš',
            'hairdryer' => 'Sušilec za lase',
            'iron' => 'Likalnik',
            'linen' => 'Posteljnina in brisače',
            'baby_cot' => 'Otroška posteljica',
            'balcony' => 'Balkon ali terasa',
            'garden' => 'Vrt',
            'grill' => 'Žar',
            'sea_view' => 'Pogled na morje',
            'beach' => 'Bližina plaže',
            'pool' => 'Bazen',
            'pets' => 'Hišni ljubljenčki dovoljeni',
            'non_smoking' => 'Nekadilsko',
            'accessible' => 'Dostop za invalide',
            'elevator' => 'Dvigalo',
            'bike_storage' => 'Shramba za kolesa',
            'ev_charger' => 'Polnilnica za električna vozila',
        ];
    }

    /**
     * Možnosti za urejanje: [{key, label}] v jeziku uporabnika.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function options(): array
    {
        return collect(self::catalog())
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => __($label)])
            ->values()
            ->all();
    }

    /**
     * Oprema vira za prikaz: postavke iz kataloga dobijo ključ (za ikono), lastne ključ null.
     *
     * @param  list<string>|null  $amenities
     * @return list<array{key: string|null, label: string}>
     */
    public static function present(?array $amenities): array
    {
        $catalog = self::catalog();

        return collect($amenities ?? [])
            ->map(fn (string $item) => isset($catalog[$item])
                ? ['key' => $item, 'label' => __($catalog[$item])]
                : ['key' => null, 'label' => $item])
            ->values()
            ->all();
    }
}
