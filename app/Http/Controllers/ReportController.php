<?php

namespace App\Http\Controllers;

use App\Exports\CustomersExport;
use App\Exports\FinancialReportExport;
use App\Exports\RentalsExport;
use App\Exports\StyledReportExport;
use App\Exports\VehiclesExport;
use App\Http\Middleware\LocationFilter;
use App\Models\Expense;
use App\Models\FuelFill;
use App\Models\HistoryRecord;
use App\Models\Income;
use App\Models\Investor;
use App\Models\Maintenance;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\PeriodFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /**
     * Show main Performance Report page (and handle AJAX partial updates).
     */
    public function index(Request $request)
    {
        $reportData = $this->buildPerformanceReportData($request);

        if ($request->boolean('partial')) {
            return response()->json([
                'success'         => true,
                'summary'         => $reportData['summary'],
                'pie'             => $reportData['pie'],
                'vehicleRows'     => $reportData['vehicleRows'],
                'vehicleDetails'  => $reportData['vehicleDetails'],
                'orderDetails'    => $reportData['orderDetails'],
                'details'         => $reportData['details'],
                'vehicleBtnLabel' => $reportData['vehicleBtnLabel'],
                'selectedTokens'  => $reportData['selectedTokens'],
                'period'          => $reportData['period'],
                'periodLabel'     => $reportData['periodLabel'],
                'periodBtnLabel'  => $reportData['periodBtnLabel'],
            ]);
        }

        return view('reports.index', $reportData);
    }

    /**
     * Backward-compatible JSON endpoint (maps POST filter payload to the same report builder).
     */
    public function generate(Request $request)
    {
        $reportData = $this->buildPerformanceReportData($request);

        return response()->json([
            'success'         => true,
            'totalIncome'     => $reportData['summary']['total_income'],
            'serviceCost'     => $reportData['summary']['service_cost'],
            'expenseCost'     => $reportData['summary']['expense_cost'],
            'totalCost'       => $reportData['summary']['total_cost'],
            'totalBalance'    => $reportData['summary']['profit'],
            'summary'         => $reportData['summary'],
            'pie'             => $reportData['pie'],
            'vehicles'        => $reportData['vehicleRows'],
            'vehicleDetails'  => $reportData['vehicleDetails'],
            'orderDetails'    => $reportData['orderDetails'],
            'details'         => $reportData['details'],
            'vehicleBtnLabel' => $reportData['vehicleBtnLabel'],
            'periodLabel'     => $reportData['periodLabel'],
            'periodBtnLabel'  => $reportData['periodBtnLabel'],
        ]);
    }

    /**
     * Build filtered Performance Report payload shared by view, JSON partial refresh, and exports.
     */
    private function buildPerformanceReportData(Request $request): array
    {
        $locationId = LocationFilter::getLocationId();

        /** @var User|null $user */
        $user           = $request->user() ?? Auth::user();
        $isInvestorUser = ($user instanceof User) && $user->isInvestor();

        $vehiclesQuery = Vehicle::with(['investor:id,name', 'location:id,name'])->orderBy('name');
        if ($isInvestorUser) {
            $ownedIds = $user->getOwnedVehicleIds();
            $vehiclesQuery->whereIn('id', !empty($ownedIds) ? $ownedIds : [0]);
        }
        if ($locationId) {
            $vehiclesQuery->where('location_id', $locationId);
        }
        $allVehicles = $vehiclesQuery->get();

        $investors = (!$isInvestorUser && Schema::hasTable('investors'))
            ? Investor::withCount(['vehicles' => function ($q) use ($locationId) {
                if ($locationId) {
                    $q->where('location_id', $locationId);
                }
            }])->orderBy('name')->get(['id', 'name', 'status'])
            : collect();

        $rawTokens = $request->input('vehicles');
        if (is_string($rawTokens)) {
            $rawTokens = array_filter(array_map('trim', explode(',', $rawTokens)));
        }
        $tokens = (is_array($rawTokens) && !empty($rawTokens)) ? array_map('strval', $rawTokens) : ['all_active'];

        $vehicleSelection = $this->resolveVehicleSelection($tokens, $allVehicles, $investors, $isInvestorUser);
        $selectedVehicles = $vehicleSelection['vehicles'];
        $selectedIds      = $selectedVehicles->pluck('id')->map(fn ($id) => (int) $id)->all();

        $periodInput = $request->input('period', 'this_month');
        $startInput  = $request->input('start');
        $endInput    = $request->input('end');
        $periodMeta  = PeriodFilter::resolve($periodInput, $startInput, $endInput, 'this_month');

        $startDate = ($periodMeta['start'] && $periodMeta['end']) ? $periodMeta['start']->toDateString() : null;
        $endDate   = ($periodMeta['start'] && $periodMeta['end']) ? $periodMeta['end']->toDateString() : null;

        $metrics = $this->aggregateVehicleMetrics($selectedIds, $startDate, $endDate);
        $rows    = $this->formatVehicleRows($selectedVehicles, $metrics);
        $summary        = $this->computeSummaryTotals($rows, $metrics['counts']);
        $pie            = $this->computePieBreakdown($summary);
        $details        = $this->fetchTransactionDetails($selectedIds, $startDate, $endDate, $selectedVehicles);
        $vehicleDetails = $this->buildVehicleDetailRows($selectedVehicles);
        $orderDetails   = $this->buildOrderDetailRows($selectedIds, $selectedVehicles);

        return [
            'isInvestorUser'  => $isInvestorUser,
            'allVehicles'     => $allVehicles,
            'investors'       => $investors,
            'selectedTokens'  => $vehicleSelection['tokens'],
            'vehicleBtnLabel' => $vehicleSelection['label'],
            'period'          => $periodMeta['period'],
            'start'           => $startInput ?? ($periodMeta['start'] ? $periodMeta['start']->toDateString() : ''),
            'end'             => $endInput ?? ($periodMeta['end'] ? $periodMeta['end']->toDateString() : ''),
            'periodLabel'     => $periodMeta['label'],
            'periodBtnLabel'  => $periodMeta['btnLabel'],
            'summary'         => $summary,
            'pie'             => $pie,
            'vehicleRows'     => $rows,
            'vehicleDetails'  => $vehicleDetails,
            'orderDetails'    => $orderDetails,
            'details'         => $details,
        ];
    }

    /**
     * Resolve vehicle selection modal tokens into matching vehicles, normalized tokens, and pill label.
     *
     * @return array{vehicles: Collection, tokens: array<int, string>, label: string}
     */
    private function resolveVehicleSelection(array $rawTokens, Collection $allVehicles, Collection $investors, bool $isInvestorUser = false): array
    {
        $validTokens = $isInvestorUser
            ? ['all', 'all_active', 'all_inactive']
            : ['all', 'all_active', 'all_inactive', 'company'];
        if (!$isInvestorUser) {
            foreach ($investors as $inv) {
                $validTokens[] = 'investor_' . $inv->id;
            }
        }
        foreach ($allVehicles as $veh) {
            $validTokens[] = 'vehicle_' . $veh->id;
        }

        $tokens = array_values(array_unique(array_intersect($rawTokens, $validTokens)));
        if (empty($tokens)) {
            $tokens = ['all_active'];
        }

        if (in_array('all', $tokens, true)) {
            return [
                'vehicles' => $allVehicles->values(),
                'tokens'   => ['all'],
                'label'    => 'All (' . $allVehicles->count() . ' Kendaraan)',
            ];
        }

        if (in_array('all_active', $tokens, true)) {
            $matched = $allVehicles->where('is_active', true)->values();
            return [
                'vehicles' => $matched,
                'tokens'   => ['all_active'],
                'label'    => 'All Active (' . $matched->count() . ')',
            ];
        }

        if (in_array('all_inactive', $tokens, true)) {
            $matched = $allVehicles->where('is_active', false)->values();
            return [
                'vehicles' => $matched,
                'tokens'   => ['all_inactive'],
                'label'    => 'All Inactive (' . $matched->count() . ')',
            ];
        }

        $includeCompany = in_array('company', $tokens, true);
        $investorIds    = [];
        $vehicleIds     = [];
        $labelParts     = [];

        if ($includeCompany) {
            $labelParts[] = 'Milik Perusahaan';
        }

        $investorMap = $investors->keyBy('id');
        $vehicleMap  = $allVehicles->keyBy('id');

        foreach ($tokens as $tok) {
            if (str_starts_with($tok, 'investor_')) {
                $invId = (int) substr($tok, 9);
                if ($invId > 0) {
                    $investorIds[] = $invId;
                    if ($investorMap->has($invId)) {
                        $labelParts[] = 'Investor - ' . $investorMap->get($invId)->name;
                    }
                }
            } elseif (str_starts_with($tok, 'vehicle_')) {
                $vehId = (int) substr($tok, 8);
                if ($vehId > 0) {
                    $vehicleIds[] = $vehId;
                    if ($vehicleMap->has($vehId)) {
                        $labelParts[] = $vehicleMap->get($vehId)->name;
                    }
                }
            }
        }

        $matched = $allVehicles->filter(function (Vehicle $veh) use ($includeCompany, $investorIds, $vehicleIds) {
            if (in_array((int) $veh->id, $vehicleIds, true)) {
                return true;
            }
            if ($includeCompany && ($veh->ownership_type === 'company' || empty($veh->ownership_type))) {
                return true;
            }
            if (!empty($investorIds) && $veh->ownership_type === 'investor' && in_array((int) $veh->investor_id, $investorIds, true)) {
                return true;
            }
            return false;
        })->values();

        if (count($labelParts) > 2) {
            $label = $labelParts[0] . ' +' . (count($labelParts) - 1) . ' lainnya (' . $matched->count() . ')';
        } elseif (!empty($labelParts)) {
            $label = implode(', ', $labelParts) . ' (' . $matched->count() . ')';
        } else {
            $label = $matched->count() . ' Kendaraan';
        }

        return [
            'vehicles' => $matched,
            'tokens'   => $tokens,
            'label'    => $label,
        ];
    }

    /**
     * Aggregate income, service, and expense totals grouped by vehicle_id in 3 queries.
     *
     * @param  array<int, int>  $vehicleIds
     */
    private function aggregateVehicleMetrics(array $vehicleIds, ?string $startDate, ?string $endDate): array
    {
        if (empty($vehicleIds)) {
            return [
                'income'  => collect(),
                'service' => collect(),
                'expense' => collect(),
                'counts'  => ['income' => 0, 'service' => 0, 'expense' => 0],
            ];
        }

        $incQuery = Income::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('vehicle_id');

        $svcQuery = Maintenance::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, SUM(COALESCE(cost, total_cost, 0)) as total_amount, COUNT(*) as tx_count')
            ->groupBy('vehicle_id');

        $expQuery = Expense::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('vehicle_id');

        if ($startDate !== null && $endDate !== null) {
            $incQuery->whereDate('income_date', '>=', $startDate)->whereDate('income_date', '<=', $endDate);
            $svcQuery->whereRaw('DATE(COALESCE(maintenance_date, service_date)) >= ? AND DATE(COALESCE(maintenance_date, service_date)) <= ?', [$startDate, $endDate]);
            $expQuery->whereDate('expense_date', '>=', $startDate)->whereDate('expense_date', '<=', $endDate);
        }

        $incomeByVehicle  = $incQuery->get()->keyBy('vehicle_id');
        $serviceByVehicle = $svcQuery->get()->keyBy('vehicle_id');
        $expenseByVehicle = $expQuery->get()->keyBy('vehicle_id');

        return [
            'income'  => $incomeByVehicle,
            'service' => $serviceByVehicle,
            'expense' => $expenseByVehicle,
            'counts'  => [
                'income'  => (int) $incomeByVehicle->sum('tx_count'),
                'service' => (int) $serviceByVehicle->sum('tx_count'),
                'expense' => (int) $expenseByVehicle->sum('tx_count'),
            ],
        ];
    }

    /**
     * Build per-vehicle performance table rows.
     *
     * @return array<int, array<string, mixed>>
     */
    private function formatVehicleRows(Collection $selectedVehicles, array $metrics): array
    {
        $rows = [];
        foreach ($selectedVehicles as $vehicle) {
            $vid     = (int) $vehicle->id;
            $income  = (float) ($metrics['income']->get($vid)->total_amount ?? 0);
            $service = (float) ($metrics['service']->get($vid)->total_amount ?? 0);
            $expense = (float) ($metrics['expense']->get($vid)->total_amount ?? 0);
            $cost    = $service + $expense;
            $profit  = $income - $cost;

            $isInvestor     = $vehicle->ownership_type === 'investor';
            $investorName   = $vehicle->investor?->name;
            $ownershipLabel = $isInvestor
                ? ($investorName ? 'Investor - ' . $investorName : 'Investor')
                : 'Milik Perusahaan';

            $rows[] = [
                'id'              => $vid,
                'name'            => $vehicle->name ?: ($vehicle->license_plate ?: 'Kendaraan #' . $vid),
                'license_plate'   => $vehicle->license_plate ?? '-',
                'brand_logo'      => $vehicle->getBrandLogoUrl(),
                'is_active'       => (bool) $vehicle->is_active,
                'ownership_type'  => $isInvestor ? 'investor' : 'company',
                'ownership_label' => $ownershipLabel,
                'url'             => route('vehicles.show', $vid),
                'income'          => $income,
                'service'         => $service,
                'expense'         => $expense,
                'total_cost'      => $cost,
                'profit'          => $profit,
            ];
        }

        return $rows;
    }

    /**
     * Batch-aggregate cumulative statistics & latest odometer across selected vehicles.
     *
     * @param  array<int, int>  $vehicleIds
     */
    private function aggregateVehicleDetailStats(array $vehicleIds): array
    {
        if (empty($vehicleIds)) {
            return ['fuel' => collect(), 'maintenance' => collect(), 'expense' => collect(), 'odometer' => collect()];
        }

        $fuelStats = FuelFill::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, COUNT(*) as fill_count, SUM(COALESCE(total_cost, 0)) as fuel_cost, AVG(CASE WHEN fuel_efficiency > 0 THEN fuel_efficiency END) as avg_eff')
            ->groupBy('vehicle_id')
            ->get()
            ->keyBy('vehicle_id');

        $maintStats = Maintenance::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, COUNT(*) as maint_count, SUM(COALESCE(cost, total_cost, 0)) as maint_cost')
            ->groupBy('vehicle_id')
            ->get()
            ->keyBy('vehicle_id');

        $expStats = Expense::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->selectRaw('vehicle_id, SUM(COALESCE(amount, 0)) as expense_cost')
            ->groupBy('vehicle_id')
            ->get()
            ->keyBy('vehicle_id');

        $odoUnion = DB::table('maintenances')
            ->select('vehicle_id', 'odometer')
            ->whereIn('vehicle_id', $vehicleIds)
            ->where('odometer', '>', 0)
            ->unionAll(
                DB::table('expenses')->select('vehicle_id', 'odometer')->whereIn('vehicle_id', $vehicleIds)->where('odometer', '>', 0)
            )
            ->unionAll(
                DB::table('incomes')->select('vehicle_id', 'odometer')->whereIn('vehicle_id', $vehicleIds)->where('odometer', '>', 0)
            )
            ->unionAll(
                DB::table('fuel_fills')->select('vehicle_id', 'odometer')->whereIn('vehicle_id', $vehicleIds)->where('odometer', '>', 0)
            )
            ->unionAll(
                DB::table('history_records')
                    ->select('vehicle_id', 'odometer')
                    ->whereIn('vehicle_id', $vehicleIds)
                    ->where('odometer', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('related_id')->orWhereNull('related_type');
                    })
            );

        $odoStats = DB::query()
            ->fromSub($odoUnion, 'odo_sources')
            ->selectRaw('vehicle_id, MAX(odometer) as max_odometer')
            ->groupBy('vehicle_id')
            ->get()
            ->keyBy('vehicle_id');

        return [
            'fuel'        => $fuelStats,
            'maintenance' => $maintStats,
            'expense'     => $expStats,
            'odometer'    => $odoStats,
        ];
    }

    /**
     * Build full vehicle detail rows matching the Vehicle PDF download plus acquisition & fleet fields.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildVehicleDetailRows(Collection $selectedVehicles): array
    {
        if ($selectedVehicles->isEmpty()) {
            return [];
        }

        $selectedVehicles->loadMissing(['location:id,name', 'investor:id,name']);

        $vehicleIds = [];
        foreach ($selectedVehicles as $veh) {
            $vehicleIds[] = (int) $veh->id;
        }
        $stats = $this->aggregateVehicleDetailStats($vehicleIds);

        $rows = [];
        foreach ($selectedVehicles as $vehicle) {
            $vid        = (int) $vehicle->id;
            $fuel       = $stats['fuel']->get($vid);
            $maint      = $stats['maintenance']->get($vid);
            $exp        = $stats['expense']->get($vid);
            $odo        = $stats['odometer']->get($vid);
            $isInvestor = $vehicle->ownership_type === 'investor';
            $invName    = $vehicle->investor?->name;

            $rows[] = [
                'id'                  => $vid,
                'name'                => $vehicle->name ?: ($vehicle->license_plate ?: 'Kendaraan #' . $vid),
                'license_plate'       => $vehicle->license_plate ?: '-',
                'brand_logo'          => $vehicle->getBrandLogoUrl(),
                'url'                 => route('vehicles.show', $vid),
                'is_active'           => (bool) $vehicle->is_active,
                'status_label'        => $vehicle->is_active ? 'Active' : 'Inactive',
                'ownership_type'      => $isInvestor ? 'investor' : 'company',
                'ownership_label'     => $isInvestor ? ($invName ? 'Investor - ' . $invName : 'Investor') : 'Milik Perusahaan',
                'location_name'       => $vehicle->location?->name ?: '-',
                'brand'               => $vehicle->brand ?: '-',
                'vehicle_type'        => $vehicle->vehicle_type ?: '-',
                'model'               => $vehicle->model ?: '-',
                'year'                => $vehicle->year ? (int) $vehicle->year : null,
                'purchase_year'       => $vehicle->purchase_year ? (int) $vehicle->purchase_year : null,
                'purchase_price'      => ($vehicle->purchase_price !== null && (float) $vehicle->purchase_price > 0) ? (float) $vehicle->purchase_price : null,
                'color'               => $vehicle->color ?: '-',
                'chassis_number'      => $vehicle->chassis_number ?: '-',
                'engine_number'       => $vehicle->engine_number ?: '-',
                'stnk_number'         => $vehicle->stnk_number ?: '-',
                'stnk_expiry_date'    => $this->formatVehicleDate($vehicle->stnk_expiry_date),
                'stnk_expiry_sort'    => $this->formatVehicleDate($vehicle->stnk_expiry_date, 'Y-m-d', ''),
                'kir_number'          => $vehicle->kir_number ?: '-',
                'kir_expiry_date'     => $this->formatVehicleDate($vehicle->kir_expiry_date),
                'kir_expiry_sort'     => $this->formatVehicleDate($vehicle->kir_expiry_date, 'Y-m-d', ''),
                'gps_expiry_date'     => $this->formatVehicleDate($vehicle->gps_expiry_date),
                'gps_expiry_sort'     => $this->formatVehicleDate($vehicle->gps_expiry_date, 'Y-m-d', ''),
                'engine_type'         => $vehicle->engine_type ?: '-',
                'transmission'        => $vehicle->transmission ?: '-',
                'tank_capacity'       => ($vehicle->tank_capacity !== null && (float) $vehicle->tank_capacity > 0) ? (float) $vehicle->tank_capacity : null,
                'latest_odometer'     => (float) ($odo->max_odometer ?? 0),
                'total_fuel_fills'    => (int) ($fuel->fill_count ?? 0),
                'avg_fuel_efficiency' => round((float) ($fuel->avg_eff ?? 0), 1),
                'total_maintenance'   => (int) ($maint->maint_count ?? 0),
                'fuel_cost'           => (float) ($fuel->fuel_cost ?? 0),
                'maintenance_cost'    => (float) ($maint->maint_cost ?? 0),
                'total_expenses'      => (float) ($exp->expense_cost ?? 0),
                'notes'               => $vehicle->notes ? trim((string) $vehicle->notes) : '-',
            ];
        }

        return $rows;
    }

    private function formatVehicleDate(mixed $value, string $format = 'd M Y', string $fallback = '-'): string
    {
        if (empty($value)) {
            return $fallback;
        }

        return Carbon::parse((string) $value)->format($format);
    }

    /**
     * Aggregate summary box totals across all selected vehicle rows.
     */
    private function computeSummaryTotals(array $rows, array $counts): array
    {
        $totalIncome = 0.0;
        $serviceCost = 0.0;
        $expenseCost = 0.0;

        foreach ($rows as $row) {
            $totalIncome += $row['income'];
            $serviceCost += $row['service'];
            $expenseCost += $row['expense'];
        }

        $totalCost = $serviceCost + $expenseCost;
        $profit    = $totalIncome - $totalCost;

        return [
            'total_income'  => $totalIncome,
            'service_cost'  => $serviceCost,
            'expense_cost'  => $expenseCost,
            'total_cost'    => $totalCost,
            'profit'        => $profit,
            'is_loss'       => $profit < 0,
            'vehicle_count' => count($rows),
            'income_count'  => $counts['income'],
            'service_count' => $counts['service'],
            'expense_count' => $counts['expense'],
            'total_records' => $counts['income'] + $counts['service'] + $counts['expense'],
        ];
    }

    /**
     * Compute Pie chart shares relative to Total Pendapatan.
     */
    private function computePieBreakdown(array $summary): array
    {
        $income  = $summary['total_income'];
        $service = $summary['service_cost'];
        $expense = $summary['expense_cost'];
        $profit  = $summary['profit'];

        $pct = static function (float $val) use ($income): float {
            return $income > 0 ? round(($val / $income) * 100, 1) : 0.0;
        };

        $chartMode = ($income > 0 && $profit >= 0) ? 'income_split' : 'cost_only';

        return [
            'total_income'     => $income,
            'total_income_pct' => $income > 0 ? 100.0 : 0.0,
            'service_cost'     => $service,
            'service_pct'      => $pct($service),
            'expense_cost'     => $expense,
            'expense_pct'      => $pct($expense),
            'profit'           => $profit,
            'profit_pct'       => $pct($profit),
            'total_cost'       => $summary['total_cost'],
            'is_loss'          => $profit < 0,
            'chart_mode'       => $chartMode,
        ];
    }

    /**
     * Fetch filtered transaction logs (ordered by entry time) and grouped arrays for Detail / Log Transaksi & exports.
     */
    private function fetchTransactionDetails(array $vehicleIds, ?string $startDate, ?string $endDate, ?Collection $selectedVehicles = null): array
    {
        if (empty($vehicleIds)) {
            return ['incomes' => [], 'services' => [], 'expenses' => [], 'logs' => [], 'categories' => []];
        }

        $vehicleMeta = [];
        if ($selectedVehicles) {
            $selectedVehicles->loadMissing(['location:id,name', 'investor:id,name']);
            foreach ($selectedVehicles as $veh) {
                $isInv = $veh->ownership_type === 'investor';
                $vehicleMeta[(int) $veh->id] = [
                    'ownership_label' => $isInv ? ($veh->investor?->name ? 'Investor - ' . $veh->investor->name : 'Investor') : 'Milik Perusahaan',
                    'status_label'    => $veh->is_active ? 'Aktif' : 'Nonaktif',
                    'location_name'   => $veh->location?->name ?: '-',
                ];
            }
        }

        $incomes  = $this->queryIncomeDetailRows($vehicleIds, $startDate, $endDate, $vehicleMeta);
        $services = $this->queryServiceDetailRows($vehicleIds, $startDate, $endDate, $vehicleMeta);
        $expenses = $this->queryExpenseDetailRows($vehicleIds, $startDate, $endDate, $vehicleMeta);

        $logs = array_merge($incomes, $services, $expenses);
        usort($logs, static fn (array $a, array $b): int => strcmp($b['entry_sort'], $a['entry_sort']));

        $categories = [];
        foreach ($logs as $row) {
            $cat = trim((string) ($row['category'] ?? ''));
            if ($cat !== '' && $cat !== '-') {
                $categories[$cat] = $cat;
            }
        }
        natcasesort($categories);

        return [
            'incomes'    => $incomes,
            'services'   => $services,
            'expenses'   => $expenses,
            'logs'       => $logs,
            'categories' => array_values($categories),
        ];
    }

    private function formatDetailDate(mixed $value, string $format = 'd M Y', string $fallback = '-'): string
    {
        if (!$value) {
            return $fallback;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format($format);
        }

        return Carbon::parse((string) $value)->format($format);
    }

    private function formatDetailTime(mixed $value): string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return '';
        }

        return substr($raw, 0, 5);
    }

    /**
     * Build one normalized chronological log row for the Log Transaksi view & Excel export.
     *
     * @return array<string, mixed>
     */
    private function makeLogEntry(
        int $id,
        string $kind,
        string $kindLabel,
        int $tieRank,
        mixed $txDate,
        mixed $txTime,
        mixed $createdAt,
        mixed $vehicle,
        int $vehicleId,
        array $vehicleMeta,
        string $customer,
        string $category,
        string $notes,
        float $odometer,
        ?string $userName,
        string $paymentMethod,
        string $place,
        float $amount,
        array $items = [],
        ?string $itemNotes = null
    ): array {
        $entryDt   = $createdAt ? Carbon::parse((string) $createdAt) : null;
        $dateSort  = $this->formatDetailDate($txDate, 'Y-m-d', '0000-00-00');
        $entrySort = ($entryDt ? $entryDt->format('Y-m-d H:i:s') : $dateSort . ' 00:00:00')
            . '_' . $tieRank . '_' . sprintf('%010d', $id);
        $cleanNotes = trim($notes) ?: '-';
        $cleanItemNotes = $itemNotes !== null ? (trim($itemNotes) ?: '-') : $cleanNotes;
        $meta = $vehicleMeta[$vehicleId] ?? [];

        return [
            'id'              => $id,
            'kind'            => $kind,
            'kind_label'      => $kindLabel,
            'entry_at'        => $entryDt ? $entryDt->format('d M Y H:i') : $this->formatDetailDate($txDate),
            'entry_sort'      => $entrySort,
            'date'            => $this->formatDetailDate($txDate),
            'date_sort'       => $dateSort,
            'time'            => $this->formatDetailTime($txTime),
            'vehicle_id'      => $vehicleId,
            'vehicle'         => $vehicle?->name ?? '-',
            'plate'           => $vehicle?->license_plate ?? '',
            'ownership_label' => $meta['ownership_label'] ?? ($vehicle?->ownership_type === 'investor' ? ($vehicle?->investor?->name ? 'Investor - ' . $vehicle->investor->name : 'Investor') : 'Milik Perusahaan'),
            'vehicle_status'  => $meta['status_label'] ?? (($vehicle?->is_active ?? true) ? 'Aktif' : 'Nonaktif'),
            'customer'        => $customer ?: '-',
            'type'            => $category,
            'category'        => $category,
            'notes'           => $cleanNotes,
            'description'     => $cleanNotes,
            'item_notes'      => $cleanItemNotes,
            'items'           => $items,
            'odometer'        => $odometer,
            'user_name'       => $userName ?: '-',
            'payment_method'  => trim($paymentMethod) ?: '-',
            'place'           => trim($place) ?: ($meta['location_name'] ?? '-'),
            'amount'          => $amount,
            'signed_amount'   => $kind === 'income' ? $amount : -$amount,
        ];
    }

    /**
     * @param  array<int, int>  $vehicleIds
     * @param  array<int, array<string, string>>  $vehicleMeta
     * @return array<int, array<string, mixed>>
     */
    private function queryIncomeDetailRows(array $vehicleIds, ?string $startDate, ?string $endDate, array $vehicleMeta = []): array
    {
        Income::ensurePaymentMethodColumnExists();

        $query = Income::with(['vehicle:id,name,license_plate,is_active,ownership_type,investor_id,location_id', 'vehicle.location:id,name', 'customer:id,name', 'user:id,name'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($startDate !== null && $endDate !== null) {
            $query->whereDate('income_date', '>=', $startDate)->whereDate('income_date', '<=', $endDate);
        }

        $rows = [];
        foreach ($query->get() as $inc) {
            /** @var Income $inc */
            $vid = (int) $inc->vehicle_id;
            $rows[] = $this->makeLogEntry(
                id: (int) $inc->id,
                kind: 'income',
                kindLabel: 'Pendapatan',
                tieRank: 1,
                txDate: $inc->income_date,
                txTime: $inc->income_time,
                createdAt: $inc->created_at,
                vehicle: $inc->vehicle,
                vehicleId: $vid,
                vehicleMeta: $vehicleMeta,
                customer: $inc->customer?->name ?? '-',
                category: trim((string) ($inc->type ?: 'Pendapatan')),
                notes: (string) ($inc->notes ?? $inc->description ?? ''),
                odometer: (float) ($inc->odometer ?? 0),
                userName: $inc->user?->name,
                paymentMethod: (string) ($inc->payment_method ?? ''),
                place: (string) ($inc->vehicle?->location?->name ?? ''),
                amount: (float) $inc->amount
            );
        }

        return $rows;
    }

    /**
     * @param  array<int, int>  $vehicleIds
     * @param  array<int, array<string, string>>  $vehicleMeta
     * @return array<int, array<string, mixed>>
     */
    private function queryServiceDetailRows(array $vehicleIds, ?string $startDate, ?string $endDate, array $vehicleMeta = []): array
    {
        $query = Maintenance::with(['vehicle:id,name,license_plate,is_active,ownership_type,investor_id,location_id', 'vehicle.location:id,name', 'user:id,name'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($startDate !== null && $endDate !== null) {
            $query->whereRaw('DATE(COALESCE(maintenance_date, service_date)) >= ? AND DATE(COALESCE(maintenance_date, service_date)) <= ?', [$startDate, $endDate]);
        }

        $rows = [];
        foreach ($query->get() as $m) {
            /** @var Maintenance $m */
            $vid = (int) $m->vehicle_id;
            $cleanDescNote = $m->notes
                ?: trim((string) preg_replace('/\R*\s*Service Breakdown:\s*[\s\S]*$/i', '', (string) ($m->description ?? '')));
            $rows[] = $this->makeLogEntry(
                id: (int) $m->id,
                kind: 'service',
                kindLabel: 'Service',
                tieRank: 2,
                txDate: $m->maintenance_date ?? $m->service_date,
                txTime: $m->service_time,
                createdAt: $m->created_at,
                vehicle: $m->vehicle,
                vehicleId: $vid,
                vehicleMeta: $vehicleMeta,
                customer: '-',
                category: trim((string) ($m->service_type ?: ($m->type ?: 'Servis'))),
                notes: (string) ($m->notes ?: ($m->description ?: '')),
                odometer: (float) ($m->odometer ?? 0),
                userName: $m->user?->name,
                paymentMethod: (string) ($m->payment_method ?? ''),
                place: (string) ($m->place ?: ($m->workshop ?: ($m->vehicle?->location?->name ?? ''))),
                amount: (float) ($m->cost ?? $m->total_cost ?? 0),
                items: HistoryRecord::parseServiceItemsFromMaintenance($m),
                itemNotes: (string) $cleanDescNote
            );
        }

        return $rows;
    }

    /**
     * @param  array<int, int>  $vehicleIds
     * @param  array<int, array<string, string>>  $vehicleMeta
     * @return array<int, array<string, mixed>>
     */
    private function queryExpenseDetailRows(array $vehicleIds, ?string $startDate, ?string $endDate, array $vehicleMeta = []): array
    {
        $query = Expense::with(['vehicle:id,name,license_plate,is_active,ownership_type,investor_id,location_id', 'vehicle.location:id,name', 'location:id,name', 'user:id,name'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($startDate !== null && $endDate !== null) {
            $query->whereDate('expense_date', '>=', $startDate)->whereDate('expense_date', '<=', $endDate);
        }

        $rows = [];
        foreach ($query->get() as $e) {
            /** @var Expense $e */
            $vid = (int) $e->vehicle_id;
            $rows[] = $this->makeLogEntry(
                id: (int) $e->id,
                kind: 'expense',
                kindLabel: 'Pengeluaran',
                tieRank: 3,
                txDate: $e->expense_date,
                txTime: $e->expense_time,
                createdAt: $e->created_at,
                vehicle: $e->vehicle,
                vehicleId: $vid,
                vehicleMeta: $vehicleMeta,
                customer: '-',
                category: trim((string) ($e->category ?: ($e->expense_type ?: 'Pengeluaran'))),
                notes: (string) ($e->notes ?: ($e->description ?: '')),
                odometer: (float) ($e->odometer ?? 0),
                userName: $e->user?->name,
                paymentMethod: (string) ($e->payment_method ?? ''),
                place: (string) ($e->place ?: ($e->vendor ?: ($e->location?->name ?: ($e->vehicle?->location?->name ?? '')))),
                amount: (float) $e->amount,
                items: HistoryRecord::parseExpenseItemsFromExpense($e),
                itemNotes: (string) ($e->notes ?? '')
            );
        }

        return $rows;
    }

    /**
     * Download filtered Performance Report summary & per-vehicle table as styled Excel (.xlsx) or CSV.
     */
    public function downloadGeneral(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        [$rows, $export] = $this->buildGeneralReportExportConfig($data);

        return $this->respondWithReportDownload($request, 'performance-report', $export, $rows);
    }

    /**
     * Download filtered Detail Transaksi log as styled Excel (.xlsx) or CSV.
     */
    public function downloadDetail(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        [$rows, $export] = $this->buildDetailReportExportConfig($data, $request);

        return $this->respondWithReportDownload($request, 'detail-transaksi', $export, $rows);
    }

    /**
     * Build detailed Order Report rows across selected vehicles (scoped identically to Vehicle Report).
     *
     * @param  array<int, int>  $vehicleIds
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderDetailRows(array $vehicleIds, Collection $selectedVehicles): array
    {
        if (empty($vehicleIds)) {
            return [];
        }

        $selectedVehicles->loadMissing(['location:id,name', 'investor:id,name']);
        $vehicleMap = $selectedVehicles->keyBy('id');

        $orders = Order::with([
            'vehicle:id,name,license_plate,year,brand,daily_rental_rate,monthly_rental_rate,location_id,ownership_type,investor_id,is_active',
            'vehicle.location:id,name',
            'vehicle.investor:id,name',
            'customer',
        ])
            ->withCount('photos')
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($orders as $order) {
            /** @var Order $order */
            $veh        = $vehicleMap->get((int) $order->vehicle_id) ?? $order->vehicle;
            $cust       = $order->customer;
            $isInvestor = $veh?->ownership_type === 'investor';
            $invName    = $veh?->investor?->name;
            $ownLabel   = $isInvestor ? ($invName ? 'Investor - ' . $invName : 'Investor') : 'Milik Perusahaan';
            $remDays    = $order->remaining_days;
            $remLabel   = '-';
            if ($remDays !== null) {
                $remLabel = $remDays < 0
                    ? ('Terlambat ' . abs($remDays) . ' hari')
                    : ($remDays === 0 ? 'Jatuh tempo hari ini' : ('Sisa ' . $remDays . ' hari'));
            }

            $rows[] = [
                'id'              => (int) $order->id,
                'order_code'      => '#' . $order->id,
                'url'             => route('orders.show', (int) $order->id),
                'vehicle_id'      => (int) $order->vehicle_id,
                'vehicle_url'     => $veh ? route('vehicles.show', (int) $veh->id) : '#',
                'vehicle_name'    => $veh?->name ?: ($veh?->license_plate ?: '-'),
                'license_plate'   => $veh?->license_plate ?: '-',
                'vehicle_year'    => $veh?->year ? (int) $veh->year : null,
                'brand_logo'      => $veh ? $veh->getBrandLogoUrl() : asset('images/brands/default.png'),
                'ownership_type'  => $isInvestor ? 'investor' : 'company',
                'ownership_label' => $ownLabel,
                'location_name'   => $veh?->location?->name ?: '-',
                'customer_name'   => $cust?->name ?: '-',
                'company_name'    => $cust?->company_name ?: '-',
                'pic_name'        => $cust?->pic_name ?: '-',
                'contact_number'  => $cust?->contact_number ?: ($cust?->phone ?: '-'),
                'customer_email'  => $cust?->email ?: '-',
                'rental_type'     => $order->rental_type ?: '-',
                'start_date'      => $this->formatDetailDate($order->start_date),
                'start_date_sort' => $this->formatDetailDate($order->start_date, 'Y-m-d', ''),
                'end_date'        => $this->formatDetailDate($order->end_date),
                'end_date_sort'   => $this->formatDetailDate($order->end_date, 'Y-m-d', ''),
                'total_days'      => (int) $order->total_days,
                'remaining_days'  => $remDays,
                'remaining_label' => $remLabel,
                'daily_rate'      => (float) ($veh?->daily_rental_rate ?? 0),
                'monthly_rate'    => (float) ($veh?->monthly_rental_rate ?? 0),
                'total_price'     => (float) $order->total_price,
                'status_raw'      => strtolower((string) $order->status),
                'status_text'     => (string) $order->status_text,
                'status_color'    => (string) $order->status_color,
                'is_overdue'      => (bool) $order->isOverdue(),
                'is_due_soon'     => $order->rental_type === 'Sewa Bulanan' && $remDays !== null && $remDays >= 0 && $remDays <= 7,
                'completed_at'    => $order->completed_at ? Carbon::parse($order->completed_at)->format('d M Y H:i') : '-',
                'completed_sort'  => $order->completed_at ? Carbon::parse($order->completed_at)->format('Y-m-d H:i:s') : '',
                'photos_count'    => (int) ($order->photos_count ?? 0),
                'created_at'      => $order->created_at ? Carbon::parse($order->created_at)->format('d M Y H:i') : '-',
                'created_sort'    => $order->created_at ? Carbon::parse($order->created_at)->format('Y-m-d H:i:s') : '',
            ];
        }

        return $rows;
    }

    /**
     * Download Vehicle Report (all PDF fields + Harga Perolehan & Tahun Perolehan) as styled Excel (.xlsx) or CSV.
     */
    public function downloadVehicle(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        [$rows, $export] = $this->buildVehicleReportExportConfig($data);

        return $this->respondWithReportDownload($request, 'vehicle-report', $export, $rows);
    }

    /**
     * Download Order Report (all Order details across selected vehicles) as styled Excel (.xlsx) or CSV.
     */
    public function downloadOrder(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        [$rows, $export] = $this->buildOrderReportExportConfig($data, $request);

        return $this->respondWithReportDownload($request, 'order-report', $export, $rows);
    }

    private function respondWithReportDownload(Request $request, string $prefix, StyledReportExport $export, array $csvRows)
    {
        $stamp = date('Ymd-His');
        if ($request->input('format') === 'csv') {
            $filename = "{$prefix}-{$stamp}.csv";
            return response()->streamDownload(function () use ($csvRows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($csvRows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $filename = "{$prefix}-{$stamp}.xlsx";
        $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * @return array{0: array<int, array<int, mixed>>, 1: StyledReportExport}
     */
    private function buildGeneralReportExportConfig(array $data): array
    {
        $pie = $data['pie'];
        $summary = $data['summary'];
        $rows = [
            ['PERFORMANCE REPORT - RAJA FLEET'],
            ['Kendaraan', $data['vehicleBtnLabel']],
            ['Periode', $data['periodLabel']],
            [],
            ['Ringkasan Keuangan', '', 'Nominal (Rp)', 'Persentase thd Pendapatan'],
            ['Total Pendapatan', '', $summary['total_income'], $pie['total_income_pct'] . '%'],
            ['Service', '', $summary['service_cost'], $pie['service_pct'] . '%'],
            ['Pengeluaran', '', $summary['expense_cost'], $pie['expense_pct'] . '%'],
            ['Total Biaya (Service + Pengeluaran)', '', $summary['total_cost'], '-'],
            ['Laba / Rugi (Total Pendapatan - Total Biaya)', '', $summary['profit'], $pie['profit_pct'] . '%'],
            [],
            ['No', 'Kepemilikan', 'Nama Panggilan', 'No. Plat', 'Status', 'Total Pendapatan (Rp)', 'Service (Rp)', 'Pengeluaran (Rp)', 'Total Biaya (Rp)', 'Laba / Rugi (Rp)'],
        ];

        $vehStart = 13;
        foreach ($data['vehicleRows'] as $idx => $row) {
            $rows[] = [
                $idx + 1,
                $row['ownership_label'],
                $row['name'],
                $row['license_plate'],
                $row['is_active'] ? 'Aktif' : 'Nonaktif',
                $row['income'],
                $row['service'],
                $row['expense'],
                $row['total_cost'],
                $row['profit'],
            ];
        }

        $totalRow = $vehStart + count($data['vehicleRows']);
        $rows[] = [
            '',
            'TOTAL',
            '',
            '',
            '',
            $summary['total_income'],
            $summary['service_cost'],
            $summary['expense_cost'],
            $summary['total_cost'],
            $summary['profit'],
        ];

        $export = new StyledReportExport(
            sheetTitle: 'Performance Report',
            rows: $rows,
            headerRows: [5, 12],
            totalRows: [$totalRow],
            tables: [
                ['startRow' => 5, 'endRow' => 10, 'colCount' => 4],
                ['startRow' => 12, 'endRow' => $totalRow, 'colCount' => 10],
            ],
            currencyRanges: [
                'C' => [6, 10],
                'F' => [$vehStart, $totalRow],
                'G' => [$vehStart, $totalRow],
                'H' => [$vehStart, $totalRow],
                'I' => [$vehStart, $totalRow],
                'J' => [$vehStart, $totalRow],
            ],
            integerRanges: ['A' => [$vehStart, $totalRow - 1]],
            centerRanges: [
                'D' => [6, 10],
                'A' => [$vehStart, $totalRow - 1],
                'E' => [$vehStart, $totalRow - 1],
            ],
            stringColumns: ['D'],
            dataStartRow: $vehStart,
            mergeRanges: ['A1:J1', 'B2:J2', 'B3:J3', 'A5:B5', 'A6:B6', 'A7:B7', 'A8:B8', 'A9:B9', 'A10:B10']
        );

        return [$rows, $export];
    }

    /**
     * Apply optional Log Transaksi custom filters (kind, category, keyword, sort) consistently across exports.
     *
     * @param  array<int, array<string, mixed>>  $logs
     * @return array<int, array<string, mixed>>
     */
    private function filterTransactionLogs(array $logs, ?Request $request): array
    {
        if (!$request) {
            return $logs;
        }

        $kind     = trim((string) $request->input('kind', ''));
        $category = trim((string) $request->input('category', ''));
        $keyword  = mb_strtolower(trim((string) $request->input('q', '')));
        $sortMode = trim((string) $request->input('log_sort', 'entry_desc'));

        $filtered = [];
        foreach ($logs as $row) {
            if ($kind !== '' && $kind !== 'all' && ($row['kind'] ?? '') !== $kind) {
                continue;
            }
            if ($category !== '' && $category !== 'all' && strcasecmp((string) ($row['category'] ?? ''), $category) !== 0) {
                continue;
            }
            if ($keyword !== '') {
                $hay = mb_strtolower(implode(' ', [
                    $row['ownership_label'] ?? '',
                    $row['vehicle_status'] ?? '',
                    $row['entry_at'] ?? '',
                    $row['date'] ?? '',
                    $row['kind_label'] ?? '',
                    $row['vehicle'] ?? '',
                    $row['plate'] ?? '',
                    $row['category'] ?? '',
                    $row['customer'] ?? '',
                    $row['description'] ?? '',
                    $row['user_name'] ?? '',
                    $row['payment_method'] ?? '',
                    $row['place'] ?? '',
                ]));
                if (!str_contains($hay, $keyword)) {
                    continue;
                }
            }
            $filtered[] = $row;
        }

        usort($filtered, static function (array $a, array $b) use ($sortMode): int {
            return match ($sortMode) {
                'entry_asc'   => strcmp($a['entry_sort'], $b['entry_sort']),
                'date_desc'   => strcmp($b['date_sort'], $a['date_sort']) ?: strcmp($b['entry_sort'], $a['entry_sort']),
                'date_asc'    => strcmp($a['date_sort'], $b['date_sort']) ?: strcmp($a['entry_sort'], $b['entry_sort']),
                'amount_desc' => ($b['amount'] <=> $a['amount']) ?: strcmp($b['entry_sort'], $a['entry_sort']),
                'amount_asc'  => ($a['amount'] <=> $b['amount']) ?: strcmp($b['entry_sort'], $a['entry_sort']),
                default       => strcmp($b['entry_sort'], $a['entry_sort']),
            };
        });

        return $filtered;
    }

    /**
     * Expand multi-item Service and Pengeluaran entries into one row per item for Detail Transaksi export.
     *
     * @param  array<int, array<string, mixed>>  $logs
     * @return array<int, array<string, mixed>>
     */
    private function expandTransactionLogItems(array $logs): array
    {
        $expanded = [];
        foreach ($logs as $row) {
            $subItems = $row['items'] ?? [];
            if (count($subItems) <= 1) {
                $expanded[] = $row;
                continue;
            }

            $totalAmt  = (float) ($row['amount'] ?? 0);
            $knownSum  = 0.0;
            foreach ($subItems as $si) {
                if ($si['price'] !== null) {
                    $knownSum += (float) $si['price'];
                }
            }

            $remaining   = max(0.0, $totalAmt - $knownSum);
            $nullHandled = 0;
            $itemNotes   = trim((string) ($row['item_notes'] ?? '')) ?: '-';

            foreach ($subItems as $si) {
                if ($si['price'] !== null) {
                    $itemAmt = (float) $si['price'];
                } elseif ($nullHandled === 0) {
                    $itemAmt = $remaining;
                    $nullHandled++;
                } else {
                    $itemAmt = 0.0;
                }

                $clone = $row;
                $clone['category']      = (string) ($si['name'] ?? $row['category']);
                $clone['description']   = $itemNotes;
                $clone['notes']         = $itemNotes;
                $clone['amount']        = $itemAmt;
                $clone['signed_amount'] = ($row['kind'] ?? '') === 'income' ? $itemAmt : -$itemAmt;
                $expanded[] = $clone;
            }
        }

        return $expanded;
    }

    /**
     * @return array{0: array<int, array<int, mixed>>, 1: StyledReportExport}
     */
    private function buildDetailReportExportConfig(array $data, ?Request $request = null): array
    {
        $logs = $this->expandTransactionLogItems(
            $this->filterTransactionLogs($data['details']['logs'] ?? [], $request)
        );
        $rows = [
            ['Report Detail Transaksi'],
            ['Kendaraan', $data['vehicleBtnLabel']],
            ['Periode', $data['periodLabel']],
            [],
            [
                'No',
                'Kepemilikan',
                'Nama Panggilan',
                'No. Plat',
                'Status',
                'Tanggal',
                'Transaksi',
                'Jenis Transaksi',
                'Jumlah',
                'Penanggung Jawab',
                'Metode Pembayaran',
                'Tempat',
                'Nama Pelanggan',
                'Catatan',
            ],
        ];

        $netTotal = 0.0;
        foreach ($logs as $idx => $item) {
            $signed = (float) ($item['signed_amount'] ?? 0);
            $netTotal += $signed;
            $txDateTime = trim(($item['date'] ?? '-') . (!empty($item['time']) ? ' ' . $item['time'] : ''));

            $rows[] = [
                $idx + 1,
                $item['ownership_label'] ?? 'Milik Perusahaan',
                $item['vehicle'] ?? '-',
                $item['plate'] ?? '-',
                $item['vehicle_status'] ?? 'Aktif',
                $txDateTime,
                $item['kind_label'] ?? '-',
                $item['category'] ?? '-',
                $signed,
                $item['user_name'] ?? '-',
                $item['payment_method'] ?? '-',
                $item['place'] ?? '-',
                $item['customer'] ?? '-',
                $item['description'] ?? '-',
            ];
        }

        $dataCount = count($logs);
        $totalRow  = 6 + $dataCount;
        $rows[] = ['', '', '', '', '', '', '', 'TOTAL NET (' . $dataCount . ' Item)', $netTotal, '', '', '', '', ''];

        $export = new StyledReportExport(
            sheetTitle: 'Detail Transaksi',
            rows: $rows,
            headerRows: [5],
            totalRows: [$totalRow],
            tables: [['startRow' => 5, 'endRow' => $totalRow, 'colCount' => 14]],
            currencyRanges: ['I' => [6, $totalRow]],
            centerRanges: ['A' => [6, 5 + $dataCount], 'E' => [6, 5 + $dataCount], 'F' => [6, 5 + $dataCount], 'G' => [6, 5 + $dataCount]],
            stringColumns: ['D'],
            dataStartRow: 6,
            autoFilterRange: $dataCount > 0 ? 'A5:N' . (5 + $dataCount) : null,
            freezePaneCell: 'A6',
            wrapColumns: ['N'],
            mergeRanges: ['A1:N1', 'B2:N2', 'B3:N3']
        );

        return [$rows, $export];
    }

    /**
     * @return array{0: array<int, array<int, mixed>>, 1: StyledReportExport}
     */
    private function buildVehicleReportExportConfig(array $data): array
    {
        $rows = [
            ['VEHICLE REPORT - RAJA FLEET'],
            ['Kendaraan', $data['vehicleBtnLabel']],
            ['Tanggal Cetak', date('d M Y H:i')],
            [],
            [
                'No', 'Vehicle Name', 'License Plate', 'Kepemilikan', 'Lokasi', 'Status',
                'Brand', 'Type', 'Model', 'Year', 'Tahun Perolehan', 'Harga Perolehan (Rp)',
                'Color', 'Chassis Number', 'Engine Number', 'STNK Number', 'STNK Expiry Date',
                'KIR Number', 'KIR Expiry Date', 'GPS Expiry Date', 'Engine Type', 'Transmission',
                'Tank Capacity (L)', 'Latest Odometer (km)', 'Total Fuel Fills', 'Avg Consumption (km/L)',
                'Total Maintenance', 'Fuel Cost (Rp)', 'Cost Maintenance (Rp)', 'Total Expenses (Rp)', 'Notes',
            ],
        ];

        $totPrice = 0.0;
        $totFuelFills = 0;
        $totMaint = 0;
        $totFuelCost = 0.0;
        $totMaintCost = 0.0;
        $totExpenses = 0.0;

        foreach ($data['vehicleDetails'] as $index => $row) {
            $totPrice += (float) ($row['purchase_price'] ?? 0);
            $totFuelFills += (int) $row['total_fuel_fills'];
            $totMaint += (int) $row['total_maintenance'];
            $totFuelCost += (float) $row['fuel_cost'];
            $totMaintCost += (float) $row['maintenance_cost'];
            $totExpenses += (float) $row['total_expenses'];

            $rows[] = [
                $index + 1,
                $row['name'],
                $row['license_plate'],
                $row['ownership_label'],
                $row['location_name'],
                $row['status_label'],
                $row['brand'],
                $row['vehicle_type'],
                $row['model'],
                $row['year'] ?? '-',
                $row['purchase_year'] ?? '-',
                $row['purchase_price'] !== null ? $row['purchase_price'] : '-',
                $row['color'],
                $row['chassis_number'],
                $row['engine_number'],
                $row['stnk_number'],
                $row['stnk_expiry_date'],
                $row['kir_number'],
                $row['kir_expiry_date'],
                $row['gps_expiry_date'],
                $row['engine_type'],
                $row['transmission'],
                $row['tank_capacity'] !== null ? $row['tank_capacity'] : '-',
                $row['latest_odometer'],
                $row['total_fuel_fills'],
                $row['avg_fuel_efficiency'],
                $row['total_maintenance'],
                $row['fuel_cost'],
                $row['maintenance_cost'],
                $row['total_expenses'],
                $row['notes'],
            ];
        }

        $vehCount = count($data['vehicleDetails']);
        $totalRow = 6 + $vehCount;
        $rows[] = [
            '', 'TOTAL (' . $vehCount . ' Unit)', '', '', '', '', '', '', '', '', '',
            $totPrice, '', '', '', '', '', '', '', '', '', '', '', '',
            $totFuelFills, '', $totMaint, $totFuelCost, $totMaintCost, $totExpenses, '',
        ];

        $lastDataRow = 5 + $vehCount;
        $export = new StyledReportExport(
            sheetTitle: 'Vehicle Report',
            rows: $rows,
            headerRows: [5],
            totalRows: [$totalRow],
            tables: [['startRow' => 5, 'endRow' => $totalRow, 'colCount' => 31]],
            currencyRanges: [
                'L'  => [6, $totalRow],
                'AB' => [6, $totalRow],
                'AC' => [6, $totalRow],
                'AD' => [6, $totalRow],
            ],
            integerRanges: [
                'W'  => [6, $lastDataRow],
                'X'  => [6, $lastDataRow],
                'Y'  => [6, $totalRow],
                'AA' => [6, $totalRow],
            ],
            decimalRanges: ['Z' => [6, $lastDataRow]],
            centerRanges: [
                'A' => [6, $lastDataRow],
                'F' => [6, $lastDataRow],
                'J' => [6, $lastDataRow],
                'K' => [6, $lastDataRow],
            ],
            stringColumns: ['C', 'N', 'O', 'P', 'R'],
            dataStartRow: 6,
            autoFilterRange: $vehCount > 0 ? "A5:AE{$lastDataRow}" : null,
            freezePaneCell: 'C6',
            wrapColumns: ['AE'],
            mergeRanges: ['A1:H1', 'B2:H2', 'B3:H3']
        );

        return [$rows, $export];
    }

    /**
     * Filter & sort Order Report rows based on optional Order status, rental type, keyword, and sort params.
     *
     * @param  array<int, array<string, mixed>>  $orders
     * @return array<int, array<string, mixed>>
     */
    private function filterOrderDetails(array $orders, ?Request $request): array
    {
        if (!$request) {
            return $orders;
        }

        $statusFilter = trim((string) $request->input('order_status', 'all'));
        $rentalType   = trim((string) $request->input('rental_type', 'all'));
        $keyword      = mb_strtolower(trim((string) $request->input('q', '')));
        $sortKey      = trim((string) $request->input('order_sort', 'created_desc'));

        $filtered = [];
        foreach ($orders as $row) {
            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $matched = match ($statusFilter) {
                    'active'    => ($row['status_raw'] ?? '') === 'active',
                    'overdue'   => !empty($row['is_overdue']),
                    'due_soon'  => !empty($row['is_due_soon']),
                    'completed' => ($row['status_raw'] ?? '') === 'completed',
                    'cancelled' => ($row['status_raw'] ?? '') === 'cancelled',
                    default     => ($row['status_raw'] ?? '') === $statusFilter,
                };
                if (!$matched) {
                    continue;
                }
            }

            if ($rentalType !== '' && $rentalType !== 'all' && ($row['rental_type'] ?? '') !== $rentalType) {
                continue;
            }

            if ($keyword !== '') {
                $hay = mb_strtolower(implode(' ', [
                    $row['order_code'] ?? '',
                    $row['vehicle_name'] ?? '',
                    $row['license_plate'] ?? '',
                    $row['ownership_label'] ?? '',
                    $row['location_name'] ?? '',
                    $row['customer_name'] ?? '',
                    $row['company_name'] ?? '',
                    $row['pic_name'] ?? '',
                    $row['contact_number'] ?? '',
                    $row['rental_type'] ?? '',
                    $row['status_text'] ?? '',
                ]));
                if (!str_contains($hay, $keyword)) {
                    continue;
                }
            }

            $filtered[] = $row;
        }

        usort($filtered, static function (array $a, array $b) use ($sortKey): int {
            return match ($sortKey) {
                'created_asc'   => strcmp($a['created_sort'], $b['created_sort']),
                'start_desc'    => strcmp($b['start_date_sort'], $a['start_date_sort']),
                'start_asc'     => strcmp($a['start_date_sort'], $b['start_date_sort']),
                'end_desc'      => strcmp($b['end_date_sort'], $a['end_date_sort']),
                'end_asc'       => strcmp($a['end_date_sort'], $b['end_date_sort']),
                'price_desc'    => ($b['total_price'] <=> $a['total_price']),
                'price_asc'     => ($a['total_price'] <=> $b['total_price']),
                'vehicle_asc'   => strnatcasecmp((string) $a['vehicle_name'], (string) $b['vehicle_name']),
                'vehicle_desc'  => strnatcasecmp((string) $b['vehicle_name'], (string) $a['vehicle_name']),
                default         => strcmp($b['created_sort'], $a['created_sort']) ?: ($b['id'] <=> $a['id']),
            };
        });

        return $filtered;
    }

    /**
     * @return array{0: array<int, array<int, mixed>>, 1: StyledReportExport}
     */
    private function buildOrderReportExportConfig(array $data, ?Request $request = null): array
    {
        $orders = $this->filterOrderDetails($data['orderDetails'] ?? [], $request);
        $rows = [
            ['ORDER REPORT - RAJA FLEET'],
            ['Kendaraan', $data['vehicleBtnLabel']],
            ['Tanggal Cetak', date('d M Y H:i')],
            [],
            [
                'No', 'ID Order', 'Nama Kendaraan', 'No. Plat', 'Tahun', 'Kepemilikan', 'Lokasi',
                'Nama Pelanggan', 'Perusahaan', 'Nama PIC', 'No. Kontak', 'Jenis Sewa',
                'Tgl Mulai', 'Tgl Selesai', 'Durasi (Hari)', 'Sisa / Keterlambatan', 'Status Order',
                'Estimasi Biaya (Rp)', 'Tgl Selesai Aktual', 'Foto Serah Terima', 'Dibuat Pada',
            ],
        ];

        $totPrice  = 0.0;
        $totPhotos = 0;
        foreach ($orders as $idx => $row) {
            $totPrice  += (float) ($row['total_price'] ?? 0);
            $totPhotos += (int) ($row['photos_count'] ?? 0);

            $rows[] = [
                $idx + 1,
                $row['order_code'],
                $row['vehicle_name'],
                $row['license_plate'],
                $row['vehicle_year'] ?? '-',
                $row['ownership_label'],
                $row['location_name'],
                $row['customer_name'],
                $row['company_name'],
                $row['pic_name'],
                $row['contact_number'],
                $row['rental_type'],
                $row['start_date'],
                $row['end_date'],
                $row['total_days'],
                $row['remaining_label'],
                $row['status_text'],
                $row['total_price'],
                $row['completed_at'],
                $row['photos_count'],
                $row['created_at'],
            ];
        }

        $count    = count($orders);
        $totalRow = 6 + $count;
        $rows[]   = [
            '', 'TOTAL (' . $count . ' Order)', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '',
            $totPrice, '', $totPhotos, '',
        ];

        $lastDataRow = 5 + $count;
        $export = new StyledReportExport(
            sheetTitle: 'Order Report',
            rows: $rows,
            headerRows: [5],
            totalRows: [$totalRow],
            tables: [['startRow' => 5, 'endRow' => $totalRow, 'colCount' => 21]],
            currencyRanges: ['R' => [6, $totalRow]],
            integerRanges: ['O' => [6, $lastDataRow], 'T' => [6, $totalRow]],
            centerRanges: [
                'A' => [6, $lastDataRow],
                'B' => [6, $lastDataRow],
                'E' => [6, $lastDataRow],
                'L' => [6, $lastDataRow],
                'M' => [6, $lastDataRow],
                'N' => [6, $lastDataRow],
                'Q' => [6, $lastDataRow],
                'S' => [6, $lastDataRow],
                'U' => [6, $lastDataRow],
            ],
            stringColumns: ['B', 'D', 'K'],
            dataStartRow: 6,
            autoFilterRange: $count > 0 ? "A5:U{$lastDataRow}" : null,
            freezePaneCell: 'C6',
            mergeRanges: ['A1:H1', 'B2:H2', 'B3:H3']
        );

        return [$rows, $export];
    }

    /**
     * OLD ROUTES - Redirect to Performance Report page.
     */
    public function dashboard()
    {
        return redirect()->route('reports.index');
    }

    public function rentals()
    {
        return redirect()->route('reports.index');
    }

    public function vehicles()
    {
        return redirect()->route('reports.index');
    }

    public function financial()
    {
        return redirect()->route('reports.index');
    }

    public function customers()
    {
        return redirect()->route('reports.index');
    }

    /**
     * Export methods (keep for backward compatibility)
     */
    public function exportFinancialExcel(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $vehicleId = $request->input('vehicle_id');

        $filename = 'laporan-keuangan-' . ($startDate ?: 'all') . '-to-' . ($endDate ?: 'now') . '.xlsx';

        return Excel::download(new FinancialReportExport($startDate, $endDate, $vehicleId), $filename);
    }

    public function exportVehiclesExcel()
    {
        return Excel::download(new VehiclesExport(), 'data-kendaraan-' . date('Y-m-d') . '.xlsx');
    }

    public function exportCustomersExcel()
    {
        return Excel::download(new CustomersExport(), 'data-pelanggan-' . date('Y-m-d') . '.xlsx');
    }

    public function exportRentalsExcel(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status');

        $filename = 'data-sewa-' . ($startDate ?: 'all') . '-to-' . ($endDate ?: 'now') . '.xlsx';

        return Excel::download(new RentalsExport($startDate, $endDate, $status), $filename);
    }
}
