@extends('layouts.drivvo')

@section('title', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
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
{{-- ===== 5. RINGKASAN KEUANGAN BULAN INI ===== --}}
<div class="section-label mb-3">
    <i class="fas fa-chart-pie me-2"></i>
    Ringkasan Keuangan Bulan Ini
</div>
<div class="row mb-4">
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card income-card">
            <div class="fleet-stat-icon"><i class="fas fa-arrow-up"></i></div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" style="font-size: 20px;">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</div>
                <div class="fleet-stat-label">Total Pendapatan</div>
                <div class="fleet-stat-sub">{{ now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12 mb-3 mb-md-0">
        <div class="fleet-stat-card expense-card">
            <div class="fleet-stat-icon"><i class="fas fa-arrow-down"></i></div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" style="font-size: 20px;">Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</div>
                <div class="fleet-stat-label">Total Pengeluaran</div>
                <div class="fleet-stat-sub">{{ now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-sm-12">
        <div class="fleet-stat-card profit-card {{ $monthlyProfit < 0 ? 'loss' : '' }}">
            <div class="fleet-stat-icon">
                <i class="fas {{ $monthlyProfit >= 0 ? 'fa-chart-line' : 'fa-chart-line fa-flip-vertical' }}"></i>
            </div>
            <div class="fleet-stat-content">
                <div class="fleet-stat-number" style="font-size: 20px;">Rp {{ number_format(abs($monthlyProfit), 0, ',', '.') }}</div>
                <div class="fleet-stat-label">{{ $monthlyProfit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</div>
                <div class="fleet-stat-sub">{{ now()->format('F Y') }}</div>
            </div>
        </div>
    </div>
</div>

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
                    <span>Pendapatan vs Pengeluaran (6 Bulan Terakhir)</span>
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

    new Chart(ctx, {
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
});
</script>
@endif
@endpush
