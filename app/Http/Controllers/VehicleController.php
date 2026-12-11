<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vehicle;
use App\Models\Location;
use App\Models\UploadedFile;
use App\Http\Middleware\LocationFilter;
use App\Support\ImageOptimizer;
use App\Support\OdometerValidator;
use App\Support\PeriodFilter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class VehicleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Build query based on user type
        if ($user && $user->isInvestor()) {
            $query = Vehicle::with(['fuelFills', 'maintenances', 'expenses', 'location', 'documents'])
                ->whereIn('id', $user->getOwnedVehicleIds() ?: [0]);
        } elseif ($user && $user->isPengelola()) {
            // Pengelola sees all vehicles
            $query = Vehicle::with(['fuelFills', 'maintenances', 'expenses', 'location', 'documents']);
        } elseif ($user && $user->isSopir()) {
            // Sopir only sees assigned vehicles
            $query = $user->vehicles()->with(['fuelFills', 'maintenances', 'expenses', 'location', 'documents']);
        } else {
            // Guest or no user_type - show all (fallback)
            $query = Vehicle::with(['fuelFills', 'maintenances', 'expenses', 'location', 'documents']);
        }

        // Apply location filter
        $locationId = LocationFilter::getLocationId();
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $bookedSql = "(EXISTS (SELECT 1 FROM orders WHERE orders.vehicle_id = vehicles.id AND LOWER(orders.status) = 'active') OR EXISTS (SELECT 1 FROM rentals WHERE rentals.vehicle_id = vehicles.id AND LOWER(rentals.status) IN ('active', 'booked')))";

        // Search functionality (includes status labels: Rented / Available / Inactive)
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $lowerSearch = strtolower($search);
            $query->where(function($q) use ($search, $lowerSearch, $bookedSql) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('license_plate', 'like', "%{$search}%");

                if (mb_strlen($lowerSearch) >= 3) {
                    if (str_contains('rented', $lowerSearch) || str_contains('disewa', $lowerSearch)) {
                        $q->orWhereRaw("vehicles.is_active = 1 AND {$bookedSql}");
                    }
                    if (str_contains('available', $lowerSearch) || str_contains('tersedia', $lowerSearch)) {
                        $q->orWhereRaw("vehicles.is_active = 1 AND NOT {$bookedSql}");
                    }
                    if (str_contains('inactive', $lowerSearch) || str_contains('nonaktif', $lowerSearch) || str_contains('tidak aktif', $lowerSearch)) {
                        $q->orWhere('vehicles.is_active', false);
                    }
                }
            });
        }

        // Sorting functionality — whitelist kolom yang boleh diurutkan
        $allowedSortColumns = ['created_at', 'name', 'brand', 'model', 'license_plate', 'year', 'vehicle_type', 'is_active', 'status'];
        $allowedSortOrders  = ['asc', 'desc'];

        $sortBy    = in_array($request->input('sort_by'), $allowedSortColumns) ? $request->input('sort_by') : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order')), $allowedSortOrders) ? strtolower((string) $request->input('sort_order')) : 'desc';
        $dir       = $sortOrder === 'asc' ? 'ASC' : 'DESC';

        if (in_array($sortBy, ['is_active', 'status'], true)) {
            $query->orderByRaw(
                "CASE
                    WHEN vehicles.is_active = 0 THEN 0
                    WHEN {$bookedSql} THEN 2
                    ELSE 1
                END {$dir}, vehicles.name ASC"
            );
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $vehicles = $query->paginate(10)->appends($request->except(['page', 'partial']));

        if ($request->ajax() || $request->boolean('partial')) {
            return view('vehicles.partials._list', compact('vehicles', 'sortBy', 'sortOrder'));
        }

        // Get locations for filter dropdown
        $locations = Location::active()->get();
        $selectedLocation = $locationId;

        return view('vehicles.index', compact('vehicles', 'sortBy', 'sortOrder', 'locations', 'selectedLocation'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $locations = Location::active()->get();
        return view('vehicles.create', compact('locations'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'nullable|string|max:255',
                'brand' => 'required|string|max:255',
                'model' => 'required|string|max:255',
                'year' => 'nullable|string|max:4',
                'purchase_price' => 'nullable|numeric|min:0',
                'purchase_year' => 'nullable|integer|min:1980|max:' . (date('Y') + 1),
                'license_plate' => 'nullable|string|max:20',
                'vehicle_type' => 'nullable|string|max:255',
                'chassis_number' => 'nullable|string|max:255',
                'engine_number' => 'nullable|string|max:255',
                'stnk_number' => 'nullable|string|max:255',
                'stnk_expiry_date' => 'nullable|date',
                'kir_number' => 'nullable|string|max:255',
                'kir_expiry_date' => 'nullable|date',
                'gps_expiry_date' => 'nullable|date',
                'ownership_type' => 'required|in:company,investor',
                'investor_id' => 'nullable|exists:investors,id',
                'location_id' => 'required',
                'new_location_name' => 'required_if:location_id,new|nullable|string|max:255',
                'document_name' => 'nullable|string|max:255',
                'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
                'barcode_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'vehicle_document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
                'engine_type' => 'nullable|string|max:255',
                'transmission' => 'nullable|string|max:255',
                'tank_capacity' => 'nullable|numeric|min:0',
                'odometer' => 'nullable|numeric|min:0',
                'color' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
                'is_active' => 'nullable|boolean'
            ]);


            // Auto-generate name if not provided
            if (empty($validated['name'])) {
                $validated['name'] = $validated['brand'] . ' ' . $validated['model'];
            }

            // Handle new location
            if ($validated['location_id'] === 'new') {
                $locName = $validated['new_location_name'];
                $locCode = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $locName), 0, 3)) . rand(100, 999);
                
                $location = Location::create([
                    'name' => $locName,
                    'code' => $locCode,
                    'address' => '-',
                    'is_active' => true
                ]);
                $validated['location_id'] = $location->id;
            } else {
                if (!Location::where('id', $validated['location_id'])->exists()) {
                    return redirect()->back()->withInput()->withErrors(['location_id' => 'Lokasi yang dipilih tidak valid.']);
                }
            }
            unset($validated['new_location_name']);

            // Set investor_id to null if ownership_type is company
            if ($validated['ownership_type'] === 'company') {
                $validated['investor_id'] = null;
            }

            // Handle cover photo & extended columns
            Vehicle::ensureExtendedColumnsExist();
            if ($request->hasFile('cover_photo')) {
                $coverFile = $request->file('cover_photo');
                $validated['photo_path'] = ImageOptimizer::storeOptimized($coverFile, 'vehicle_photos', 1280, 82);
            }
            unset($validated['cover_photo']);

            // Handle barcode image upload
            if ($request->hasFile('barcode_image')) {
                $barcodeFile = $request->file('barcode_image');
                $originalName = $barcodeFile->getClientOriginalName();
                $extension = $barcodeFile->getClientOriginalExtension();
                $storedName = Str::uuid() . '.' . $extension;

                // Store file in vehicle_barcodes directory
                $barcodePath = $barcodeFile->storeAs('vehicle_barcodes', $storedName, 'public');
                $validated['barcode_path'] = $barcodePath;

                // Also save to uploaded_files table for centralized tracking
                UploadedFile::create([
                    'original_name' => $originalName,
                    'stored_name' => $storedName,
                    'file_path' => $barcodePath,
                    'mime_type' => $barcodeFile->getMimeType(),
                    'file_size' => $barcodeFile->getSize(),
                    'file_type' => 'image', // Barcode is always image
                    'category' => 'vehicle',
                ]);
            }

            // Set defaults for first vehicle form
            $validated['year'] = $validated['year'] ?? date('Y');
            $validated['license_plate'] = $validated['license_plate'] ?? 'B ' . rand(1000, 9999) . ' XXX';
            $validated['engine_type'] = $validated['engine_type'] ?? 'Gasoline';
            $validated['transmission'] = $validated['transmission'] ?? 'Manual';
            $validated['odometer'] = $validated['odometer'] ?? 0;
            $validated['tank_capacity'] = $validated['tank_capacity'] ?? 45;
            $validated['is_active'] = $request->has('is_active');

            // Remove document_path from validated as we'll handle it separately
            unset($validated['vehicle_document']);

            $vehicle = Vehicle::create($validated);

            // Handle vehicle document upload (multiple documents)
            if ($request->hasFile('vehicle_document')) {
                $documentFile = $request->file('vehicle_document');
                $originalName = $documentFile->getClientOriginalName();
                $extension = $documentFile->getClientOriginalExtension();
                $storedName = Str::uuid() . '.' . $extension;

                // Store file
                $documentPath = $documentFile->storeAs('vehicle_documents', $storedName, 'public');

                // Save to vehicle_documents table
                \App\Models\VehicleDocument::create([
                    'vehicle_id' => $vehicle->id,
                    'document_name' => $request->input('document_name') ?: $originalName,
                    'document_path' => $documentPath,
                    'document_type' => $request->input('document_type', 'Other'),
                    'file_type' => $this->determineFileType($documentFile->getMimeType(), $extension),
                    'file_size' => $documentFile->getSize(),
                ]);

                // Also save to uploaded_files table for centralized tracking
                UploadedFile::create([
                    'original_name' => $originalName,
                    'stored_name' => $storedName,
                    'file_path' => $documentPath,
                    'mime_type' => $documentFile->getMimeType(),
                    'file_size' => $documentFile->getSize(),
                    'file_type' => $this->determineFileType($documentFile->getMimeType(), $extension),
                    'category' => 'vehicle',
                ]);
            }


            // Check if this was from first vehicle form (no existing vehicles)
            $totalVehicles = Vehicle::where('is_active', true)->count();

            if ($totalVehicles <= 1) {
                session()->forget('selected_location_id'); // Clear location filter
                return redirect()->route('dashboard')
                    ->with('success', 'Selamat! Kendaraan pertama Anda berhasil ditambahkan!');
            }

            session()->forget('selected_location_id'); // Clear location filter
            return redirect()->route('vehicles.index')
                ->with('success', 'Kendaraan berhasil ditambahkan!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Terjadi kesalahan saat menyimpan data kendaraan: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Vehicle $vehicle)
    {
        if (auth()->user()?->isInvestor() && !auth()->user()->ownsVehicle($vehicle)) {
            abort(403, 'Anda hanya dapat melihat detail kendaraan milik Anda.');
        }

        // Remember as last accessed vehicle (session & 30-day cookie)
        session(['last_active_vehicle_id' => $vehicle->id]);
        cookie()->queue(cookie('last_active_vehicle_id', $vehicle->id, 60 * 24 * 30));

        $canViewFinancials = auth()->user()?->canViewFinancials() ?? false;

        $relations = [
            'fuelFills',
            'maintenances',
            'expenses',
            'documents',
            'location',
            'investor',
            'assignedDrivers',
        ];
        if ($canViewFinancials) {
            $relations[] = 'incomes';
        }
        $vehicle->load($relations);

        // Period filter for financial stats
        $statStart  = $request->input('stat_start');
        $statEnd    = $request->input('stat_end');
        $periodMeta = PeriodFilter::resolve($request->input('stat_period', 'all'), $statStart, $statEnd, 'all');
        $period         = $periodMeta['period'];
        $periodLabel    = $periodMeta['label'];
        $periodBtnLabel = $periodMeta['btnLabel'];
        $dateFrom       = $periodMeta['start'];
        $dateTo         = $periodMeta['end'];

        if ($canViewFinancials) {
            if ($dateFrom && $dateTo) {
                $fromStr = $dateFrom->toDateString();
                $toStr   = $dateTo->toDateString();
                $totalMaintenance = $vehicle->maintenances()->whereDate('maintenance_date', '>=', $fromStr)->whereDate('maintenance_date', '<=', $toStr)->sum('cost');
                $totalExpenses    = $vehicle->expenses()->whereDate('expense_date', '>=', $fromStr)->whereDate('expense_date', '<=', $toStr)->sum('amount');
                $totalIncome      = $vehicle->incomes()->whereDate('income_date', '>=', $fromStr)->whereDate('income_date', '<=', $toStr)->sum('amount');
            } else {
                $totalMaintenance = $vehicle->maintenances->sum('cost');
                $totalExpenses    = $vehicle->expenses->sum('amount');
                $totalIncome      = $vehicle->incomes->sum('amount');
            }
        } else {
            $totalMaintenance = 0;
            $totalExpenses    = 0;
            $totalIncome      = 0;
        }

        $stats = [
            'total_fuel_fills'         => $vehicle->fuelFills->count(),
            'total_fuel_cost'          => $vehicle->fuelFills->sum('total_cost'),
            'total_maintenance'        => $totalMaintenance,
            'total_maintenance_count'  => $vehicle->maintenances->count(),
            'total_expenses'           => $totalExpenses,
            'total_expenses_count'     => $vehicle->expenses->count(),
            'total_cost'               => $totalMaintenance + $totalExpenses,
            'total_income'             => $totalIncome,
            'total_income_count'       => $canViewFinancials ? $vehicle->incomes->count() : 0,
            'balance'                  => $canViewFinancials ? ($totalIncome - ($totalMaintenance + $totalExpenses)) : 0,
            'avg_fuel_efficiency'      => $vehicle->getAverageFuelEfficiency(),
            'latest_odometer'          => $vehicle->syncOdometer(),
        ];

        $galleryPhotos = $this->buildVehicleGallery($vehicle);
        $recentActivities = $this->buildVehicleActivities($vehicle, $canViewFinancials)->take(6);

        return view('vehicles.show', compact(
            'vehicle',
            'stats',
            'period',
            'periodLabel',
            'periodBtnLabel',
            'statStart',
            'statEnd',
            'galleryPhotos',
            'recentActivities'
        ));
    }

    /**
     * Return chronological min/max odometer bounds for a vehicle on a given date & optional time.
     */
    public function odometerBounds(Request $request, Vehicle $vehicle)
    {
        if (auth()->user()?->isInvestor() && !auth()->user()->ownsVehicle($vehicle)) {
            abort(403, 'Anda tidak memiliki akses ke kendaraan ini.');
        }

        $date = $request->input('date') ?: now()->toDateString();
        $time = $request->input('time');
        $bounds = OdometerValidator::bounds($vehicle->id, (string) $date, $time ? (string) $time : null);

        return response()->json([
            'min'      => $bounds['min'],
            'min_date' => $bounds['min_date'],
            'max'      => $bounds['max'],
            'max_date' => $bounds['max_date'],
            'latest'   => $vehicle->getLatestOdometer(),
        ]);
    }

    /**
     * Collect vehicle-only gallery items (dedicated vehicle cover photo and image documents).
     */
    private function buildVehicleGallery(Vehicle $vehicle): \Illuminate\Support\Collection
    {
        $items = collect();

        if (!empty($vehicle->photo_path)) {
            $items->push([
                'url'      => asset('storage/' . $vehicle->photo_path),
                'label'    => 'Cover',
                'is_cover' => true,
                'caption'  => $vehicle->name,
            ]);
        }

        foreach ($vehicle->documents as $doc) {
            if ($doc->file_type === 'image' && !empty($doc->document_path)) {
                $items->push([
                    'url'      => asset('storage/' . $doc->document_path),
                    'label'    => $doc->document_type ?: 'Dokumen',
                    'is_cover' => false,
                    'caption'  => $doc->document_name,
                ]);
            }
        }

        return $items->values();
    }

    /**
     * Merge vehicle maintenance, fuel, expense, and income entries into a unified timeline.
     */
    private function buildVehicleActivities(Vehicle $vehicle, bool $includeIncome = true): \Illuminate\Support\Collection
    {
        $user = auth()->user();
        $canManageServices = $user?->canManageServices() ?? false;
        $canManageExpenses = $user?->canManageExpenses() ?? false;
        $canManageIncomes  = $user?->canManageIncomes() ?? false;
        $canManageFuel     = $user?->canManageFuelFills() ?? false;
        $activities = collect();

        if ($includeIncome) {
            \App\Models\Income::ensurePaymentMethodColumnExists();

            foreach ($vehicle->incomes as $income) {
                $dt = $income->income_date ? Carbon::parse($income->income_date) : $income->created_at;
                $activities->push([
                    'kind'       => 'PENDAPATAN',
                    'badge_cls'  => 'v2-act-badge-income',
                    'icon'       => 'fas fa-arrow-trend-up',
                    'icon_cls'   => 'v2-act-icon-income',
                    'title'      => $income->type ?: 'Pendapatan Kendaraan',
                    'date_ts'    => $dt ? $dt->timestamp : 0,
                    'date_str'   => $dt ? $dt->format('d M Y') : '-',
                    'odometer'   => $income->odometer,
                    'place'      => null,
                    'payment'    => $income->payment_method,
                    'note'       => $income->notes ?: $income->description,
                    'amount'     => (float) $income->amount,
                    'is_income'  => true,
                    'show_url'   => route('incomes.show', $income),
                    'edit_url'   => $canManageIncomes ? route('incomes.edit', $income) : null,
                ]);
            }
        }

        foreach ($vehicle->fuelFills as $fuel) {
            $dt = $fuel->fill_date ? Carbon::parse($fuel->fill_date) : $fuel->created_at;
            $activities->push([
                'kind'       => 'ISI BBM',
                'badge_cls'  => 'v2-act-badge-fuel',
                'icon'       => 'fas fa-gas-pump',
                'icon_cls'   => 'v2-act-icon-fuel',
                'title'      => 'Isi BBM ' . ($fuel->fuel_type ?: '') . ($fuel->liters ? ' (' . number_format((float) $fuel->liters, 1) . ' L)' : ''),
                'date_ts'    => $dt ? $dt->timestamp : 0,
                'date_str'   => $dt ? $dt->format('d M Y') : '-',
                'odometer'   => $fuel->odometer,
                'place'      => $fuel->spbu ?: $fuel->gas_station,
                'payment'    => $fuel->payment_method,
                'note'       => $fuel->notes,
                'amount'     => (float) $fuel->total_cost,
                'is_income'  => false,
                'show_url'   => route('fuel-fills.show', $fuel),
                'edit_url'   => $canManageFuel ? route('fuel-fills.edit', $fuel) : null,
            ]);
        }

        foreach ($vehicle->maintenances as $m) {
            $dt = $m->maintenance_date ? Carbon::parse($m->maintenance_date) : $m->created_at;
            $activities->push([
                'kind'       => 'SERVIS',
                'badge_cls'  => 'v2-act-badge-service',
                'icon'       => 'fas fa-wrench',
                'icon_cls'   => 'v2-act-icon-service',
                'title'      => $m->type ?: ($m->service_type ?: 'Servis & Perawatan'),
                'date_ts'    => $dt ? $dt->timestamp : 0,
                'date_str'   => $dt ? $dt->format('d M Y') : '-',
                'odometer'   => $m->odometer,
                'place'      => $m->workshop ?: $m->place,
                'payment'    => $m->payment_method,
                'note'       => $m->notes ?: $m->description,
                'amount'     => (float) $m->cost,
                'is_income'  => false,
                'show_url'   => route('maintenances.show', $m),
                'edit_url'   => $canManageServices ? route('maintenances.edit', $m) : null,
            ]);
        }

        foreach ($vehicle->expenses as $exp) {
            $dt = $exp->expense_date ? Carbon::parse($exp->expense_date) : $exp->created_at;
            $primaryExpTitle = $exp->getPrimaryTitle();
            $activities->push([
                'kind'       => 'PENGELUARAN',
                'badge_cls'  => 'v2-act-badge-expense',
                'icon'       => 'fas fa-receipt',
                'icon_cls'   => 'v2-act-icon-expense',
                'title'      => $primaryExpTitle,
                'date_ts'    => $dt ? $dt->timestamp : 0,
                'date_str'   => $dt ? $dt->format('d M Y') : '-',
                'odometer'   => $exp->odometer,
                'place'      => $exp->place ?: $exp->vendor,
                'payment'    => $exp->payment_method,
                'note'       => $exp->notes ?: ($exp->category && $exp->category !== $primaryExpTitle ? $exp->category : null),
                'amount'     => (float) $exp->amount,
                'is_income'  => false,
                'show_url'   => route('expenses.show', $exp),
                'edit_url'   => $canManageExpenses ? route('expenses.edit', $exp) : null,
            ]);
        }

        return $activities->sortByDesc('date_ts')->values();
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.edit', compact('vehicle'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'year' => 'nullable|string|max:4',
            'purchase_price' => 'nullable|numeric|min:0',
            'purchase_year' => 'nullable|integer|min:1980|max:' . (date('Y') + 1),
            'license_plate' => 'nullable|string|max:20|unique:vehicles,license_plate,' . $vehicle->id,
            'vehicle_type' => 'nullable|string|max:255',
            'chassis_number' => 'nullable|string|max:255',
            'engine_number' => 'nullable|string|max:255',
            'stnk_number' => 'nullable|string|max:255',
            'stnk_expiry_date' => 'nullable|date',
            'kir_number' => 'nullable|string|max:255',
            'kir_expiry_date' => 'nullable|date',
            'gps_expiry_date' => 'nullable|date',
            'ownership_type' => 'required|in:company,investor',
            'investor_id' => 'nullable|exists:investors,id',
            'location_id' => 'required',
            'new_location_name' => 'required_if:location_id,new|nullable|string|max:255',
            'document_name' => 'nullable|string|max:255',
            'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_cover_photo' => 'nullable|boolean',
            'barcode_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'vehicle_document' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'engine_type' => 'nullable|string|max:255',
            'transmission' => 'nullable|string|max:255',
            'tank_capacity' => 'nullable|numeric|min:0',
            'odometer' => 'nullable|numeric|min:0',
            'color' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'is_active' => 'boolean'
        ]);

        $validated['is_active'] = $request->has('is_active');

        // Set investor_id to null if ownership_type is company
        if ($validated['ownership_type'] === 'company') {
            $validated['investor_id'] = null;
        }

        // Handle new location
        if ($validated['location_id'] === 'new') {
            $locName = $validated['new_location_name'];
            $locCode = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $locName), 0, 3)) . rand(100, 999);
            
            $location = Location::create([
                'name' => $locName,
                'code' => $locCode,
                'address' => '-',
                'is_active' => true
            ]);
            $validated['location_id'] = $location->id;
        } else {
            if (!Location::where('id', $validated['location_id'])->exists()) {
                return redirect()->back()->withInput()->withErrors(['location_id' => 'Lokasi yang dipilih tidak valid.']);
            }
        }
        unset($validated['new_location_name']);

        // Handle cover photo removal / upload & extended columns
        Vehicle::ensureExtendedColumnsExist();
        if ($request->boolean('remove_cover_photo') && $vehicle->photo_path) {
            Storage::disk('public')->delete($vehicle->photo_path);
            $validated['photo_path'] = null;
        }
        if ($request->hasFile('cover_photo')) {
            if ($vehicle->photo_path) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }
            $coverFile = $request->file('cover_photo');
            $validated['photo_path'] = ImageOptimizer::storeOptimized($coverFile, 'vehicle_photos', 1280, 82);
        }
        unset($validated['cover_photo'], $validated['remove_cover_photo']);

        // Handle barcode image upload
        if ($request->hasFile('barcode_image')) {
            // Delete old barcode file if exists
            if ($vehicle->barcode_path) {
                Storage::disk('public')->delete($vehicle->barcode_path);

                // Also delete from uploaded_files table
                UploadedFile::where('file_path', $vehicle->barcode_path)
                    ->where('category', 'vehicle')
                    ->delete();
            }

            $barcodeFile = $request->file('barcode_image');
            $originalName = $barcodeFile->getClientOriginalName();
            $extension = $barcodeFile->getClientOriginalExtension();
            $storedName = Str::uuid() . '.' . $extension;

            // Store new file
            $barcodePath = $barcodeFile->storeAs('vehicle_barcodes', $storedName, 'public');
            $validated['barcode_path'] = $barcodePath;

            // Save to uploaded_files table
            UploadedFile::create([
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'file_path' => $barcodePath,
                'mime_type' => $barcodeFile->getMimeType(),
                'file_size' => $barcodeFile->getSize(),
                'file_type' => 'image',
                'category' => 'vehicle',
            ]);
        }

        // Handle vehicle document upload (ADD new document, don't replace)
        if ($request->hasFile('vehicle_document')) {
            $documentFile = $request->file('vehicle_document');
            $originalName = $documentFile->getClientOriginalName();
            $extension = $documentFile->getClientOriginalExtension();
            $storedName = Str::uuid() . '.' . $extension;

            // Store new file
            $documentPath = $documentFile->storeAs('vehicle_documents', $storedName, 'public');

            // Save to vehicle_documents table (ADD, not replace)
            \App\Models\VehicleDocument::create([
                'vehicle_id' => $vehicle->id,
                'document_name' => $request->input('document_name') ?: $originalName,
                'document_path' => $documentPath,
                'document_type' => $request->input('document_type', 'Other'),
                'file_type' => $this->determineFileType($documentFile->getMimeType(), $extension),
                'file_size' => $documentFile->getSize(),
            ]);

            // Save to uploaded_files table
            UploadedFile::create([
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'file_path' => $documentPath,
                'mime_type' => $documentFile->getMimeType(),
                'file_size' => $documentFile->getSize(),
                'file_type' => $this->determineFileType($documentFile->getMimeType(), $extension),
                'category' => 'vehicle',
            ]);
        }


        $vehicle->update($validated);

        session()->forget('selected_location_id'); // Clear location filter
        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', 'Kendaraan berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        try {
            // Check if vehicle has related records
            $hasFuelFills = $vehicle->fuelFills()->count() > 0;
            $hasMaintenances = $vehicle->maintenances()->count() > 0;
            $hasExpenses = $vehicle->expenses()->count() > 0;

            if ($hasFuelFills || $hasMaintenances || $hasExpenses) {
                return redirect()->route('vehicles.index')
                    ->with('error', 'Tidak dapat menghapus kendaraan yang memiliki riwayat transaksi. Nonaktifkan kendaraan sebagai gantinya.');
            }

            if ($vehicle->photo_path) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }

            $vehicle->delete();

            return redirect()->route('vehicles.index')
                ->with('success', 'Kendaraan berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->route('vehicles.index')
                ->with('error', 'Gagal menghapus kendaraan: ' . $e->getMessage());
        }
    }

    /**
     * Export vehicle data to PDF
     */
    public function exportPdf(Vehicle $vehicle)
    {
        if (auth()->user()?->isInvestor() && !auth()->user()->ownsVehicle($vehicle)) {
            abort(403, 'Anda hanya dapat mengunduh PDF kendaraan milik Anda.');
        }

        // Load relationships
        $vehicle->load(['fuelFills', 'maintenances', 'expenses']);

        // Calculate statistics
        $stats = [
            'total_fuel_fills' => $vehicle->fuelFills->count(),
            'total_fuel_cost' => $vehicle->fuelFills->sum('total_cost'),
            'total_maintenance_cost' => $vehicle->maintenances->sum('cost'),
            'total_expenses' => $vehicle->getTotalExpenses(),
            'avg_fuel_efficiency' => $vehicle->getAverageFuelEfficiency(),
            'latest_odometer' => $vehicle->getLatestOdometer()
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vehicles.pdf', compact('vehicle', 'stats'));

        return $pdf->download('Kendaraan_' . $vehicle->license_plate . '_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Show driver assignment page for a vehicle
     */
    public function assignDrivers(Vehicle $vehicle)
    {
        // Only Pengelola can access this page
        $user = auth()->user();
        if (!$user || !$user->isPengelola()) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola penugasan sopir.');
        }

        // Get all sopir users
        $allDrivers = \App\Models\User::where('user_type', 'Sopir')
            ->orderBy('name')
            ->get();

        // Get currently assigned drivers for this vehicle
        $assignedDrivers = $vehicle->assignedDrivers;

        // Get available drivers (not yet assigned to this vehicle)
        $availableDrivers = $allDrivers->diff($assignedDrivers);

        return view('vehicles.assign-drivers', compact('vehicle', 'assignedDrivers', 'availableDrivers'));
    }

    /**
     * Assign a driver to a vehicle
     */
    public function storeDriverAssignment(Request $request, Vehicle $vehicle)
    {
        // Only Pengelola can assign drivers
        $user = auth()->user();
        if (!$user || !$user->isPengelola()) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola penugasan sopir.');
        }

        $validated = $request->validate([
            'driver_id' => 'required|exists:users,id'
        ]);

        $driver = \App\Models\User::findOrFail($validated['driver_id']);

        // Check if driver is actually a Sopir
        if ($driver->user_type !== 'Sopir') {
            return redirect()->back()
                ->with('error', 'User yang dipilih bukan sopir.');
        }

        // Check if already assigned
        if ($vehicle->users()->where('user_id', $driver->id)->exists()) {
            return redirect()->back()
                ->with('error', 'Sopir sudah ditugaskan ke kendaraan ini.');
        }

        // Assign the driver
        $vehicle->users()->attach($driver->id);

        return redirect()->back()
            ->with('success', "Sopir {$driver->name} berhasil ditugaskan ke {$vehicle->name}!");
    }

    /**
     * Remove driver assignment from vehicle
     */
    public function removeDriverAssignment(Vehicle $vehicle, \App\Models\User $user)
    {
        // Only Pengelola can remove assignments
        $authUser = auth()->user();
        if (!$authUser || !$authUser->isPengelola()) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola penugasan sopir.');
        }

        // Remove the assignment
        $vehicle->users()->detach($user->id);

        return redirect()->back()
            ->with('success', "Sopir {$user->name} berhasil dihapus dari {$vehicle->name}!");
    }

    /**
     * Delete barcode image from vehicle
     */
    public function deleteBarcode(Vehicle $vehicle)
    {
        try {
            // Check if vehicle has barcode
            if (!$vehicle->barcode_path) {
                return redirect()->back()
                    ->with('error', 'Barcode tidak ditemukan!');
            }

            // Delete physical file
            Storage::disk('public')->delete($vehicle->barcode_path);

            // Delete from uploaded_files table
            UploadedFile::where('file_path', $vehicle->barcode_path)
                ->where('category', 'vehicle')
                ->delete();

            // Update vehicle record
            $vehicle->update(['barcode_path' => null]);

            return redirect()->back()
                ->with('success', 'Barcode berhasil dihapus!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus barcode: ' . $e->getMessage());
        }
    }

    /**
     * Delete vehicle document
     */
    public function deleteDocument(Vehicle $vehicle)
    {
        try {
            // Check if vehicle has document
            if (!$vehicle->document_path) {
                return redirect()->back()
                    ->with('error', 'Dokumen tidak ditemukan!');
            }

            // Delete physical file
            Storage::disk('public')->delete($vehicle->document_path);

            // Delete from uploaded_files table
            UploadedFile::where('file_path', $vehicle->document_path)
                ->where('category', 'vehicle')
                ->delete();

            // Update vehicle record
            $vehicle->update(['document_path' => null]);

            return redirect()->back()
                ->with('success', 'Dokumen berhasil dihapus!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Determine file type based on mime type and extension
     */
    private function determineFileType($mimeType, $extension)
    {
        if (str_contains($mimeType, 'pdf')) {
            return 'pdf';
        } elseif (str_contains($mimeType, 'spreadsheet') || in_array($extension, ['xlsx', 'xls', 'csv'])) {
            return 'excel';
        } elseif (str_contains($mimeType, 'word') || in_array($extension, ['docx', 'doc'])) {
            return 'word';
        } elseif (str_contains($mimeType, 'image')) {
            return 'image';
        } elseif (str_contains($mimeType, 'video')) {
            return 'video';
        } elseif (str_contains($mimeType, 'audio')) {
            return 'audio';
        } elseif (in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz'])) {
            return 'archive';
        } elseif (in_array($extension, ['js', 'php', 'html', 'css', 'json', 'xml'])) {
            return 'code';
        }

        return 'file';
    }

    /**
     * Delete individual vehicle document
     */
    public function deleteVehicleDocument($documentId)
    {
        try {
            $document = \App\Models\VehicleDocument::findOrFail($documentId);

            // Delete physical file
            Storage::disk('public')->delete($document->document_path);

            // Delete from uploaded_files table
            UploadedFile::where('file_path', $document->document_path)
                ->where('category', 'vehicle')
                ->delete();

            // Delete document record
            $document->delete();

            return redirect()->back()
                ->with('success', 'Dokumen berhasil dihapus!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Upload barcode via AJAX
     */
    public function uploadBarcode(Request $request, Vehicle $vehicle)
    {
        try {
            $request->validate([
                'barcode_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
            ]);

            // Delete old barcode if exists
            if ($vehicle->barcode_path) {
                Storage::disk('public')->delete($vehicle->barcode_path);
            }

            // Store new barcode
            $barcodePath = $request->file('barcode_image')->store('vehicle-barcodes', 'public');
            $vehicle->update(['barcode_path' => $barcodePath]);

            return response()->json([
                'success' => true,
                'message' => 'Barcode berhasil diupload!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal upload barcode: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload / replace dedicated vehicle cover photo via AJAX (1 photo per vehicle).
     */
    public function uploadCoverPhoto(Request $request, Vehicle $vehicle)
    {
        $request->validate([
            'cover_photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        try {
            Vehicle::ensurePhotoColumnExists();

            if ($vehicle->photo_path) {
                Storage::disk('public')->delete($vehicle->photo_path);
            }

            $coverPath = ImageOptimizer::storeOptimized($request->file('cover_photo'), 'vehicle_photos', 1280, 82);
            $vehicle->update(['photo_path' => $coverPath]);

            return response()->json([
                'success'   => true,
                'message'   => 'Foto cover kendaraan berhasil diupload!',
                'photo_url' => asset('storage/' . $coverPath),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal upload foto cover: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete dedicated vehicle cover photo directly from vehicle detail page.
     */
    public function deleteCoverPhoto(Vehicle $vehicle)
    {
        try {
            Vehicle::ensurePhotoColumnExists();

            if (!$vehicle->photo_path) {
                return redirect()->back()->with('error', 'Foto cover kendaraan tidak ditemukan.');
            }

            Storage::disk('public')->delete($vehicle->photo_path);
            $vehicle->update(['photo_path' => null]);

            return redirect()->back()->with('success', 'Foto cover kendaraan berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus foto cover: ' . $e->getMessage());
        }
    }

    /**
     * Upload document via AJAX
     */
    public function uploadDocument(Request $request, Vehicle $vehicle)
    {
        try {
            $validated = $request->validate([
                'document_name' => 'required|string|max:255',
                'document_type' => 'required|string|max:255',
                'vehicle_document' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120'
            ]);

            $file = $request->file('vehicle_document');
            $filePath = $file->store('vehicle-documents', 'public');

            // Create vehicle document record
            $document = $vehicle->documents()->create([
                'document_name' => $validated['document_name'],
                'document_type' => $validated['document_type'],
                'document_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType()
            ]);

            // Log file upload
            UploadedFile::create([
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => basename($filePath),
                'file_name' => $validated['document_name'],
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'file_type' => $this->determineFileType($file->getMimeType(), $file->getClientOriginalExtension()),
                'category' => 'vehicle',
                'uploaded_by' => auth()->id(),
                'related_id' => $vehicle->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil diupload!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal upload dokumen: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update expiry dates via AJAX
     */
    public function updateExpiryDates(Request $request, Vehicle $vehicle)
    {
        try {
            $validated = $request->validate([
                'stnk_expiry_date' => 'nullable|date',
                'kir_expiry_date' => 'nullable|date',
                'gps_expiry_date' => 'nullable|date'
            ]);

            // Only update fields that were provided
            $updateData = [];
            if ($request->has('stnk_expiry_date') && $request->stnk_expiry_date) {
                $updateData['stnk_expiry_date'] = $validated['stnk_expiry_date'];
            }
            if ($request->has('kir_expiry_date') && $request->kir_expiry_date) {
                $updateData['kir_expiry_date'] = $validated['kir_expiry_date'];
            }
            if ($request->has('gps_expiry_date') && $request->gps_expiry_date) {
                $updateData['gps_expiry_date'] = $validated['gps_expiry_date'];
            }

            if (empty($updateData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada tanggal yang diubah'
                ], 400);
            }

            $vehicle->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Tanggal masa berlaku berhasil diupdate!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update tanggal: ' . $e->getMessage()
            ], 500);
        }
    }
}

