<?php

namespace App\Http\Controllers;

use App\Exports\CustomersExport;
use App\Exports\FinancialReportExport;
use App\Exports\RentalsExport;
use App\Exports\VehiclesExport;
use App\Http\Middleware\LocationFilter;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Investor;
use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\PeriodFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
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
        $summary = $this->computeSummaryTotals($rows, $metrics['counts']);
        $pie     = $this->computePieBreakdown($summary);
        $details = $this->fetchTransactionDetails($selectedIds, $startDate, $endDate);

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
     * Fetch filtered detail records for the Detail Transaksi tab & CSV exports.
     */
    private function fetchTransactionDetails(array $vehicleIds, ?string $startDate, ?string $endDate): array
    {
        if (empty($vehicleIds)) {
            return ['incomes' => [], 'services' => [], 'expenses' => []];
        }

        $incQuery = Income::with(['vehicle:id,name,license_plate', 'customer:id,name'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderBy('income_date', 'desc')
            ->orderBy('id', 'desc');

        $svcQuery = Maintenance::with(['vehicle:id,name,license_plate'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderByRaw('COALESCE(maintenance_date, service_date) desc')
            ->orderBy('id', 'desc');

        $expQuery = Expense::with(['vehicle:id,name,license_plate'])
            ->whereIn('vehicle_id', $vehicleIds)
            ->orderBy('expense_date', 'desc')
            ->orderBy('id', 'desc');

        if ($startDate !== null && $endDate !== null) {
            $incQuery->whereDate('income_date', '>=', $startDate)->whereDate('income_date', '<=', $endDate);
            $svcQuery->whereRaw('DATE(COALESCE(maintenance_date, service_date)) >= ? AND DATE(COALESCE(maintenance_date, service_date)) <= ?', [$startDate, $endDate]);
            $expQuery->whereDate('expense_date', '>=', $startDate)->whereDate('expense_date', '<=', $endDate);
        }

        $fmtDate = static function ($value): string {
            if (!$value) {
                return '-';
            }
            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance($value)->format('d M Y');
            }
            return Carbon::parse((string) $value)->format('d M Y');
        };

        $incomes = [];
        foreach ($incQuery->get() as $inc) {
            /** @var Income $inc */
            $incomes[] = [
                'date'     => $fmtDate($inc->income_date),
                'vehicle'  => $inc->vehicle?->name ?? '-',
                'plate'    => $inc->vehicle?->license_plate ?? '',
                'customer' => $inc->customer?->name ?? '-',
                'type'     => $inc->type ?? 'Pendapatan',
                'notes'    => $inc->notes ?? $inc->description ?? '-',
                'amount'   => (float) $inc->amount,
            ];
        }

        $services = [];
        foreach ($svcQuery->get() as $m) {
            /** @var Maintenance $m */
            $dt = $m->maintenance_date ?? $m->service_date;
            $services[] = [
                'date'        => $fmtDate($dt),
                'vehicle'     => $m->vehicle?->name ?? '-',
                'plate'       => $m->vehicle?->license_plate ?? '',
                'type'        => $m->service_type ?: ($m->type ?? 'Servis'),
                'description' => $m->notes ?: ($m->description ?: '-'),
                'amount'      => (float) ($m->cost ?? $m->total_cost ?? 0),
            ];
        }

        $expenses = [];
        foreach ($expQuery->get() as $e) {
            /** @var Expense $e */
            $expenses[] = [
                'date'        => $fmtDate($e->expense_date),
                'vehicle'     => $e->vehicle?->name ?? '-',
                'plate'       => $e->vehicle?->license_plate ?? '',
                'category'    => $e->category ?? ($e->expense_type ?? 'Pengeluaran'),
                'description' => $e->notes ?: ($e->description ?: '-'),
                'amount'      => (float) $e->amount,
            ];
        }

        return [
            'incomes'  => $incomes,
            'services' => $services,
            'expenses' => $expenses,
        ];
    }

    /**
     * Download filtered Performance Report summary & per-vehicle table as Excel-compatible CSV.
     */
    public function downloadGeneral(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        $filename = 'performance-report-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Performance Report - Raja Fleet']);
            fputcsv($out, ['Kendaraan', $data['vehicleBtnLabel']]);
            fputcsv($out, ['Periode', $data['periodLabel']]);
            fputcsv($out, []);

            fputcsv($out, ['Ringkasan Keuangan', 'Nominal (Rp)', 'Persentase thd Pendapatan']);
            $pie = $data['pie'];
            fputcsv($out, ['Total Pendapatan', $data['summary']['total_income'], $pie['total_income_pct'] . '%']);
            fputcsv($out, ['Service', $data['summary']['service_cost'], $pie['service_pct'] . '%']);
            fputcsv($out, ['Pengeluaran', $data['summary']['expense_cost'], $pie['expense_pct'] . '%']);
            fputcsv($out, ['Total Biaya (Service + Pengeluaran)', $data['summary']['total_cost'], '']);
            fputcsv($out, ['Laba / Rugi (Total Pendapatan - Total Biaya)', $data['summary']['profit'], $pie['profit_pct'] . '%']);
            fputcsv($out, []);

            fputcsv($out, ['No', 'Kepemilikan', 'Nama Panggilan', 'No. Plat', 'Status', 'Total Pendapatan', 'Service', 'Pengeluaran', 'Total Biaya', 'Laba / Rugi']);
            foreach ($data['vehicleRows'] as $idx => $row) {
                fputcsv($out, [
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
                ]);
            }
            fputcsv($out, [
                '',
                'TOTAL',
                '',
                '',
                '',
                $data['summary']['total_income'],
                $data['summary']['service_cost'],
                $data['summary']['expense_cost'],
                $data['summary']['total_cost'],
                $data['summary']['profit'],
            ]);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download filtered transaction details as Excel-compatible CSV.
     */
    public function downloadDetail(Request $request)
    {
        $data = $this->buildPerformanceReportData($request);
        $filename = 'detail-transaksi-report-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Detail Transaksi Performance Report']);
            fputcsv($out, ['Kendaraan', $data['vehicleBtnLabel']]);
            fputcsv($out, ['Periode', $data['periodLabel']]);
            fputcsv($out, []);
            fputcsv($out, ['Jenis', 'Tanggal', 'Kendaraan', 'Plat Nomor', 'Kategori / Pelanggan', 'Keterangan', 'Nominal (Rp)']);

            foreach ($data['details']['incomes'] as $item) {
                fputcsv($out, ['Pendapatan', $item['date'], $item['vehicle'], $item['plate'], $item['type'] . ($item['customer'] !== '-' ? ' (' . $item['customer'] . ')' : ''), $item['notes'], $item['amount']]);
            }
            foreach ($data['details']['services'] as $item) {
                fputcsv($out, ['Service', $item['date'], $item['vehicle'], $item['plate'], $item['type'], $item['description'], -$item['amount']]);
            }
            foreach ($data['details']['expenses'] as $item) {
                fputcsv($out, ['Pengeluaran', $item['date'], $item['vehicle'], $item['plate'], $item['category'], $item['description'], -$item['amount']]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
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
