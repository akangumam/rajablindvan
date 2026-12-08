@extends('layouts.drivvo')

@section('title', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
<style>
.fin-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.fin-filter-controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.fin-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 34px;
    padding: 0 13px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
    cursor: pointer;
    transition: all 0.16s ease;
}
.fin-filter-btn:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}
.fin-filter-btn.is-active {
    border-color: #2b8a9b;
    background: #f0fdfa;
    color: #0f766e;
}
#finOwnershipBtnLabel {
    max-width: 280px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: inline-block;
    vertical-align: middle;
}
.fin-custom-date-row {
    display: none;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    padding: 10px 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    margin-bottom: 14px;
}
.fin-custom-date-row.show {
    display: flex;
}
.ownership-modal-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18);
    overflow: hidden;
}
.ownership-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
}
.ownership-modal-title {
    font-size: 18px;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.ownership-icon-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 8px;
    color: #0f766e;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s;
}
.ownership-icon-btn:hover {
    background: #f1f5f9;
}
.ownership-search-box {
    display: none;
    padding: 10px 20px;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
}
.ownership-search-box.show {
    display: block;
}
.ownership-list {
    max-height: 320px;
    overflow-y: auto;
    padding: 4px 0;
}
.ownership-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 20px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.15s;
    user-select: none;
}
.ownership-row:last-child {
    border-bottom: none;
}
.ownership-row:hover {
    background: #f8fafc;
}
.ownership-checkbox {
    appearance: none;
    -webkit-appearance: none;
    width: 20px;
    height: 20px;
    border: 2px solid #94a3b8;
    border-radius: 4px;
    background: #ffffff;
    cursor: pointer;
    position: relative;
    flex-shrink: 0;
    transition: all 0.15s ease;
}
.ownership-checkbox:checked {
    background: #2b8a9b;
    border-color: #2b8a9b;
}
.ownership-checkbox:checked::after {
    content: "";
    position: absolute;
    left: 6px;
    top: 2px;
    width: 5px;
    height: 10px;
    border: solid #ffffff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
.ownership-modal-footer {
    padding: 14px 20px 18px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.btn-ownership-select {
    background: #388e9c;
    color: #ffffff;
    border: none;
    border-radius: 999px;
    padding: 9px 28px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.6px;
    cursor: pointer;
    transition: background 0.15s ease, transform 0.12s ease;
}
.btn-ownership-select:hover {
    background: #2b7784;
}
</style>
@endpush

@section('content')

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" style="background: #d4edda; border: none; border-radius: 10px; padding: 16px 20px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px;" role="alert">
    <i class="fas fa-check-circle" style="font-size: 20px; color: #155724;"></i>
    <div style="flex: 1; color: #155724; font-weight: 500;">{{ session('success') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="dashboard-header">
    <h1 class="dashboard-title">
        <i class="fas fa-tachometer-alt me-2"></i>
        Dashboard Monitoring
    </h1>
    <p class="dashboard-subtitle">Pemantauan armada dan peringatan masa berlaku secara real-time</p>
</div>

{{-- ===== STATUS ARMADA ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-car me-2"></i>
    Status Armada
</div>
<div class="row mb-4">
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card booked-card">
            <div class="fleet-stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number">{{ $bookedVehicles }}</div>
                <div class="fleet-stat-label">Kendaraan Dipesan</div>
                <div class="fleet-stat-sub">DIPESAN (BOOKED)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card available-card">
            <div class="fleet-stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number">{{ $availableVehicles }}</div>
                <div class="fleet-stat-label">Kendaraan Tersedia</div>
                <div class="fleet-stat-sub">TERSEDIA (AVAILABLE)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12">
        <div class="fleet-stat-card total-card">
            <div class="fleet-stat-icon">
                <i class="fas fa-car-side"></i>
            </div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number">{{ $totalFleet }}</div>
                <div class="fleet-stat-label">Total Armada</div>
                <div class="fleet-stat-sub">TOTAL ARMADA</div>
            </div>
        </div>
    </div>
</div>

{{-- ===== 2. MONITORING MASA SEWA ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-calendar-alt me-2"></i>
    Monitoring Masa Sewa
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="monitoring-card">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-orange">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <span>Sewa Akan Berakhir / Sudah Lewat</span>
                </div>
                <span class="badge-count {{ count($rentalExpiryMonitoring) > 0 ? 'bg-danger' : 'bg-success' }} text-white">
                    {{ count($rentalExpiryMonitoring) > 0 ? count($rentalExpiryMonitoring) . ' item' : '✓ Aman' }}
                </span>
            </div>
            <div class="vehicle-list">
                @forelse($rentalExpiryMonitoring as $item)
                <div class="vehicle-item flex-column align-items-start p-3">
                    <div class="d-flex justify-content-between align-items-start w-100 mb-2 gap-2">
                        <div class="vehicle-name mb-0" style="white-space: normal; word-break: break-word; line-height: 1.3;">
                            {{ $item['vehicle_name'] }} <small class="text-muted">({{ $item['license_plate'] }})</small>
                        </div>
                        <span class="status-badge status-{{ $item['status'] }} shrink-0 mt-1">
                            @if($item['status'] === 'red')
                                LEWAT JATUH TEMPO
                            @elseif($item['status'] === 'yellow')
                                SEGERA BERAKHIR
                            @else
                                AMAN
                            @endif
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end w-100">
                        <div class="countdown-info flex-wrap">
                            <i class="fas fa-user text-muted"></i>
                            <span>{{ $item['customer'] }}</span>
                            <span class="badge {{ $item['rental_type'] === 'Sewa Harian' ? 'bg-info' : 'bg-warning text-dark' }}" style="font-size:11px;">{{ $item['rental_type'] }}</span>
                            <span class="text-muted mx-1">•</span>
                            <i class="fas fa-clock text-muted"></i>
                            <span>
                                @if($item['is_overdue'])
                                    <strong class="text-danger">{{ $item['days_remaining'] }} hari terlewat</strong>
                                @else
                                    {{ $item['days_remaining'] }} hari tersisa
                                @endif
                            </span>
                            <span class="text-muted mx-1">•</span>
                            <span>Berakhir: {{ $item['end_date'] }}</span>
                        </div>
                        <a href="{{ route('orders.show', ['order' => $item['id']]) }}" class="action-link ms-2 shrink-0">
                            Detail <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle text-success"></i></div>
                    <p class="mb-1">Tidak ada sewa yang akan segera berakhir</p>
                    <small class="text-muted">Semua pesanan aktif masih memiliki waktu lebih dari 7 hari</small>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===== 3. MONITORING BERLAKU DOKUMEN ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-exclamation-triangle me-2"></i>
    Monitoring Berlaku Dokumen
</div>

<div class="row mb-4">
    {{-- STNK --}}
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="monitoring-card h-100">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-blue">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <span>Monitoring STNK</span>
                </div>
                <span class="badge-count {{ count($stnkMonitoring) > 0 ? 'bg-danger' : 'bg-success' }} text-white">
                    {{ count($stnkMonitoring) > 0 ? count($stnkMonitoring) . ' item' : '✓ Aman' }}
                </span>
            </div>
            <div class="vehicle-list">
                @forelse($stnkMonitoring as $item)
                <div class="vehicle-item flex-column align-items-start p-3">
                    <div class="d-flex justify-content-between align-items-start w-100 mb-2 gap-2">
                        <div class="vehicle-name mb-0" style="white-space: normal; word-break: break-word; line-height: 1.3;">{{ $item['vehicle_name'] }}</div>
                        <span class="status-badge status-{{ $item['status'] }} shrink-0 mt-1">
                            {{ $item['status'] == 'yellow' ? 'PERINGATAN' : 'MENDESAK' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end w-100">
                        <div class="countdown-info">
                            <i class="fas fa-clock"></i>
                            <span>
                                @if($item['status'] == 'red')
                                    <strong class="text-danger">{{ $item['days_until_expiry'] }} hari terlewat</strong>
                                @else
                                    {{ $item['days_until_expiry'] }} hari tersisa
                                @endif
                            </span>
                            <span class="text-muted">•</span>
                            <span>{{ $item['expiry_date'] }}</span>
                        </div>
                        <a href="{{ route('vehicles.show', ['vehicle' => $item['id']]) }}" class="action-link ms-2 shrink-0">
                            Detail <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle text-success"></i></div>
                    <p class="mb-1">Semua STNK masih berlaku</p>
                    <small class="text-muted">Pastikan tanggal STNK sudah diisi di data kendaraan</small>
                    <div class="mt-2">
                        <a href="{{ route('vehicles.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-car me-1"></i> Kelola Kendaraan
                        </a>
                    </div>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- KIR --}}
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="monitoring-card h-100">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-green">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <span>Monitoring KIR</span>
                </div>
                <span class="badge-count {{ count($kirMonitoring) > 0 ? 'bg-danger' : 'bg-success' }} text-white">
                    {{ count($kirMonitoring) > 0 ? count($kirMonitoring) . ' item' : '✓ Aman' }}
                </span>
            </div>
            <div class="vehicle-list">
                @forelse($kirMonitoring as $item)
                <div class="vehicle-item flex-column align-items-start p-3">
                    <div class="d-flex justify-content-between align-items-start w-100 mb-2 gap-2">
                        <div class="vehicle-name mb-0" style="white-space: normal; word-break: break-word; line-height: 1.3;">{{ $item['vehicle_name'] }}</div>
                        <span class="status-badge status-{{ $item['status'] }} shrink-0 mt-1">
                            {{ $item['status'] == 'yellow' ? 'PERINGATAN' : 'MENDESAK' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end w-100">
                        <div class="countdown-info">
                            <i class="fas fa-clock"></i>
                            <span>
                                @if($item['status'] == 'red')
                                    <strong class="text-danger">{{ $item['days_until_expiry'] }} hari terlewat</strong>
                                @else
                                    {{ $item['days_until_expiry'] }} hari tersisa
                                @endif
                            </span>
                            <span class="text-muted">•</span>
                            <span>{{ $item['expiry_date'] }}</span>
                        </div>
                        <a href="{{ route('vehicles.show', ['vehicle' => $item['id']]) }}" class="action-link ms-2 shrink-0">
                            Detail <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle text-success"></i></div>
                    <p class="mb-1">Semua KIR masih berlaku</p>
                    <small class="text-muted">Pastikan tanggal KIR sudah diisi di data kendaraan</small>
                    <div class="mt-2">
                        <a href="{{ route('vehicles.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-car me-1"></i> Kelola Kendaraan
                        </a>
                    </div>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- GPS --}}
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="monitoring-card h-100">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-purple">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <span>Monitoring GPS</span>
                </div>
                <span class="badge-count {{ count($gpsMonitoring) > 0 ? 'bg-danger' : 'bg-success' }} text-white">
                    {{ count($gpsMonitoring) > 0 ? count($gpsMonitoring) . ' item' : '✓ Aman' }}
                </span>
            </div>
            <div class="vehicle-list">
                @forelse($gpsMonitoring as $item)
                <div class="vehicle-item flex-column align-items-start p-3">
                    <div class="d-flex justify-content-between align-items-start w-100 mb-2 gap-2">
                        <div class="vehicle-name mb-0" style="white-space: normal; word-break: break-word; line-height: 1.3;">{{ $item['vehicle_name'] }}</div>
                        <span class="status-badge status-{{ $item['status'] }} shrink-0 mt-1">
                            {{ $item['status'] == 'yellow' ? 'PERINGATAN' : 'MENDESAK' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end w-100">
                        <div class="countdown-info">
                            <i class="fas fa-clock"></i>
                            <span>
                                @if($item['status'] == 'red')
                                    <strong class="text-danger">{{ $item['days_until_expiry'] }} hari terlewat</strong>
                                @else
                                    {{ $item['days_until_expiry'] }} hari tersisa
                                @endif
                            </span>
                            <span class="text-muted">•</span>
                            <span>{{ $item['expiry_date'] }}</span>
                        </div>
                        <a href="{{ route('vehicles.show', ['vehicle' => $item['id']]) }}" class="action-link ms-2 shrink-0">
                            Detail <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle text-success"></i></div>
                    <p class="mb-1">Semua GPS masih berlaku</p>
                    <small class="text-muted">Pastikan tanggal GPS sudah diisi di data kendaraan</small>
                    <div class="mt-2">
                        <a href="{{ route('vehicles.index') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-car me-1"></i> Kelola Kendaraan
                        </a>
                    </div>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===== 3B. MONITORING GANTI OLI ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-oil-can me-2"></i>
    Monitoring Ganti Oli
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="monitoring-card">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-orange">
                        <i class="fas fa-oil-can"></i>
                    </div>
                    <span>Kendaraan Perlu / Mendekati Jadwal Ganti Oli (Siklus 30 Hari)</span>
                </div>
                <span class="badge-count {{ count($oilChangeMonitoring) > 0 ? 'bg-danger' : 'bg-success' }} text-white">
                    {{ count($oilChangeMonitoring) > 0 ? count($oilChangeMonitoring) . ' item' : '✓ Aman' }}
                </span>
            </div>
            <div class="vehicle-list">
                @forelse($oilChangeMonitoring as $item)
                <div class="vehicle-item flex-column align-items-start p-3">
                    <div class="d-flex justify-content-between align-items-start w-100 mb-2 gap-2">
                        <div class="vehicle-name mb-0" style="white-space: normal; word-break: break-word; line-height: 1.3;">
                            {{ $item['vehicle_name'] }}
                            <small class="text-muted">({{ $item['license_plate'] }})</small>
                        </div>
                        <span class="status-badge status-{{ $item['status'] }} shrink-0 mt-1">
                            {{ $item['status'] == 'yellow' ? 'PERINGATAN' : 'MENDESAK' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                        <div class="countdown-info flex-wrap">
                            <i class="fas fa-clock"></i>
                            <span>
                                @if($item['status'] == 'red')
                                    <strong class="text-danger">Lewat {{ $item['days_overdue'] }} hari</strong>
                                    <small class="text-muted">({{ $item['days_since_oil'] }} hari sejak {{ $item['has_history'] ? 'ganti oli terakhir' : 'kendaraan terdaftar' }})</small>
                                @else
                                    <strong class="text-warning">{{ $item['days_remaining'] }} hari tersisa</strong>
                                    <small class="text-muted">({{ $item['days_since_oil'] }} hari berjalan, batas 30 hari)</small>
                                @endif
                            </span>
                            <span class="text-muted mx-1">•</span>
                            <span>Terakhir: <strong>{{ $item['last_oil_date'] }}</strong></span>
                        </div>
                        <div class="d-flex align-items-center gap-3 shrink-0">
                            @if(auth()->user()->canManageServices())
                            <a href="{{ route('maintenances.create-for-vehicle', ['vehicle' => $item['id']]) }}" class="action-link text-success">
                                <i class="fas fa-plus-circle me-1"></i>Catat Ganti Oli
                            </a>
                            @endif
                            <a href="{{ route('vehicles.show', ['vehicle' => $item['id']]) }}" class="action-link">
                                Detail <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-check-circle text-success"></i></div>
                    <p class="mb-1">Semua kendaraan masih dalam jadwal ganti oli aman</p>
                    <small class="text-muted">Tidak ada kendaraan yang melewati atau mendekati batas 30 hari ganti oli</small>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ===== 4. STATUS ARMADA PER LOKASI (Hanya Super Admin) ===== --}}
@if(!empty($locationStats))
<div class="section-label mb-3">
    <i class="fas fa-map-marker-alt me-2"></i>
    Status Armada Per Lokasi
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="monitoring-card">
            <div class="table-responsive">
                <table class="table table-hover location-stats-table mb-0">
                    <thead>
                        <tr>
                            <th>Lokasi</th>
                            <th class="text-center">Total Armada</th>
                            <th class="text-center">Dipesan</th>
                            <th class="text-center">Tersedia</th>
                            <th class="text-center">Utilisasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($locationStats as $stat)
                        @php $utilization = $stat['total'] > 0 ? round(($stat['booked'] / $stat['total']) * 100) : 0; @endphp
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $stat['name'] }}</span>
                                @if($stat['code'])<small class="text-muted ms-1">({{ $stat['code'] }})</small>@endif
                            </td>
                            <td class="text-center">
                                <span class="badge-count bg-primary text-white">{{ $stat['total'] }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge-count {{ $stat['booked'] > 0 ? 'bg-danger' : 'bg-secondary' }} text-white">{{ $stat['booked'] }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge-count {{ $stat['available'] > 0 ? 'bg-success' : 'bg-secondary' }} text-white">{{ $stat['available'] }}</span>
                            </td>
                            <td class="text-center" style="min-width:120px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress grow" style="height:8px; border-radius:4px;">
                                        <div class="progress-bar {{ $utilization >= 80 ? 'bg-danger' : ($utilization >= 50 ? 'bg-warning' : 'bg-success') }}"
                                             style="width:{{ $utilization }}%"></div>
                                    </div>
                                    <small class="fw-bold" style="min-width:36px;">{{ $utilization }}%</small>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->canViewFinancials())
{{-- ===== 5. RINGKASAN KEUANGAN ===== --}}
@php
    $activeFinPeriod = $finPeriod ?? 'this_month';
    $finPeriodLabels = [
        'this_month' => 'Bulan Ini',
        'last_month' => 'Bulan Lalu',
        'all'        => 'Semua Waktu',
        'custom'     => 'Rentang Custom',
    ];
    $activeOwnership = $finOwnership ?? ['all'];
    $isCustomOwnershipActive = !in_array('all', $activeOwnership, true);
    /** @var iterable<int, \App\Models\Investor> $investorOptions */
    $investorOptions = $investors ?? [];
@endphp
<div id="ringkasan-keuangan" class="fin-header-bar mb-3">
    <div class="section-label mb-0">
        <i class="fas fa-chart-pie me-2"></i>
        Ringkasan Keuangan
    </div>

    <div class="fin-filter-controls">
        @if(!(auth()->user() && auth()->user()->isInvestor()))
        <!-- Filter Kepemilikan (Tickmark Modal) -->
        <button type="button"
                id="finOwnershipTriggerBtn"
                class="fin-filter-btn {{ $isCustomOwnershipActive ? 'is-active' : '' }}"
                title="{{ $financialOwnershipLabel ?? 'Semua Kepemilikan' }}"
                data-bs-toggle="modal"
                data-bs-target="#ownershipFilterModal">
            <i class="fas fa-users-cog text-primary"></i>
            <span id="finOwnershipBtnLabel">{{ $financialOwnershipLabel ?? 'Semua Kepemilikan' }}</span>
            <i class="fas fa-chevron-down text-muted" style="font-size: 10px;"></i>
        </button>
        @endif

        <!-- Filter Periode -->
        <div class="dropdown">
            <button type="button"
                    id="finPeriodDropdownBtn"
                    class="fin-filter-btn dropdown-toggle {{ $activeFinPeriod !== 'this_month' ? 'is-active' : '' }}"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <i class="far fa-calendar-alt text-primary"></i>
                <span id="finPeriodBtnText">{{ $finPeriodLabels[$activeFinPeriod] ?? 'Bulan Ini' }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius: 10px; border: 1px solid #e2e8f0; font-size: 13px;">
                <li>
                    <button type="button" class="dropdown-item fin-period-opt {{ $activeFinPeriod === 'this_month' ? 'active' : '' }}" data-period="this_month" data-label="Bulan Ini">
                        <i class="far fa-calendar-check me-2"></i>Bulan Ini
                    </button>
                </li>
                <li>
                    <button type="button" class="dropdown-item fin-period-opt {{ $activeFinPeriod === 'last_month' ? 'active' : '' }}" data-period="last_month" data-label="Bulan Lalu">
                        <i class="far fa-calendar-minus me-2"></i>Bulan Lalu
                    </button>
                </li>
                <li>
                    <button type="button" class="dropdown-item fin-period-opt {{ $activeFinPeriod === 'all' ? 'active' : '' }}" data-period="all" data-label="Semua Waktu">
                        <i class="fas fa-infinity me-2"></i>Semua Waktu
                    </button>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <button type="button" class="dropdown-item fin-period-opt {{ $activeFinPeriod === 'custom' ? 'active' : '' }}" data-period="custom" data-label="Rentang Custom">
                        <i class="fas fa-sliders-h me-2"></i>Pilih Tanggal Custom
                    </button>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Custom Date Range Row -->
<div id="finCustomDateRow" class="fin-custom-date-row {{ $activeFinPeriod === 'custom' ? 'show' : '' }}">
    <span class="text-muted small fw-semibold"><i class="far fa-calendar me-1"></i>Periode:</span>
    <input type="date" id="finStartInput" value="{{ $finStart ?? '' }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" style="width: auto; font-size: 12.5px;">
    <span class="text-muted small"><i class="fas fa-arrow-right"></i></span>
    <input type="date" id="finEndInput" value="{{ $finEnd ?? '' }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" style="width: auto; font-size: 12.5px;">
    <button type="button" id="finApplyCustomBtn" class="btn btn-sm btn-primary px-3">
        <i class="fas fa-check me-1"></i>Terapkan
    </button>
</div>

<div class="row mb-4" id="finSummaryCardsRow">
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card income-card">
            <div class="fleet-stat-icon"><i class="fas fa-arrow-up"></i></div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" id="finIncomeValue" style="font-size: 20px;">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</div>
                <div class="fleet-stat-label">Total Pendapatan</div>
                <div class="fleet-stat-sub fin-period-sub">{{ $financialPeriodLabel ?? now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card expense-card">
            <div class="fleet-stat-icon"><i class="fas fa-arrow-down"></i></div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" id="finExpenseValue" style="font-size: 20px;">Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</div>
                <div class="fleet-stat-label">Total Pengeluaran</div>
                <div class="fleet-stat-sub fin-period-sub">{{ $financialPeriodLabel ?? now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12">
        <div class="fleet-stat-card profit-card {{ $monthlyProfit < 0 ? 'loss' : '' }}" id="finProfitCard">
            <div class="fleet-stat-icon">
                <i id="finProfitIcon" class="fas {{ $monthlyProfit >= 0 ? 'fa-chart-line' : 'fa-chart-line fa-flip-vertical' }}"></i>
            </div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" id="finProfitValue" style="font-size: 20px;">Rp {{ number_format(abs($monthlyProfit), 0, ',', '.') }}</div>
                <div class="fleet-stat-label" id="finProfitLabel">{{ $monthlyProfit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</div>
                <div class="fleet-stat-sub fin-period-sub">{{ $financialPeriodLabel ?? now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
</div>

@if(!(auth()->user() && auth()->user()->isInvestor()))
<!-- Modal Filter Kepemilikan (Tickmark Selection) -->
<div class="modal fade" id="ownershipFilterModal" tabindex="-1" aria-labelledby="ownershipFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content ownership-modal-card">
            <div class="ownership-modal-header">
                <h5 class="ownership-modal-title" id="ownershipFilterModalLabel">Kepemilikan Kendaraan</h5>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="ownership-icon-btn" id="toggleOwnershipSearchBtn" title="Cari pemilik">
                        <i class="fas fa-search"></i>
                    </button>
                    <button type="button" class="ownership-icon-btn" data-bs-dismiss="modal" aria-label="Close" title="Tutup">
                        <i class="fas fa-times" style="font-size: 16px;"></i>
                    </button>
                </div>
            </div>
            <div class="ownership-search-box" id="ownershipSearchBox">
                <input type="text"
                       id="ownershipSearchInput"
                       class="form-control form-control-sm"
                       placeholder="Cari nama pemilik / investor..."
                       autocomplete="off">
            </div>
            <div class="ownership-list" id="ownershipChecklist">
                <label class="ownership-row" data-ownership-name="all semua kepemilikan">
                    <input type="checkbox"
                           class="ownership-checkbox"
                           name="ownership_option"
                           value="all"
                           id="ownOptAll"
                           {{ in_array('all', $activeOwnership, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-semibold text-dark" style="font-size: 14px;">All</div>
                        <div class="text-muted" style="font-size: 11.5px;">Semua kendaraan (perusahaan &amp; semua investor)</div>
                    </div>
                </label>

                <label class="ownership-row" data-ownership-name="milik perusahaan company owned">
                    <input type="checkbox"
                           class="ownership-checkbox ownership-item-chk"
                           name="ownership_option"
                           value="company"
                           {{ in_array('company', $activeOwnership, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-medium text-dark" style="font-size: 14px;">Milik Perusahaan</div>
                        <div class="text-muted" style="font-size: 11.5px;">Company Owned</div>
                    </div>
                </label>

                @foreach($investorOptions as $inv)
                <label class="ownership-row" data-ownership-name="{{ strtolower($inv->name) }} investor">
                    <input type="checkbox"
                           class="ownership-checkbox ownership-item-chk"
                           name="ownership_option"
                           value="investor_{{ $inv->id }}"
                           {{ in_array('investor_' . $inv->id, $activeOwnership, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-medium text-dark" style="font-size: 14px;">{{ $inv->name }}</div>
                        <div class="text-muted" style="font-size: 11.5px;">Investor • {{ $inv->vehicles_count ?? 0 }} kendaraan</div>
                    </div>
                </label>
                @endforeach
            </div>
            <div class="ownership-modal-footer">
                <button type="button" class="btn-ownership-select" id="applyOwnershipFilterBtn">
                    SELECT
                </button>
                <span class="text-muted small" id="ownershipSelectedHint"></span>
            </div>
        </div>
    </div>
</div>
@endif

{{-- ===== 6. PENDAPATAN VS PENGELUARAN ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-chart-bar me-2"></i>
    Pendapatan Vs Pengeluaran
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="monitoring-card">
            <div class="card-header-custom">
                <div class="card-title-custom">
                    <div class="card-icon icon-profit">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <span>
                        Pendapatan vs Pengeluaran (<span id="finChartSubtitle">{{ $fuelChartData['subtitle'] ?? '6 Bulan Terakhir' }}</span>)
                        @if(!(auth()->user() && auth()->user()->isInvestor()))
                        <small class="text-muted fw-normal ms-1" id="finChartOwnershipBadge" style="font-size: 12px;">• {{ $financialOwnershipLabel ?? 'Semua Kepemilikan' }}</small>
                        @endif
                    </span>
                </div>
                @if(auth()->user()->canViewReports())
                <a href="{{ route('reports.index') }}" class="action-link">
                    Lihat Laporan <i class="fas fa-arrow-right"></i>
                </a>
                @endif
            </div>
            <div class="chart-container">
                <canvas id="incomeExpenseChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if(auth()->user()->canViewFinancials())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('incomeExpenseChart');
    if (!ctx) return;

    const labels  = @json($fuelChartData['labels']);
    const income  = @json($fuelChartData['income']);
    const expense = @json($fuelChartData['expense']);

    const incomeExpenseChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pendapatan',
                    data: income,
                    backgroundColor: 'rgba(67, 233, 123, 0.75)',
                    borderColor: '#38f9d7',
                    borderWidth: 1,
                    borderRadius: 6,
                },
                {
                    label: 'Pengeluaran',
                    data: expense,
                    backgroundColor: 'rgba(250, 112, 154, 0.75)',
                    borderColor: '#fa709a',
                    borderWidth: 1,
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.dataset.label + ': Rp ' + ctx.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + ' Jt';
                            if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + ' Rb';
                            return 'Rp ' + value;
                        }
                    }
                }
            }
        }
    });
    // ===== RINGKASAN KEUANGAN: PERIODE & KEPEMILIKAN =====
    const finState = {
        period: @json($finPeriod ?? 'this_month'),
        start: @json($finStart ?? ''),
        end: @json($finEnd ?? ''),
        ownership: @json($finOwnership ?? ['all']),
    };

    const ownAllChk = document.getElementById('ownOptAll');
    const ownItemChks = Array.from(document.querySelectorAll('.ownership-item-chk'));
    const ownHintEl = document.getElementById('ownershipSelectedHint');
    const ownSearchBtn = document.getElementById('toggleOwnershipSearchBtn');
    const ownSearchBox = document.getElementById('ownershipSearchBox');
    const ownSearchInput = document.getElementById('ownershipSearchInput');

    function updateOwnershipHint() {
        if (!ownHintEl) return;
        const checkedItems = ownItemChks.filter(c => c.checked);
        if (ownAllChk?.checked || checkedItems.length === 0) {
            ownHintEl.textContent = 'Semua kepemilikan';
        } else {
            ownHintEl.textContent = checkedItems.length + ' dipilih';
        }
    }

    ownAllChk?.addEventListener('change', function () {
        if (this.checked) {
            ownItemChks.forEach(c => { c.checked = false; });
        } else if (!ownItemChks.some(c => c.checked)) {
            this.checked = true;
        }
        updateOwnershipHint();
    });

    ownItemChks.forEach(chk => {
        chk.addEventListener('change', function () {
            if (this.checked && ownAllChk) {
                ownAllChk.checked = false;
            } else if (!ownItemChks.some(c => c.checked) && ownAllChk) {
                ownAllChk.checked = true;
            }
            updateOwnershipHint();
        });
    });
    updateOwnershipHint();

    ownSearchBtn?.addEventListener('click', function () {
        ownSearchBox?.classList.toggle('show');
        if (ownSearchBox?.classList.contains('show')) {
            ownSearchInput?.focus();
        } else if (ownSearchInput) {
            ownSearchInput.value = '';
            document.querySelectorAll('#ownershipChecklist .ownership-row').forEach(r => r.style.display = 'flex');
        }
    });

    ownSearchInput?.addEventListener('input', function () {
        const kw = this.value.trim().toLowerCase();
        document.querySelectorAll('#ownershipChecklist .ownership-row').forEach(row => {
            const hay = row.getAttribute('data-ownership-name') || '';
            row.style.display = (!kw || hay.includes(kw)) ? 'flex' : 'none';
        });
    });

    function buildFilterQuery(isPartial) {
        const params = new URLSearchParams();
        params.set('fin_period', finState.period);
        if (finState.period === 'custom' && finState.start && finState.end) {
            params.set('fin_start', finState.start);
            params.set('fin_end', finState.end);
        }
        const owners = (finState.ownership && finState.ownership.length) ? finState.ownership : ['all'];
        owners.forEach(o => params.append('fin_ownership[]', o));
        if (isPartial) {
            params.set('fin_partial', '1');
        }
        return params;
    }

    async function refreshFinancialSummary() {
        const cardsRow = document.getElementById('finSummaryCardsRow');
        if (cardsRow) cardsRow.style.opacity = '0.6';

        try {
            const baseUrl = @json(route('dashboard'));
            const fetchUrl = baseUrl + '?' + buildFilterQuery(true).toString();
            const res = await fetch(fetchUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            const incEl = document.getElementById('finIncomeValue');
            const expEl = document.getElementById('finExpenseValue');
            const profEl = document.getElementById('finProfitValue');
            const profLabelEl = document.getElementById('finProfitLabel');
            const profCardEl = document.getElementById('finProfitCard');
            const profIconEl = document.getElementById('finProfitIcon');
            const ownLabelEl = document.getElementById('finOwnershipBtnLabel');
            const ownBtnEl = document.getElementById('finOwnershipTriggerBtn');

            if (incEl) incEl.textContent = data.incomeFormatted;
            if (expEl) expEl.textContent = data.expenseFormatted;
            if (profEl) profEl.textContent = data.profitFormatted;
            if (profLabelEl) profLabelEl.textContent = data.profitLabel;
            if (profCardEl) profCardEl.classList.toggle('loss', !!data.isLoss);
            if (profIconEl) {
                profIconEl.className = data.isLoss ? 'fas fa-chart-line fa-flip-vertical' : 'fas fa-chart-line';
            }
            document.querySelectorAll('.fin-period-sub').forEach(el => {
                el.textContent = data.periodLabel;
            });
            if (ownLabelEl && data.ownershipLabel) {
                ownLabelEl.textContent = data.ownershipLabel;
            }
            if (ownBtnEl) {
                ownBtnEl.classList.toggle('is-active', !finState.ownership.includes('all'));
                if (data.ownershipLabel) {
                    ownBtnEl.setAttribute('title', data.ownershipLabel);
                }
            }
            const chartSubEl = document.getElementById('finChartSubtitle');
            const chartOwnBadgeEl = document.getElementById('finChartOwnershipBadge');
            if (chartSubEl && data.chartSubtitle) {
                chartSubEl.textContent = data.chartSubtitle;
            }
            if (chartOwnBadgeEl && data.ownershipLabel) {
                chartOwnBadgeEl.textContent = '• ' + data.ownershipLabel;
            }
            if (Array.isArray(data.chartLabels) && Array.isArray(data.chartIncome) && Array.isArray(data.chartExpense)) {
                incomeExpenseChart.data.labels = data.chartLabels;
                incomeExpenseChart.data.datasets[0].data = data.chartIncome;
                incomeExpenseChart.data.datasets[1].data = data.chartExpense;
                incomeExpenseChart.update();
            }

            const cleanParams = buildFilterQuery(false).toString();
            window.history.replaceState(null, '', baseUrl + (cleanParams ? '?' + cleanParams : ''));
        } catch (err) {
            window.location.href = @json(route('dashboard')) + '?' + buildFilterQuery(false).toString() + '#ringkasan-keuangan';
        } finally {
            if (cardsRow) cardsRow.style.opacity = '1';
        }
    }

    document.querySelectorAll('.fin-period-opt').forEach(btn => {
        btn.addEventListener('click', function () {
            const p = this.dataset.period;
            const lbl = this.dataset.label;
            const customRow = document.getElementById('finCustomDateRow');
            const periodBtnText = document.getElementById('finPeriodBtnText');
            const periodDropBtn = document.getElementById('finPeriodDropdownBtn');

            document.querySelectorAll('.fin-period-opt').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            if (periodBtnText) periodBtnText.textContent = lbl;
            if (periodDropBtn) periodDropBtn.classList.toggle('is-active', p !== 'this_month');

            finState.period = p;
            if (p === 'custom') {
                customRow?.classList.add('show');
                return;
            }
            customRow?.classList.remove('show');
            refreshFinancialSummary();
        });
    });

    document.getElementById('finApplyCustomBtn')?.addEventListener('click', function () {
        const s = document.getElementById('finStartInput')?.value || '';
        const e = document.getElementById('finEndInput')?.value || '';
        if (!s || !e) {
            alert('Silakan pilih tanggal mulai dan tanggal akhir terlebih dahulu.');
            return;
        }
        finState.period = 'custom';
        finState.start = s;
        finState.end = e;
        refreshFinancialSummary();
    });

    document.getElementById('applyOwnershipFilterBtn')?.addEventListener('click', function () {
        const checkedItems = ownItemChks.filter(c => c.checked).map(c => c.value);
        finState.ownership = (ownAllChk?.checked || checkedItems.length === 0) ? ['all'] : checkedItems;

        const modalEl = document.getElementById('ownershipFilterModal');
        if (modalEl && window.bootstrap) {
            window.bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        refreshFinancialSummary();
    });
});
</script>
@endif
@endpush
