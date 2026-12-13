<?php

/*
 * Register modulov in pravic (docs/zasnova/vloge-in-pravice.md).
 *
 * Pravica je "<modul>.<akcija>". V bazi je shranjeno samo, katera vloga ima katero pravico;
 * nova pravica ne potrebuje migracije. Po spremembi poženi `php artisan permissions:types`.
 *
 * - actions: akcije modula
 * - nav:     element menija (ime poti, ikona, vrstni red); poti, ki še ne obstaja, meni preskoči
 */

return [

    'modules' => [

        'bookings' => [
            'label' => 'Rezervacije',
            'actions' => ['view', 'create', 'edit', 'delete', 'view_all'],
            'nav' => ['route' => 'company.bookings.index', 'icon' => 'calendar', 'order' => 10],
        ],

        'customers' => [
            'label' => 'Stranke',
            'actions' => ['view', 'create', 'edit', 'delete', 'export'],
            'nav' => ['route' => 'company.customers.index', 'icon' => 'contact', 'order' => 20],
        ],

        // Tipi rezervacij (termini, storitve, nočitve, urni najem) z viri, storitvami in termini
        'services' => [
            'label' => 'Ponudba',
            'actions' => ['view', 'create', 'edit', 'delete'],
            'nav' => ['route' => 'company.resource-types.index', 'icon' => 'list', 'order' => 30],
        ],

        'schedule' => [
            'label' => 'Urnik',
            'actions' => ['view', 'edit'],
            'nav' => ['route' => 'company.schedule.index', 'icon' => 'clock', 'order' => 40],
        ],

        'members' => [
            'label' => 'Zaposleni',
            'actions' => ['view', 'invite', 'edit', 'remove'],
            'nav' => ['route' => 'company.members.index', 'icon' => 'users', 'order' => 50],
        ],

        'roles' => [
            'label' => 'Vloge in pravice',
            'actions' => ['view', 'manage'],
            'nav' => ['route' => 'company.roles.index', 'icon' => 'shield', 'order' => 60],
        ],

        'website' => [
            'label' => 'Predstavitvena stran',
            'actions' => ['view', 'edit'],
            'nav' => ['route' => 'company.website.edit', 'icon' => 'globe', 'order' => 70],
        ],

        'settings' => [
            'label' => 'Nastavitve podjetja',
            'actions' => ['view', 'edit'],
            'nav' => ['route' => 'company.settings.edit', 'icon' => 'settings', 'order' => 80],
        ],

        'audit' => [
            'label' => 'Dnevnik sprememb',
            'actions' => ['view'],
            'nav' => ['route' => 'company.audit.index', 'icon' => 'history', 'order' => 85],
        ],

        'billing' => [
            'label' => 'Paket in plačila',
            'actions' => ['view', 'manage'],
            'nav' => ['route' => 'company.billing.index', 'icon' => 'credit-card', 'order' => 90],
        ],

    ],

    // Oznake akcij v matriki pravic; akcija brez oznake se prikaže s ključem
    'action_labels' => [
        'view' => 'Ogled',
        'create' => 'Dodajanje',
        'edit' => 'Urejanje',
        'delete' => 'Brisanje',
        'view_all' => 'Ogled vseh',
        'export' => 'Izvoz',
        'invite' => 'Vabljenje',
        'remove' => 'Odstranjevanje',
        'manage' => 'Upravljanje',
    ],

    // Meni platforme (samo superadmin)
    'platform_nav' => [
        ['label' => 'Pregled', 'route' => 'platform.dashboard', 'icon' => 'gauge'],
        ['label' => 'Podjetja', 'route' => 'platform.companies.index', 'icon' => 'building'],
        ['label' => 'Uporabniki', 'route' => 'platform.users.index', 'icon' => 'users'],
        ['label' => 'Paketi', 'route' => 'platform.plans.index', 'icon' => 'package'],
        ['label' => 'Moduli', 'route' => 'platform.modules.index', 'icon' => 'blocks'],
        ['label' => 'Dnevnik sprememb', 'route' => 'platform.audit.index', 'icon' => 'history'],
    ],

];
