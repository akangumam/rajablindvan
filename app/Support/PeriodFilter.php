<?php

namespace App\Support;

use Carbon\Carbon;

class PeriodFilter
{
    public const OPTIONS = [
        'this_month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
        'all'        => 'Semua Waktu',
        'custom'     => 'Rentang Custom',
    ];

    public static function options(): array
    {
        return self::OPTIONS;
    }

    public static function normalize(?string $period, string $default = 'this_month'): string
    {
        $period = (string) $period;
        if (array_key_exists($period, self::OPTIONS)) {
            return $period;
        }
        return array_key_exists($default, self::OPTIONS) ? $default : 'this_month';
    }

    /**
     * Resolve period preset or custom date range into Carbon bounds and UI labels.
     *
     * @return array{period: string, start: ?Carbon, end: ?Carbon, label: string, btnLabel: string}
     */
    public static function resolve(
        ?string $period,
        ?string $customStart = null,
        ?string $customEnd = null,
        string $default = 'this_month'
    ): array {
        $normalized = self::normalize($period, $default);
        $now = Carbon::now();

        if ($normalized === 'all') {
            return [
                'period'   => 'all',
                'start'    => null,
                'end'      => null,
                'label'    => 'Semua Waktu',
                'btnLabel' => 'Semua Waktu',
            ];
        }

        if ($normalized === 'custom' && $customStart && $customEnd) {
            try {
                $startDt = Carbon::parse($customStart)->startOfDay();
                $endDt   = Carbon::parse($customEnd)->endOfDay();
                if ($startDt->gt($endDt)) {
                    [$startDt, $endDt] = [$endDt->copy()->startOfDay(), $startDt->copy()->endOfDay()];
                }
                return [
                    'period'   => 'custom',
                    'start'    => $startDt,
                    'end'      => $endDt,
                    'label'    => $startDt->format('d M Y') . ' – ' . $endDt->format('d M Y'),
                    'btnLabel' => $startDt->format('d/m/y') . ' - ' . $endDt->format('d/m/y'),
                ];
            } catch (\Throwable $e) {
                $normalized = self::normalize($default, 'this_month');
            }
        } elseif ($normalized === 'custom') {
            $normalized = self::normalize($default, 'this_month');
        }

        if ($normalized === 'last_month') {
            $lastMonth = $now->copy()->subMonthNoOverflow();
            return [
                'period'   => 'last_month',
                'start'    => $lastMonth->copy()->startOfMonth(),
                'end'      => $lastMonth->copy()->endOfMonth(),
                'label'    => $lastMonth->format('F Y'),
                'btnLabel' => 'Bulan Lalu',
            ];
        }

        if ($normalized === 'all') {
            return [
                'period'   => 'all',
                'start'    => null,
                'end'      => null,
                'label'    => 'Semua Waktu',
                'btnLabel' => 'Semua Waktu',
            ];
        }

        return [
            'period'   => 'this_month',
            'start'    => $now->copy()->startOfMonth(),
            'end'      => $now->copy()->endOfMonth(),
            'label'    => $now->format('F Y'),
            'btnLabel' => 'Bulan Ini',
        ];
    }
}
