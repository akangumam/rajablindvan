<?php

namespace App\Http\Controllers;

use App\Exports\StyledReportExport;
use App\Models\Customer;
use App\Support\ImageOptimizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        [$query, $sortBy, $sortOrder] = $this->buildCustomerQuery($request);

        $customers = $query->paginate(20)->appends($request->except(['page', 'partial']));

        if ($request->ajax() || $request->boolean('partial')) {
            return view('customers.partials._list', compact('customers', 'sortBy', 'sortOrder'));
        }

        return view('customers.index', compact('customers', 'sortBy', 'sortOrder'));
    }

    /**
     * Download filtered/sorted customer list as styled Excel (.xlsx) or CSV.
     */
    public function download(Request $request)
    {
        [$query] = $this->buildCustomerQuery($request);
        $customers = $query->get();

        $customerIds = $customers->pluck('id')->all();
        $orderCounts = empty($customerIds) ? collect() : DB::table('orders')
            ->whereIn('customer_id', $customerIds)
            ->selectRaw("customer_id, COUNT(*) as total_orders, SUM(CASE WHEN LOWER(status) = 'active' THEN 1 ELSE 0 END) as active_orders")
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $search = trim((string) $request->input('search', ''));
        $rows = [
            ['DAFTAR PELANGGAN - RAJA FLEET'],
            ['Filter Pencarian', $search !== '' ? $search : 'Semua Pelanggan'],
            ['Tanggal Cetak', date('d M Y H:i')],
            [],
            ['No', 'Company Name', 'Company Address', 'PIC Name', 'Contact Number', 'Status Aktif', 'Order Aktif', 'Total Order', 'Terdaftar Sejak'],
        ];

        $totActive = 0;
        $totOrders = 0;
        foreach ($customers as $idx => $cust) {
            $stats = $orderCounts->get($cust->id);
            $act   = (int) ($stats->active_orders ?? 0);
            $tot   = (int) ($stats->total_orders ?? 0);
            $totActive += $act;
            $totOrders += $tot;

            $rows[] = [
                $idx + 1,
                $cust->company_name ?: $cust->name,
                $cust->company_address ?: '-',
                $cust->pic_name ?: '-',
                $cust->contact_number ?: ($cust->phone ?: '-'),
                $cust->is_active ? 'Ya' : 'Tidak',
                $act,
                $tot,
                $cust->created_at ? Carbon::parse($cust->created_at)->format('d M Y') : '-',
            ];
        }

        $count       = $customers->count();
        $lastDataRow = 5 + $count;
        $totalRow    = 6 + $count;
        $rows[]      = ['', 'TOTAL (' . $count . ' Pelanggan)', '', '', '', '', $totActive, $totOrders, ''];

        $stamp = date('Ymd-His');
        if ($request->input('format') === 'csv') {
            $filename = "daftar-pelanggan-{$stamp}.csv";
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($rows as $r) {
                    fputcsv($out, $r);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $export = new StyledReportExport(
            sheetTitle: 'Daftar Pelanggan',
            rows: $rows,
            headerRows: [5],
            totalRows: [$totalRow],
            tables: [['startRow' => 5, 'endRow' => $totalRow, 'colCount' => 9]],
            integerRanges: ['G' => [6, $totalRow], 'H' => [6, $totalRow]],
            centerRanges: ['A' => [6, $lastDataRow], 'F' => [6, $lastDataRow], 'I' => [6, $lastDataRow]],
            stringColumns: ['E'],
            dataStartRow: 6,
            autoFilterRange: $count > 0 ? "A5:I{$lastDataRow}" : null,
            freezePaneCell: 'A6',
            wrapColumns: ['C'],
            mergeRanges: ['A1:I1', 'B2:I2', 'B3:I3']
        );

        $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="daftar-pelanggan-' . $stamp . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Build shared Customer search & sort query used by index() and download().
     *
     * @return array{0: \Illuminate\Database\Eloquent\Builder, 1: string, 2: string}
     */
    private function buildCustomerQuery(Request $request): array
    {
        $query = Customer::with('rentals');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $lowerSearch = strtolower($search);
            $query->where(function ($q) use ($search, $lowerSearch) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('company_address', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%")
                  ->orWhere('contact_number', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");

                if ($lowerSearch === 'ya' || (mb_strlen($lowerSearch) >= 4 && (str_contains('aktif', $lowerSearch) || str_contains('active', $lowerSearch)))) {
                    $q->orWhere('is_active', true);
                }
                if (str_contains('tidak', $lowerSearch) && mb_strlen($lowerSearch) >= 3 || (mb_strlen($lowerSearch) >= 4 && (str_contains('nonaktif', $lowerSearch) || str_contains('inactive', $lowerSearch)))) {
                    $q->orWhere('is_active', false);
                }
            });
        }

        $allowedSortColumns = ['company_name', 'company_address', 'pic_name', 'contact_number', 'is_active', 'name', 'created_at'];
        $allowedSortOrders  = ['asc', 'desc'];

        $sortBy    = in_array($request->input('sort_by'), $allowedSortColumns, true) ? $request->input('sort_by') : 'company_name';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order', 'asc')), $allowedSortOrders, true)
            ? strtolower((string) $request->input('sort_order', 'asc'))
            : 'asc';
        $dir       = $sortOrder === 'asc' ? 'ASC' : 'DESC';

        if ($sortBy === 'company_name') {
            $query->orderByRaw("COALESCE(NULLIF(company_name, ''), name) {$dir}");
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        return [$query, $sortBy, $sortOrder];
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('customers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string',
            'pic_name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:20',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        try {
            Customer::ensurePhotoColumnExists();
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoFile = $request->file('photo');
                $photoPath = ImageOptimizer::storeOptimized($photoFile, 'customer_photos', 720, 82);
            }

            // Create Customer record
            $customerData = [
                'name' => $validated['company_name'], // Use company name as main name
                'company_name' => $validated['company_name'],
                'company_address' => $validated['company_address'],
                'pic_name' => $validated['pic_name'],
                'contact_number' => $validated['contact_number'],
                'photo_path' => $photoPath,
                'phone' => $validated['contact_number'], // Use contact_number as phone for compatibility
                'is_active' => true,
            ];
            
            $customer = Customer::create($customerData);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Customer berhasil ditambahkan!',
                    'data'    => $customer,
                ]);
            }

            return redirect()->route('customers.index')
                ->with('success', 'Customer berhasil ditambahkan!');

        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan data: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->withErrors(['error' => 'Gagal menyimpan data: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Customer $customer)
    {
        $customer->load(['rentals.vehicle']);
        
        $stats = [
            'total_rentals' => $customer->getTotalRentals(),
            'total_spent' => $customer->getTotalSpent(),
            'active_rentals' => $customer->getActiveRentals()->count(),
        ];

        return view('customers.show', compact('customer', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string',
            'pic_name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:20',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_photo' => 'nullable|boolean',
        ]);

        Customer::ensurePhotoColumnExists();
        $photoPath = $customer->photo_path;
        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoFile = $request->file('photo');
            $photoPath = ImageOptimizer::storeOptimized($photoFile, 'customer_photos', 720, 82);
        }

        // Update customer data
        $customer->update([
            'name' => $validated['company_name'],
            'company_name' => $validated['company_name'],
            'company_address' => $validated['company_address'],
            'pic_name' => $validated['pic_name'],
            'contact_number' => $validated['contact_number'],
            'photo_path' => $photoPath,
            'phone' => $validated['contact_number'],
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Data customer berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Customer $customer)
    {
        if (!(auth()->user()?->canDeleteCustomers() ?? false)) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus pelanggan.');
        }

        // Check if customer has active rentals
        if ($customer->getActiveRentals()->count() > 0) {
            return redirect()->route('customers.index')
                ->with('error', 'Customer tidak dapat dihapus karena masih memiliki rental aktif!');
        }

        if ($customer->photo_path) {
            Storage::disk('public')->delete($customer->photo_path);
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Data customer berhasil dihapus!');
    }
}
