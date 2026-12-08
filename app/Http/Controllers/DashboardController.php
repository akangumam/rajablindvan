<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vehicle;
use App\Models\Order;
use App\Models\FuelFill;
use App\Models\Maintenance;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Investor;
use App\Models\Location;
use App\Models\HistoryRecord;
use App\Http\Middleware\LocationFilter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $locationId = LocationFilter::getLocationId();
        $scopedVehicleIds = ($user && $user->isInvestor())
            ? ($user->getOwnedVehicleIds() ?: [0])
            : null;

        if ($request->has('vehicle_id')) {
            session(['selected_vehicle_id' => $request->vehicle_id]);
        }
        
        $vehicles = $this->getVehicles($locationId, $scopedVehicleIds);
        
        $locationStats = $this->getLocationStats($locationId);
        
        $stnkMonitoring = $this->getStnkMonitoring($vehicles);
        $kirMonitoring = $this->getKirMonitoring($vehicles);
        $gpsMonitoring = $this->getGpsMonitoring($vehicles);
        $oilChangeMonitoring = $this->getOilChangeMonitoring($vehicles);
        
        $fleetStats = $this->getFleetStats($locationId, $scopedVehicleIds);
        
        $canViewFinancials = auth()->user()?->canViewFinancials() ?? false;
        $isInvestorUser    = ($user && $user->isInvestor());

        $finPeriod = (string) $request->input('fin_period', 'this_month');
        $allowedPeriods = ['this_month', 'last_month', 'last_30_days', 'last_3_months', 'last_6_months', 'last_year', 'all', 'custom'];
        if (!in_array($finPeriod, $allowedPeriods, true)) {
            $finPeriod = 'this_month';
        }
        $finStart = $request->input('fin_start');
        $finEnd   = $request->input('fin_end');

        $investors = (!$isInvestorUser && $canViewFinancials && Schema::hasTable('investors'))
            ? Investor::withCount('vehicles')->orderBy('name')->get(['id', 'name', 'status'])
            : collect();

        $rawOwnership = $request->input('fin_ownership', ['all']);
        if (is_string($rawOwnership)) {
            $rawOwnership = [$rawOwnership];
        }
        if (!is_array($rawOwnership) || empty($rawOwnership)) {
            $rawOwnership = ['all'];
        }
        $validOwnershipTokens = ['all', 'company'];
        foreach ($investors as $inv) {
            $validOwnershipTokens[] = 'investor_' . $inv->id;
        }
        $finOwnership = array_values(array_unique(array_intersect(
            array_map('strval', $rawOwnership),
            $validOwnershipTokens
        )));
        if (empty($finOwnership) || in_array('all', $finOwnership, true) || $isInvestorUser) {
            $finOwnership = ['all'];
        }

        $ownershipResolved = ($canViewFinancials && !$isInvestorUser)
            ? $this->resolveOwnershipFilter($finOwnership, $investors)
            : ['vehicleIds' => null, 'label' => 'Semua Kepemilikan'];

        $periodMeta = $this->resolvePeriodRange($finPeriod, $finStart, $finEnd);

        $financialSummary = $canViewFinancials
            ? $this->getFinancialSummary(
                $locationId,
                $scopedVehicleIds,
                $finPeriod,
                $finStart,
                $finEnd,
                $ownershipResolved['vehicleIds'],
                $ownershipResolved['label']
            )
            : [
                'monthlyIncome'           => 0.0,
                'monthlyExpense'          => 0.0,
                'monthlyProfit'           => 0.0,
                'financialPeriodLabel'    => Carbon::now()->format('F Y'),
                'financialPeriodBtnLabel' => 'Bulan Ini',
                'financialOwnershipLabel' => 'Semua Kepemilikan',
            ];

        $fuelChartData = $canViewFinancials
            ? $this->getFuelExpensesChartData(
                $locationId,
                $scopedVehicleIds,
                $finPeriod,
                $finStart,
                $finEnd,
                $ownershipResolved['vehicleIds']
            )
            : ['labels' => [], 'income' => [], 'expense' => [], 'subtitle' => '6 Bulan Terakhir'];

        if ($request->boolean('fin_partial') && $canViewFinancials) {
            $profit = (float) $financialSummary['monthlyProfit'];
            return response()->json([
                'success'          => true,
                'income'           => (float) $financialSummary['monthlyIncome'],
                'expense'          => (float) $financialSummary['monthlyExpense'],
                'profit'           => $profit,
                'incomeFormatted'  => 'Rp ' . number_format((float) $financialSummary['monthlyIncome'], 0, ',', '.'),
                'expenseFormatted' => 'Rp ' . number_format((float) $financialSummary['monthlyExpense'], 0, ',', '.'),
                'profitFormatted'  => 'Rp ' . number_format(abs($profit), 0, ',', '.'),
                'profitLabel'      => $profit >= 0 ? 'Laba Bersih' : 'Rugi Bersih',
                'isLoss'           => $profit < 0,
                'periodLabel'      => $financialSummary['financialPeriodLabel'],
                'periodBtnLabel'   => $periodMeta['btnLabel'],
                'ownershipLabel'   => $financialSummary['financialOwnershipLabel'],
                'chartLabels'      => $fuelChartData['labels'],
                'chartIncome'      => $fuelChartData['income'],
                'chartExpense'     => $fuelChartData['expense'],
                'chartSubtitle'    => $fuelChartData['subtitle'],
            ]);
        }
        
        $locations = Location::active()->get();
        $selectedLocation = $locationId;
        
        $rentalExpiryMonitoring = $this->getRentalExpiryMonitoring($locationId, $scopedVehicleIds);

        return view('dashboard.main', array_merge([
            'stnkMonitoring' => $stnkMonitoring,
            'kirMonitoring' => $kirMonitoring,
            'gpsMonitoring' => $gpsMonitoring,
            'oilChangeMonitoring' => $oilChangeMonitoring,
            'locationStats' => $locationStats,
            'locations' => $locations,
            'selectedLocation' => $selectedLocation,
            'fuelChartData' => $fuelChartData,
            'rentalExpiryMonitoring' => $rentalExpiryMonitoring,
            'investors' => $investors,
            'finPeriod' => $finPeriod,
            'finStart' => $finStart,
            'finEnd' => $finEnd,
            'finOwnership' => $finOwnership,
        ], $fleetStats, $financialSummary));
    }

    private function getVehicles($locationId, ?array $scopedVehicleIds = null)
    {
        $vehiclesQuery = Vehicle::with(['maintenances' => function($query) {
            $query->where('service_date', '>=', Carbon::now())
                  ->orderBy('service_date', 'asc');
        }])->where('is_active', true);

        if ($scopedVehicleIds !== null) {
            $vehiclesQuery->whereIn('id', $scopedVehicleIds);
        }
        
        if ($locationId) {
            $vehiclesQuery->where('location_id', $locationId);
        }
        
        return $vehiclesQuery->get();
    }
    
    private function getLocationStats($locationId)
    {
        $locationStats = [];
        if (LocationFilter::canAccessAllLocations() && !$locationId) {
            $locations = Location::active()->get();

            // Place names (workshops) to avoid showing them in fleet operational stats
            $placeNames = [];
            try {
                if (Schema::hasTable('places')) {
                    $placeNames = \App\Models\Place::pluck('name')->toArray();
                }
            } catch (\Throwable $e) {}

            foreach ($locations as $location) {
                $locationVehicles = Vehicle::where('location_id', $location->id)
                    ->where('is_active', true)
                    ->count();

                // Skip if this location is a workshop/place and has no fleet vehicles assigned
                if ($locationVehicles === 0 && in_array($location->name, $placeNames)) {
                    continue;
                }
                
                $locationBooked = Vehicle::where('location_id', $location->id)
                    ->where('is_active', true)
                    ->where(function($query) {
                        $query->whereHas('rentals', function($q) {
                            $q->whereIn('status', ['active', 'Active', 'ACTIVE'])
                              ->orWhereIn('status', ['booked', 'Booked', 'BOOKED']);
                        })
                        ->orWhereHas('orders', function($q) {
                            $q->whereIn('status', ['active', 'Active', 'ACTIVE']);
                        });
                    })->count();
                
                $locationAvailable = $locationVehicles - $locationBooked;
                
                $locationStats[] = [
                    'name' => $location->name,
                    'code' => $location->code,
                    'total' => $locationVehicles,
                    'booked' => $locationBooked,
                    'available' => $locationAvailable
                ];
            }
        }
        return $locationStats;
    }
    
    private function getStnkMonitoring($vehicles)
    {
        $stnkMonitoring = [];
        foreach($vehicles as $vehicle) {
            if($vehicle->stnk_expiry_date) {
                $daysUntilExpiry = Carbon::now()->diffInDays(Carbon::parse($vehicle->stnk_expiry_date), false);
                
                if ($daysUntilExpiry <= 30) {
                    $status = $daysUntilExpiry < 0 ? 'red' : 'yellow';
                    
                    $stnkMonitoring[] = [
                        'id' => $vehicle->id,
                        'vehicle_name' => $vehicle->name,
                        'license_plate' => $vehicle->license_plate,
                        'location' => $vehicle->location ? $vehicle->location->name : '-',
                        'days_until_expiry' => abs(round($daysUntilExpiry)),
                        'status' => $status,
                        'expiry_date' => Carbon::parse($vehicle->stnk_expiry_date)->format('d M Y'),
                        'sort_key' => $daysUntilExpiry,
                    ];
                }
            }
        }
        usort($stnkMonitoring, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);
        return array_map(function($item) { unset($item['sort_key']); return $item; }, $stnkMonitoring);
    }
    
    private function getKirMonitoring($vehicles)
    {
        $kirMonitoring = [];
        foreach($vehicles as $vehicle) {
            if($vehicle->kir_expiry_date) {
                $daysUntilExpiry = Carbon::now()->diffInDays(Carbon::parse($vehicle->kir_expiry_date), false);
                
                if ($daysUntilExpiry <= 30) {
                    $status = $daysUntilExpiry < 0 ? 'red' : 'yellow';
                    
                    $kirMonitoring[] = [
                        'id' => $vehicle->id,
                        'vehicle_name' => $vehicle->name,
                        'license_plate' => $vehicle->license_plate,
                        'location' => $vehicle->location ? $vehicle->location->name : '-',
                        'days_until_expiry' => abs(round($daysUntilExpiry)),
                        'status' => $status,
                        'expiry_date' => Carbon::parse($vehicle->kir_expiry_date)->format('d M Y'),
                        'sort_key' => $daysUntilExpiry,
                    ];
                }
            }
        }
        usort($kirMonitoring, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);
        return array_map(function($item) { unset($item['sort_key']); return $item; }, $kirMonitoring);
    }
    
    private function getGpsMonitoring($vehicles)
    {
        $gpsMonitoring = [];
        foreach($vehicles as $vehicle) {
            if($vehicle->gps_expiry_date) {
                $daysUntilExpiry = Carbon::now()->diffInDays(Carbon::parse($vehicle->gps_expiry_date), false);
                
                if ($daysUntilExpiry <= 7) {
                    $status = $daysUntilExpiry < 0 ? 'red' : 'yellow';
                    
                    $gpsMonitoring[] = [
                        'id' => $vehicle->id,
                        'vehicle_name' => $vehicle->name,
                        'license_plate' => $vehicle->license_plate,
                        'location' => $vehicle->location ? $vehicle->location->name : '-',
                        'days_until_expiry' => abs(round($daysUntilExpiry)),
                        'status' => $status,
                        'expiry_date' => Carbon::parse($vehicle->gps_expiry_date)->format('d M Y'),
                        'sort_key' => $daysUntilExpiry,
                    ];
                }
            }
        }
        usort($gpsMonitoring, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);
        return array_map(function($item) { unset($item['sort_key']); return $item; }, $gpsMonitoring);
    }

    /**
     * Monitoring Ganti Oli (siklus 30 hari dari ganti oli terakhir).
     * - Lewat 30 hari (> 30 hari) => Mendesak (red)
     * - Mendekati / kurang dari 30 hari (23 - 30 hari / H-7) => Peringatan (yellow)
     */
    private function getOilChangeMonitoring($vehicles): array
    {
        if ($vehicles->isEmpty()) {
            return [];
        }

        $vehicleIds = $vehicles->pluck('id');
        $today      = Carbon::today();

        $maintenanceDates = Maintenance::whereIn('vehicle_id', $vehicleIds)
            ->where(function ($q) {
                $q->whereRaw('LOWER(service_type) LIKE ?', ['%ganti oli%'])
                  ->orWhereRaw('LOWER(service_type) LIKE ?', ['%oil change%'])
                  ->orWhereRaw('LOWER(service_type) LIKE ?', ['%oli mesin%'])
                  ->orWhereRaw('LOWER(type) LIKE ?', ['%ganti oli%'])
                  ->orWhereRaw('LOWER(type) LIKE ?', ['%oil%']);
            })
            ->get(['vehicle_id', 'service_date', 'maintenance_date'])
            ->groupBy('vehicle_id')
            ->map(function ($rows) use ($today) {
                return $rows->map(function (Maintenance $r) {
                    $d = $r->service_date ?? $r->maintenance_date;
                    if (!$d) return null;
                    return $d instanceof \Carbon\CarbonInterface
                        ? $d->copy()->startOfDay()
                        : Carbon::parse((string) $d)->startOfDay();
                })->filter(fn($d) => $d && $d->lte($today))->max();
            });

        $historyDates = HistoryRecord::whereIn('vehicle_id', $vehicleIds)
            ->where(function ($q) {
                $q->where('type', 'oil_change')
                  ->orWhereRaw('LOWER(title) LIKE ?', ['%ganti oli%'])
                  ->orWhereRaw('LOWER(extra_data) LIKE ?', ['%ganti oli%'])
                  ->orWhereRaw('LOWER(extra_data) LIKE ?', ['%oil change%']);
            })
            ->where('date', '<=', $today->toDateString())
            ->get(['vehicle_id', 'date'])
            ->groupBy('vehicle_id')
            ->map(function ($rows) {
                return $rows->map(function ($r) {
                    if (!$r->date) return null;
                    return $r->date instanceof \Carbon\CarbonInterface
                        ? $r->date->copy()->startOfDay()
                        : Carbon::parse((string) $r->date)->startOfDay();
                })->filter()->max();
            });

        $oilMonitoring = [];

        foreach ($vehicles as $vehicle) {
            $mDate = $maintenanceDates[$vehicle->id] ?? null;
            $hDate = $historyDates[$vehicle->id] ?? null;

            $lastOilDate = ($mDate && $hDate)
                ? ($mDate->gt($hDate) ? $mDate : $hDate)
                : ($mDate ?? $hDate);

            if ($lastOilDate) {
                $daysSinceOil = (int) $lastOilDate->diffInDays($today);
                $daysUntilDue = 30 - $daysSinceOil;
                $lastDateStr  = $lastOilDate->format('d M Y');
                $hasHistory   = true;
            } else {
                $createdDate  = $vehicle->created_at ? Carbon::parse($vehicle->created_at)->startOfDay() : $today;
                $daysSinceOil = (int) $createdDate->diffInDays($today);
                $daysUntilDue = 30 - $daysSinceOil;
                $lastDateStr  = 'Belum pernah';
                $hasHistory   = false;
            }

            if ($daysSinceOil > 30) {
                $oilMonitoring[] = [
                    'id'             => $vehicle->id,
                    'vehicle_name'   => $vehicle->name,
                    'license_plate'  => $vehicle->license_plate,
                    'location'       => $vehicle->location ? $vehicle->location->name : '-',
                    'status'         => 'red',
                    'days_since_oil' => $daysSinceOil,
                    'days_overdue'   => $daysSinceOil - 30,
                    'days_remaining' => 0,
                    'last_oil_date'  => $lastDateStr,
                    'has_history'    => $hasHistory,
                    'sort_key'       => $daysUntilDue,
                ];
            } elseif ($daysUntilDue <= 7) {
                $oilMonitoring[] = [
                    'id'             => $vehicle->id,
                    'vehicle_name'   => $vehicle->name,
                    'license_plate'  => $vehicle->license_plate,
                    'location'       => $vehicle->location ? $vehicle->location->name : '-',
                    'status'         => 'yellow',
                    'days_since_oil' => $daysSinceOil,
                    'days_overdue'   => 0,
                    'days_remaining' => max(0, $daysUntilDue),
                    'last_oil_date'  => $lastDateStr,
                    'has_history'    => $hasHistory,
                    'sort_key'       => $daysUntilDue,
                ];
            }
        }

        usort($oilMonitoring, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);

        return array_map(function ($item) {
            unset($item['sort_key']);
            return $item;
        }, $oilMonitoring);
    }
    
    private function getFleetStats($locationId, ?array $scopedVehicleIds = null)
    {
        $bookedQuery = Vehicle::where('is_active', true)->where(function($query) {
            $query->whereHas('rentals', function($q) {
                $q->whereIn('status', ['active', 'Active', 'ACTIVE'])
                  ->orWhereIn('status', ['booked', 'Booked', 'BOOKED']);
            })
            ->orWhereHas('orders', function($q) {
                $q->whereIn('status', ['active', 'Active', 'ACTIVE']);
            });
        });
        
        $availableQuery = Vehicle::where('is_active', true)
            ->whereDoesntHave('rentals', function($query) {
                $query->whereIn('status', ['active', 'Active', 'ACTIVE'])
                      ->orWhereIn('status', ['booked', 'Booked', 'BOOKED']);
            })
            ->whereDoesntHave('orders', function($query) {
                $query->whereIn('status', ['active', 'Active', 'ACTIVE']);
            });

        if ($scopedVehicleIds !== null) {
            $bookedQuery->whereIn('id', $scopedVehicleIds);
            $availableQuery->whereIn('id', $scopedVehicleIds);
        }
        
        if ($locationId) {
            $bookedQuery->where('location_id', $locationId);
            $availableQuery->where('location_id', $locationId);
        }
        
        $bookedVehicles = $bookedQuery->count();
        $availableVehicles = $availableQuery->count();
        
        return [
            'bookedVehicles' => $bookedVehicles,
            'availableVehicles' => $availableVehicles,
            'totalFleet' => $bookedVehicles + $availableVehicles,
        ];
    }
    
    /**
     * Resolve ownership checklist tokens into matching vehicle IDs and display label.
     */
    private function resolveOwnershipFilter(array $ownershipTokens, $investors): array
    {
        if (in_array('all', $ownershipTokens, true) || empty($ownershipTokens)) {
            return ['vehicleIds' => null, 'label' => 'Semua Kepemilikan'];
        }

        $includeCompany = in_array('company', $ownershipTokens, true);
        $investorIds = [];
        $selectedLabels = [];

        if ($includeCompany) {
            $selectedLabels[] = 'Milik Perusahaan';
        }

        $investorMap = collect($investors)->keyBy('id');
        foreach ($ownershipTokens as $token) {
            if (str_starts_with($token, 'investor_')) {
                $invId = (int) substr($token, 9);
                if ($invId > 0) {
                    $investorIds[] = $invId;
                    if ($investorMap->has($invId)) {
                        $selectedLabels[] = $investorMap->get($invId)->name;
                    }
                }
            }
        }

        $ownerVehicleIds = Vehicle::where(function ($q) use ($includeCompany, $investorIds) {
            if ($includeCompany) {
                $q->orWhere('ownership_type', 'company')
                  ->orWhereNull('ownership_type');
            }
            if (!empty($investorIds)) {
                $q->orWhere(function ($iq) use ($investorIds) {
                    $iq->where('ownership_type', 'investor')
                       ->whereIn('investor_id', $investorIds);
                });
            }
        })->pluck('id')->all();

        $label = !empty($selectedLabels) ? implode(', ', $selectedLabels) : 'Semua Kepemilikan';

        return [
            'vehicleIds' => $ownerVehicleIds ?: [0],
            'label'      => $label,
        ];
    }

    /**
     * Apply role-based vehicle isolation, ownership filter, and location filter to financial queries.
     */
    private function applyFinancialScope(
        $incomeQuery,
        $expenseQuery,
        $locationId,
        ?array $scopedVehicleIds,
        ?array $ownerVehicleIds
    ): void {
        if ($scopedVehicleIds !== null) {
            $incomeQuery->whereIn('vehicle_id', $scopedVehicleIds);
            $expenseQuery->whereIn('vehicle_id', $scopedVehicleIds);
        }

        if ($ownerVehicleIds !== null) {
            $incomeQuery->whereIn('vehicle_id', $ownerVehicleIds);
            $expenseQuery->whereIn('vehicle_id', $ownerVehicleIds);
        }

        if ($locationId) {
            $incomeQuery->whereHas('vehicle', fn($q) => $q->where('location_id', $locationId));
            $expenseQuery->where(function ($q) use ($locationId) {
                $q->where('location_id', $locationId)
                  ->orWhereHas('vehicle', fn($vq) => $vq->where('location_id', $locationId));
            });
        }
    }

    /**
     * Resolve period preset or custom date range into start/end Carbon bounds and UI labels.
     */
    private function resolvePeriodRange(string $period, ?string $customStart = null, ?string $customEnd = null): array
    {
        $now = Carbon::now();

        if ($period === 'all') {
            return [
                'start'    => null,
                'end'      => null,
                'label'    => 'Semua Waktu',
                'btnLabel' => 'Semua Waktu',
            ];
        }

        if ($period === 'custom' && $customStart && $customEnd) {
            try {
                $startDt = Carbon::parse($customStart)->startOfDay();
                $endDt   = Carbon::parse($customEnd)->endOfDay();
                if ($startDt->gt($endDt)) {
                    [$startDt, $endDt] = [$endDt->copy()->startOfDay(), $startDt->copy()->endOfDay()];
                }
                return [
                    'start'    => $startDt,
                    'end'      => $endDt,
                    'label'    => $startDt->format('d M Y') . ' – ' . $endDt->format('d M Y'),
                    'btnLabel' => $startDt->format('d/m/y') . ' - ' . $endDt->format('d/m/y'),
                ];
            } catch (\Throwable $e) {
                // Fallback to current month when custom dates cannot be parsed
            }
        }

        if ($period === 'last_month') {
            $lastMonth = $now->copy()->subMonthNoOverflow();
            return [
                'start'    => $lastMonth->copy()->startOfMonth(),
                'end'      => $lastMonth->copy()->endOfMonth(),
                'label'    => $lastMonth->format('F Y'),
                'btnLabel' => 'Bulan Lalu',
            ];
        }

        if ($period === 'last_30_days') {
            $startDt = $now->copy()->subDays(29)->startOfDay();
            $endDt   = $now->copy()->endOfDay();
            return [
                'start'    => $startDt,
                'end'      => $endDt,
                'label'    => $startDt->format('d M Y') . ' – ' . $endDt->format('d M Y'),
                'btnLabel' => '30 Hari Terakhir',
            ];
        }

        if ($period === 'last_3_months') {
            $startDt = $now->copy()->subMonthsNoOverflow(2)->startOfMonth();
            $endDt   = $now->copy()->endOfDay();
            return [
                'start'    => $startDt,
                'end'      => $endDt,
                'label'    => $startDt->format('M Y') . ' – ' . $now->format('M Y'),
                'btnLabel' => '3 Bulan Terakhir',
            ];
        }

        if ($period === 'last_6_months') {
            $startDt = $now->copy()->subMonthsNoOverflow(5)->startOfMonth();
            $endDt   = $now->copy()->endOfDay();
            return [
                'start'    => $startDt,
                'end'      => $endDt,
                'label'    => $startDt->format('M Y') . ' – ' . $now->format('M Y'),
                'btnLabel' => '6 Bulan Terakhir',
            ];
        }

        if ($period === 'last_year') {
            $startDt = $now->copy()->subMonthsNoOverflow(11)->startOfMonth();
            $endDt   = $now->copy()->endOfDay();
            return [
                'start'    => $startDt,
                'end'      => $endDt,
                'label'    => $startDt->format('M Y') . ' – ' . $now->format('M Y'),
                'btnLabel' => '1 Tahun Terakhir',
            ];
        }

        return [
            'start'    => $now->copy()->startOfMonth(),
            'end'      => $now->copy()->endOfMonth(),
            'label'    => $now->format('F Y'),
            'btnLabel' => 'Bulan Ini',
        ];
    }

    private function getFinancialSummary(
        $locationId,
        ?array $scopedVehicleIds = null,
        string $period = 'this_month',
        ?string $customStart = null,
        ?string $customEnd = null,
        ?array $ownerVehicleIds = null,
        string $ownershipLabel = 'Semua Kepemilikan'
    ) {
        $incomeQuery = Income::query();
        $expenseQuery = Expense::query();

        $range = $this->resolvePeriodRange($period, $customStart, $customEnd);
        if ($range['start'] && $range['end']) {
            $startDate = $range['start']->toDateString();
            $endDate   = $range['end']->toDateString();
            $incomeQuery->whereDate('income_date', '>=', $startDate)
                ->whereDate('income_date', '<=', $endDate);
            $expenseQuery->whereDate('expense_date', '>=', $startDate)
                ->whereDate('expense_date', '<=', $endDate);
        }

        $this->applyFinancialScope($incomeQuery, $expenseQuery, $locationId, $scopedVehicleIds, $ownerVehicleIds);

        $monthlyIncome  = (float) $incomeQuery->sum('amount');
        $monthlyExpense = (float) $expenseQuery->sum('amount');
        
        return [
            'monthlyIncome'           => $monthlyIncome,
            'monthlyExpense'          => $monthlyExpense,
            'monthlyProfit'           => $monthlyIncome - $monthlyExpense,
            'financialPeriodLabel'    => $range['label'],
            'financialPeriodBtnLabel' => $range['btnLabel'],
            'financialOwnershipLabel' => $ownershipLabel,
        ];
    }
    
    private function getRentalExpiryMonitoring($locationId, ?array $scopedVehicleIds = null)
    {
        $rentalExpiryMonitoring = [];
        try {
            $rentalExpiryQuery = Order::with(['vehicle', 'customer'])
                ->whereIn('status', ['active', 'Active', 'ACTIVE']);

            if ($scopedVehicleIds !== null) {
                $rentalExpiryQuery->whereIn('vehicle_id', $scopedVehicleIds);
            }
            
            if ($locationId) {
                $rentalExpiryQuery->whereHas('vehicle', fn($q) => $q->where('location_id', $locationId));
            }
            
            $activeOrders = $rentalExpiryQuery->get();
            foreach ($activeOrders as $order) {
                if (!$order->end_date) {
                    continue;
                }

                $daysUntilEnd = (int) Carbon::today()->diffInDays(Carbon::parse($order->end_date)->startOfDay(), false);

                if ($daysUntilEnd <= 7) {
                    $status = $daysUntilEnd < 0 ? 'red' : ($daysUntilEnd <= 3 ? 'yellow' : 'green');
                    $rentalExpiryMonitoring[] = [
                        'id' => $order->id,
                        'vehicle_name' => $order->vehicle->name ?? '-',
                        'license_plate' => $order->vehicle->license_plate ?? '-',
                        'customer' => $order->customer->name ?? '-',
                        'rental_type' => $order->rental_type,
                        'end_date' => $order->end_date->format('d M Y'),
                        'days_remaining' => abs($daysUntilEnd),
                        'status' => $status,
                        'is_overdue' => $daysUntilEnd < 0,
                    ];
                }
            }

            usort($rentalExpiryMonitoring, function ($a, $b) {
                if ($a['is_overdue'] !== $b['is_overdue']) {
                    return $a['is_overdue'] ? -1 : 1;
                }
                return $a['days_remaining'] - $b['days_remaining'];
            });
        } catch (\Exception $e) {
            // Silently fail
        }
        return $rentalExpiryMonitoring;
    }

    private function getFuelExpensesChartData(
        $locationId = null,
        ?array $scopedVehicleIds = null,
        string $period = 'this_month',
        ?string $customStart = null,
        ?string $customEnd = null,
        ?array $ownerVehicleIds = null
    ) {
        $labels   = [];
        $income   = [];
        $expense  = [];
        $subtitle = '6 Bulan Terakhir';

        $range = $this->resolvePeriodRange($period, $customStart, $customEnd);

        if (in_array($period, ['custom', 'last_30_days', 'last_3_months', 'last_6_months', 'last_year'], true) && $range['start'] && $range['end']) {
            $startDt  = $range['start'];
            $endDt    = $range['end'];
            $subtitle = ($period === 'custom') ? $range['label'] : $range['btnLabel'];

            if ($startDt->diffInDays($endDt) <= 31) {
                $cursor = $startDt->copy();
                while ($cursor->lte($endDt)) {
                    $dateStr  = $cursor->toDateString();
                    $labels[] = $cursor->format('d M');

                    $incQ = Income::whereDate('income_date', $dateStr);
                    $expQ = Expense::whereDate('expense_date', $dateStr);
                    $this->applyFinancialScope($incQ, $expQ, $locationId, $scopedVehicleIds, $ownerVehicleIds);

                    $income[]  = (float) $incQ->sum('amount');
                    $expense[] = (float) $expQ->sum('amount');
                    $cursor->addDay();
                }

                return [
                    'labels'   => $labels,
                    'income'   => $income,
                    'expense'  => $expense,
                    'subtitle' => $subtitle,
                ];
            }

            $cursor   = $startDt->copy()->startOfMonth();
            $endCap   = $endDt->copy()->startOfMonth();
            $minBound = $startDt->toDateString();
            $maxBound = $endDt->toDateString();

            while ($cursor->lte($endCap)) {
                $labels[]  = $cursor->format('M Y');
                $bucketMin = max($minBound, $cursor->copy()->startOfMonth()->toDateString());
                $bucketMax = min($maxBound, $cursor->copy()->endOfMonth()->toDateString());

                $incQ = Income::whereDate('income_date', '>=', $bucketMin)->whereDate('income_date', '<=', $bucketMax);
                $expQ = Expense::whereDate('expense_date', '>=', $bucketMin)->whereDate('expense_date', '<=', $bucketMax);
                $this->applyFinancialScope($incQ, $expQ, $locationId, $scopedVehicleIds, $ownerVehicleIds);

                $income[]  = (float) $incQ->sum('amount');
                $expense[] = (float) $expQ->sum('amount');
                $cursor->addMonthNoOverflow();
            }

            return [
                'labels'   => $labels,
                'income'   => $income,
                'expense'  => $expense,
                'subtitle' => $subtitle,
            ];
        }

        if ($period === 'all') {
            $subtitle = 'Semua Waktu';
            $incMinQ = Income::query();
            $expMinQ = Expense::query();
            $this->applyFinancialScope($incMinQ, $expMinQ, $locationId, $scopedVehicleIds, $ownerVehicleIds);

            $minDates = collect([
                $incMinQ->min('income_date'),
                $expMinQ->min('expense_date'),
            ])->filter()->map(fn($d) => Carbon::parse($d)->startOfMonth());

            $currentMonth = Carbon::now()->startOfMonth();
            $defaultStart = $currentMonth->copy()->subMonthsNoOverflow(5);
            $startMonth   = $minDates->isNotEmpty() ? $minDates->min()->copy() : $defaultStart;
            if ($startMonth->gt($defaultStart)) {
                $startMonth = $defaultStart;
            }
            $maxLookback = $currentMonth->copy()->subMonthsNoOverflow(35);
            if ($startMonth->lt($maxLookback)) {
                $startMonth = $maxLookback;
            }

            $cursor = $startMonth->copy();
            while ($cursor->lte($currentMonth)) {
                $labels[] = $cursor->format('M Y');
                $incQ = Income::whereYear('income_date', $cursor->year)->whereMonth('income_date', $cursor->month);
                $expQ = Expense::whereYear('expense_date', $cursor->year)->whereMonth('expense_date', $cursor->month);
                $this->applyFinancialScope($incQ, $expQ, $locationId, $scopedVehicleIds, $ownerVehicleIds);

                $income[]  = (float) $incQ->sum('amount');
                $expense[] = (float) $expQ->sum('amount');
                $cursor->addMonthNoOverflow();
            }

            return [
                'labels'   => $labels,
                'income'   => $income,
                'expense'  => $expense,
                'subtitle' => $subtitle,
            ];
        }

        // 'this_month' or 'last_month': 6-month trend anchored at selected month
        $anchorMonth = ($period === 'last_month')
            ? Carbon::now()->subMonthNoOverflow()->startOfMonth()
            : Carbon::now()->startOfMonth();

        if ($period === 'last_month') {
            $subtitle = '6 Bulan s/d ' . $anchorMonth->format('M Y');
        }

        for ($i = 5; $i >= 0; $i--) {
            $date     = $anchorMonth->copy()->subMonthsNoOverflow($i);
            $labels[] = $date->format('M Y');

            $incomeQuery  = Income::whereYear('income_date', $date->year)->whereMonth('income_date', $date->month);
            $expenseQuery = Expense::whereYear('expense_date', $date->year)->whereMonth('expense_date', $date->month);
            $this->applyFinancialScope($incomeQuery, $expenseQuery, $locationId, $scopedVehicleIds, $ownerVehicleIds);

            $income[]  = (float) $incomeQuery->sum('amount');
            $expense[] = (float) $expenseQuery->sum('amount');
        }

        return [
            'labels'   => $labels,
            'income'   => $income,
            'expense'  => $expense,
            'subtitle' => $subtitle,
        ];
    }
}
