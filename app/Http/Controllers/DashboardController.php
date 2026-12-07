<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vehicle;
use App\Models\Order;
use App\Models\FuelFill;
use App\Models\Maintenance;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Location;
use App\Models\HistoryRecord;
use App\Http\Middleware\LocationFilter;
use Carbon\Carbon;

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

        $financialSummary = $canViewFinancials
            ? $this->getFinancialSummary($locationId, $scopedVehicleIds)
            : [
                'monthlyIncome' => 0.0,
                'monthlyExpense' => 0.0,
                'monthlyProfit' => 0.0,
            ];

        $fuelChartData = $canViewFinancials
            ? $this->getFuelExpensesChartData($locationId, $scopedVehicleIds)
            : ['labels' => [], 'income' => [], 'expense' => []];
        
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
            'rentalExpiryMonitoring' => $rentalExpiryMonitoring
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
                if (\Illuminate\Support\Facades\Schema::hasTable('places')) {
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
    
    private function getFinancialSummary($locationId, ?array $scopedVehicleIds = null)
    {
        $incomeQuery = Income::whereYear('income_date', Carbon::now()->year)
            ->whereMonth('income_date', Carbon::now()->month);
        $expenseQuery = Expense::whereYear('expense_date', Carbon::now()->year)
            ->whereMonth('expense_date', Carbon::now()->month);

        if ($scopedVehicleIds !== null) {
            $incomeQuery->whereIn('vehicle_id', $scopedVehicleIds);
            $expenseQuery->whereIn('vehicle_id', $scopedVehicleIds);
        }

        if ($locationId) {
            $incomeQuery->whereHas('vehicle', fn($q) => $q->where('location_id', $locationId));
            $expenseQuery->where('location_id', $locationId);
        }

        $monthlyIncome  = (float) $incomeQuery->sum('amount');
        $monthlyExpense = (float) $expenseQuery->sum('amount');
        
        return [
            'monthlyIncome' => $monthlyIncome,
            'monthlyExpense' => $monthlyExpense,
            'monthlyProfit' => $monthlyIncome - $monthlyExpense,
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

    private function getFuelExpensesChartData($locationId = null, ?array $scopedVehicleIds = null)
    {
        $months  = [];
        $income  = [];
        $expense = [];

        for ($i = 5; $i >= 0; $i--) {
            $date     = Carbon::now()->subMonths($i);
            $months[] = $date->format('M Y');

            $incomeQuery = Income::whereYear('income_date', $date->year)
                ->whereMonth('income_date', $date->month);
            $expenseQuery = Expense::whereYear('expense_date', $date->year)
                ->whereMonth('expense_date', $date->month);

            if ($scopedVehicleIds !== null) {
                $incomeQuery->whereIn('vehicle_id', $scopedVehicleIds);
                $expenseQuery->whereIn('vehicle_id', $scopedVehicleIds);
            }

            if ($locationId) {
                $incomeQuery->whereHas('vehicle', fn($q) => $q->where('location_id', $locationId));
                $expenseQuery->where('location_id', $locationId);
            }

            $income[]  = (float) $incomeQuery->sum('amount');
            $expense[] = (float) $expenseQuery->sum('amount');
        }

        return [
            'labels'  => $months,
            'income'  => $income,
            'expense' => $expense,
        ];
    }
}
