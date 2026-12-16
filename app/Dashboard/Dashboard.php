<?php

namespace App\Dashboard;

use App\Dashboard\Widgets\HourlyUsage;
use App\Dashboard\Widgets\Onboarding;
use App\Dashboard\Widgets\PendingBookings;
use App\Dashboard\Widgets\RecentBookings;
use App\Dashboard\Widgets\ServiceAgenda;
use App\Dashboard\Widgets\Sessions;
use App\Dashboard\Widgets\Stats;
use App\Dashboard\Widgets\Stays;
use App\Dashboard\Widgets\Trend;

/**
 * Privzeta nadzorna plošča: gradniki v tem vrstnem redu, vsak le, če velja za podjetje
 * (načini rezervacij) in uporabnika (pravice).
 */
class Dashboard
{
    /** @var list<class-string<Widget>> */
    private const WIDGETS = [
        Onboarding::class,
        Stats::class,
        PendingBookings::class,
        ServiceAgenda::class,
        Stays::class,
        Sessions::class,
        HourlyUsage::class,
        Trend::class,
        RecentBookings::class,
    ];

    /**
     * @return list<Widget>
     */
    public function widgets(DashboardContext $context): array
    {
        return array_values(array_filter(
            array_map(fn (string $class) => app($class), self::WIDGETS),
            fn (Widget $widget) => $widget->applies($context),
        ));
    }

    /**
     * Postavitev (takoj, za okvirje med nalaganjem).
     *
     * @return list<array{key: string, size: string}>
     */
    public function layout(DashboardContext $context): array
    {
        $items = array_map(
            fn (Widget $w) => ['key' => $w->key(), 'size' => $w->size($context)],
            $this->widgets($context),
        );

        // Čakajoče in nedavne sodijo skupaj (oboje "zdaj"): nedavne premakni za čakajoče
        $keys = array_column($items, 'key');
        $pending = array_search('pending', $keys, true);
        $recent = array_search('recent', $keys, true);

        if ($pending !== false && $recent !== false) {
            $moved = array_splice($items, $recent, 1);
            array_splice($items, $pending + 1, 0, $moved);
        }

        return $this->pairHalves($items);
    }

    /**
     * Polovični gradnik brez soseda v isti vrstici razširi na celo širino.
     *
     * @param  list<array{key: string, size: string}>  $items
     * @return list<array{key: string, size: string}>
     */
    private function pairHalves(array $items): array
    {
        $run = [];

        foreach ($items as $i => $item) {
            if ($item['size'] === 'half') {
                $run[] = $i;

                continue;
            }

            if (count($run) % 2 === 1) {
                $items[end($run)]['size'] = 'full';
            }
            $run = [];
        }

        if (count($run) % 2 === 1) {
            $items[end($run)]['size'] = 'full';
        }

        return $items;
    }

    /**
     * Podatki vseh gradnikov (naložijo se naknadno).
     *
     * @return array<string, array<string, mixed>>
     */
    public function data(DashboardContext $context): array
    {
        $data = [];

        foreach ($this->widgets($context) as $widget) {
            $data[$widget->key()] = $widget->data($context);
        }

        return $data;
    }
}
