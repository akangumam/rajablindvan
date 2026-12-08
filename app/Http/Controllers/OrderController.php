<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPhoto;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Support\ImageOptimizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        OrderPhoto::ensureTableExists();
        $user = auth()->user();
        $query = Order::with(['vehicle.documents', 'customer', 'photos']);

        $ownedVehicleIds = null;
        if ($user && $user->isInvestor()) {
            $ownedVehicleIds = $user->getOwnedVehicleIds() ?: [0];
            $query->whereIn('orders.vehicle_id', $ownedVehicleIds);
        }
        
        $status = strtolower((string) $request->input('status', 'active'));
        if ($status !== 'all') {
            $query->whereIn('status', [$status, ucfirst($status), strtoupper($status)]);
        }

        // Search functionality
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $lowerSearch = strtolower($search);
            $todayStr    = Carbon::today()->toDateString();
            $dueSoonStr  = Carbon::today()->addDays(7)->toDateString();

            $query->where(function($q) use ($search, $lowerSearch, $todayStr, $dueSoonStr) {
                $q->whereHas('vehicle', function($vehicleQuery) use ($search) {
                    $vehicleQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('license_plate', 'like', "%{$search}%");
                })
                ->orWhereHas('customer', function($customerQuery) use ($search) {
                    $customerQuery->where('name', 'like', "%{$search}%")
                                 ->orWhere('company_name', 'like', "%{$search}%");
                });

                if (mb_strlen($lowerSearch) >= 3) {
                    if (str_contains('lewat jatuh tempo', $lowerSearch) || str_contains('overdue', $lowerSearch)) {
                        $q->orWhereRaw("LOWER(orders.status) = 'active' AND DATE(orders.end_date) < ?", [$todayStr]);
                    }
                    if (str_contains('due soon', $lowerSearch) || str_contains('segera berakhir', $lowerSearch)) {
                        $q->orWhereRaw("LOWER(orders.status) = 'active' AND orders.rental_type = 'Sewa Bulanan' AND DATE(orders.end_date) >= ? AND DATE(orders.end_date) <= ?", [$todayStr, $dueSoonStr]);
                    }
                    if (str_contains('active', $lowerSearch) || str_contains('aktif', $lowerSearch)) {
                        $q->orWhereRaw("LOWER(orders.status) = 'active'");
                    }
                    if (str_contains('completed', $lowerSearch) || str_contains('selesai', $lowerSearch)) {
                        $q->orWhereRaw("LOWER(orders.status) = 'completed'");
                    }
                    if (str_contains('cancelled', $lowerSearch) || str_contains('batal', $lowerSearch)) {
                        $q->orWhereRaw("LOWER(orders.status) = 'cancelled'");
                    }
                }
            });
        }

        // Sorting — whitelist kolom yang boleh diurutkan
        $allowedSortColumns = ['created_at', 'start_date', 'end_date', 'total_price', 'status', 'rental_type',
                                'vehicle_name', 'license_plate', 'year', 'customer_name'];
        $allowedSortOrders  = ['asc', 'desc'];

        $requestedSortBy    = $request->input('sort_by');
        $requestedSortOrder = strtolower((string) $request->input('sort_order', 'desc'));
        $sortBy             = in_array($requestedSortBy, $allowedSortColumns, true) ? $requestedSortBy : 'created_at';
        $sortOrder          = in_array($requestedSortOrder, $allowedSortOrders, true) ? $requestedSortOrder : 'desc';
        $dir                = $sortOrder === 'asc' ? 'ASC' : 'DESC';

        // Handle relationship & computed status sorting
        if ($sortBy === 'vehicle_name') {
            $query->join('vehicles', 'orders.vehicle_id', '=', 'vehicles.id')
                  ->orderBy('vehicles.name', $sortOrder)
                  ->select('orders.*');
        } elseif ($sortBy === 'license_plate') {
            $query->join('vehicles', 'orders.vehicle_id', '=', 'vehicles.id')
                  ->orderBy('vehicles.license_plate', $sortOrder)
                  ->select('orders.*');
        } elseif ($sortBy === 'year') {
            $query->join('vehicles', 'orders.vehicle_id', '=', 'vehicles.id')
                  ->orderBy('vehicles.year', $sortOrder)
                  ->select('orders.*');
        } elseif ($sortBy === 'customer_name') {
            $query->join('customers', 'orders.customer_id', '=', 'customers.id')
                  ->orderBy('customers.name', $sortOrder)
                  ->select('orders.*');
        } elseif ($sortBy === 'status') {
            $todayStr   = Carbon::today()->toDateString();
            $dueSoonStr = Carbon::today()->addDays(7)->toDateString();
            $query->orderByRaw(
                "CASE
                    WHEN LOWER(orders.status) = 'active' AND DATE(orders.end_date) < ? THEN 1
                    WHEN LOWER(orders.status) = 'active' AND orders.rental_type = 'Sewa Bulanan' AND DATE(orders.end_date) >= ? AND DATE(orders.end_date) <= ? THEN 2
                    WHEN LOWER(orders.status) = 'active' THEN 3
                    WHEN LOWER(orders.status) = 'completed' THEN 4
                    WHEN LOWER(orders.status) = 'cancelled' THEN 5
                    ELSE 6
                END {$dir}, orders.end_date {$dir}, orders.id {$dir}",
                [$todayStr, $todayStr, $dueSoonStr]
            );
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $orders = $query->get();

        $countBase = Order::query();
        if ($ownedVehicleIds !== null) {
            $countBase->whereIn('vehicle_id', $ownedVehicleIds);
        }
        $activeOrderCount    = (clone $countBase)->whereIn('status', ['active', 'Active', 'ACTIVE'])->count();
        $completedOrderCount = (clone $countBase)->whereIn('status', ['completed', 'Completed', 'COMPLETED'])->count();
        $allOrderCount       = (clone $countBase)->count();

        return view('orders.index', compact('orders', 'status', 'activeOrderCount', 'completedOrderCount', 'allOrderCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $vehicles = Vehicle::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();
        $activeSchedules = Order::activeSchedulesByVehicle();

        // Default to the vehicle last opened on History / Vehicle Info (still changeable)
        $lastActiveVehicleId = \App\Support\LastActiveVehicle::resolveId($request, $vehicles);
        $selectedVehicle = $lastActiveVehicleId ? $vehicles->firstWhere('id', $lastActiveVehicleId) : null;

        return view('orders.create', compact('vehicles', 'customers', 'activeSchedules', 'selectedVehicle'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        OrderPhoto::ensureTableExists();

        $validated = $request->validate([
            'vehicle_id'       => 'required|exists:vehicles,id',
            'customer_id'      => 'required|exists:customers,id',
            'rental_type'      => 'required|in:Sewa Harian,Sewa Bulanan',
            'start_date'       => 'required|date',
            'end_date'         => 'required|date|after_or_equal:start_date',
            'handover_photos'  => 'nullable|array',
            'handover_photos.*'=> 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'photo_captions'   => 'nullable|array',
            'photo_captions.*' => 'nullable|string|max:255',
        ]);

        $order = DB::transaction(function () use ($validated) {
            $vehicle = Vehicle::where('id', (int) $validated['vehicle_id'])->lockForUpdate()->firstOrFail();

            if (!$vehicle->is_active) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Kendaraan sedang tidak aktif dan tidak dapat dibuatkan order.',
                ]);
            }

            $this->assertNoOverlappingActiveOrder(
                (int) $validated['vehicle_id'],
                $validated['start_date'],
                $validated['end_date']
            );

            return Order::create([
                'vehicle_id'  => $validated['vehicle_id'],
                'customer_id' => $validated['customer_id'],
                'rental_type' => $validated['rental_type'],
                'start_date'  => $validated['start_date'],
                'end_date'    => $validated['end_date'],
                'status'      => Order::STATUS_ACTIVE,
            ]);
        });

        $this->saveUploadedPhotos($request, $order);

        return redirect()->route('orders.index')->with('success', 'Order created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        if (auth()->user()?->isInvestor() && !auth()->user()->ownsVehicle((int) $order->vehicle_id)) {
            abort(403, 'Anda hanya dapat melihat pesanan untuk kendaraan milik Anda.');
        }

        OrderPhoto::ensureTableExists();
        $order->load(['vehicle', 'customer', 'photos.uploader']);
        return view('orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        OrderPhoto::ensureTableExists();
        $order->load(['vehicle', 'customer', 'photos']);
        $vehicles = Vehicle::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();
        $activeSchedules = Order::activeSchedulesByVehicle($order->id);
        return view('orders.edit', compact('order', 'vehicles', 'customers', 'activeSchedules'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        OrderPhoto::ensureTableExists();

        $canCompleteOrders = auth()->user()?->canCompleteOrders() ?? false;
        if (!$canCompleteOrders && $request->filled('status') && strtolower((string) $request->input('status')) !== strtolower((string) $order->status)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah status order.');
        }

        $rules = [
            'vehicle_id'         => 'required|exists:vehicles,id',
            'customer_id'        => 'required|exists:customers,id',
            'rental_type'        => 'required|in:Sewa Harian,Sewa Bulanan',
            'start_date'         => 'required|date',
            'end_date'           => 'required|date|after_or_equal:start_date',
            'handover_photos'    => 'nullable|array',
            'handover_photos.*'  => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'photo_captions'     => 'nullable|array',
            'photo_captions.*'   => 'nullable|string|max:255',
            'existing_captions'  => 'nullable|array',
            'delete_photo_ids'   => 'nullable|array',
            'delete_photo_ids.*' => 'integer',
        ];
        if ($canCompleteOrders) {
            $rules['status'] = 'required|in:active,completed,cancelled';
        }

        $validated = $request->validate($rules);
        $targetStatus = $canCompleteOrders ? $validated['status'] : strtolower((string) $order->status);

        DB::transaction(function () use ($validated, $order, $targetStatus) {
            if ($targetStatus === Order::STATUS_ACTIVE) {
                $vehicle = Vehicle::where('id', (int) $validated['vehicle_id'])->lockForUpdate()->firstOrFail();

                if (!$vehicle->is_active) {
                    throw ValidationException::withMessages([
                        'vehicle_id' => 'Kendaraan sedang tidak aktif dan tidak dapat diset ke order aktif.',
                    ]);
                }

                $this->assertNoOverlappingActiveOrder(
                    (int) $validated['vehicle_id'],
                    $validated['start_date'],
                    $validated['end_date'],
                    $order->id
                );
            }

            $order->update([
                'vehicle_id'  => $validated['vehicle_id'],
                'customer_id' => $validated['customer_id'],
                'rental_type' => $validated['rental_type'],
                'start_date'  => $validated['start_date'],
                'end_date'    => $validated['end_date'],
                'status'      => $targetStatus,
            ]);
        });

        // Delete checked existing photos
        if (!empty($validated['delete_photo_ids'])) {
            $photosToDelete = $order->photos()->whereIn('id', $validated['delete_photo_ids'])->get();
            foreach ($photosToDelete as $photo) {
                if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
                    Storage::disk('public')->delete($photo->file_path);
                }
                $photo->delete();
            }
        }

        // Update captions on remaining photos
        if (!empty($validated['existing_captions'])) {
            foreach ($validated['existing_captions'] as $photoId => $caption) {
                $order->photos()->where('id', (int) $photoId)->update([
                    'caption' => $caption !== null ? trim((string) $caption) : null,
                ]);
            }
        }

        // Upload new handover photos
        $this->saveUploadedPhotos($request, $order);

        if ($request->input('redirect_to') === 'show') {
            return redirect()->route('orders.show', $order)->with('success', 'Order & handover photos updated successfully.');
        }

        return redirect()->route('orders.index')->with('success', 'Order updated successfully.');
    }

    /**
     * Reject overlapping active orders for the same vehicle inside a row lock.
     */
    private function assertNoOverlappingActiveOrder(
        int $vehicleId,
        string $startDate,
        string $endDate,
        ?int $excludeOrderId = null
    ): void {
        $conflict = Order::findOverlappingActiveOrder($vehicleId, $startDate, $endDate, $excludeOrderId);

        if ($conflict) {
            throw ValidationException::withMessages([
                'vehicle_id' => $conflict->formatOverlapConflictMessage(),
                'start_date' => 'Periode sewa bentrok dengan order aktif #' . $conflict->id . '.',
            ]);
        }
    }

    /**
     * Save uploaded handover photos for an order.
     */
    private function saveUploadedPhotos(Request $request, Order $order): void
    {
        if (!$request->hasFile('handover_photos')) {
            return;
        }

        $files    = $request->file('handover_photos');
        $captions = $request->input('photo_captions', []);

        foreach ($files as $idx => $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $path         = ImageOptimizer::storeOptimized($file, 'order-handovers', 1280, 80);

            OrderPhoto::create([
                'order_id'      => $order->id,
                'file_path'     => $path,
                'original_name' => $originalName,
                'caption'       => isset($captions[$idx]) ? trim((string) $captions[$idx]) : null,
                'uploaded_by'   => auth()->id(),
            ]);
        }
    }

    /**
     * Delete a single handover photo via AJAX or form.
     */
    public function destroyPhoto(Request $request, Order $order, OrderPhoto $photo)
    {
        if ($photo->order_id !== $order->id) {
            abort(404);
        }

        if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
            Storage::disk('public')->delete($photo->file_path);
        }

        $photo->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Foto berhasil dihapus.']);
        }

        return back()->with('success', 'Foto serah terima berhasil dihapus.');
    }

    /**
     * Mark order as completed
     */
    public function complete(Order $order)
    {
        if (!(auth()->user()?->canCompleteOrders() ?? false)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyelesaikan order.');
        }

        $order->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        return redirect()->route('orders.index')->with('success', 'Order marked as completed successfully.');
    }

    /**
     * Reopen a completed/cancelled order back to Active (remains Active or displays as LEWAT JATUH TEMPO if overdue).
     */
    public function activate(Order $order)
    {
        if (!(auth()->user()?->canCompleteOrders() ?? false)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengaktifkan kembali order.');
        }
        $conflictMessage = null;

        DB::transaction(function () use ($order, &$conflictMessage) {
            $vehicle = Vehicle::where('id', (int) $order->vehicle_id)->lockForUpdate()->first();

            if (!$vehicle || !$vehicle->is_active) {
                $conflictMessage = 'Kendaraan sedang tidak aktif sehingga order tidak dapat dikembalikan ke Active.';
                return;
            }

            $conflict = Order::findOverlappingActiveOrder(
                (int) $order->vehicle_id,
                $order->start_date,
                $order->end_date,
                $order->id
            );

            if ($conflict) {
                $conflictMessage = $conflict->formatOverlapConflictMessage();
                return;
            }

            $order->update([
                'status'       => Order::STATUS_ACTIVE,
                'completed_at' => null,
            ]);
        });

        if ($conflictMessage) {
            return redirect()->back()->with('error', $conflictMessage);
        }

        $order->refresh();
        $suffix = $order->isOverdue() ? ' (status tampilan: LEWAT JATUH TEMPO).' : '.';

        return redirect()->back()->with('success', "Order #{$order->id} berhasil dikembalikan ke Active{$suffix}");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        // Only Administrator can delete orders
        if (!(auth()->user()?->canDeleteOrders() ?? false)) {
            abort(403, 'Unauthorized action. Only Administrator can delete orders.');
        }

        OrderPhoto::ensureTableExists();
        foreach ($order->photos as $photo) {
            if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
                Storage::disk('public')->delete($photo->file_path);
            }
        }

        $order->delete();
        return redirect()->route('orders.index')->with('success', 'Order deleted successfully.');
    }
}
