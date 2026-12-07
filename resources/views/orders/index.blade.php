@extends('layouts.drivvo')

@section('title', 'Order List')

@section('content')
<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .page-title {
        font-size: 32px;
        font-weight: 700;
        color: #2c3e50;
        margin: 0 0 8px 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .page-title i {
        font-size: 28px;
        color: #007bff;
    }
    .page-subtitle {
        font-size: 15px;
        color: #7f8c8d;
        margin: 0;
        font-weight: 400;
    }
    .search-form {
        margin-bottom: 20px;
    }
    .search-input-wrapper {
        position: relative;
        max-width: 460px;
    }
    .search-input {
        width: 100%;
        padding: 10px 40px 10px 16px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    .search-input:focus {
        outline: none;
        border-color: #3498db;
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }
    .search-btn {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        background: #3498db;
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .search-btn:hover {
        background: #2980b9;
    }
    .clear-search-btn {
        position: absolute;
        right: 48px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: #95a5a6;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 14px;
    }
    .clear-search-btn:hover {
        color: #e74c3c;
    }
    .sortable-header {
        cursor: pointer;
        text-decoration: none;
        color: #495057;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: color 0.2s;
    }
    .sortable-header:hover {
        color: #3498db;
    }
    .sort-icon {
        font-size: 0.8em;
    }
    .btn-add-new {
        background-color: #1a73e8;
        color: #ffffff;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(26, 115, 232, 0.45);
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .btn-add-new:hover {
        background-color: #1558b0;
        color: #ffffff;
        box-shadow: 0 6px 18px rgba(26, 115, 232, 0.6);
        transform: translateY(-1px);
    }
    .btn-add-new:active {
        transform: translateY(0);
        box-shadow: 0 2px 8px rgba(26, 115, 232, 0.4);
    }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-clipboard-list"></i>
            Order List
        </h1>
        <p class="page-subtitle">List of order based on Vehicle</p>
    </div>
    @if(auth()->user()->canCreateOrders())
    <a href="{{ route('orders.create') }}" class="btn btn-add-new">
        <i class="fas fa-plus-circle"></i> Add New Order
    </a>
    @endif
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Status Filter Tabs -->
<div class="status-tabs mb-4">
    <a href="{{ route('orders.index', ['status' => 'active']) }}"
       class="status-tab {{ $status === 'active' ? 'active' : '' }}">
        <i class="fas fa-play-circle"></i> Active Orders
        <span class="badge">{{ \App\Models\Order::whereIn('status', ['active', 'Active', 'ACTIVE'])->count() }}</span>
    </a>
    <a href="{{ route('orders.index', ['status' => 'completed']) }}"
       class="status-tab {{ $status === 'completed' ? 'active' : '' }}">
        <i class="fas fa-check-circle"></i> History (Completed)
        <span class="badge">{{ \App\Models\Order::whereIn('status', ['completed', 'Completed', 'COMPLETED'])->count() }}</span>
    </a>
    <a href="{{ route('orders.index', ['status' => 'all']) }}"
       class="status-tab {{ $status === 'all' ? 'active' : '' }}">
        <i class="fas fa-list"></i> All Orders
        <span class="badge">{{ \App\Models\Order::count() }}</span>
    </a>
</div>

<!-- Search Form -->
<form action="{{ route('orders.index') }}" method="GET" class="search-form">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="search-input-wrapper position-relative">
        <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #999; z-index: 1;"></i>
        <input type="text"
               id="orderSearch"
               name="search"
               class="search-input"
               placeholder="Search by vehicle name, license plate, or customer..."
               value="{{ request('search') }}"
               style="padding-left: 40px; padding-right: 40px;"
               autofocus>
        <button type="button"
                id="clearSearch"
                class="clear-search-btn position-absolute"
                onclick="clearSearchInput('orderSearch')"
                style="right: 12px; top: 50%; transform: translateY(-50%); padding: 0; width: 24px; height: 24px; border: none; background: transparent; display: {{ request('search') ? 'flex' : 'none' }};">
            <i class="fas fa-times text-muted"></i>
        </button>
    </div>
</form>

<div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                @if($status === 'completed')
                    History (Completed Orders)
                @elseif($status === 'all')
                    All Orders
                @else
                    Active Orders
                @endif
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover orders-table mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'vehicle_name', 'sort_order' => request('sort_by') == 'vehicle_name' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Kendaraan
                                    <i class="fas fa-sort{{ request('sort_by') == 'vehicle_name' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'vehicle_name' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'license_plate', 'sort_order' => request('sort_by') == 'license_plate' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    License Plate
                                    <i class="fas fa-sort{{ request('sort_by') == 'license_plate' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'license_plate' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'year', 'sort_order' => request('sort_by') == 'year' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Year
                                    <i class="fas fa-sort{{ request('sort_by') == 'year' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'year' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'customer_name', 'sort_order' => request('sort_by') == 'customer_name' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Pelanggan
                                    <i class="fas fa-sort{{ request('sort_by') == 'customer_name' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'customer_name' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'rental_type', 'sort_order' => request('sort_by') == 'rental_type' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Rental Type
                                    <i class="fas fa-sort{{ request('sort_by') == 'rental_type' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'rental_type' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'start_date', 'sort_order' => request('sort_by') == 'start_date' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Start Date
                                    <i class="fas fa-sort{{ request('sort_by') == 'start_date' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'start_date' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'end_date', 'sort_order' => request('sort_by') == 'end_date' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    End Date
                                    <i class="fas fa-sort{{ request('sort_by') == 'end_date' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'end_date' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th>
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['sort_by' => 'status', 'sort_order' => request('sort_by') == 'status' && request('sort_order') == 'asc' ? 'desc' : 'asc'])) }}" class="sortable-header">
                                    Status
                                    <i class="fas fa-sort{{ request('sort_by') == 'status' ? (request('sort_order') == 'asc' ? '-up' : '-down') : '' }} sort-icon {{ request('sort_by') != 'status' ? 'text-muted opacity-25' : '' }}"></i>
                                </a>
                            </th>
                            <th class="text-center" style="width: 72px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $index => $order)
                        @php
                            $oVehicle = $order->vehicle;
                            $oCustomer = $order->customer;
                            $oVehicleCover = $oVehicle ? $oVehicle->cover_photo_url : null;
                            $oPrimaryImg = $oVehicleCover;
                            $oTag = $oVehicleCover ? 'Foto Utama Mobil' : ($oVehicle->brand ?? 'Kendaraan');
                            $oBadgeClass = $order->status_color === 'danger' ? 'status-danger' : ($order->status_color === 'warning' ? 'status-warning' : 'status-success');
                            $oPreviewPayload = [
                                'mode' => 'order',
                                'image' => $oPrimaryImg,
                                'fallbackLogo' => $oVehicle ? $oVehicle->getBrandLogoUrl() : null,
                                'tag' => $oTag,
                                'title' => $oVehicle->name ?? '-',
                                'subtitle' => trim(($oVehicle->license_plate ?? '-') . ($oVehicle && $oVehicle->year ? ' • ' . $oVehicle->year : '') . ' • ' . $order->rental_type),
                                'badge' => $order->status_text,
                                'badgeClass' => $oBadgeClass,
                                'customerPhoto' => $oCustomer ? $oCustomer->photo_url : null,
                                'customerInitials' => $oCustomer ? $oCustomer->initials : 'P',
                                'customerName' => $oCustomer ? ($oCustomer->company_name ?? $oCustomer->name) : '-',
                                'customerMeta' => $oCustomer ? trim(($oCustomer->pic_name ? 'PIC: ' . $oCustomer->pic_name : '') . ($oCustomer->contact_number ? ($oCustomer->pic_name ? ' • ' : '') . $oCustomer->contact_number : '')) : '',
                            ];
                        @endphp
                        <tr data-hover-preview='@json($oPreviewPayload)'>
                            <td class="text-center text-muted">{{ $index + 1 }}</td>
                            <td data-label="Kendaraan" class="col-vehicle">{{ $order->vehicle->name ?? '-' }}</td>
                            <td data-label="License Plate" class="text-nowrap">{{ $order->vehicle->license_plate ?? '-' }}</td>
                            <td data-label="Year" class="text-nowrap">{{ $order->vehicle->year ?? '-' }}</td>
                            <td data-label="Pelanggan" class="col-customer">
                                <span>{{ $order->customer->name ?? '-' }}</span>
                                <a href="{{ route('customers.index') }}" class="btn btn-sm btn-link p-0 ms-1" title="Manage Customer">
                                    <i class="fas fa-user-cog" style="font-size: 12px;"></i>
                                </a>
                            </td>
                            <td data-label="Rental Type" class="text-nowrap">
                                @if($order->rental_type === 'Sewa Harian')
                                    <span class="badge bg-info">{{ $order->rental_type }}</span>
                                @else
                                    <span class="badge bg-warning text-dark">{{ $order->rental_type }}</span>
                                @endif
                            </td>
                            <td data-label="Start Date" class="text-nowrap">{{ $order->start_date->format('d M Y') }}</td>
                            <td data-label="End Date" class="text-nowrap">{{ $order->end_date->format('d M Y') }}</td>
                            <td data-label="Status" class="text-nowrap">
                                <span class="badge bg-{{ $order->status_color }} d-inline-flex align-items-center gap-1"
                                    @if($order->isOverdue())
                                        title="Merah (Lewat Jatuh Tempo — perlu selesaikan order manual)"
                                    @elseif($order->rental_type === 'Sewa Bulanan' && $order->remaining_days !== null && $order->remaining_days <= 7)
                                        title="Kuning (akan jatuh tempo 7 hari sebelum)"
                                    @elseif($order->rental_type === 'Sewa Harian' && strtolower((string) $order->status) === \App\Models\Order::STATUS_ACTIVE)
                                        title="Hijau (Sewa Harian aktif)"
                                    @endif
                                >
                                    <i class="fas fa-circle" style="font-size: 7px;"></i> {{ $order->status_text }}
                                </span>
                            </td>
                            <td data-label="Actions" class="text-center text-nowrap">
                                <div class="radial-action-wrap">
                                    <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="radial-ring-menu">
                                        <div class="radial-halo"></div>
                                        <div class="radial-action-item">
                                            <a href="{{ route('orders.show', $order->id) }}" class="radial-item-btn btn-view" title="Detail &amp; Foto ({{ $order->photos->count() }})">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>

                                        @if(auth()->user()->canCompleteOrders())
                                            @if(strtolower((string) $order->status) === \App\Models\Order::STATUS_ACTIVE)
                                            <form action="{{ route('orders.complete', $order->id) }}" method="POST" class="radial-action-item" data-confirm="Tandai pesanan ini sebagai selesai?" data-confirm-title="Selesaikan Pesanan" data-confirm-btn="Ya, Selesaikan" data-confirm-variant="default">
                                                @csrf
                                                <button type="submit" class="radial-item-btn btn-complete" title="Complete Order">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            @else
                                            <form action="{{ route('orders.activate', $order->id) }}" method="POST" class="radial-action-item" data-confirm="Kembalikan pesanan ini ke status Active?" data-confirm-title="Aktifkan Kembali Order" data-confirm-btn="Ya, Aktifkan" data-confirm-variant="default">
                                                @csrf
                                                <button type="submit" class="radial-item-btn btn-reset" title="Kembalikan ke Active">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                            @endif
                                        @endif

                                        @if(auth()->user()->canEditOrders())
                                        <div class="radial-action-item">
                                            <a href="{{ route('orders.edit', $order->id) }}" class="radial-item-btn btn-edit" title="Edit">
                                                <i class="fas fa-pencil-alt"></i>
                                            </a>
                                        </div>
                                        @endif

                                        @if(auth()->user()->canDeleteRecords())
                                        <form action="{{ route('orders.destroy', $order->id) }}" method="POST" class="radial-action-item" data-confirm="Apakah Anda yakin ingin menghapus pesanan ini?" data-confirm-title="Hapus Pesanan" data-confirm-entity="{{ $order->vehicle->name ?? '' }}" data-confirm-note="Tindakan ini tidak dapat dibatalkan." data-confirm-btn="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="radial-item-btn btn-delete" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted">No active orders found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Keterangan Indikator Section -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-tachometer-alt"></i> Keterangan Indikator</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="fw-bold">SEWA BULANAN</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                            </span>
                            <strong>Kuning</strong> (akan jatuh tempo 7 hari sebelum)
                        </li>
                        <li>
                            <span class="badge bg-danger">
                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                            </span>
                            <strong>Merah</strong> (Lewat Jatuh tempo)
                        </li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold">SEWA HARIAN</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <span class="badge bg-success">
                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                            </span>
                            <strong>Hijau</strong> (Sewa Harian aktif)
                        </li>
                        <li>
                            <span class="badge bg-danger">
                                <i class="fas fa-circle" style="font-size: 8px;"></i>
                            </span>
                            <strong>Merah</strong> (Lewat Jatuh Tempo)
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>


</div>

<style>
.card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    margin-bottom: 1.5rem;
}

.card-header {
    background-color: #fff;
    border-bottom: 2px solid #f0f0f0;
    padding: 1rem 1.5rem;
}

.card-header h5 {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.orders-table {
    font-size: 13px;
    margin-bottom: 0;
}

.orders-table thead th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11.5px;
    letter-spacing: 0.3px;
    color: #495057;
    padding: 11px 10px;
    white-space: nowrap;
}

.orders-table tbody td {
    padding: 11px 10px;
    vertical-align: middle;
    font-size: 13px;
    color: #2c3e50;
}

.orders-table .col-vehicle {
    max-width: 195px;
    word-break: break-word;
    line-height: 1.35;
    font-weight: 500;
}

.orders-table .col-customer {
    max-width: 175px;
    word-break: break-word;
    line-height: 1.35;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

.badge {
    padding: 4px 8px;
    font-size: 11.5px;
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 5px;
    justify-content: flex-end;
    align-items: center;
}

.action-icon-btn {
    width: 30px;
    height: 30px;
    border-radius: 7px;
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 13px;
    background: #3498db;
    color: white;
    text-decoration: none;
    flex-shrink: 0;
}

.action-icon-btn:hover {
    background: #2980b9;
    transform: translateY(-1px);
}

.action-icon-btn.btn-edit {
    background: #3498db;
}

.action-icon-btn.btn-edit:hover {
    background: #2980b9;
}

.action-icon-btn.btn-complete {
    background: #27ae60;
}

.action-icon-btn.btn-complete:hover {
    background: #229954;
}

.action-icon-btn.btn-delete {
    background: #e74c3c;
}

.action-icon-btn.btn-delete:hover {
    background: #c0392b;
}

/* Status Tabs */
.status-tabs {
    display: flex;
    gap: 12px;
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.status-tab {
    flex: 1;
    padding: 16px 24px;
    border-radius: 10px;
    background: #f8f9fa;
    text-decoration: none;
    color: #495057;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.status-tab:hover {
    background: #e9ecef;
    transform: translateY(-2px);
}

.status-tab.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-color: #667eea;
}

.status-tab i {
    font-size: 18px;
}

.status-tab .badge {
    margin-left: auto;
    background: rgba(0,0,0,0.2);
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
}

.status-tab.active .badge {
    background: rgba(255,255,255,0.3);
}

/* Mobile Responsive Styles */
@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        padding: 20px 15px;
        gap: 15px;
    }

    .page-title {
        font-size: 24px;
    }

    .page-title i {
        font-size: 22px;
    }

    .page-subtitle {
        font-size: 13px;
    }

    .page-header .btn {
        width: 100%;
        justify-content: center;
    }

    .search-input-wrapper {
        max-width: 100%;
    }

    /* Status Tabs Mobile */
    .status-tabs {
        flex-direction: column;
        padding: 15px;
        gap: 10px;
    }

    .status-tab {
        padding: 12px 16px;
        font-size: 14px;
    }

    .status-tab i {
        font-size: 16px;
    }

    .status-tab .badge {
        font-size: 11px;
        padding: 3px 10px;
    }

    /* Card Layout for Mobile */
    .card {
        border-radius: 8px;
        margin-bottom: 15px;
    }

    .card-header {
        padding: 15px;
    }

    .card-header h5 {
        font-size: 16px;
    }

    .card-body {
        padding: 0;
    }

    /* Hide table, show card layout */
    .table-responsive {
        overflow: visible;
    }

    .table {
        display: block;
    }

    .table thead {
        display: none;
    }

    .table tbody {
        display: block;
    }

    .table tbody tr {
        display: block;
        margin: 0;
        padding: 15px;
        border-bottom: 8px solid #f8f9fa;
        background: white;
    }

    .table tbody tr:last-child {
        border-bottom: none;
    }

    .table tbody td {
        display: block;
        padding: 8px 0;
        border: none;
        text-align: left !important;
        max-width: none !important;
    }

    .table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #6c757d;
        font-size: 11px;
        text-transform: uppercase;
        display: block;
        margin-bottom: 4px;
        letter-spacing: 0.5px;
    }

    .table tbody td:first-child {
        display: none; /* Hide number column */
    }

    .action-buttons {
        flex-wrap: wrap;
        justify-content: flex-start;
        gap: 8px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #f0f0f0;
    }

    .action-icon-btn {
        min-width: 36px;
        height: 36px;
        padding: 8px 12px;
        font-size: 14px;
    }

    .action-icon-btn i {
        margin-right: 0;
    }

    /* Keterangan Indikator Mobile */
    .card.mt-4 .row {
        flex-direction: column;
    }

    .card.mt-4 .col-md-6 {
        margin-bottom: 15px;
    }

    .card.mt-4 h6 {
        font-size: 14px;
    }

    .card.mt-4 .list-unstyled li {
        font-size: 13px;
    }
}

@media (max-width: 480px) {
    .page-header {
        padding: 15px 10px;
    }

    .page-title {
        font-size: 20px;
    }

    .status-tabs {
        padding: 10px;
    }

    .status-tab {
        padding: 10px 12px;
        font-size: 13px;
    }

    .card-header {
        padding: 12px;
    }

    .table tbody tr {
        padding: 12px;
    }

    .badge {
        font-size: 11px;
        padding: 4px 10px;
    }
}
</style>

@push('scripts')
<script>
function clearSearchInput(inputId) {
    const input = document.getElementById(inputId);
    if (input) {
        input.value = '';
        input.form.submit();
    }
}

// Live search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('orderSearch');
    const tableRows = document.querySelectorAll('.table tbody tr');
    const clearBtn = document.querySelector('.clear-search-btn');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();

            // Show/hide clear button
            const clearBtn = document.getElementById('clearSearch');
            if (clearBtn) {
                clearBtn.style.display = searchTerm ? 'flex' : 'none';
            }

            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush
@endsection
