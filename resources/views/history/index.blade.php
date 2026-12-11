{{-- cspell:disable --}}
@extends('layouts.drivvo')

@section('title', 'Vehicle History')

@section('content')
<link rel="stylesheet" href="{{ asset('css/timeline-history.css') }}?v=20261202">

<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-history"></i>
        Vehicle History
    </h1>
    <p class="page-subtitle">View and download comprehensive vehicle maintenance records and history</p>
</div>

<!-- Session Alerts -->
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 2px 8px rgba(46, 204, 113, 0.15); background: #e8f8f0; color: #27ae60;">
    <i class="fas fa-check-circle me-2" style="font-size: 18px;"></i>
    <div style="flex: 1; font-weight: 500;">{{ session('success') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-3" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 2px 8px rgba(231, 76, 60, 0.15); background: #fdeeee; color: #e74c3c;">
    <i class="fas fa-exclamation-circle me-2" style="font-size: 18px;"></i>
    <div style="flex: 1; font-weight: 500;">{{ session('error') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

{{-- Validasi dari form Edit Riwayat (mis. odometer di luar rentang) — sebelumnya tidak tampil sama sekali --}}
@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show d-flex align-items-start mb-3" role="alert" style="border-radius: 12px; border: none; box-shadow: 0 2px 8px rgba(231, 76, 60, 0.15); background: #fdeeee; color: #e74c3c;">
    <i class="fas fa-exclamation-circle me-2 mt-1" style="font-size: 18px;"></i>
    <div style="flex: 1; font-weight: 500;">
        Perubahan belum disimpan:
        <ul class="mb-0 mt-1 ps-3">
            @foreach($errors->all() as $errorMessage)
                <li>{{ $errorMessage }}</li>
            @endforeach
        </ul>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<style>
    /* Timeline Action Buttons */
    .btn-timeline-edit {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f0f4ff;
        color: #4361ee;
        border: 1px solid #d0dbff;
        padding: 4px 10px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-timeline-edit:hover {
        background: #4361ee;
        color: white;
        border-color: #4361ee;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(67, 97, 238, 0.25);
    }

    .btn-timeline-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        background: #fff0f0;
        color: #e63946;
        border: 1px solid #ffd6d9;
        border-radius: 7px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-timeline-delete:hover {
        background: #e63946;
        color: white;
        border-color: #e63946;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(230, 57, 70, 0.25);
    }

    .section-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        padding: 16px 20px;
        margin-bottom: 16px;
        transition: all 0.3s ease;
    }

    .section-card:hover {
        box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
        padding-bottom: 12px;
        border-bottom: 2px solid #f0f0f0;
    }

    .section-title {
        font-size: 15px;
        font-weight: 600;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .section-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .icon-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .icon-success {
        background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
        color: white;
    }

    .icon-info {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
    }

    /* Vehicle Selection Button */
    .vehicle-select-btn {
        width: 100%;
        padding: 10px 14px;
        background: white;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 500;
        color: #7f8c8d;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: left;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .vehicle-select-btn:hover {
        border-color: #667eea;
        background: #f8f9fa;
    }

    .vehicle-select-btn.has-selection {
        color: #2c3e50;
        border-color: #667eea;
    }

    /* Vehicle Modal */
    .vehicle-modal .modal-dialog {
        max-width: 600px;
    }

    .vehicle-modal .modal-content {
        border-radius: 20px;
        border: none;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    }

    .vehicle-modal .modal-header {
        border-bottom: 2px solid #f0f0f0;
        padding: 20px 24px;
    }

    .vehicle-modal .modal-title {
        font-size: 20px;
        font-weight: 700;
        color: #2c3e50;
    }

    .vehicle-modal .btn-close {
        box-shadow: none;
    }

    .vehicle-search-box {
        position: relative;
        margin-bottom: 20px;
    }

    .vehicle-search-box input {
        width: 100%;
        padding: 12px 16px 12px 45px;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    .vehicle-search-box input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .vehicle-search-box i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #7f8c8d;
    }

    .vehicle-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .vehicle-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-bottom: 8px;
    }

    .vehicle-item:hover {
        background: #f8f9fa;
    }

    .vehicle-item.selected {
        background: #e8eaf6;
    }

    .vehicle-brand-logo {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: white;
        border: 2px solid #e0e0e0;
        flex-shrink: 0;
        padding: 8px;
    }

    .vehicle-brand-logo img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .vehicle-info {
        flex: 1;
    }

    .vehicle-name {
        font-weight: 600;
        color: #2c3e50;
        font-size: 15px;
        margin-bottom: 4px;
    }

    .vehicle-plate {
        color: #7f8c8d;
        font-size: 13px;
    }

    .vehicle-status-icon {
        color: #7f8c8d;
        font-size: 20px;
    }

    .action-buttons {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-add {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }

    .btn-manage {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
    }

    .btn-manage:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(240, 147, 251, 0.4);
    }

    .btn-download {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
    }

    .btn-download:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(79, 172, 254, 0.4);
    }

    .history-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .history-table thead th {
        padding: 12px 16px;
        text-align: left;
        font-weight: 600;
        color: #7f8c8d;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
    }

    .history-table tbody tr {
        background: #f8f9fa;
        transition: all 0.2s ease;
    }

    .history-table tbody tr:hover {
        background: #e9ecef;
        transform: scale(1.01);
    }

    .history-table tbody td {
        padding: 16px;
        border: none;
    }

    .history-table tbody tr td:first-child {
        border-radius: 12px 0 0 12px;
    }

    .history-table tbody tr td:last-child {
        border-radius: 0 12px 12px 0;
    }

    .type-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }

    .badge-income {
        background: #d4edda;
        color: #155724;
    }

    .badge-service {
        background: #d1ecf1;
        color: #0c5460;
    }

    .badge-expense {
        background: #f8d7da;
        color: #721c24;
    }

    .amount-positive {
        color: #27ae60;
        font-weight: 600;
    }

    .amount-negative {
        color: #e74c3c;
        font-weight: 600;
    }

    .performance-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .performance-item {
        padding: 20px;
        background: #f8f9fa;
        border-radius: 12px;
        text-align: center;
    }

    .performance-label {
        font-size: 13px;
        color: #7f8c8d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }

    .performance-value {
        font-size: 24px;
        font-weight: 700;
    }

    .value-primary {
        color: #0d6efd;
    }

    .value-income {
        color: #27ae60;
    }

    .value-service {
        color: #3498db;
    }

    .value-expense {
        color: #e74c3c;
    }

    .value-balance {
        color: #27ae60;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #95a5a6;
    }

    .empty-icon {
        font-size: 64px;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .empty-message {
        font-size: 18px;
        font-weight: 500;
        margin-bottom: 8px;
    }

    .empty-hint {
        font-size: 14px;
        color: #bdc3c7;
    }

    /* Period Filter */
    .period-filter-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin: 0;
    }

    /* History Timeline Search Box */
    .history-attachment-box {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 10px;
        margin-bottom: 10px;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .history-attachment-thumb {
        width: 56px;
        height: 56px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        flex-shrink: 0;
        background: #ffffff;
    }

    .history-attachment-thumb:hover {
        transform: scale(1.04);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
    }

    .history-search-wrapper {
        position: relative;
        flex: 1 1 260px;
        max-width: 360px;
        min-width: 220px;
    }

    @media (max-width: 768px) {
        .history-search-wrapper {
            flex: 1 1 100%;
            max-width: 100%;
            min-width: 100%;
            width: 100%;
            order: 3;
        }
    }

    .history-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
        z-index: 2;
    }

    .history-search-input {
        padding-left: 34px !important;
        padding-right: 32px !important;
        height: 38px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 13px;
        transition: all 0.2s ease;
    }

    .history-search-input:focus {
        background-color: #ffffff;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
        outline: none;
    }

    .btn-clear-history-search {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        padding: 0;
        width: 22px;
        height: 22px;
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 2;
    }

    .btn-clear-history-search:hover {
        color: #e74c3c;
    }

    /* Drivvo-style Service Breakdown inside Timeline Card */
    .service-breakdown-box {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
    }

    .service-breakdown-title {
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        margin-bottom: 6px;
    }

    .service-breakdown-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        color: #334155;
        padding: 3px 0;
    }

    .service-breakdown-price {
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        margin-left: 12px;
    }

    /* Drivvo-style Edit Service Item Rows in Modal */
    .edit-service-item-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        background: #ffffff;
        padding: 8px 10px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
    }

    .edit-service-item-row .service-name-col {
        flex: 1 1 55%;
        min-width: 140px;
    }

    .edit-service-item-row .service-price-col {
        flex: 0 0 150px;
    }

    .btn-remove-service-row {
        width: 30px;
        height: 30px;
        border: none;
        background: #fee2e2;
        color: #dc2626;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .btn-remove-service-row:hover {
        background: #dc2626;
        color: #ffffff;
    }

    .service-total-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 10px;
        margin-top: 8px;
        border-top: 1px solid #cbd5e1;
        font-size: 14px;
    }

    @media (max-width: 576px) {
        .edit-service-item-row {
            flex-wrap: wrap;
        }
        .edit-service-item-row .service-name-col {
            flex: 1 1 100%;
        }
        .edit-service-item-row .service-price-col {
            flex: 1 1 calc(100% - 40px);
        }
    }
</style>

<div class="row">
    <!-- Section 1: Vehicle Selection -->
    <div class="col-12">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <div class="section-icon icon-primary">
                        <i class="fas fa-car"></i>
                    </div>
                    <span>Vehicle Selection</span>
                </div>
            </div>

            <!-- Vehicle Selection Button -->
            <button type="button" class="vehicle-select-btn {{ $selectedVehicle ? 'has-selection' : '' }}"
                    data-bs-toggle="modal" data-bs-target="#vehicleSelectModal">
                @if($selectedVehicle)
                    <div style="display: flex; align-items: center; gap: 12px; flex: 1;">
                        @php
                            $brandLower = strtolower($selectedVehicle->brand ?? 'default');
                            $logoPath = 'assets/logos/brands/' . $brandLower . '.svg';
                            $logoExists = file_exists(public_path($logoPath));
                        @endphp
                        @if($logoExists)
                            <img src="{{ asset($logoPath) }}" alt="{{ $selectedVehicle->brand }}" style="width: 32px; height: 32px; object-fit: contain;">
                        @else
                            <i class="fas fa-car" style="font-size: 20px; color: #667eea;"></i>
                        @endif
                        <div style="text-align: left;">
                            <div style="font-weight: 600; color: #2c3e50; margin-bottom: 2px;">{{ $selectedVehicle->name }}</div>
                            <div style="font-size: 13px; color: #667eea;">Vehicle <i class="fas fa-chevron-right" style="font-size: 10px;"></i> {{ $selectedVehicle->license_plate }}</div>
                        </div>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                @else
                    <span>Select Vehicle to View History</span>
                    <i class="fas fa-chevron-down"></i>
                @endif
            </button>

            @if($selectedVehicle)
            <div class="action-buttons mt-3">
                <button class="btn-action btn-add" onclick="window.location.href='{{ route('vehicles.create') }}'">
                    <i class="fas fa-plus"></i>
                    Add New Vehicle
                </button>
                <button class="btn-action btn-manage" onclick="window.location.href='{{ route('vehicles.show', $selectedVehicle->id) }}'">
                    <i class="fas fa-cog"></i>
                    Manage Vehicle
                </button>
            </div>
            @endif
        </div>
    </div>

    @if($selectedVehicle)
    @if(auth()->user()->canViewFinancials())
    <!-- Section 2: Performance -->
    <div class="col-12">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <div class="section-icon icon-info">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <span>Performance</span>
                    @if($performance)
                    <small class="text-muted fw-normal" style="font-size:12px;">— {{ $performance['label'] }}</small>
                    @endif
                </div>
                <!-- Period Filter -->
                @php
                    $currentPeriod = $performance['period'] ?? request('period', 'last_month');
                @endphp
                <form method="GET" action="{{ route('history.index') }}" id="periodForm" class="period-filter-wrap">
                    <input type="hidden" name="vehicle_id" value="{{ $selectedVehicle->id }}">
                    <input type="hidden" name="period" id="historyPeriodInput" value="{{ $currentPeriod }}">
                    <input type="hidden" name="start_date" id="historyPeriodStartHidden" value="{{ request('start_date', '') }}">
                    <input type="hidden" name="end_date" id="historyPeriodEndHidden" value="{{ request('end_date', '') }}">
                    <button type="button"
                            id="historyPeriodTriggerBtn"
                            class="fin-filter-btn {{ $currentPeriod !== 'last_month' ? 'is-active' : '' }}"
                            title="{{ $performance['label'] ?? '' }}"
                            data-bs-toggle="modal"
                            data-bs-target="#historyPeriodModal">
                        <i class="far fa-calendar-alt text-primary"></i>
                        <span id="historyPeriodBtnText">{{ $performance['btn_label'] ?? 'Bulan Lalu' }}</span>
                        <i class="fas fa-chevron-down text-muted" style="font-size: 10px;"></i>
                    </button>
                </form>

                @include('partials.period-filter-modal', [
                    'modalId'      => 'historyPeriodModal',
                    'idPrefix'     => 'historyPeriod',
                    'activePeriod' => $currentPeriod,
                    'startValue'   => request('start_date', ''),
                    'endValue'     => request('end_date', ''),
                ])
            </div>

            @if($performance)
            <div class="performance-grid">
                <div class="performance-item">
                    <div class="performance-label">Total Transaksi</div>
                    <div class="performance-value value-primary">
                        {{ number_format($performance['total_transactions']) }}
                    </div>
                </div>
                <div class="performance-item">
                    <div class="performance-label">Total Pendapatan</div>
                    <div class="performance-value value-income">
                        Rp {{ number_format($performance['total_income'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="performance-item">
                    <div class="performance-label">Total Biaya</div>
                    <div class="performance-value value-expense">
                        Rp {{ number_format($performance['total_cost'], 0, ',', '.') }}
                    </div>
                </div>
                <div class="performance-item">
                    <div class="performance-label">Balance</div>
                    <div class="performance-value {{ $performance['balance'] >= 0 ? 'value-income' : 'value-expense' }}">
                        Rp {{ number_format($performance['balance'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
            @else
            <p class="text-muted mb-0" style="font-size:13px;">Pilih rentang tanggal untuk melihat data.</p>
            @endif
        </div>
    </div>
    @endif

    <!-- Section 3: History View -->
    <div class="col-12">
        <div class="section-card">
            <div class="section-header">
                <div class="section-title">
                    <div class="section-icon icon-success">
                        <i class="fas fa-list-alt"></i>
                    </div>
                    <span>History View - {{ $selectedVehicle->name }}</span>
                </div>

                <!-- History Item Live Search Box -->
                <div class="history-search-wrapper">
                    <i class="fas fa-search history-search-icon"></i>
                    <input type="text"
                           id="historyItemSearch"
                           class="form-control form-control-sm history-search-input"
                           placeholder="Cari riwayat (misal: aki, oli, servis)..."
                           autocomplete="off">
                    <button type="button"
                            id="clearHistoryItemSearch"
                            class="btn-clear-history-search"
                            title="Hapus pencarian"
                            style="display: none;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form method="GET" action="{{ route('history.download') }}" style="display: inline;">
                    <input type="hidden" name="vehicle_id" value="{{ $selectedVehicle->id }}">
                    <button type="submit" class="btn-action btn-download">
                        <i class="fas fa-download"></i>
                        Download Detail
                    </button>
                </form>
            </div>

            @if($groupedHistory && count($groupedHistory) > 0)
            <!-- Search Results Notice -->
            <div id="historySearchNotice" class="alert alert-light py-2 px-3 border mb-3 d-none align-items-center justify-content-between" style="border-radius: 8px; font-size: 13px;">
                <div>
                    <i class="fas fa-filter text-primary me-2"></i>
                    Menampilkan <strong id="historyMatchCount" class="text-primary">0</strong> riwayat transaksi untuk "<strong id="historyMatchQuery"></strong>"
                </div>
                <button type="button" class="btn btn-sm btn-link text-muted p-0 text-decoration-none" onclick="document.getElementById('clearHistoryItemSearch').click()">
                    <i class="fas fa-times me-1"></i>Hapus Filter
                </button>
            </div>

            <!-- Empty Search Results State -->
            <div id="historySearchEmpty" class="empty-state" style="display: none; padding: 40px 20px; text-align: center;">
                <div class="empty-icon" style="font-size: 36px; color: #cbd5e1; margin-bottom: 12px;">
                    <i class="fas fa-search"></i>
                </div>
                <div class="empty-message" style="font-weight: 600; color: #475569; font-size: 15px;">
                    Tidak ditemukan riwayat untuk kata kunci "<span id="historySearchKeyword" class="text-primary"></span>"
                </div>
                <div class="empty-hint" style="color: #94a3b8; font-size: 13px; margin-top: 6px;">
                    Coba gunakan kata kunci lain seperti: oli, aki, ban, bbm, servis, dsb.
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-3" onclick="document.getElementById('clearHistoryItemSearch').click()">
                    <i class="fas fa-undo me-1"></i> Reset Pencarian
                </button>
            </div>

            <div class="history-timeline" id="historyTimelineContainer">
                @foreach($groupedHistory as $month => $records)
                <div class="timeline-month">
                    <div class="month-header">
                        <i class="fas fa-calendar-alt"></i>
                        <span>{{ $month }}</span>
                    </div>

                    @foreach($records as $index => $record)
                    @php
                        $recordDetails = $record->enriched_extra ?? (is_string($record->extra_data) ? json_decode($record->extra_data, true) : $record->extra_data);
                        if (!is_array($recordDetails)) {
                            $recordDetails = [];
                        }
                        $serviceItems = is_array($recordDetails['service_items'] ?? null) ? $recordDetails['service_items'] : [];
                        $serviceItemNames = collect($serviceItems)->pluck('name')->filter()->implode(' ');
                        $expenseItems = is_array($recordDetails['expense_items'] ?? null) ? $recordDetails['expense_items'] : [];
                        $expenseItemNames = collect($expenseItems)->pluck('name')->filter()->implode(' ');
                        $searchTokens = [
                            $record->title,
                            $record->type,
                            str_replace('_', ' ', $record->type),
                            $record->description,
                            $record->location,
                            \Carbon\Carbon::parse($record->date)->format('d M Y'),
                            \Carbon\Carbon::parse($record->date)->format('d F Y'),
                            \Carbon\Carbon::parse($record->date)->format('d-m-Y'),
                            $record->odometer ? $record->odometer . ' km ' . number_format($record->odometer) : null,
                            $record->cost ? ((int) $record->cost . ' rp ' . number_format($record->cost, 0, ',', '.')) : null,
                            $recordDetails['service_type'] ?? null,
                            $serviceItemNames ?: null,
                            $expenseItemNames ?: null,
                            $recordDetails['workshop'] ?? null,
                            $recordDetails['driver_name'] ?? null,
                            $recordDetails['customer_name'] ?? null,
                            $recordDetails['payment_method'] ?? null,
                            $recordDetails['category'] ?? null,
                            $recordDetails['income_type'] ?? null,
                            $recordDetails['fuel_type'] ?? null,
                            isset($recordDetails['liters']) ? $recordDetails['liters'] . ' liter' : null,
                        ];
                        $searchKeywords = strtolower(implode(' ', array_filter($searchTokens)));

                        $recordTypeLower = strtolower((string) $record->type);
                        $relatedTypeStr  = (string) ($record->related_type ?? '');
                        if (in_array($recordTypeLower, ['service', 'oil_change'], true) || str_ends_with($relatedTypeStr, 'Maintenance')) {
                            $historyCategoryClass = 'category-service';
                        } elseif ($recordTypeLower === 'income' || str_ends_with($relatedTypeStr, 'Income')) {
                            $historyCategoryClass = 'category-income';
                        } else {
                            $historyCategoryClass = 'category-expense';
                        }
                    @endphp
                    <div class="timeline-item" data-search-text="{{ $searchKeywords }}">
                        <div class="timeline-indicator">
                            @if($index > 0)
                            <div class="timeline-line-top"></div>
                            @endif
                            <div class="timeline-icon {{ strtolower($record->type) }} {{ $historyCategoryClass }}">
                                @switch($record->type)
                                    @case('refueling')
                                        <i class="fas fa-gas-pump"></i>
                                        @break
                                    @case('oil_change')
                                        <i class="fas fa-oil-can"></i>
                                        @break
                                    @case('service')
                                        <i class="fas fa-tools"></i>
                                        @break
                                    @case('income')
                                        <i class="fas fa-wallet"></i>
                                        @break
                                    @case('registration')
                                        <i class="fas fa-file-alt"></i>
                                        @break
                                    @case('labor_cost')
                                        <i class="fas fa-user-tie"></i>
                                        @break
                                    @case('transport_application')
                                        <i class="fas fa-truck"></i>
                                        @break
                                    @case('work')
                                        <i class="fas fa-briefcase"></i>
                                        @break
                                    @case('checklist')
                                        <i class="fas fa-check-square"></i>
                                        @break
                                    @case('wash')
                                        <i class="fas fa-shower"></i>
                                        @break
                                    @case('parking')
                                        <i class="fas fa-parking"></i>
                                        @break
                                    @case('toll')
                                        <i class="fas fa-road"></i>
                                        @break
                                    @case('other')
                                        <i class="fas fa-receipt"></i>
                                        @break
                                    @default
                                        <i class="fas fa-circle"></i>
                                @endswitch
                            </div>
                            @if($index < count($records) - 1)
                            <div class="timeline-line-bottom"></div>
                            @endif
                        </div>

                        <div class="timeline-content">
                            <div class="timeline-header">
                                <div>
                                    @php
                                        $multiItemCount = max(count($serviceItems), count($expenseItems));
                                    @endphp
                                    <h4 class="mb-1">
                                        {{ $record->title ?: ucwords(str_replace('_', ' ', $record->type)) }}
                                        @if($multiItemCount > 1)
                                            <span class="badge bg-primary bg-opacity-10 text-primary ms-1" style="font-size: 11px; font-weight: 600;">+{{ $multiItemCount - 1 }}</span>
                                        @endif
                                    </h4>
                                    <span class="timeline-date">
                                        <i class="far fa-calendar-alt me-1"></i>{{ \Carbon\Carbon::parse($record->date)->format('d M Y') }}
                                        @if(!empty($recordDetails['time']))
                                            <span class="ms-1 text-muted">· {{ $recordDetails['time'] }}</span>
                                        @endif
                                    </span>
                                </div>
                                <div class="timeline-actions d-flex align-items-center gap-1">
                                    @if(auth()->user() && auth()->user()->canEditHistory())
                                    <button type="button" 
                                            class="btn-timeline-edit" 
                                            data-id="{{ $record->id }}"
                                            data-type="{{ $record->type }}"
                                            data-related-type="{{ $record->related_type ?? '' }}"
                                            data-title="{{ $record->title ?: ucwords(str_replace('_', ' ', $record->type)) }}"
                                            data-date="{{ \Carbon\Carbon::parse($record->date)->format('Y-m-d') }}"
                                            data-time="{{ $recordDetails['time'] ?? '' }}"
                                            data-odometer="{{ $record->odometer ?? '' }}"
                                            data-cost="{{ (float) $record->cost }}"
                                            data-location="{{ $record->location ?? '' }}"
                                            data-description="{{ $record->description ?? '' }}"
                                            data-extra="{{ json_encode($recordDetails) }}"
                                            title="Edit Catatan Riwayat">
                                        <i class="fas fa-pencil-alt"></i>
                                        <span>Edit</span>
                                    </button>
                                    @endif
                                    @if(auth()->user() && auth()->user()->canDeleteRecords())
                                    <button type="button" 
                                            class="btn-timeline-delete" 
                                            data-id="{{ $record->id }}"
                                            data-title="{{ $record->title ?: ucwords(str_replace('_', ' ', $record->type)) }}"
                                            data-date="{{ \Carbon\Carbon::parse($record->date)->format('d M Y') }}"
                                            title="Hapus Catatan Riwayat">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                    @endif
                                </div>
                            </div>

                            <div class="timeline-details">
                                @php $details = $recordDetails; @endphp

                                @if(!empty($details['liters']))
                                <div class="detail-item">
                                    <i class="fas fa-tachometer-alt"></i>
                                    <span>{{ $details['liters'] }} Liter @if(!empty($details['fuel_type']))({{ $details['fuel_type'] }})@endif</span>
                                </div>
                                @endif

                                @if($record->odometer)
                                <div class="detail-item">
                                    <i class="fas fa-road"></i>
                                    <span>{{ number_format($record->odometer) }} km</span>
                                </div>
                                @endif

                                @if($record->location)
                                <div class="detail-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>{{ $record->location }}</span>
                                </div>
                                @endif

                                @if(!empty($details['driver_name']))
                                <div class="detail-item">
                                    <i class="fas fa-user"></i>
                                    <span>{{ $details['driver_name'] }}</span>
                                </div>
                                @endif

                                @if(!empty($details['customer_name']))
                                <div class="detail-item">
                                    <i class="fas fa-user-tag"></i>
                                    <span>{{ $details['customer_name'] }}</span>
                                </div>
                                @endif

                                @if(!empty($details['payment_method']))
                                <div class="detail-item">
                                    <i class="fas fa-credit-card"></i>
                                    <span>{{ $details['payment_method'] }}</span>
                                </div>
                                @endif

                                @if($record->description)
                                <div class="detail-item">
                                    <i class="fas fa-comment"></i>
                                    <span>{{ $record->description }}</span>
                                </div>
                                @endif

                                @foreach(['stnk_expiry_date' => 'STNK', 'kir_expiry_date' => 'Uji KIR', 'gps_expiry_date' => 'GPS'] as $expKey => $expDocLabel)
                                    @if(!empty($details[$expKey]))
                                    <div class="detail-item text-primary">
                                        <i class="fas fa-calendar-check"></i>
                                        <span>Berlaku {{ $expDocLabel }} s/d: <strong>{{ \Carbon\Carbon::parse($details[$expKey])->format('d M Y') }}</strong></span>
                                    </div>
                                    @endif
                                @endforeach
                            </div>

                            @if(count($serviceItems) > 0)
                            <div class="service-breakdown-box">
                                <div class="service-breakdown-title">Jenis Servis</div>
                                @foreach($serviceItems as $sItem)
                                <div class="service-breakdown-row">
                                    <span>{{ $sItem['name'] ?? '-' }}</span>
                                    <span class="service-breakdown-price">
                                        @if(isset($sItem['price']) && $sItem['price'] !== null && $sItem['price'] !== '')
                                            Rp {{ number_format((float)$sItem['price'], 0, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                                @endforeach
                            </div>
                            @elseif(!empty($details['service_type']))
                            <div class="service-breakdown-box">
                                <div class="service-breakdown-title">Jenis Servis</div>
                                <div class="service-breakdown-row">
                                    <span>{{ $details['service_type'] }}</span>
                                    <span class="service-breakdown-price">Rp {{ number_format($record->cost, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            @elseif(count($expenseItems) > 0)
                            <div class="service-breakdown-box">
                                <div class="service-breakdown-title">Jenis Pengeluaran</div>
                                @foreach($expenseItems as $eItem)
                                <div class="service-breakdown-row">
                                    <span>{{ $eItem['name'] ?? '-' }}</span>
                                    <span class="service-breakdown-price">
                                        @if(isset($eItem['price']) && $eItem['price'] !== null && $eItem['price'] !== '')
                                            Rp {{ number_format((float)$eItem['price'], 0, ',', '.') }}
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                                @endforeach
                            </div>
                            @elseif(!empty($details['category']))
                            <div class="service-breakdown-box">
                                <div class="service-breakdown-title">Jenis Pengeluaran</div>
                                <div class="service-breakdown-row">
                                    <span>{{ $details['category'] }}</span>
                                    <span class="service-breakdown-price">Rp {{ number_format($record->cost, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            @endif

                            @if(!empty($details['attachment']))
                            @php
                                $attRaw     = ltrim((string) $details['attachment'], '/');
                                $attUrl     = str_starts_with($attRaw, 'http') ? $attRaw : asset('storage/' . $attRaw);
                                $attExt     = strtolower(pathinfo($attRaw, PATHINFO_EXTENSION));
                                $isImageAtt = in_array($attExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                $attTitle   = $record->title ?: ucwords(str_replace('_', ' ', $record->type));
                                $attDateStr = \Carbon\Carbon::parse($record->date)->format('d M Y');
                            @endphp
                            <div class="history-attachment-box">
                                @if($isImageAtt)
                                <img src="{{ $attUrl }}"
                                     alt="Lampiran {{ $attTitle }}"
                                     class="history-attachment-thumb"
                                     data-att-url="{{ $attUrl }}"
                                     data-att-title="{{ $attTitle }} ({{ $attDateStr }})"
                                     onclick="openHistoryAttachmentModal(this)"
                                     title="Klik untuk memperbesar foto">
                                <div class="d-flex flex-column gap-1 flex-grow-1">
                                    <span class="fw-semibold text-dark" style="font-size: 12.5px;">
                                        <i class="fas fa-image text-primary me-1"></i>Lampiran Foto
                                    </span>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1"
                                                style="font-size: 12px;"
                                                data-att-url="{{ $attUrl }}"
                                                data-att-title="{{ $attTitle }} ({{ $attDateStr }})"
                                                onclick="openHistoryAttachmentModal(this)">
                                            <i class="fas fa-search-plus me-1"></i>Lihat Foto
                                        </button>
                                        <a href="{{ $attUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="btn btn-sm btn-light border rounded-pill px-3 py-1"
                                           style="font-size: 12px;">
                                            <i class="fas fa-external-link-alt me-1"></i>Buka Tab Baru
                                        </a>
                                    </div>
                                </div>
                                @else
                                <i class="fas fa-file-alt text-primary" style="font-size: 20px;"></i>
                                <div class="d-flex align-items-center justify-content-between gap-2 flex-grow-1 flex-wrap">
                                    <span class="fw-semibold text-dark" style="font-size: 12.5px;">Lampiran Dokumen ({{ strtoupper($attExt ?: 'FILE') }})</span>
                                    <a href="{{ $attUrl }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1"
                                       style="font-size: 12px;">
                                        <i class="fas fa-paperclip me-1"></i>Lihat Lampiran
                                    </a>
                                </div>
                                @endif
                            </div>
                            @endif

                            <div class="timeline-cost {{ $record->type === 'income' ? 'text-success' : '' }}">
                                {{ $record->type === 'income' ? '+' : '' }}Rp {{ number_format($record->cost, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endforeach
            </div>
            @else
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="empty-message">No transaction history yet</div>
                <div class="empty-hint">Start adding fuel fills, maintenance, or expense records</div>
            </div>
            @endif
        </div>
    </div>
    @else
    <!-- Empty State: No Vehicle Selected -->
    <div class="col-12">
        <div class="section-card">
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-mouse-pointer"></i>
                </div>
                <div class="empty-message">Please select a vehicle to view history</div>
                <div class="empty-hint">Choose a vehicle from the dropdown above</div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Vehicle Selection Modal -->
<div class="modal fade vehicle-modal" id="vehicleSelectModal" tabindex="-1" aria-labelledby="vehicleSelectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="vehicleSelectModalLabel">Vehicle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Search Box -->
                <div class="vehicle-search-box" style="padding: 0 20px;">
                    <div class="position-relative">
                        <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #999; z-index: 1;"></i>
                        <input type="text" id="vehicleSearch" placeholder="Search Vehicle..." class="form-control" style="padding-left: 40px; padding-right: 40px;" autofocus>
                        <button type="button"
                                class="btn btn-sm position-absolute clear-vehicle-search"
                                style="right: 12px; top: 50%; transform: translateY(-50%); padding: 0; width: 24px; height: 24px; border: none; background: transparent; display: none;"
                                onclick="document.getElementById('vehicleSearch').value=''; filterVehicles();">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>

                <!-- Vehicle List -->
                <div class="vehicle-list" id="vehicleList">
                    @foreach($vehicles as $vehicle)
                    <div class="vehicle-item {{ $selectedVehicle && $selectedVehicle->id == $vehicle->id ? 'selected' : '' }}" data-vehicle-id="{{ $vehicle->id }}"
                         data-vehicle-name="{{ strtolower($vehicle->name . ' ' . $vehicle->license_plate) }}"
                         onclick="selectVehicle({{ $vehicle->id }})">
                        <div class="vehicle-brand-logo">
                            @php
                                // Logo path berdasarkan brand
                                $brandLower = strtolower($vehicle->brand ?? 'default');
                                $logoPath = asset('assets/logos/brands/' . $brandLower . '.svg');

                                // Check if logo file exists, fallback to default icon
                                $logoExists = file_exists(public_path('assets/logos/brands/' . $brandLower . '.svg'));
                            @endphp
                            @if($logoExists)
                                <img src="{{ $logoPath }}" alt="{{ $vehicle->brand }}">
                            @else
                                <i class="fas fa-car" style="font-size: 24px; color: #7f8c8d;"></i>
                            @endif
                        </div>
                        <div class="vehicle-info">
                            <div class="vehicle-name">{{ $vehicle->name }}</div>
                            <div class="vehicle-plate">{{ $vehicle->license_plate }}</div>
                        </div>
                        <i class="fas fa-truck vehicle-status-icon"></i>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lightbox Lampiran Riwayat -->
<div class="modal fade" id="historyAttachmentModal" tabindex="-1" aria-labelledby="historyAttachmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 18px 48px rgba(15, 23, 42, 0.25);">
            <div class="modal-header" style="padding: 14px 20px; border-bottom: 1px solid #e2e8f0; background: #ffffff;">
                <h6 class="modal-title fw-bold mb-0 text-dark" id="historyAttachmentModalLabel">
                    <i class="fas fa-image text-primary me-2"></i><span id="historyAttachmentModalTitle">Lampiran Foto</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3" style="background: #0f172a;">
                <img id="historyAttachmentModalImg" src="" alt="Lampiran Foto" class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
            </div>
            <div class="modal-footer justify-content-between" style="padding: 12px 20px; background: #ffffff; border-top: 1px solid #e2e8f0;">
                <a id="historyAttachmentOpenTab" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    <i class="fas fa-external-link-alt me-1"></i>Buka di Tab Baru
                </a>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@if($selectedVehicle)
<!-- Modal Edit History -->
<div class="modal fade" id="editHistoryModal" tabindex="-1" aria-labelledby="editHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 15px 45px rgba(0,0,0,0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 18px 24px; border: none;">
                <div class="d-flex align-items-center gap-2">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-edit" style="font-size: 16px;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="editHistoryModalLabel" style="font-weight: 700; font-size: 18px;">Edit Catatan Riwayat</h5>
                        <small style="opacity: 0.85; font-size: 12px;">{{ $selectedVehicle->name }} ({{ $selectedVehicle->license_plate }})</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editHistoryForm" method="POST" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="id" id="edit_record_id">
                <input type="hidden" name="service_items_json" id="edit_service_items_json">
                <input type="hidden" name="expense_items_json" id="edit_expense_items_json">
                <div class="modal-body" style="padding: 24px; background: #fafbfe; max-height: 75vh; overflow-y: auto;">
                    <div class="row g-3">
                        <!-- Tanggal & Waktu (Drivvo Style) -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="far fa-calendar-alt me-1 text-primary"></i>Tanggal <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="date" id="edit_date" class="form-control" required style="border-radius: 10px; padding: 10px 14px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="far fa-clock me-1 text-primary"></i>Waktu
                            </label>
                            <input type="time" name="time" id="edit_time" class="form-control" style="border-radius: 10px; padding: 10px 14px;">
                        </div>

                        <!-- Odometer & Judul -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-tachometer-alt me-1 text-primary"></i>Odometer (km)
                            </label>
                            <div class="input-group">
                                <input type="number" name="odometer" id="edit_odometer" class="form-control" min="0" placeholder="Contoh: 77300" style="border-radius: 10px 0 0 10px; padding: 10px 14px;">
                                <span class="input-group-text" style="border-radius: 0 10px 10px 0; background: #f0f2f5;">km</span>
                            </div>
                            <small class="text-muted" style="font-size: 11.5px;">Odometer terakhir kendaraan: <strong>{{ number_format($selectedVehicle->getLatestOdometer(), 0, ',', '.') }} km</strong></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-heading me-1 text-primary"></i>Judul Transaksi
                            </label>
                            <input type="text" name="title" id="edit_title" class="form-control" placeholder="Otomatis dari jenis transaksi / isi manual" style="border-radius: 10px; padding: 10px 14px;">
                        </div>

                        <!-- Extra: Service Fields (Drivvo Style Multi-Item + Individual Prices) -->
                        <div id="serviceExtraSection" class="col-12" style="display: none;">
                            <div style="background: #f0f7ff; border: 1px solid #dbeafe; border-radius: 12px; padding: 16px;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0" style="color: #2563eb; font-size: 14px;">
                                        <i class="fas fa-wrench me-1"></i> Rincian Jenis Servis
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddServiceItem" style="border-radius: 8px; font-weight: 600;">
                                        <i class="fas fa-plus me-1"></i> Tambah Jenis Servis
                                    </button>
                                </div>

                                <div id="editServiceItemsList" class="mt-2">
                                    <!-- Dynamic service rows rendered by JS -->
                                </div>

                                <div class="service-total-bar">
                                    <span class="text-muted fw-semibold">Total Biaya Servis</span>
                                    <span class="fw-bold text-primary" id="editServiceTotalDisplay" style="font-size: 16px;">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <!-- Extra: Fuel Fields -->
                        <div id="fuelExtraSection" class="col-12" style="display: none;">
                            <div style="background: #fff8eb; border: 1px solid #ffe8cc; border-radius: 12px; padding: 16px;">
                                <h6 class="fw-bold mb-3" style="color: #d97706; font-size: 14px;">
                                    <i class="fas fa-gas-pump me-1"></i> Rincian Pengisian BBM
                                </h6>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 12px;">Jenis BBM</label>
                                        <input type="text" name="fuel_type" id="edit_fuel_type" class="form-control form-control-sm" placeholder="Pertamax, Solar, dll" style="border-radius: 8px;">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 12px;">Jumlah Liter</label>
                                        <input type="number" step="0.01" name="liters" id="edit_liters" class="form-control form-control-sm" placeholder="0.00" style="border-radius: 8px;">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 12px;">Harga per Liter (Rp)</label>
                                        <input type="number" step="any" name="price_per_liter" id="edit_price_per_liter" class="form-control form-control-sm" placeholder="0" style="border-radius: 8px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if(auth()->user()->canViewFinancials())
                        <!-- Extra: Income Type & Customer -->
                        <div id="incomeExtraSection" class="col-12" style="display: none;">
                            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 12px; padding: 16px;">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold mb-1" style="font-size: 13px; color: #059669;">
                                            <i class="fas fa-wallet me-1"></i> Jenis Pendapatan
                                        </label>
                                        <select name="income_type" id="edit_income_type" class="form-select form-select-sm" style="border-radius: 8px;">
                                            <option value="">-- Pilih Jenis Pendapatan --</option>
                                            @foreach($incomeTypes ?? [] as $it)
                                                <option value="{{ $it->name }}">{{ $it->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold mb-1" style="font-size: 13px; color: #059669;">
                                            <i class="fas fa-user-tag me-1"></i> Pelanggan
                                        </label>
                                        <select name="customer_id" id="edit_income_customer_id" data-searchable data-search-placeholder="Cari nama pelanggan..." class="form-select form-select-sm" style="border-radius: 8px;">
                                            <option value="">-- Pilih Pelanggan (Opsional) --</option>
                                            @foreach($customers ?? [] as $cust)
                                                <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Extra: Expense Type (Multi-Item + Expiry Fields) -->
                        <div id="expenseExtraSection" class="col-12" style="display: none;">
                            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 16px;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0" style="color: #dc2626; font-size: 14px;">
                                        <i class="fas fa-receipt me-1"></i> Rincian Jenis Pengeluaran
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="btnAddExpenseItem" style="border-radius: 8px; font-weight: 600;">
                                        <i class="fas fa-plus me-1"></i> Tambah Jenis
                                    </button>
                                </div>

                                <input type="hidden" name="expense_type" id="edit_expense_type">
                                <div id="editExpenseItemsList" class="mt-2"></div>

                                <div class="service-total-bar">
                                    <span class="text-muted fw-semibold">Total Biaya Pengeluaran</span>
                                    <span class="fw-bold text-danger" id="editExpenseTotalDisplay" style="font-size: 16px;">Rp 0</span>
                                </div>

                                <!-- Expiry date fields for STNK / KIR / GPS renewal -->
                                <div id="edit_stnk_expiry_group" class="mt-3" style="display: none;">
                                    <label class="form-label fw-semibold mb-1" style="font-size: 12.5px; color: #b91c1c;">
                                        <i class="fas fa-calendar-check me-1"></i> Masa Berlaku STNK Selanjutnya
                                    </label>
                                    <input type="date" name="stnk_expiry_date" id="edit_stnk_expiry_date" class="form-control form-control-sm" style="border-radius: 8px;">
                                    <small class="text-muted" style="font-size: 11px;">Mengubah tanggal ini juga akan memperbarui masa berlaku STNK kendaraan.</small>
                                </div>
                                <div id="edit_kir_expiry_group" class="mt-3" style="display: none;">
                                    <label class="form-label fw-semibold mb-1" style="font-size: 12.5px; color: #b91c1c;">
                                        <i class="fas fa-calendar-check me-1"></i> Masa Berlaku KIR Selanjutnya
                                    </label>
                                    <input type="date" name="kir_expiry_date" id="edit_kir_expiry_date" class="form-control form-control-sm" style="border-radius: 8px;">
                                    <small class="text-muted" style="font-size: 11px;">Mengubah tanggal ini juga akan memperbarui masa berlaku Uji KIR kendaraan.</small>
                                </div>
                                <div id="edit_gps_expiry_group" class="mt-3" style="display: none;">
                                    <label class="form-label fw-semibold mb-1" style="font-size: 12.5px; color: #b91c1c;">
                                        <i class="fas fa-calendar-check me-1"></i> Masa Berlaku GPS Selanjutnya
                                    </label>
                                    <input type="date" name="gps_expiry_date" id="edit_gps_expiry_date" class="form-control form-control-sm" style="border-radius: 8px;">
                                    <small class="text-muted" style="font-size: 11px;">Mengubah tanggal ini juga akan memperbarui masa berlaku GPS kendaraan.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Total Biaya & Tempat -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;" id="label_cost">
                                <i class="fas fa-money-bill-wave me-1 text-primary"></i>Total Biaya (Rp) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text" style="border-radius: 10px 0 0 10px; background: #f0f2f5; font-weight: 600;">Rp</span>
                                <input type="number" step="any" name="cost" id="edit_cost" class="form-control" required min="0" placeholder="0" style="border-radius: 0 10px 10px 0; padding: 10px 14px;">
                            </div>
                        </div>
                        <div class="col-md-6" id="locationWrapper">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;" id="label_location">
                                <i class="fas fa-map-marker-alt me-1 text-primary"></i>Tempat / Lokasi
                            </label>
                            <select id="edit_location_select" class="form-select" style="border-radius: 10px; padding: 10px 38px 10px 14px;">
                                <option value="">-- Pilih Tempat --</option>
                                @foreach($places ?? [] as $pl)
                                    <option value="{{ $pl->name }}">{{ $pl->name }}</option>
                                @endforeach
                                <option value="__custom__">+ Ketik Nama Tempat Manual...</option>
                            </select>
                            <input type="text" id="edit_location_manual" class="form-control mt-2" placeholder="Ketik nama tempat / bengkel..." style="display: none; border-radius: 10px; padding: 10px 14px;">
                            <input type="hidden" name="location" id="edit_location">
                        </div>

                        <!-- Pengemudi / Penanggung Jawab & Metode Pembayaran -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-user me-1 text-primary"></i>Pengemudi / Penanggung Jawab
                            </label>
                            <select name="user_id" id="edit_user_id" class="form-select" style="border-radius: 10px; padding: 10px 38px 10px 14px;">
                                <option value="">-- Pilih Pengemudi / Pengguna --</option>
                                @foreach($users ?? [] as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} @if($u->user_type)({{ $u->user_type }})@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6" id="paymentMethodWrapper">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-credit-card me-1 text-primary"></i>Metode Pembayaran
                            </label>
                            <select name="payment_method" id="edit_payment_method" class="form-select" style="border-radius: 10px; padding: 10px 38px 10px 14px;">
                                <option value="">-- Pilih Metode Pembayaran --</option>
                                @foreach($paymentMethods ?? [] as $pm)
                                    <option value="{{ $pm->name }}">{{ $pm->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Catatan / Deskripsi -->
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-sticky-note me-1 text-primary"></i>Catatan / Deskripsi
                            </label>
                            <textarea name="description" id="edit_description" class="form-control" rows="2" placeholder="Catatan tambahan (opsional)..." style="border-radius: 10px;"></textarea>
                        </div>

                        <!-- Lampiran Foto / Dokumen -->
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size: 13px; color: #2c3e50;">
                                <i class="fas fa-paperclip me-1 text-primary"></i>Lampiran (Foto / Bukti)
                            </label>
                            <div id="edit_attachment_preview_wrap" class="d-none mb-2 p-2 bg-white border rounded-3">
                                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <img id="edit_attachment_img" src="" alt="Preview lampiran" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; display: none;">
                                        <a id="edit_attachment_link" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="fas fa-external-link-alt me-1"></i>Lihat Lampiran Saat Ini
                                        </a>
                                    </div>
                                    <div class="form-check m-0">
                                        <input class="form-check-input" type="checkbox" value="1" id="edit_remove_attachment" name="remove_attachment">
                                        <label class="form-check-label text-danger small" for="edit_remove_attachment">
                                            Hapus lampiran
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <input type="file" name="attachment" id="edit_attachment" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx" style="border-radius: 10px;">
                            <small class="text-muted" style="font-size: 11.5px;">Opsional: unggah file baru (JPG, PNG, PDF, DOC maks. 5MB) untuk menambah/mengganti lampiran.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 16px 24px; border-top: 1px solid #eef0f5; background: white;">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                    <button type="submit" class="btn btn-primary px-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 10px; font-weight: 600;">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Delete History -->
<div class="modal fade" id="deleteHistoryModal" tabindex="-1" aria-labelledby="deleteHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 15px 45px rgba(0,0,0,0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 18px 24px; border: none;">
                <h5 class="modal-title mb-0" id="deleteHistoryModalLabel" style="font-weight: 700; font-size: 18px;">
                    <i class="fas fa-trash-alt me-2"></i> Konfirmasi Hapus Riwayat
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="deleteHistoryForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body text-center" style="padding: 30px 24px;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; background: #fee2e2; color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 24px; margin: 0 auto 16px;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h5 style="color: #1f2937; font-weight: 600; margin-bottom: 8px;">Hapus Catatan Ini?</h5>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 0;">
                        Apakah Anda yakin ingin menghapus catatan <strong id="delete_record_title" style="color:#1f2937;"></strong> (<span id="delete_record_date"></span>)? Data yang dihapus tidak dapat dikembalikan.
                    </p>
                </div>
                <div class="modal-footer justify-content-center" style="padding: 16px 24px; border: none; background: #f9fafb;">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal" style="border-radius: 10px;">Batal</button>
                    <button type="submit" class="btn btn-danger px-4" style="border-radius: 10px; font-weight: 600;">
                        <i class="fas fa-trash-alt me-1"></i> Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
// Vehicle Search Filter
function filterVehicles() {
    const vehicleSearchInput = document.getElementById('vehicleSearch');
    const clearBtn = document.querySelector('.clear-vehicle-search');

    if (!vehicleSearchInput) return;

    const searchTerm = vehicleSearchInput.value.toLowerCase();
    const vehicleItems = document.querySelectorAll('.vehicle-item');

    // Show/hide clear button
    if (clearBtn) {
        clearBtn.style.display = searchTerm ? 'block' : 'none';
    }

    vehicleItems.forEach(item => {
        const vehicleName = item.getAttribute('data-vehicle-name');
        if (vehicleName.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const vehicleSearchInput = document.getElementById('vehicleSearch');

    // Add live search event listener
    if (vehicleSearchInput) {
        vehicleSearchInput.addEventListener('input', filterVehicles);
    }

    // Auto-focus when modal opens
    const vehicleModal = document.getElementById('vehicleSelectModal');
    if (vehicleModal) {
        vehicleModal.addEventListener('shown.bs.modal', function() {
            const searchInput = document.getElementById('vehicleSearch');
            if (searchInput) {
                searchInput.focus();
            }
        });
    }

    // Auto calculate fuel cost when liters or price_per_liter change
    const litersInput = document.getElementById('edit_liters');
    const priceInput = document.getElementById('edit_price_per_liter');
    const costInput = document.getElementById('edit_cost');

    function calcFuelCost() {
        const l = parseFloat(litersInput.value) || 0;
        const p = parseFloat(priceInput.value) || 0;
        if (l > 0 && p > 0) {
            costInput.value = Math.round(l * p);
        }
    }
    if (litersInput && priceInput) {
        litersInput.addEventListener('input', calcFuelCost);
        priceInput.addEventListener('input', calcFuelCost);
    }

    // Master service & expense types for unified itemized breakdown editors
    const masterServiceTypes = @json($serviceTypes ?? []);
    const masterExpenseTypes = @json($expenseTypes ?? []);

    function createBreakdownEditor(cfg) {
        let items = [];
        const listEl       = document.getElementById(cfg.listElId);
        const hiddenJson   = document.getElementById(cfg.hiddenJsonId);
        const totalDisplay = document.getElementById(cfg.totalDisplayId);
        const sectionEl    = document.getElementById(cfg.sectionId);
        const costInput    = document.getElementById(cfg.costInputId || 'edit_cost');

        function sync() {
            if (!listEl) return;
            let total = 0;
            let hasAnyPrice = false;
            items.forEach(item => {
                const p = parseFloat(item.price);
                if (!isNaN(p) && p >= 0 && item.price !== '' && item.price !== null) {
                    total += p;
                    hasAnyPrice = true;
                }
            });

            if (totalDisplay) {
                totalDisplay.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
            }
            if (hasAnyPrice && costInput && sectionEl && sectionEl.style.display !== 'none') {
                costInput.value = Math.round(total);
            }
            if (hiddenJson) {
                hiddenJson.value = JSON.stringify(items);
            }
            if (typeof cfg.onChange === 'function') {
                cfg.onChange(items);
            }
        }

        function render() {
            if (!listEl) return;
            listEl.innerHTML = '';

            if (items.length === 0) {
                items.push({ name: '', price: '' });
            }

            items.forEach((item, idx) => {
                const row = document.createElement('div');
                row.className = 'edit-service-item-row';

                const nameCol = document.createElement('div');
                nameCol.className = 'service-name-col';

                const select = document.createElement('select');
                select.className = 'form-select form-select-sm';
                select.style.borderRadius = '8px';

                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = cfg.emptyOptionText;
                select.appendChild(emptyOpt);

                let matchedMaster = false;
                cfg.masterTypes.forEach(mt => {
                    const opt = document.createElement('option');
                    opt.value = mt.name;
                    opt.textContent = mt.name;
                    opt.dataset.price = mt.price || '';
                    if (item.name && mt.name.toLowerCase() === item.name.toLowerCase()) {
                        opt.selected = true;
                        matchedMaster = true;
                    }
                    select.appendChild(opt);
                });

                const customOpt = document.createElement('option');
                customOpt.value = '__custom__';
                customOpt.textContent = cfg.manualOptionText;
                if (item.name && !matchedMaster) {
                    customOpt.selected = true;
                }
                select.appendChild(customOpt);

                const customInput = document.createElement('input');
                customInput.type = 'text';
                customInput.className = 'form-control form-control-sm mt-1';
                customInput.placeholder = cfg.manualPlaceholder;
                customInput.style.borderRadius = '8px';
                customInput.value = (!matchedMaster && item.name) ? item.name : '';
                customInput.style.display = (item.name && !matchedMaster) ? 'block' : 'none';

                select.addEventListener('change', function() {
                    if (this.value === '__custom__') {
                        customInput.style.display = 'block';
                        customInput.focus();
                        items[idx].name = customInput.value.trim();
                    } else {
                        customInput.style.display = 'none';
                        items[idx].name = this.value;
                        const selectedOption = this.options[this.selectedIndex];
                        const refPrice = selectedOption ? selectedOption.dataset.price : '';
                        if ((items[idx].price === '' || items[idx].price === null) && refPrice) {
                            items[idx].price = refPrice;
                            priceInput.value = refPrice;
                        }
                    }
                    sync();
                });

                customInput.addEventListener('input', function() {
                    items[idx].name = this.value;
                    sync();
                });

                nameCol.appendChild(select);
                nameCol.appendChild(customInput);

                const priceCol = document.createElement('div');
                priceCol.className = 'service-price-col input-group input-group-sm';

                const rpSpan = document.createElement('span');
                rpSpan.className = 'input-group-text';
                rpSpan.textContent = 'Rp';

                const priceInput = document.createElement('input');
                priceInput.type = 'number';
                priceInput.step = 'any';
                priceInput.min = '0';
                priceInput.className = 'form-control';
                priceInput.placeholder = '0';
                priceInput.value = (item.price !== null && item.price !== undefined) ? item.price : '';
                priceInput.addEventListener('input', function() {
                    items[idx].price = this.value;
                    sync();
                });

                priceCol.appendChild(rpSpan);
                priceCol.appendChild(priceInput);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn-remove-service-row';
                removeBtn.title = 'Hapus item';
                removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                removeBtn.addEventListener('click', function() {
                    items.splice(idx, 1);
                    render();
                    sync();
                });

                row.appendChild(nameCol);
                row.appendChild(priceCol);
                row.appendChild(removeBtn);
                listEl.appendChild(row);
            });

            sync();
        }

        return {
            setItems(nextItems) {
                items = Array.isArray(nextItems) ? nextItems : [];
                render();
            },
            addBlankRow() {
                items.push({ name: '', price: '' });
                render();
            }
        };
    }

    let currentEditExpenseExtra = {};

    const serviceEditor = createBreakdownEditor({
        listElId: 'editServiceItemsList',
        hiddenJsonId: 'edit_service_items_json',
        totalDisplayId: 'editServiceTotalDisplay',
        sectionId: 'serviceExtraSection',
        masterTypes: masterServiceTypes,
        emptyOptionText: '-- Pilih Jenis Servis --',
        manualOptionText: '+ Ketik Nama Servis Manual...',
        manualPlaceholder: 'Nama servis...',
    });

    const expenseEditor = createBreakdownEditor({
        listElId: 'editExpenseItemsList',
        hiddenJsonId: 'edit_expense_items_json',
        totalDisplayId: 'editExpenseTotalDisplay',
        sectionId: 'expenseExtraSection',
        masterTypes: masterExpenseTypes,
        emptyOptionText: '-- Pilih Jenis Pengeluaran --',
        manualOptionText: '+ Ketik Jenis Pengeluaran Manual...',
        manualPlaceholder: 'Jenis pengeluaran...',
        onChange(items) {
            const names     = items.map(i => (i.name || '').trim()).filter(Boolean);
            const joined    = names.join(', ');
            const firstName = names[0] || '';
            const expHidden = document.getElementById('edit_expense_type');
            const titleEl   = document.getElementById('edit_title');
            if (expHidden) {
                const prevFirst = expHidden.dataset.prevVal || '';
                expHidden.value = joined;
                if (titleEl && firstName) {
                    if (!titleEl.value.trim() || titleEl.value.trim().toLowerCase() === prevFirst.toLowerCase()) {
                        titleEl.value = firstName;
                    }
                    expHidden.dataset.prevVal = firstName;
                }
            }
            syncEditExpenseExpiryVisibility(joined, currentEditExpenseExtra);
        }
    });

    document.getElementById('btnAddServiceItem')?.addEventListener('click', function() {
        serviceEditor.addBlankRow();
    });

    document.getElementById('btnAddExpenseItem')?.addEventListener('click', function() {
        expenseEditor.addBlankRow();
    });

    // Location Select <-> Manual sync
    const locSelect = document.getElementById('edit_location_select');
    const locManual = document.getElementById('edit_location_manual');
    const locHidden = document.getElementById('edit_location');

    function setModalLocationValue(val) {
        if (!locSelect || !locManual || !locHidden) return;
        const cleanVal = (val || '').trim();
        locHidden.value = cleanVal;

        if (!cleanVal) {
            locSelect.value = '';
            locManual.style.display = 'none';
            locManual.value = '';
            return;
        }

        let found = false;
        Array.from(locSelect.options).forEach(opt => {
            if (opt.value && opt.value !== '__custom__' && opt.value.toLowerCase() === cleanVal.toLowerCase()) {
                locSelect.value = opt.value;
                found = true;
            }
        });

        if (found) {
            locManual.style.display = 'none';
            locManual.value = '';
        } else {
            locSelect.value = '__custom__';
            locManual.style.display = 'block';
            locManual.value = cleanVal;
        }
    }

    if (locSelect && locManual && locHidden) {
        locSelect.addEventListener('change', function() {
            if (this.value === '__custom__') {
                locManual.style.display = 'block';
                locManual.focus();
                locHidden.value = locManual.value.trim();
            } else {
                locManual.style.display = 'none';
                locHidden.value = this.value;
            }
        });
        locManual.addEventListener('input', function() {
            locHidden.value = this.value.trim();
        });
    }

    // Bind Edit Button Clicks
    document.querySelectorAll('.btn-timeline-edit').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const id          = this.getAttribute('data-id');
            const type        = this.getAttribute('data-type');
            const relatedType = this.getAttribute('data-related-type') || '';
            const title       = this.getAttribute('data-title');
            const date        = this.getAttribute('data-date');
            const time        = this.getAttribute('data-time');
            const odometer    = this.getAttribute('data-odometer');
            const cost        = this.getAttribute('data-cost');
            const location    = this.getAttribute('data-location');
            const description = this.getAttribute('data-description');
            let extra = {};
            try {
                extra = JSON.parse(this.getAttribute('data-extra')) || {};
            } catch(err) {
                extra = {};
            }

            // Set Form Action
            const form = document.getElementById('editHistoryForm');
            form.action = '{{ url("history") }}/' + id;

            // Fill Common Form Inputs
            document.getElementById('edit_record_id').value = id;
            document.getElementById('edit_title').value = title || '';

            const dateInput = document.getElementById('edit_date');
            dateInput.value = date || '';
            if (dateInput._flatpickr) {
                dateInput._flatpickr.setDate(date, true);
            }

            document.getElementById('edit_time').value = time || extra.time || '';
            document.getElementById('edit_odometer').value = odometer || '';
            document.getElementById('edit_cost').value = cost || '';
            document.getElementById('edit_description').value = description || '';

            // Preview / Reset Attachment Field
            const attWrap = document.getElementById('edit_attachment_preview_wrap');
            const attImg  = document.getElementById('edit_attachment_img');
            const attLink = document.getElementById('edit_attachment_link');
            const attFile = document.getElementById('edit_attachment');
            const attRem  = document.getElementById('edit_remove_attachment');
            if (attFile) attFile.value = '';
            if (attRem)  attRem.checked = false;
            if (attWrap) {
                const rawAtt = (extra.attachment || '').toString().replace(/^\/+/, '');
                if (rawAtt) {
                    const attUrl = rawAtt.startsWith('http') ? rawAtt : '{{ asset("storage") }}/' + rawAtt;
                    const ext = rawAtt.split('.').pop().toLowerCase();
                    const isImg = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
                    if (attLink) attLink.href = attUrl;
                    if (attImg) {
                        attImg.src = isImg ? attUrl : '';
                        attImg.style.display = isImg ? 'block' : 'none';
                    }
                    attWrap.classList.remove('d-none');
                } else {
                    attWrap.classList.add('d-none');
                }
            }

            // Set Location (Place)
            setModalLocationValue(location || extra.workshop || '');

            // Set Driver / User
            const userSelect = document.getElementById('edit_user_id');
            if (userSelect) {
                userSelect.value = extra.user_id || '';
            }

            // Set Payment Method (preserve custom option if missing from master list)
            const pmSelect = document.getElementById('edit_payment_method');
            if (pmSelect) {
                const pmVal = (extra.payment_method || '').trim();
                if (pmVal) {
                    let matchedPm = Array.from(pmSelect.options).find(o => o.value.toLowerCase() === pmVal.toLowerCase());
                    if (!matchedPm) {
                        const tmpOpt = document.createElement('option');
                        tmpOpt.value = pmVal;
                        tmpOpt.textContent = pmVal;
                        pmSelect.appendChild(tmpOpt);
                        matchedPm = tmpOpt;
                    }
                    pmSelect.value = matchedPm.value;
                } else {
                    pmSelect.value = '';
                }
            }

            // Toggle Type-Specific Sections
            const fuelSection    = document.getElementById('fuelExtraSection');
            const serviceSection = document.getElementById('serviceExtraSection');
            const incomeSection  = document.getElementById('incomeExtraSection');
            const expenseSection = document.getElementById('expenseExtraSection');
            const locWrapper     = document.getElementById('locationWrapper');
            const pmWrapper      = document.getElementById('paymentMethodWrapper');
            const labelCost      = document.getElementById('label_cost');
            const labelLocation  = document.getElementById('label_location');

            fuelSection.style.display    = 'none';
            serviceSection.style.display = 'none';
            incomeSection.style.display  = 'none';
            expenseSection.style.display = 'none';
            document.getElementById('edit_service_items_json').value = '';
            document.getElementById('edit_expense_items_json').value = '';

            if (type === 'refueling') {
                fuelSection.style.display = 'block';
                locWrapper.style.display  = 'block';
                pmWrapper.style.display   = 'block';
                document.getElementById('edit_fuel_type').value = extra.fuel_type || '';
                document.getElementById('edit_liters').value = extra.liters || '';
                document.getElementById('edit_price_per_liter').value = extra.price_per_liter || '';
                labelLocation.innerHTML = '<i class="fas fa-gas-pump me-1 text-primary"></i>Nama SPBU / Tempat';
                labelCost.innerHTML     = '<i class="fas fa-money-bill-wave me-1 text-primary"></i>Total Biaya (Rp) <span class="text-danger">*</span>';
            } else if (type === 'service' || type === 'oil_change' || relatedType.endsWith('Maintenance')) {
                serviceSection.style.display = 'block';
                locWrapper.style.display     = 'block';
                pmWrapper.style.display      = 'block';
                labelLocation.innerHTML = '<i class="fas fa-map-marker-alt me-1 text-primary"></i>Tempat / Bengkel';
                labelCost.innerHTML     = '<i class="fas fa-money-bill-wave me-1 text-primary"></i>Total Biaya (Rp) <span class="text-danger">*</span>';

                // Populate itemized services
                let nextSvc = [];
                if (Array.isArray(extra.service_items) && extra.service_items.length > 0) {
                    nextSvc = extra.service_items.map(s => ({
                        name: s.name || '',
                        price: (s.price !== null && s.price !== undefined) ? s.price : ''
                    }));
                } else if (extra.service_type) {
                    const parts = extra.service_type.split(',').map(p => p.trim()).filter(Boolean);
                    nextSvc = parts.map(p => ({
                        name: p,
                        price: (parts.length === 1 && cost) ? cost : ''
                    }));
                }
                serviceEditor.setItems(nextSvc);
            } else if (type === 'income' || relatedType.endsWith('Income')) {
                incomeSection.style.display = 'block';
                locWrapper.style.display    = 'none';
                pmWrapper.style.display     = 'block';
                labelCost.innerHTML = '<i class="fas fa-money-bill-wave me-1 text-success"></i>Nilai Pendapatan (Rp) <span class="text-danger">*</span>';

                const incSelect = document.getElementById('edit_income_type');
                const incVal = (extra.income_type || title || '').trim();
                if (incSelect) {
                    if (incVal && !Array.from(incSelect.options).some(o => o.value.toLowerCase() === incVal.toLowerCase())) {
                        const opt = document.createElement('option');
                        opt.value = incVal;
                        opt.textContent = incVal;
                        incSelect.appendChild(opt);
                    }
                    const matched = Array.from(incSelect.options).find(o => o.value.toLowerCase() === incVal.toLowerCase());
                    incSelect.value = matched ? matched.value : '';
                    incSelect.dataset.prevVal = incSelect.value;
                }

                const incCustSelect = document.getElementById('edit_income_customer_id');
                if (incCustSelect) {
                    incCustSelect.value = extra.customer_id ? String(extra.customer_id) : '';
                }
            } else {
                expenseSection.style.display = 'block';
                locWrapper.style.display     = 'block';
                pmWrapper.style.display      = 'block';
                labelLocation.innerHTML = '<i class="fas fa-map-marker-alt me-1 text-primary"></i>Tempat / Lokasi';
                labelCost.innerHTML     = '<i class="fas fa-money-bill-wave me-1 text-primary"></i>Total Biaya (Rp) <span class="text-danger">*</span>';

                currentEditExpenseExtra = extra || {};
                const expHidden = document.getElementById('edit_expense_type');
                const expVal = (extra.category || '').trim();
                if (expHidden) {
                    expHidden.value = expVal;
                    expHidden.dataset.prevVal = expVal;
                }

                const setExpiryInput = (id, val) => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    el.value = val || '';
                    if (el._flatpickr) {
                        if (val) {
                            el._flatpickr.setDate(val, false);
                        } else {
                            el._flatpickr.clear();
                        }
                    }
                };
                setExpiryInput('edit_stnk_expiry_date', extra.stnk_expiry_date || '');
                setExpiryInput('edit_kir_expiry_date', extra.kir_expiry_date || '');
                setExpiryInput('edit_gps_expiry_date', extra.gps_expiry_date || '');

                let nextExp = [];
                if (Array.isArray(extra.expense_items) && extra.expense_items.length > 0) {
                    nextExp = extra.expense_items.map(s => ({
                        name: s.name || '',
                        price: (s.price !== null && s.price !== undefined) ? s.price : ''
                    }));
                } else if (expVal) {
                    const parts = expVal.split(',').map(p => p.trim()).filter(Boolean);
                    nextExp = parts.map(p => ({
                        name: p,
                        price: (parts.length === 1 && cost) ? cost : ''
                    }));
                }
                if (expHidden) {
                    const firstInitName = (nextExp[0] && nextExp[0].name) ? nextExp[0].name : (expVal.split(',')[0] || '').trim();
                    expHidden.dataset.prevVal = firstInitName;
                }
                expenseEditor.setItems(nextExp);
            }

            const editModal = new bootstrap.Modal(document.getElementById('editHistoryModal'));
            editModal.show();
        });
    });

    function syncEditExpenseExpiryVisibility(categoryName, extraObj) {
        const lower = (categoryName || '').toLowerCase();
        const stnkGrp = document.getElementById('edit_stnk_expiry_group');
        const kirGrp  = document.getElementById('edit_kir_expiry_group');
        const gpsGrp  = document.getElementById('edit_gps_expiry_group');
        if (stnkGrp) stnkGrp.style.display = (lower.includes('stnk') || !!(extraObj && extraObj.stnk_expiry_date)) ? 'block' : 'none';
        if (kirGrp)  kirGrp.style.display  = (lower.includes('kir')  || !!(extraObj && extraObj.kir_expiry_date))  ? 'block' : 'none';
        if (gpsGrp)  gpsGrp.style.display  = (lower.includes('gps')  || !!(extraObj && extraObj.gps_expiry_date))  ? 'block' : 'none';
    }

    document.getElementById('edit_income_type')?.addEventListener('change', function () {
        const titleEl = document.getElementById('edit_title');
        if (titleEl && this.value) {
            const prev = this.dataset.prevVal || '';
            if (!titleEl.value.trim() || titleEl.value.trim().toLowerCase() === prev.toLowerCase()) {
                titleEl.value = this.value;
            }
            this.dataset.prevVal = this.value;
        }
    });

    // Bind Delete Button Clicks
    document.querySelectorAll('.btn-timeline-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const id = this.getAttribute('data-id');
            const title = this.getAttribute('data-title');
            const date = this.getAttribute('data-date');

            const form = document.getElementById('deleteHistoryForm');
            form.action = '{{ url("history") }}/' + id;

            document.getElementById('delete_record_title').innerText = title;
            document.getElementById('delete_record_date').innerText = date;

            const deleteModal = new bootstrap.Modal(document.getElementById('deleteHistoryModal'));
            deleteModal.show();
        });
    });
});

// Select Vehicle Function
function selectVehicle(vehicleId) {
    window.location.href = '{{ route("history.index") }}?vehicle_id=' + vehicleId;
}

document.addEventListener('DOMContentLoaded', function () {
    window.initPeriodFilterModal?.({
        modalId: 'historyPeriodModal',
        todayStr: @json(date('Y-m-d')),
        monthStartStr: @json(date('Y-m-01')),
        getState: () => ({
            period: document.getElementById('historyPeriodInput')?.value || 'last_month',
            start: document.getElementById('historyPeriodStartHidden')?.value || '',
            end: document.getElementById('historyPeriodEndHidden')?.value || '',
        }),
        onApply: ({ period, start, end }) => {
            const form = document.getElementById('periodForm');
            if (!form) return;
            document.getElementById('historyPeriodInput').value = period;
            document.getElementById('historyPeriodStartHidden').value = period === 'custom' ? start : '';
            document.getElementById('historyPeriodEndHidden').value = period === 'custom' ? end : '';
            form.submit();
        }
    });
});

// History Item Live Search (Instant Filter without reload)
const historyItemSearch = document.getElementById('historyItemSearch');
const clearHistorySearchBtn = document.getElementById('clearHistoryItemSearch');
const historyNotice = document.getElementById('historySearchNotice');
const historyEmpty = document.getElementById('historySearchEmpty');
const historyTimelineContainer = document.getElementById('historyTimelineContainer');

if (historyItemSearch) {
    historyItemSearch.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        const words = query ? query.split(/\s+/).filter(Boolean) : [];
        let totalMatches = 0;

        if (clearHistorySearchBtn) {
            clearHistorySearchBtn.style.display = query ? 'flex' : 'none';
        }

        const months = document.querySelectorAll('.timeline-month');
        months.forEach(function(month) {
            const items = month.querySelectorAll('.timeline-item');
            let monthMatches = 0;

            items.forEach(function(item) {
                const searchText = item.getAttribute('data-search-text') || item.innerText.toLowerCase();
                const matches = words.length === 0 || words.every(word => searchText.includes(word));

                if (matches) {
                    item.style.display = 'flex';
                    monthMatches++;
                    totalMatches++;
                } else {
                    item.style.display = 'none';
                }
            });

            if (words.length === 0 || monthMatches > 0) {
                month.style.display = 'block';
            } else {
                month.style.display = 'none';
            }
        });

        // Handle notices & empty states
        if (words.length > 0) {
            if (totalMatches > 0) {
                if (historyNotice) {
                    historyNotice.classList.remove('d-none');
                    historyNotice.classList.add('d-flex');
                    const countEl = document.getElementById('historyMatchCount');
                    const queryEl = document.getElementById('historyMatchQuery');
                    if (countEl) countEl.textContent = totalMatches;
                    if (queryEl) queryEl.textContent = query;
                }
                if (historyEmpty) historyEmpty.style.display = 'none';
                if (historyTimelineContainer) historyTimelineContainer.style.display = 'block';
            } else {
                if (historyNotice) {
                    historyNotice.classList.remove('d-flex');
                    historyNotice.classList.add('d-none');
                }
                if (historyEmpty) {
                    historyEmpty.style.display = 'block';
                    const keywordEl = document.getElementById('historySearchKeyword');
                    if (keywordEl) keywordEl.textContent = query;
                }
                if (historyTimelineContainer) historyTimelineContainer.style.display = 'none';
            }
        } else {
            if (historyNotice) {
                historyNotice.classList.remove('d-flex');
                historyNotice.classList.add('d-none');
            }
            if (historyEmpty) historyEmpty.style.display = 'none';
            if (historyTimelineContainer) historyTimelineContainer.style.display = 'block';
        }
    });

    historyItemSearch.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && this.value) {
            this.value = '';
            this.dispatchEvent(new Event('input'));
        }
    });

    if (clearHistorySearchBtn) {
        clearHistorySearchBtn.addEventListener('click', function() {
            historyItemSearch.value = '';
            historyItemSearch.dispatchEvent(new Event('input'));
            historyItemSearch.focus();
        });
    }
}

window.openHistoryAttachmentModal = function(el) {
    const url = el?.getAttribute('data-att-url');
    const title = el?.getAttribute('data-att-title') || 'Lampiran Foto';
    if (!url) return;

    const imgEl = document.getElementById('historyAttachmentModalImg');
    const titleEl = document.getElementById('historyAttachmentModalTitle');
    const tabEl = document.getElementById('historyAttachmentOpenTab');
    if (imgEl) imgEl.src = url;
    if (titleEl) titleEl.textContent = title;
    if (tabEl) tabEl.href = url;

    const modalEl = document.getElementById('historyAttachmentModal');
    if (modalEl && window.bootstrap) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
};
</script>
@endsection
