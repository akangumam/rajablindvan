<?php
// cspell:disable

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vehicle;
use App\Models\HistoryRecord;
use App\Models\ServiceType;
use App\Models\Place;
use App\Models\PaymentMethod;
use App\Models\Customer;
use App\Models\User;
use App\Models\ExpenseType;
use App\Models\IncomeType;
use App\Models\Maintenance;
use App\Models\Expense;
use App\Models\Income;
use App\Models\FuelFill;
use App\Models\UploadedFile;
use App\Support\ExpiryTracker;
use App\Support\OdometerValidator;
use App\Support\PeriodFilter;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $user          = auth()->user();
        $vehiclesQuery = Vehicle::where('is_active', true)->orderBy('name');

        if ($user && $user->isInvestor()) {
            if ($request->filled('vehicle_id') && !$user->ownsVehicle((int) $request->input('vehicle_id'))) {
                abort(403, 'Anda hanya dapat melihat riwayat kendaraan milik Anda.');
            }
            $vehiclesQuery->whereIn('id', $user->getOwnedVehicleIds() ?: [0]);
        }

        $vehicles        = $vehiclesQuery->get();
        $selectedVehicle = $this->resolveSelectedVehicle($request, $vehicles);
        $groupedHistory  = [];
        $performance     = null;

        $canViewFinancials = auth()->user()?->canViewFinancials() ?? false;

        if ($selectedVehicle) {
            session(['last_active_vehicle_id' => $selectedVehicle->id]);
            cookie()->queue(cookie('last_active_vehicle_id', $selectedVehicle->id, 60 * 24 * 30));

            $groupedHistory = $this->getVehicleHistory($selectedVehicle->id, $canViewFinancials);
            if ($canViewFinancials) {
                $performance = $this->getPerformance(
                    $selectedVehicle->id,
                    $request->input('period', 'last_month'),
                    $request->input('start_date'),
                    $request->input('end_date')
                );
            }
        }

        return view('history.index', array_merge(
            compact('vehicles', 'selectedVehicle', 'groupedHistory', 'performance'),
            $this->getEditReferenceData()
        ));
    }

    /**
     * Resolve selected vehicle from query, session/cookie, latest activity, or first active vehicle.
     */
    private function resolveSelectedVehicle(Request $request, $vehicles): ?Vehicle
    {
        $vehicleId = $request->input('vehicle_id');

        if (!$vehicleId) {
            $rememberedId = session('last_active_vehicle_id') ?: $request->cookie('last_active_vehicle_id');
            if ($rememberedId && $vehicles->contains('id', (int) $rememberedId)) {
                $vehicleId = (int) $rememberedId;
            }

            if (!$vehicleId) {
                $latestId = HistoryRecord::whereIn('vehicle_id', $vehicles->pluck('id'))
                    ->orderBy('date', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->value('vehicle_id');

                if ($latestId && $vehicles->contains('id', (int) $latestId)) {
                    $vehicleId = (int) $latestId;
                }
            }

            if (!$vehicleId && $vehicles->isNotEmpty()) {
                $vehicleId = $vehicles->first()->id;
            }
        }

        if (!$vehicleId) {
            return null;
        }

        return $vehicles->firstWhere('id', $vehicleId) ?: Vehicle::find($vehicleId);
    }

    /**
     * Load active master reference options for the history edit modal.
     */
    private function getEditReferenceData(): array
    {
        $canViewFinancials = auth()->user()?->canViewFinancials() ?? false;

        return [
            'serviceTypes'   => ServiceType::active()->orderBy('name')->get(['id', 'name', 'price']),
            'places'         => Place::getAllActive(),
            'paymentMethods' => PaymentMethod::active()->orderBy('name')->get(['id', 'name']),
            'users'          => User::active()->orderBy('name')->get(['id', 'name', 'user_type']),
            'expenseTypes'   => ExpenseType::active()->orderBy('name')->get(['id', 'name']),
            'incomeTypes'    => $canViewFinancials ? IncomeType::active()->orderBy('name')->get(['id', 'name']) : collect(),
            'customers'      => $canViewFinancials ? Customer::orderBy('name')->get(['id', 'name', 'phone']) : collect(),
        ];
    }

    private function isIncomeRecord(HistoryRecord $record): bool
    {
        return $record->type === 'income' || str_ends_with((string) $record->related_type, 'Income');
    }

    private function getVehicleHistory($vehicleId, bool $includeIncome = true)
    {
        if ($includeIncome) {
            Income::ensurePaymentMethodColumnExists();

            // Auto-sync any unsynced incomes for this vehicle
            $unsyncedIncomes = Income::where('vehicle_id', $vehicleId)
                ->whereNotIn('id', function($q) {
                    $q->select('related_id')
                      ->from('history_records')
                      ->where('related_type', 'App\\Models\\Income');
                })->get();

            foreach ($unsyncedIncomes as $income) {
                HistoryRecord::createFromIncome($income);
            }
        }

        $query = HistoryRecord::where('vehicle_id', $vehicleId)
            ->with('vehicle');

        if (!$includeIncome) {
            $query->where('type', '!=', 'income')
                ->where(function ($q) {
                    $q->whereNull('related_type')
                      ->orWhere('related_type', 'not like', '%Income');
                });
        }

        $records = $query
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Batch load related source records to avoid N+1 queries and enrich timeline/edit metadata
        $maintenanceIds = $records->filter(fn($r) => str_ends_with((string)$r->related_type, 'Maintenance') && $r->related_id)->pluck('related_id')->unique();
        $expenseIds     = $records->filter(fn($r) => str_ends_with((string)$r->related_type, 'Expense') && $r->related_id)->pluck('related_id')->unique();
        $incomeIds      = $records->filter(fn($r) => str_ends_with((string)$r->related_type, 'Income') && $r->related_id)->pluck('related_id')->unique();
        $fuelIds        = $records->filter(fn($r) => str_ends_with((string)$r->related_type, 'FuelFill') && $r->related_id)->pluck('related_id')->unique();

        $maintenances = $maintenanceIds->isNotEmpty() ? Maintenance::with('user')->whereIn('id', $maintenanceIds)->get()->keyBy('id') : collect();
        $expenses     = $expenseIds->isNotEmpty()     ? Expense::with('user')->whereIn('id', $expenseIds)->get()->keyBy('id') : collect();
        $incomes      = $incomeIds->isNotEmpty()      ? Income::with(['user', 'customer'])->whereIn('id', $incomeIds)->get()->keyBy('id') : collect();
        $fuelFills    = $fuelIds->isNotEmpty()        ? FuelFill::whereIn('id', $fuelIds)->get()->keyBy('id') : collect();
        $userNames    = User::pluck('name', 'id');

        foreach ($records as $record) {
            /** @var HistoryRecord $record */
            $record->enriched_extra = $this->buildEnrichedExtra(
                $record,
                $maintenances,
                $expenses,
                $incomes,
                $fuelFills,
                $userNames
            );
        }

        // Group by month
        $grouped = $records->groupBy(function($record) {
            return Carbon::parse($record->date)->format('F Y');
        });

        return $grouped;
    }

    /**
     * Build enriched metadata array for a single history record from batch-loaded source models.
     */
    private function buildEnrichedExtra(
        HistoryRecord $record,
        $maintenances,
        $expenses,
        $incomes,
        $fuelFills,
        $userNames
    ): array {
        $extra = is_array($record->extra_data) ? $record->extra_data : (json_decode((string) $record->extra_data, true) ?: []);
        $relatedType = (string) $record->related_type;

        if (str_ends_with($relatedType, 'Maintenance') && isset($maintenances[$record->related_id])) {
            $m = $maintenances[$record->related_id];
            if (empty($extra['service_items'])) {
                $extra['service_items'] = HistoryRecord::parseServiceItemsFromMaintenance($m);
            }
            if (empty($extra['service_type'])) {
                $extra['service_type'] = $m->service_type ?? $m->type;
            }
            if (empty($record->location)) {
                $record->location = $m->place ?? $m->workshop;
            }
            if (empty($extra['workshop'])) {
                $extra['workshop'] = $record->location ?? $m->place ?? $m->workshop;
            }
            $extra['time']           = $extra['time'] ?? ($m->service_time ? substr((string) $m->service_time, 0, 5) : null);
            $extra['user_id']        = $extra['user_id'] ?? $m->user_id;
            $extra['driver_name']    = $extra['driver_name'] ?? ($m->user->name ?? ($extra['user_id'] ? ($userNames[$extra['user_id']] ?? null) : null));
            $extra['payment_method'] = $extra['payment_method'] ?? $m->payment_method;
            $extra['attachment']     = $m->attachment ?: ($extra['attachment'] ?? null);
            if (empty($record->description) && !empty($m->notes)) {
                $record->description = $m->notes;
            }
            return $extra;
        }

        if (str_ends_with($relatedType, 'Expense') && isset($expenses[$record->related_id])) {
            $e = $expenses[$record->related_id];
            if (empty($record->location)) {
                $record->location = $e->place;
            }
            $extra['category']       = $extra['category'] ?? ($e->category ?? $e->expense_type);
            if (empty($extra['expense_items'])) {
                $extra['expense_items'] = HistoryRecord::parseExpenseItemsFromExpense($e);
            }
            if (empty($record->description) && !empty($e->notes)) {
                $record->description = $e->notes;
            }
            // Legacy Expense rows stored comment/notes (or comma-joined names) into description/title;
            // normalize display title to the primary (first) expense type.
            $primaryTitle = $e->getPrimaryTitle();
            $rawTitle     = trim((string) $record->title);
            $rawDesc      = trim((string) $record->description);
            $rawNotes     = trim((string) ($e->notes ?? ''));
            $fullCat      = trim((string) ($extra['category'] ?? ''));
            if (
                $rawTitle === ''
                || ($rawDesc !== '' && strcasecmp($rawTitle, $rawDesc) === 0)
                || ($rawNotes !== '' && strcasecmp($rawTitle, $rawNotes) === 0)
                || ($fullCat !== '' && str_contains($fullCat, ',') && strcasecmp($rawTitle, $fullCat) === 0)
            ) {
                $record->title = $primaryTitle;
            }
            $extra['time']           = $extra['time'] ?? ($e->expense_time ? substr((string) $e->expense_time, 0, 5) : null);
            $extra['user_id']        = $extra['user_id'] ?? $e->user_id;
            $extra['driver_name']    = $extra['driver_name'] ?? ($e->user->name ?? ($extra['user_id'] ? ($userNames[$extra['user_id']] ?? null) : null));
            $extra['payment_method'] = $extra['payment_method'] ?? $e->payment_method;
            $extra['attachment']     = $e->attachment ?: ($extra['attachment'] ?? null);
            foreach (ExpiryTracker::FIELDS as $expField) {
                if (!empty($e->{$expField})) {
                    $extra[$expField] = Carbon::parse($e->{$expField})->toDateString();
                }
            }
            return $extra;
        }

        if (str_ends_with($relatedType, 'Income') && isset($incomes[$record->related_id])) {
            $inc = $incomes[$record->related_id];
            $extra['income_type']    = $extra['income_type'] ?? $inc->type;
            $extra['payment_method'] = $inc->payment_method ?: ($extra['payment_method'] ?? null);
            $extra['time']           = $extra['time'] ?? ($inc->income_time ? substr((string) $inc->income_time, 0, 5) : null);
            $extra['user_id']       = $extra['user_id'] ?? $inc->user_id;
            $extra['driver_name']   = $extra['driver_name'] ?? ($inc->user->name ?? ($extra['user_id'] ? ($userNames[$extra['user_id']] ?? null) : null));
            $extra['customer_id']   = $inc->customer_id ?: ($extra['customer_id'] ?? null);
            $extra['customer_name'] = $inc->customer->name ?? ($extra['customer_name'] ?? null);
            $extra['attachment']    = $inc->attachment ?: ($extra['attachment'] ?? null);
            return $extra;
        }

        if (str_ends_with($relatedType, 'FuelFill') && isset($fuelFills[$record->related_id])) {
            $f = $fuelFills[$record->related_id];
            $extra['fuel_type']       = $extra['fuel_type'] ?? $f->fuel_type;
            $extra['liters']          = $extra['liters'] ?? $f->liters;
            $extra['price_per_liter'] = $extra['price_per_liter'] ?? $f->price_per_liter;
            $extra['time']            = $extra['time'] ?? ($f->time ? substr((string) $f->time, 0, 5) : null);
            $extra['driver_name']     = $extra['driver_name'] ?? $f->driver;
            $extra['payment_method']  = $extra['payment_method'] ?? $f->payment_method;
            $extra['attachment']      = $f->attachment ?: ($extra['attachment'] ?? null);
            return $extra;
        }

        if (in_array($record->type, ['service', 'oil_change']) && empty($extra['service_items']) && !empty($extra['service_type'])) {
            $parts = array_filter(array_map('trim', explode(',', (string) $extra['service_type'])));
            $items = [];
            foreach ($parts as $p) {
                $items[] = [
                    'name'  => $p,
                    'price' => count($parts) === 1 ? (float) $record->cost : null,
                ];
            }
            $extra['service_items'] = $items;
        }
        if (!empty($extra['user_id']) && empty($extra['driver_name'])) {
            $extra['driver_name'] = $userNames[$extra['user_id']] ?? null;
        }

        return $extra;
    }

    private function getPerformance($vehicleId, $period = 'last_month', $customStart = null, $customEnd = null)
    {
        $resolved = PeriodFilter::resolve($period, $customStart, $customEnd, 'last_month');

        if ($resolved['start'] && $resolved['end']) {
            $records = HistoryRecord::where('vehicle_id', $vehicleId)
                ->whereBetween('date', [$resolved['start'], $resolved['end']])
                ->get();
        } else {
            $records = HistoryRecord::where('vehicle_id', $vehicleId)->get();
        }

        $totalTransactions = $records->count();
        $totalIncome       = (float) $records->where('type', 'income')->sum('cost');
        $totalCost         = (float) $records->where('type', '!=', 'income')->sum('cost');
        $balance           = $totalIncome - $totalCost;

        return [
            'period'             => $resolved['period'],
            'label'              => $resolved['label'],
            'btn_label'          => $resolved['btnLabel'],
            'total_transactions' => $totalTransactions,
            'total_income'       => $totalIncome,
            'total_cost'         => $totalCost,
            'balance'            => $balance,
            'avg_cost'           => $totalTransactions > 0 ? $totalCost / $totalTransactions : 0,
        ];
    }

    public function downloadPdf(Request $request)
    {
        $vehicleId = (int) $request->input('vehicle_id');
        if (auth()->user()?->isInvestor() && !auth()->user()->ownsVehicle($vehicleId)) {
            abort(403, 'Anda hanya dapat mengunduh riwayat kendaraan milik Anda.');
        }

        $vehicle = Vehicle::findOrFail($vehicleId);
        $groupedHistory = $this->getVehicleHistory($vehicleId, auth()->user()?->canViewFinancials() ?? false);

        $pdf = Pdf::loadView('history.pdf', compact('vehicle', 'groupedHistory'));
        return $pdf->download('vehicle-history-' . $vehicle->name . '.pdf');
    }

    public function downloadDetail(Request $request)
    {
        return $this->downloadPdf($request);
    }

    /**
     * Get history record data for edit (AJAX or direct).
     */
    public function edit(Request $request, $id)
    {
        if (auth()->user()?->isInvestor()) {
            abort(403, 'Akun Investor hanya memiliki akses melihat data (view-only).');
        }

        $record = HistoryRecord::with('vehicle')->findOrFail($id);

        if (!(auth()->user()?->canViewFinancials() ?? false) && $this->isIncomeRecord($record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengakses data pendapatan.');
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $record,
            ]);
        }

        return redirect()->route('history.index', ['vehicle_id' => $record->vehicle_id]);
    }

    /**
     * Update history record and synchronize with its source model.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()?->isInvestor()) {
            abort(403, 'Akun Investor hanya memiliki akses melihat data (view-only).');
        }

        $record = HistoryRecord::findOrFail($id);

        if (!(auth()->user()?->canViewFinancials() ?? false) && $this->isIncomeRecord($record)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pendapatan.');
        }

        $vehicle = Vehicle::findOrFail($record->vehicle_id);

        $validated = $request->validate([
            'date'               => 'required|date',
            'time'               => 'nullable|string|max:10',
            'title'              => 'nullable|string|max:255',
            'cost'               => 'required|numeric|min:0',
            'odometer'           => 'nullable|numeric|min:0',
            'location'           => 'nullable|string|max:255',
            'description'        => 'nullable|string',
            'user_id'            => 'nullable|integer|exists:users,id',
            'payment_method'     => 'nullable|string|max:255',
            // Refueling specific fields
            'liters'             => 'nullable|numeric|min:0',
            'price_per_liter'    => 'nullable|numeric|min:0',
            'fuel_type'          => 'nullable|string|max:255',
            // Service specific fields
            'service_type'       => 'nullable|string|max:255',
            'service_items_json' => 'nullable|string',
            'workshop'           => 'nullable|string|max:255',
            // Expense & Income specific fields
            'expense_type'       => 'nullable|string|max:255',
            'expense_items_json' => 'nullable|string',
            'income_type'        => 'nullable|string|max:255',
            'customer_id'        => 'nullable|integer|exists:customers,id',
            'stnk_expiry_date'   => 'nullable|date',
            'kir_expiry_date'    => 'nullable|date',
            'gps_expiry_date'    => 'nullable|date',
            // Attachment
            'attachment'         => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx|max:5120',
            'remove_attachment'  => 'nullable|boolean',
        ]);

        if (!empty($validated['odometer'])) {
            $exclude = null;
            if ($record->related_type && $record->related_id) {
                $exclude = [
                    'type' => class_basename((string) $record->related_type),
                    'id'   => (int) $record->related_id,
                ];
            }
            $odoError = OdometerValidator::validate(
                $vehicle->id,
                (float) $validated['odometer'],
                (string) $validated['date'],
                $validated['time'] ?? null,
                $exclude
            );
            if ($odoError !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $odoError, 'errors' => ['odometer' => [$odoError]]], 422);
                }
                return back()->withErrors(['odometer' => $odoError])->withInput();
            }
        }

        // Merge extra_data safely
        $extraData = [];
        $rawExtra = $record->extra_data;
        if (is_array($rawExtra)) {
            $extraData = $rawExtra;
        } elseif (is_string($rawExtra)) {
            $decoded = json_decode((string) $rawExtra, true);
            $extraData = is_array($decoded) ? $decoded : [];
        }

        // Common metadata updates
        $extraData['time'] = $validated['time'] ?? ($extraData['time'] ?? null);
        if ($request->has('user_id')) {
            $extraData['user_id'] = $validated['user_id'] ?: null;
            if (!empty($validated['user_id'])) {
                $userObj = User::find($validated['user_id']);
                $extraData['driver_name'] = $userObj ? $userObj->name : null;
            } else {
                $extraData['driver_name'] = null;
            }
        }
        if ($request->has('payment_method')) {
            $extraData['payment_method'] = $validated['payment_method'] ?: null;
        }

        // Location / workshop sync
        $location = $validated['location'] ?? null;
        if (empty($location) && !empty($validated['workshop'])) {
            $location = $validated['workshop'];
        }

        // Handle itemized services if provided
        $serviceItems = [];
        $serviceBreakdownText = '';
        if ($request->filled('service_items_json')) {
            $parsedSvc = $this->parseBreakdownItemsJson((string) $validated['service_items_json'], 'Service Breakdown');
            if (!empty($parsedSvc['names'])) {
                $serviceItems               = $parsedSvc['items'];
                $extraData['service_items'] = $serviceItems;
                $extraData['service_type']  = Str::limit(implode(', ', $parsedSvc['names']), 250);
                $serviceBreakdownText       = $parsedSvc['breakdown'];
            } else {
                unset($extraData['service_items']);
            }
        } elseif ($request->filled('service_type')) {
            $extraData['service_type'] = $validated['service_type'];
        }

        $oldIncomeType      = $extraData['income_type'] ?? null;
        $oldExpenseCategory = $extraData['category'] ?? null;
        $oldFirstExpense    = !empty($extraData['expense_items'][0]['name'])
            ? trim((string) $extraData['expense_items'][0]['name'])
            : trim((string) (explode(',', (string) $oldExpenseCategory)[0] ?? ''));
        $origExtraDates     = [
            'stnk_expiry_date' => $extraData['stnk_expiry_date'] ?? null,
            'kir_expiry_date'  => $extraData['kir_expiry_date'] ?? null,
            'gps_expiry_date'  => $extraData['gps_expiry_date'] ?? null,
        ];

        // Handle itemized expenses if provided
        $expenseItems = [];
        if ($request->filled('expense_items_json')) {
            $parsedExp = $this->parseBreakdownItemsJson((string) $validated['expense_items_json'], 'Expense Breakdown');
            if (!empty($parsedExp['names'])) {
                $expenseItems               = $parsedExp['items'];
                $extraData['expense_items'] = $expenseItems;
                $extraData['category']      = Str::limit(implode(', ', $parsedExp['names']), 250);
            } else {
                unset($extraData['expense_items']);
            }
        }

        if ($request->filled('liters')) {
            $extraData['liters'] = $validated['liters'];
        }
        if ($request->filled('price_per_liter')) {
            $extraData['price_per_liter'] = $validated['price_per_liter'];
        }
        if ($request->filled('fuel_type')) {
            $extraData['fuel_type'] = $validated['fuel_type'];
        }
        if (!empty($location)) {
            $extraData['workshop'] = $location;
        }

        if ($request->filled('expense_type')) {
            $extraData['category'] = $validated['expense_type'];
        }
        foreach (ExpiryTracker::FIELDS as $expField) {
            if ($request->has($expField)) {
                if (!empty($validated[$expField])) {
                    $extraData[$expField] = $validated[$expField];
                } else {
                    unset($extraData[$expField]);
                }
            }
        }
        if ($request->filled('income_type')) {
            $extraData['income_type'] = $validated['income_type'];
        }
        if ($request->has('customer_id')) {
            if (!empty($validated['customer_id'])) {
                $extraData['customer_id']   = (int) $validated['customer_id'];
                $extraData['customer_name'] = Customer::where('id', $validated['customer_id'])->value('name');
            } else {
                unset($extraData['customer_id'], $extraData['customer_name']);
            }
        }

        // Determine final title
        $finalTitle = trim((string) ($validated['title'] ?? ''));
        $titleUnchangedFromRecord = ($finalTitle === '' || strcasecmp($finalTitle, (string) $record->title) === 0);
        $firstExpName = !empty($expenseItems[0]['name'])
            ? (string) $expenseItems[0]['name']
            : trim((string) (explode(',', (string) ($extraData['category'] ?? ''))[0] ?? ''));

        if ($this->isIncomeRecord($record) && !empty($extraData['income_type']) && $titleUnchangedFromRecord) {
            if ($oldIncomeType !== $extraData['income_type'] || $finalTitle === '' || strcasecmp($finalTitle, (string) $oldIncomeType) === 0) {
                $finalTitle = $extraData['income_type'];
            }
        } elseif (str_ends_with((string) $record->related_type, 'Expense') && $firstExpName !== '') {
            $matchesCommentOrOld = $titleUnchangedFromRecord
                || ($record->description && strcasecmp($finalTitle, trim((string) $record->description)) === 0)
                || ($oldFirstExpense && strcasecmp($finalTitle, $oldFirstExpense) === 0)
                || ($oldExpenseCategory && strcasecmp($finalTitle, trim((string) $oldExpenseCategory)) === 0);
            if ($matchesCommentOrOld) {
                $finalTitle = $firstExpName;
            }
        }

        if ($finalTitle === '') {
            if (!empty($serviceItems)) {
                $firstName = $serviceItems[0]['name'];
                $extraCount = count($serviceItems) - 1;
                $finalTitle = $extraCount > 0 ? "{$firstName} +{$extraCount}" : $firstName;
            } elseif (!empty($extraData['income_type'])) {
                $finalTitle = $extraData['income_type'];
            } elseif ($firstExpName !== '') {
                $finalTitle = $firstExpName;
            } else {
                $finalTitle = $record->title ?: ucwords(str_replace('_', ' ', $record->type));
            }
        }

        $attachmentSync = $this->syncUpdatedAttachment($request, $record, $extraData);
        $descriptionVal = $validated['description'] ?? $record->description;

        ExpiryTracker::ensureColumnsExist();

        // Semua perubahan (riwayat, data sumber, tanggal kadaluarsa & odometer kendaraan)
        // disimpan dalam satu transaksi: jika satu langkah gagal, tidak ada yang tersimpan sebagian.
        DB::beginTransaction();
        try {
        // Update HistoryRecord
        $record->update([
            'date'        => $validated['date'],
            'title'       => $finalTitle,
            'cost'        => $validated['cost'],
            'odometer'    => $request->has('odometer') ? $validated['odometer'] : $record->odometer,
            'location'    => $location,
            'description' => $descriptionVal,
            'extra_data'  => $extraData,
        ]);

        // Synchronize with related source model WITHOUT firing observers (prevents observers from overwriting our edits)
        if ($record->related_type && $record->related_id) {
            try {
                $this->syncRelatedSourceModel(
                    $request,
                    $record,
                    $vehicle,
                    $validated,
                    $extraData,
                    $origExtraDates,
                    $location,
                    $finalTitle,
                    $serviceBreakdownText,
                    $descriptionVal,
                    $attachmentSync
                );
            } catch (\Exception $e) {
                Log::warning('Error syncing history to related record: ' . $e->getMessage());
                throw $e;
            }
        }

        // Recalculate vehicle latest odometer from all remaining records
        $vehicle->syncOdometer();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui riwayat #' . $record->id . ': ' . $e->getMessage(), ['exception' => $e]);

            $message = 'Perubahan gagal disimpan, tidak ada data yang diubah. Silakan coba lagi atau hubungi admin.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 500);
            }
            return redirect()->route('history.index', ['vehicle_id' => $record->vehicle_id])
                ->with('error', $message);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Catatan riwayat berhasil diperbarui!',
            ]);
        }

        return redirect()->route('history.index', ['vehicle_id' => $record->vehicle_id])
            ->with('success', 'Catatan riwayat berhasil diperbarui!');
    }

    /**
     * Dispatch synchronization from an edited HistoryRecord to its underlying source model.
     */
    private function syncRelatedSourceModel(
        Request $request,
        HistoryRecord $record,
        Vehicle $vehicle,
        array $validated,
        array $extraData,
        array $origExtraDates,
        ?string $location,
        string $finalTitle,
        string $serviceBreakdownText,
        ?string $descriptionVal,
        array $attachmentSync
    ): void {
        $relatedType = (string) $record->related_type;

        if (str_ends_with($relatedType, 'FuelFill')) {
            $this->syncRelatedFuelFill($request, $record, $validated, $extraData, $location, $descriptionVal, $attachmentSync);
        } elseif (str_ends_with($relatedType, 'Maintenance')) {
            $this->syncRelatedMaintenance($request, $record, $validated, $extraData, $location, $serviceBreakdownText, $descriptionVal, $attachmentSync);
        } elseif (str_ends_with($relatedType, 'Expense')) {
            $this->syncRelatedExpense($request, $record, $vehicle, $validated, $extraData, $origExtraDates, $location, $finalTitle, $descriptionVal, $attachmentSync);
        } elseif (str_ends_with($relatedType, 'Income')) {
            $this->syncRelatedIncome($request, $record, $validated, $extraData, $finalTitle, $descriptionVal, $attachmentSync);
        }
    }

    private function syncRelatedFuelFill(
        Request $request,
        HistoryRecord $record,
        array $validated,
        array $extraData,
        ?string $location,
        ?string $descriptionVal,
        array $attachmentSync
    ): void {
        FuelFill::withoutEvents(function () use ($request, $record, $validated, $extraData, $location, $descriptionVal, $attachmentSync) {
            $fuel = FuelFill::find($record->related_id);
            if (!$fuel) {
                return;
            }

            $fuelUpdate = [
                'fill_date'      => $validated['date'],
                'time'           => $extraData['time'] ?? $fuel->time,
                'notes'          => $descriptionVal,
                'gas_station'    => $location,
                'spbu'           => $location,
                'payment_method' => $extraData['payment_method'] ?? $fuel->payment_method,
                'driver'         => $extraData['driver_name'] ?? $fuel->driver,
            ];
            if ($request->has('odometer')) {
                $fuelUpdate['odometer'] = $validated['odometer'] ?? 0;
            }
            if (isset($validated['liters'])) {
                $fuelUpdate['liters'] = $validated['liters'];
            }
            if (isset($validated['price_per_liter'])) {
                $fuelUpdate['price_per_liter'] = $validated['price_per_liter'];
            }
            if (isset($validated['fuel_type'])) {
                $fuelUpdate['fuel_type'] = $validated['fuel_type'];
            }
            $fuelUpdate['total_cost'] = (isset($validated['liters']) && isset($validated['price_per_liter']))
                ? $validated['liters'] * $validated['price_per_liter']
                : $validated['cost'];
            if ($attachmentSync['changed']) {
                $fuelUpdate['attachment'] = $attachmentSync['path'];
            }
            $fuel->update($fuelUpdate);
        });
    }

    private function syncRelatedMaintenance(
        Request $request,
        HistoryRecord $record,
        array $validated,
        array $extraData,
        ?string $location,
        string $serviceBreakdownText,
        ?string $descriptionVal,
        array $attachmentSync
    ): void {
        Maintenance::withoutEvents(function () use ($request, $record, $validated, $extraData, $location, $serviceBreakdownText, $descriptionVal, $attachmentSync) {
            $maintenance = Maintenance::find($record->related_id);
            if (!$maintenance) {
                return;
            }

            $maintenanceUpdate = [
                'maintenance_date' => $validated['date'],
                'service_date'     => $validated['date'],
                'service_time'     => $extraData['time'] ?? $maintenance->service_time,
                'notes'            => $descriptionVal,
                'cost'             => $validated['cost'],
                'total_cost'       => $validated['cost'],
                'workshop'         => $location,
                'place'            => $location,
                'payment_method'   => $extraData['payment_method'] ?? $maintenance->payment_method,
                'user_id'          => $extraData['user_id'] ?? $maintenance->user_id,
            ];
            if ($serviceBreakdownText !== '') {
                $maintenanceUpdate['description'] = $serviceBreakdownText;
            }
            if ($request->has('odometer')) {
                $maintenanceUpdate['odometer'] = $validated['odometer'] ?? 0;
            }
            if (!empty($extraData['service_type'])) {
                $maintenanceUpdate['service_type'] = $extraData['service_type'];
            }
            if ($attachmentSync['changed']) {
                $maintenanceUpdate['attachment'] = $attachmentSync['path'];
            }
            $maintenance->update($maintenanceUpdate);
        });
    }

    private function syncRelatedExpense(
        Request $request,
        HistoryRecord $record,
        Vehicle $vehicle,
        array $validated,
        array $extraData,
        array $origExtraDates,
        ?string $location,
        string $finalTitle,
        ?string $descriptionVal,
        array $attachmentSync
    ): void {
        Expense::withoutEvents(function () use ($request, $record, $vehicle, $validated, $extraData, $origExtraDates, $location, $finalTitle, $descriptionVal, $attachmentSync) {
            $exp = Expense::find($record->related_id);
            if (!$exp) {
                return;
            }

            $oldDates = [
                'stnk_expiry_date' => $exp->stnk_expiry_date?->toDateString() ?? ($origExtraDates['stnk_expiry_date'] ?? null),
                'kir_expiry_date'  => $exp->kir_expiry_date?->toDateString() ?? ($origExtraDates['kir_expiry_date'] ?? null),
                'gps_expiry_date'  => $exp->gps_expiry_date?->toDateString() ?? ($origExtraDates['gps_expiry_date'] ?? null),
            ];
            $expUpdate = [
                'expense_date'   => $validated['date'],
                'expense_time'   => $extraData['time'] ?? $exp->expense_time,
                'amount'         => $validated['cost'],
                'total_cost'     => $validated['cost'],
                'place'          => $location,
                'description'    => $finalTitle,
                'notes'          => $descriptionVal,
                'payment_method' => $extraData['payment_method'] ?? $exp->payment_method,
                'user_id'        => $extraData['user_id'] ?? $exp->user_id,
            ];
            if (!empty($extraData['category'])) {
                $expUpdate['category'] = $extraData['category'];
                $expUpdate['expense_type'] = $extraData['category'];
            }
            if (array_key_exists('expense_items', $extraData)) {
                $expUpdate['expense_items'] = $extraData['expense_items'];
            }
            if ($request->has('odometer')) {
                $expUpdate['odometer'] = $validated['odometer'];
            }
            foreach (ExpiryTracker::FIELDS as $expField) {
                if ($request->has($expField) && ExpiryTracker::expenseHasColumn($expField)) {
                    $expUpdate[$expField] = $validated[$expField] ?? null;
                }
            }
            if ($attachmentSync['changed']) {
                $expUpdate['attachment'] = $attachmentSync['path'];
            }
            ExpiryTracker::stripUnsupportedExpenseColumns($expUpdate);
            $exp->update($expUpdate);
            $extraBeforeSync = $extraData;
            ExpiryTracker::syncAfterExpenseUpdate($vehicle, $exp, $oldDates, $extraData);
            if ($extraData !== $extraBeforeSync) {
                $record->update(['extra_data' => $extraData]);
            }
        });
    }

    private function syncRelatedIncome(
        Request $request,
        HistoryRecord $record,
        array $validated,
        array $extraData,
        string $finalTitle,
        ?string $descriptionVal,
        array $attachmentSync
    ): void {
        Income::ensurePaymentMethodColumnExists();

        Income::withoutEvents(function () use ($request, $record, $validated, $extraData, $finalTitle, $descriptionVal, $attachmentSync) {
            $income = Income::find($record->related_id);
            if (!$income) {
                return;
            }

            $incomeUpdate = [
                'income_date'    => $validated['date'],
                'income_time'    => $extraData['time'] ?? $income->income_time,
                'amount'         => $validated['cost'],
                'type'           => $extraData['income_type'] ?? $finalTitle,
                'notes'          => $descriptionVal,
                'description'    => $descriptionVal ?? ($extraData['income_type'] ?? $finalTitle),
                'user_id'        => $extraData['user_id'] ?? $income->user_id,
                'customer_id'    => $request->has('customer_id') ? ($validated['customer_id'] ?: null) : $income->customer_id,
                'payment_method' => $request->has('payment_method') ? ($validated['payment_method'] ?: null) : $income->payment_method,
            ];
            if ($request->has('odometer')) {
                $incomeUpdate['odometer'] = $validated['odometer'];
            }
            if ($attachmentSync['changed']) {
                $incomeUpdate['attachment'] = $attachmentSync['path'];
            }
            $income->update($incomeUpdate);
        });
    }

    /**
     * Delete history record and its source record.
     */
    public function destroy($id)
    {
        if (!auth()->user()->canDeleteRecords()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data riwayat.');
        }

        ExpiryTracker::ensureColumnsExist();

        $record = HistoryRecord::with('vehicle')->findOrFail($id);
        $vehicleId = $record->vehicle_id;
        $vehicle   = $record->vehicle;
        $rawExtra  = is_array($record->extra_data) ? $record->extra_data : (json_decode((string) $record->extra_data, true) ?: []);

        DB::transaction(function () use ($record, $vehicle, $rawExtra) {
            // Delete related model if present
            if ($record->related_type && $record->related_id) {
                try {
                    if (str_ends_with((string)$record->related_type, 'FuelFill')) {
                        FuelFill::withoutEvents(fn() => FuelFill::where('id', $record->related_id)->delete());
                    } elseif (str_ends_with((string)$record->related_type, 'Maintenance')) {
                        Maintenance::withoutEvents(fn() => Maintenance::where('id', $record->related_id)->delete());
                    } elseif (str_ends_with((string)$record->related_type, 'Expense')) {
                        $expToDelete = Expense::find($record->related_id);
                        $expSnapshot = $expToDelete ? clone $expToDelete : null;
                        Expense::withoutEvents(fn() => Expense::where('id', $record->related_id)->delete());
                        ExpiryTracker::revertOnExpenseDelete($vehicle, $expSnapshot, $rawExtra);
                    } elseif (str_ends_with((string)$record->related_type, 'Income')) {
                        Income::withoutEvents(fn() => Income::where('id', $record->related_id)->delete());
                    }
                } catch (\Exception $e) {
                    Log::warning('Error deleting related record: ' . $e->getMessage());
                    throw $e;
                }
            }

            $record->delete();
            $vehicle?->syncOdometer();
        });

        return redirect()->route('history.index', ['vehicle_id' => $vehicleId])
            ->with('success', 'Catatan riwayat berhasil dihapus!');
    }

    /**
     * Resolve storage folder & category metadata by related model type.
     */
    private function resolveAttachmentMeta(?string $relatedType): array
    {
        $typeStr = (string) $relatedType;
        if (str_ends_with($typeStr, 'Maintenance')) {
            return ['folder' => 'maintenances', 'category' => 'service'];
        }
        if (str_ends_with($typeStr, 'Expense')) {
            return ['folder' => 'expenses', 'category' => 'expense'];
        }
        if (str_ends_with($typeStr, 'Income')) {
            return ['folder' => 'incomes', 'category' => 'income'];
        }
        if (str_ends_with($typeStr, 'FuelFill')) {
            return ['folder' => 'fuel_fills', 'category' => 'fuel_fill'];
        }
        return ['folder' => 'history', 'category' => 'other'];
    }

    /**
     * Handle uploading/replacing/removing attachment during history update.
     *
     * @return array{changed: bool, path: ?string}
     */
    private function syncUpdatedAttachment(Request $request, HistoryRecord $record, array &$extraData): array
    {
        $existingPath = $extraData['attachment'] ?? null;
        if (empty($existingPath) && $record->related_type && $record->related_id) {
            $modelMap = [
                'Maintenance' => Maintenance::class,
                'Expense'     => Expense::class,
                'Income'      => Income::class,
                'FuelFill'    => FuelFill::class,
            ];
            foreach ($modelMap as $suffix => $cls) {
                if (str_ends_with((string) $record->related_type, $suffix)) {
                    $existingPath = $cls::where('id', $record->related_id)->value('attachment');
                    break;
                }
            }
        }

        if ($request->boolean('remove_attachment')) {
            if ($existingPath && !str_starts_with((string) $existingPath, 'http')) {
                Storage::disk('public')->delete($existingPath);
                UploadedFile::where('file_path', $existingPath)->delete();
            }
            unset($extraData['attachment']);
            return ['changed' => true, 'path' => null];
        }

        if ($request->hasFile('attachment')) {
            if ($existingPath && !str_starts_with((string) $existingPath, 'http')) {
                Storage::disk('public')->delete($existingPath);
                UploadedFile::where('file_path', $existingPath)->delete();
            }

            $meta         = $this->resolveAttachmentMeta($record->related_type);
            $file         = $request->file('attachment');
            $extension    = strtolower((string) $file->getClientOriginalExtension());
            $storedName   = Str::uuid() . ($extension ? '.' . $extension : '');
            $path         = $file->storeAs($meta['folder'], $storedName, 'public');
            $mimeType     = (string) $file->getMimeType();
            $fileType     = $extension === 'pdf' ? 'pdf' : (str_contains($mimeType, 'image') ? 'image' : 'file');

            UploadedFile::create([
                'original_name' => $file->getClientOriginalName(),
                'stored_name'   => $storedName,
                'file_path'     => $path,
                'mime_type'     => $mimeType,
                'file_size'     => $file->getSize(),
                'file_type'     => $fileType,
                'category'      => $meta['category'],
            ]);

            $extraData['attachment'] = $path;
            return ['changed' => true, 'path' => $path];
        }

        return ['changed' => false, 'path' => $existingPath];
    }

    /**
     * Parse itemized service/expense JSON rows submitted from the History edit modal.
     *
     * @return array{items: array<int, array{name: string, price: ?float}>, names: array<int, string>, breakdown: string}
     */
    private function parseBreakdownItemsJson(string $json, string $heading): array
    {
        $decoded = json_decode($json, true);
        $items   = [];
        $names   = [];
        $lines   = [];

        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                $itemName = trim((string) ($item['name'] ?? ''));
                if ($itemName === '') {
                    continue;
                }

                $itemPrice = isset($item['price']) && $item['price'] !== '' && $item['price'] !== null
                    ? max(0.0, (float) $item['price'])
                    : null;

                $items[] = [
                    'name'  => $itemName,
                    'price' => $itemPrice,
                ];
                $names[] = $itemName;
                $lines[] = $itemName . ' (Rp ' . number_format($itemPrice ?? 0, 0, ',', '.') . ')';
            }
        }

        return [
            'items'     => $items,
            'names'     => $names,
            'breakdown' => !empty($lines) ? "{$heading}:\n" . implode("\n", $lines) : '',
        ];
    }
}
