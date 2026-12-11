@extends('layouts.drivvo')

@section('title', 'Performance Report')

@section('content')
@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Vehicle> $vehicleOptions */
    $vehicleOptions = $allVehicles ?? collect();
    /** @var \Illuminate\Support\Collection<int, \App\Models\Investor> $investorOptions */
    $investorOptions = $investors ?? collect();
    $companyVehicleCount = $vehicleOptions->filter(fn ($v) => $v->ownership_type === 'company' || empty($v->ownership_type))->count();

    $fmtRp = static function (float $val, bool $signed = false): string {
        $absFormatted = 'Rp ' . number_format(abs($val), 0, ',', '.');
        if ($val < 0) {
            return '-' . $absFormatted;
        }
        return ($signed && $val > 0) ? '+' . $absFormatted : $absFormatted;
    };
@endphp

<div class="report-page">
    <!-- Tabs Header Bar (Raja Fleet Blue Theme) -->
    <div class="rp-topbar mb-3">
        <ul class="nav rp-nav-tabs" id="reportMainTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-perf-btn" data-bs-toggle="tab" data-bs-target="#tabPerformance" type="button" role="tab">
                    <i class="fas fa-chart-line me-2"></i>Performance Report
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-detail-btn" data-bs-toggle="tab" data-bs-target="#tabDetail" type="button" role="tab">
                    <i class="fas fa-clock-rotate-left me-2"></i>Log Transaksi
                    <span class="rp-tab-badge" id="detailTabCountBadge">{{ number_format(count($details['logs'] ?? [])) }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-vehicle-btn" data-bs-toggle="tab" data-bs-target="#tabVehicleReport" type="button" role="tab">
                    <i class="fas fa-truck me-2"></i>Vehicle Report
                    <span class="rp-tab-badge" id="vehicleTabCountBadge">{{ count($vehicleDetails) }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-order-btn" data-bs-toggle="tab" data-bs-target="#tabOrderReport" type="button" role="tab">
                    <i class="fas fa-clipboard-list me-2"></i>Order Report
                    <span class="rp-tab-badge" id="orderTabCountBadge">{{ count($orderDetails ?? []) }}</span>
                </button>
            </li>
        </ul>

        <div class="rp-topbar-actions">
            <button type="button" class="v2-btn" id="btnExportGeneral" title="Download ringkasan & kinerja kendaraan (Excel .xlsx)">
                <i class="fas fa-file-excel text-success"></i>
                <span>Export Report</span>
            </button>
            <button type="button" class="v2-btn" id="btnExportDetail" title="Download Report Detail Transaksi (Excel .xlsx)">
                <i class="fas fa-file-excel text-success"></i>
                <span>Detail Transaksi</span>
            </button>
            <button type="button" class="v2-btn d-none" id="btnExportVehicle" title="Download data lengkap semua kendaraan terpilih (Excel .xlsx)">
                <i class="fas fa-file-excel text-success"></i>
                <span>Export Excel</span>
            </button>
            <button type="button" class="v2-btn d-none" id="btnExportOrder" title="Download data lengkap semua order terpilih (Excel .xlsx)">
                <i class="fas fa-file-excel text-success"></i>
                <span>Export Excel</span>
            </button>
        </div>
    </div>

    <!-- #Filter Section -->
    <div class="rp-filter-bar mb-4" id="reportFilterBar">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Filter Kendaraan (Gambar 2 modal) -->
            <button type="button"
                    id="rpVehicleTriggerBtn"
                    class="rp-filter-pill {{ !in_array('all_active', $selectedTokens, true) ? 'is-active' : '' }}"
                    data-bs-toggle="modal"
                    data-bs-target="#reportVehicleModal"
                    title="Filter Kendaraan &amp; Kepemilikan">
                <i class="fas fa-car text-primary"></i>
                <span id="rpVehicleBtnLabel">{{ $vehicleBtnLabel }}</span>
                <i class="fas fa-chevron-down rp-pill-caret"></i>
            </button>

            <!-- Filter Periode (Popup Modal) -->
            <button type="button"
                    id="rpPeriodTriggerBtn"
                    class="rp-filter-pill {{ $period !== 'this_month' ? 'is-active' : '' }}"
                    data-bs-toggle="modal"
                    data-bs-target="#reportPeriodModal"
                    title="{{ $periodLabel }}">
                <i class="far fa-calendar-alt text-primary"></i>
                <span id="rpPeriodBtnLabel">{{ $periodBtnLabel }}</span>
                <i class="fas fa-chevron-down rp-pill-caret"></i>
            </button>
        </div>

        <div class="rp-filter-meta">
            <span class="rp-meta-chip" id="rpMetaPeriodChip">
                <i class="far fa-clock me-1 text-primary"></i>
                <span id="rpPeriodFullLabel">{{ $periodLabel }}</span>
            </span>
            <span class="rp-meta-chip d-none" id="rpMetaVehicleSummaryChip">
                <i class="fas fa-database me-1 text-primary"></i>
                <span id="rpMetaVehicleSummaryText">Data Master, Perolehan &amp; Statistik Kumulatif Unit</span>
            </span>
            <span class="rp-meta-dot" id="rpMetaPeriodDot">•</span>
            <span class="rp-meta-chip">
                <strong id="rpMetaVehicleCount">{{ $summary['vehicle_count'] }}</strong> kendaraan
            </span>
            <span class="rp-meta-dot" id="rpMetaRecordDot">•</span>
            <span class="rp-meta-chip" id="rpMetaRecordChip">
                <strong id="rpMetaRecordCount">{{ number_format($summary['total_records']) }}</strong> catatan
            </span>
        </div>
    </div>

    <div class="tab-content" id="reportMainTabsContent">
        <!-- TAB 1: PERFORMANCE REPORT -->
        <div class="tab-pane fade show active" id="tabPerformance" role="tabpanel">
            <div id="rpLoadingOverlay" class="rp-content-wrap">
                <!-- #Ringkasan Keuangan -->
                <div class="rp-section-label mb-3">
                    <i class="fas fa-wallet me-2"></i>Ringkasan Keuangan
                </div>

                <div class="rp-summary-grid mb-4" id="rpSummaryGrid">
                    <!-- Total Pendapatan -->
                    <div class="rp-kpi-card rp-kpi-income">
                        <div class="rp-kpi-head">
                            <span class="rp-kpi-title">Total Pendapatan</span>
                            <span class="rp-kpi-icon icon-income"><i class="fas fa-arrow-trend-up"></i></span>
                        </div>
                        <div class="rp-kpi-value text-income" id="kpiIncomeVal">{{ $fmtRp($summary['total_income']) }}</div>
                        <div class="rp-kpi-sub" id="kpiIncomeSub">{{ number_format($summary['income_count']) }} transaksi pendapatan</div>
                    </div>

                    <!-- Service -->
                    <div class="rp-kpi-card rp-kpi-service">
                        <div class="rp-kpi-head">
                            <span class="rp-kpi-title">Service</span>
                            <span class="rp-kpi-icon icon-service"><i class="fas fa-wrench"></i></span>
                        </div>
                        <div class="rp-kpi-value text-service" id="kpiServiceVal">{{ $fmtRp($summary['service_cost']) }}</div>
                        <div class="rp-kpi-sub" id="kpiServiceSub">{{ number_format($summary['service_count']) }} transaksi servis</div>
                    </div>

                    <!-- Pengeluaran -->
                    <div class="rp-kpi-card rp-kpi-expense">
                        <div class="rp-kpi-head">
                            <span class="rp-kpi-title">Pengeluaran</span>
                            <span class="rp-kpi-icon icon-expense"><i class="fas fa-receipt"></i></span>
                        </div>
                        <div class="rp-kpi-value text-expense" id="kpiExpenseVal">{{ $fmtRp($summary['expense_cost']) }}</div>
                        <div class="rp-kpi-sub" id="kpiExpenseSub">{{ number_format($summary['expense_count']) }} transaksi pengeluaran</div>
                    </div>

                    <!-- Total Biaya (Service + Pengeluaran) -->
                    <div class="rp-kpi-card rp-kpi-cost">
                        <div class="rp-kpi-head">
                            <span class="rp-kpi-title">Total Biaya</span>
                            <span class="rp-kpi-icon icon-cost"><i class="fas fa-coins"></i></span>
                        </div>
                        <div class="rp-kpi-value text-cost" id="kpiTotalCostVal">{{ $fmtRp($summary['total_cost']) }}</div>
                        <div class="rp-kpi-sub">Service + Pengeluaran</div>
                    </div>

                    <!-- Laba / Rugi (Total Pendapatan - Total Biaya) -->
                    <div class="rp-kpi-card rp-kpi-profit {{ $summary['is_loss'] ? 'is-loss' : '' }}" id="kpiProfitCard">
                        <div class="rp-kpi-head">
                            <span class="rp-kpi-title" id="kpiProfitHeading">{{ $summary['is_loss'] ? 'Rugi Bersih' : 'Laba Bersih' }}</span>
                            <span class="rp-kpi-icon icon-profit" id="kpiProfitIconWrap">
                                <i class="fas fa-chart-line" id="kpiProfitIcon"></i>
                            </span>
                        </div>
                        <div class="rp-kpi-value {{ $summary['is_loss'] ? 'text-danger' : 'text-primary' }}" id="kpiProfitVal">{{ $fmtRp($summary['profit']) }}</div>
                        <div class="rp-kpi-sub">Total Pendapatan - Total Biaya</div>
                    </div>
                </div>

                <!-- #Pie Grafik -->
                <div class="rp-card mb-4">
                    <div class="rp-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rp-header-icon"><i class="fas fa-chart-pie"></i></div>
                            <div>
                                <h5 class="rp-card-title mb-0">Proporsi Keuangan terhadap Total Pendapatan</h5>
                                <small class="text-muted" id="piePeriodCaption">Perbandingan Service, Pengeluaran, dan Laba/Rugi terhadap Total Pendapatan ({{ $periodLabel }})</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row align-items-center g-4">
                            <div class="col-lg-5 col-md-12">
                                <div class="rp-pie-wrap">
                                    <canvas id="performancePieChart"></canvas>
                                    <div class="rp-pie-center" id="pieCenterInfo">
                                        <span class="rp-pie-center-label" id="pieCenterLabel">
                                            {{ $pie['chart_mode'] === 'income_split' ? 'Total Pendapatan' : 'Total Biaya' }}
                                        </span>
                                        <span class="rp-pie-center-val" id="pieCenterVal">
                                            {{ $fmtRp($pie['chart_mode'] === 'income_split' ? $pie['total_income'] : $pie['total_cost']) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-7 col-md-12">
                                <div class="rp-split-list">
                                    <!-- Row 1: Total Pendapatan -->
                                    <div class="rp-split-row is-baseline">
                                        <div class="rp-split-left">
                                            <span class="rp-dot" style="background: #16a34a;"></span>
                                            <div>
                                                <div class="rp-split-name">Total Pendapatan</div>
                                                <div class="rp-split-hint">Basis perhitungan persentase (100%)</div>
                                            </div>
                                        </div>
                                        <div class="rp-split-right">
                                            <span class="rp-split-amount text-income" id="pieRowIncomeVal">{{ $fmtRp($pie['total_income']) }}</span>
                                            <span class="rp-split-pct badge bg-success bg-opacity-10 text-success" id="pieRowIncomePct">{{ number_format($pie['total_income_pct'], 1) }}%</span>
                                        </div>
                                    </div>

                                    <!-- Row 2: Service dengan Total Pendapatan -->
                                    <div class="rp-split-row">
                                        <div class="rp-split-main">
                                            <div class="rp-split-left">
                                                <span class="rp-dot" style="background: #ef4444;"></span>
                                                <div>
                                                    <div class="rp-split-name">Service <span class="text-muted fw-normal">/ Total Pendapatan</span></div>
                                                </div>
                                            </div>
                                            <div class="rp-split-right">
                                                <span class="rp-split-amount" id="pieRowServiceVal">{{ $fmtRp($pie['service_cost']) }}</span>
                                                <span class="rp-split-pct" id="pieRowServicePct">{{ number_format($pie['service_pct'], 1) }}%</span>
                                            </div>
                                        </div>
                                        <div class="rp-split-bar-track">
                                            <div class="rp-split-bar-fill" id="pieBarService" style="width: {{ min(100, max(0, $pie['service_pct'])) }}%; background: #ef4444;"></div>
                                        </div>
                                    </div>

                                    <!-- Row 3: Pengeluaran dengan Total Pendapatan -->
                                    <div class="rp-split-row">
                                        <div class="rp-split-main">
                                            <div class="rp-split-left">
                                                <span class="rp-dot" style="background: #f97316;"></span>
                                                <div>
                                                    <div class="rp-split-name">Pengeluaran <span class="text-muted fw-normal">/ Total Pendapatan</span></div>
                                                </div>
                                            </div>
                                            <div class="rp-split-right">
                                                <span class="rp-split-amount" id="pieRowExpenseVal">{{ $fmtRp($pie['expense_cost']) }}</span>
                                                <span class="rp-split-pct" id="pieRowExpensePct">{{ number_format($pie['expense_pct'], 1) }}%</span>
                                            </div>
                                        </div>
                                        <div class="rp-split-bar-track">
                                            <div class="rp-split-bar-fill" id="pieBarExpense" style="width: {{ min(100, max(0, $pie['expense_pct'])) }}%; background: #f97316;"></div>
                                        </div>
                                    </div>

                                    <!-- Row 4: Laba / Rugi dengan Total Pendapatan -->
                                    <div class="rp-split-row">
                                        <div class="rp-split-main">
                                            <div class="rp-split-left">
                                                <span class="rp-dot" id="pieDotProfit" style="background: {{ $pie['is_loss'] ? '#dc2626' : '#2563eb' }};"></span>
                                                <div>
                                                    <div class="rp-split-name">
                                                        <span id="pieRowProfitLabel">{{ $pie['is_loss'] ? 'Rugi (Pendapatan - Total Biaya)' : 'Laba (Pendapatan - Total Biaya)' }}</span>
                                                        <span class="text-muted fw-normal">/ Total Pendapatan</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="rp-split-right">
                                                <span class="rp-split-amount {{ $pie['is_loss'] ? 'text-danger' : 'text-primary' }}" id="pieRowProfitVal">{{ $fmtRp($pie['profit']) }}</span>
                                                <span class="rp-split-pct {{ $pie['is_loss'] ? 'text-danger' : 'text-primary' }}" id="pieRowProfitPct">{{ number_format($pie['profit_pct'], 1) }}%</span>
                                            </div>
                                        </div>
                                        <div class="rp-split-bar-track">
                                            <div class="rp-split-bar-fill" id="pieBarProfit" style="width: {{ min(100, abs($pie['profit_pct'])) }}%; background: {{ $pie['is_loss'] ? '#dc2626' : '#2563eb' }};"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="alert alert-light border mt-3 mb-0 py-2 px-3 small text-muted {{ ($pie['total_income'] > 0 && !$pie['is_loss']) ? 'd-none' : '' }}" id="pieFallbackNotice">
                                    <i class="fas fa-info-circle me-1 text-primary"></i>
                                    <span id="pieFallbackNoticeText">
                                        @if($pie['total_income'] <= 0)
                                            Total Pendapatan bernilai Rp 0 pada periode/kendaraan ini, grafik menampilkan komposisi biaya.
                                        @elseif($pie['is_loss'])
                                            Total Biaya melebihi Total Pendapatan (Rugi), grafik menampilkan komposisi Service vs Pengeluaran.
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- #Kinerja Kendaraan -->
                <div class="rp-card">
                    <div class="rp-card-header flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rp-header-icon"><i class="fas fa-truck"></i></div>
                            <div>
                                <h5 class="rp-card-title mb-0">
                                    Kinerja Kendaraan
                                    <span class="badge bg-primary bg-opacity-10 text-primary ms-1" id="vehicleTableCountBadge">{{ count($vehicleRows) }} Kendaraan</span>
                                </h5>
                                <small class="text-muted">Ringkasan kinerja keuangan per unit kendaraan</small>
                            </div>
                        </div>

                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <label class="form-check form-check-inline mb-0 small text-muted d-flex align-items-center gap-1" style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="checkbox" id="hideZeroVehiclesChk">
                                <span>Hanya ada transaksi</span>
                            </label>
                            <div class="position-relative" style="min-width: 220px;">
                                <i class="fas fa-search position-absolute text-muted" style="left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px;"></i>
                                <input type="text" id="vehicleTableSearchInput" class="form-control form-control-sm" placeholder="Cari kendaraan / pemilik..." style="padding-left: 31px; border-radius: 8px; height: 33px;">
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table rp-table mb-0" id="vehiclePerformanceTable">
                            <thead>
                                <tr>
                                    <th style="width: 48px;">#</th>
                                    <th class="rp-sortable" data-sort-key="ownership_label">Kepemilikan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="rp-sortable" data-sort-key="name">Nama Panggilan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="text-end rp-sortable" data-sort-key="income">Total Pendapatan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="text-end rp-sortable" data-sort-key="service">Service <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="text-end rp-sortable" data-sort-key="expense">Pengeluaran <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="text-end rp-sortable" data-sort-key="total_cost">Total Biaya <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                    <th class="text-end rp-sortable" data-sort-key="profit">Laba / Rugi <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                </tr>
                            </thead>
                            <tbody id="rpVehicleTableBody">
                                @forelse($vehicleRows as $idx => $row)
                                <tr>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <span class="rp-own-badge {{ $row['ownership_type'] === 'investor' ? 'is-investor' : 'is-company' }}">
                                            {{ $row['ownership_label'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $row['brand_logo'] }}" alt="" class="rp-brand-logo">
                                            <div>
                                                <a href="{{ $row['url'] }}" class="rp-veh-link">{{ $row['name'] }}</a>
                                                <div class="text-muted" style="font-size: 11.5px;">
                                                    {{ $row['license_plate'] }}
                                                    @if(!$row['is_active'])
                                                        <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1" style="font-size: 10px;">Nonaktif</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end fw-medium text-income">{{ $fmtRp($row['income']) }}</td>
                                    <td class="text-end">{{ $fmtRp($row['service']) }}</td>
                                    <td class="text-end">{{ $fmtRp($row['expense']) }}</td>
                                    <td class="text-end fw-semibold text-cost">{{ $fmtRp($row['total_cost']) }}</td>
                                    <td class="text-end fw-bold {{ $row['profit'] < 0 ? 'text-danger' : 'text-primary' }}">{{ $fmtRp($row['profit']) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-car fa-2x mb-2 opacity-25 d-block"></i>
                                        Tidak ada kendaraan yang sesuai filter
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot id="rpVehicleTableFooter" class="{{ empty($vehicleRows) ? 'd-none' : '' }}">
                                <tr>
                                    <td colspan="3" class="fw-bold text-dark">TOTAL ({{ count($vehicleRows) }} Kendaraan)</td>
                                    <td class="text-end fw-bold text-income" id="tfootIncomeVal">{{ $fmtRp($summary['total_income']) }}</td>
                                    <td class="text-end fw-bold" id="tfootServiceVal">{{ $fmtRp($summary['service_cost']) }}</td>
                                    <td class="text-end fw-bold" id="tfootExpenseVal">{{ $fmtRp($summary['expense_cost']) }}</td>
                                    <td class="text-end fw-bold text-cost" id="tfootCostVal">{{ $fmtRp($summary['total_cost']) }}</td>
                                    <td class="text-end fw-bold {{ $summary['is_loss'] ? 'text-danger' : 'text-primary' }}" id="tfootProfitVal">{{ $fmtRp($summary['profit']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: LOG TRANSAKSI (Unified chronological transaction log by entry order) -->
        <div class="tab-pane fade" id="tabDetail" role="tabpanel">
            @php
                $logItems = $details['logs'] ?? [];
                $logCategories = $details['categories'] ?? [];
                $logTotalIncome = 0.0;
                $logTotalCost = 0.0;
                foreach ($logItems as $li) {
                    if (($li['kind'] ?? '') === 'income') {
                        $logTotalIncome += (float) ($li['amount'] ?? 0);
                    } else {
                        $logTotalCost += (float) ($li['amount'] ?? 0);
                    }
                }
                $logTotalNet = $logTotalIncome - $logTotalCost;
            @endphp
            <div class="rp-card">
                <div class="rp-card-header flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rp-header-icon"><i class="fas fa-clock-rotate-left"></i></div>
                        <div>
                            <h5 class="rp-card-title mb-0">
                                Log Transaksi
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-1" id="logCountBadge">{{ number_format(count($logItems)) }} Transaksi</span>
                            </h5>
                            <small class="text-muted">Seluruh transaksi pendapatan, service, dan pengeluaran digabung urut berdasarkan waktu entry</small>
                        </div>
                    </div>

                    <div class="rp-log-summary-pills">
                        <span class="rp-log-sum-chip is-income">
                            Pendapatan: <strong id="logSumIncomeVal">{{ $fmtRp($logTotalIncome) }}</strong>
                        </span>
                        <span class="rp-log-sum-chip is-cost">
                            Biaya: <strong id="logSumCostVal">{{ $fmtRp($logTotalCost) }}</strong>
                        </span>
                        <span class="rp-log-sum-chip {{ $logTotalNet < 0 ? 'is-loss' : 'is-net' }}" id="logSumNetChip">
                            Net: <strong id="logSumNetVal">{{ $fmtRp($logTotalNet) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- Custom Filters & Search Bar -->
                <div class="rp-log-toolbar">
                    <div class="rp-kind-pills" id="logKindPills" role="group" aria-label="Filter Jenis Transaksi">
                        <button type="button" class="rp-kind-pill is-active" data-kind="all">Semua</button>
                        <button type="button" class="rp-kind-pill" data-kind="income">Pendapatan</button>
                        <button type="button" class="rp-kind-pill" data-kind="service">Service</button>
                        <button type="button" class="rp-kind-pill" data-kind="expense">Pengeluaran</button>
                    </div>

                    <div class="rp-log-controls">
                        <select id="logCategoryFilter" class="form-select form-select-sm rp-log-select" title="Filter Kategori / Jenis Transaksi">
                            <option value="all">Semua Kategori</option>
                            @foreach($logCategories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>

                        <select id="logSortSelect" class="form-select form-select-sm rp-log-select" title="Urutan Log Transaksi">
                            <option value="entry_desc">Urutan Entry (Terbaru)</option>
                            <option value="entry_asc">Urutan Entry (Terlama)</option>
                            <option value="date_desc">Tgl Transaksi (Terbaru)</option>
                            <option value="date_asc">Tgl Transaksi (Terlama)</option>
                            <option value="amount_desc">Nominal (Terbesar)</option>
                            <option value="amount_asc">Nominal (Terkecil)</option>
                        </select>

                        <div class="input-group input-group-sm rp-log-search-group">
                            <input type="text"
                                   id="logSearchInput"
                                   class="form-control"
                                   placeholder="Cari kendaraan, plat, kategori, pelanggan, catatan..."
                                   autocomplete="off">
                            <button type="button" class="btn btn-primary" id="logSearchBtn" title="Cari transaksi">
                                <i class="fas fa-search me-1"></i>Cari
                            </button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="logResetFilterBtn" title="Reset filter log">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table rp-table mb-0" id="transactionLogTable">
                        <thead>
                            <tr>
                                <th style="width: 46px;">#</th>
                                <th class="rp-sortable" data-log-sort="entry">Waktu Entry <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-log-sort="date">Tgl Transaksi <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th>Transaksi</th>
                                <th>Kendaraan</th>
                                <th>Jenis &amp; Pelanggan</th>
                                <th>Metode &amp; Tempat</th>
                                <th>Catatan</th>
                                <th class="text-end">Odometer</th>
                                <th class="text-end rp-sortable" data-log-sort="amount">Jumlah <i class="fas fa-sort ms-1 opacity-50"></i></th>
                            </tr>
                        </thead>
                        <tbody id="rpTransactionLogBody">
                            @forelse($logItems as $idx => $item)
                            @php
                                $kind = $item['kind'] ?? 'expense';
                                $kindCls = $kind === 'income' ? 'is-income' : ($kind === 'service' ? 'is-service' : 'is-expense');
                                $amtCls = $kind === 'income' ? 'text-income' : ($kind === 'service' ? 'text-service' : 'text-expense');
                                $signedAmt = (float) ($item['signed_amount'] ?? 0);
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $idx + 1 }}</td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $item['entry_at'] }}</div>
                                    @if(($item['user_name'] ?? '-') !== '-')
                                        <small class="text-muted"><i class="far fa-user me-1"></i>{{ $item['user_name'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div>{{ $item['date'] }}</div>
                                    @if(!empty($item['time']))
                                        <small class="text-muted">{{ $item['time'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="rp-kind-badge {{ $kindCls }}">{{ $item['kind_label'] }}</span>
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $item['vehicle'] }}</div>
                                    <small class="text-muted">{{ $item['plate'] }} • {{ $item['ownership_label'] ?? '' }}</small>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $item['category'] }}</div>
                                    @if(($item['customer'] ?? '-') !== '-')
                                        <small class="text-muted"><i class="far fa-building me-1"></i>{{ $item['customer'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $item['payment_method'] ?? '-' }}</div>
                                    @if(($item['place'] ?? '-') !== '-')
                                        <small class="text-muted"><i class="fas fa-location-dot me-1"></i>{{ $item['place'] }}</small>
                                    @endif
                                </td>
                                <td class="rp-note-cell text-muted small" title="{{ $item['description'] }}">
                                    {{ \Illuminate\Support\Str::limit($item['description'], 80) }}
                                </td>
                                <td class="text-end text-muted">
                                    {{ ($item['odometer'] ?? 0) > 0 ? number_format($item['odometer'], 0, ',', '.') . ' km' : '-' }}
                                </td>
                                <td class="text-end fw-semibold {{ $amtCls }}">
                                    {{ $signedAmt > 0 ? '+' . $fmtRp($signedAmt) : $fmtRp($signedAmt) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 opacity-25 d-block"></i>
                                    Tidak ada data transaksi pada filter ini
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($logItems) > 0)
                        <tfoot id="rpTransactionLogFoot">
                            <tr>
                                <td colspan="9" class="fw-bold text-dark">TOTAL NET ({{ count($logItems) }} Transaksi)</td>
                                <td class="text-end fw-bold {{ $logTotalNet < 0 ? 'text-danger' : 'text-primary' }}">{{ $fmtRp($logTotalNet) }}</td>
                            </tr>
                        </tfoot>
                        @else
                        <tfoot id="rpTransactionLogFoot"></tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: VEHICLE REPORT -->
        <div class="tab-pane fade" id="tabVehicleReport" role="tabpanel">
            @php
                $totPurchasePrice = 0.0;
                $totFuelFills = 0;
                $totMaintCount = 0;
                $totFuelCost = 0.0;
                $totMaintCost = 0.0;
                $totExpensesCost = 0.0;
                foreach ($vehicleDetails as $vd) {
                    $totPurchasePrice += (float) ($vd['purchase_price'] ?? 0);
                    $totFuelFills += (int) $vd['total_fuel_fills'];
                    $totMaintCount += (int) $vd['total_maintenance'];
                    $totFuelCost += (float) $vd['fuel_cost'];
                    $totMaintCost += (float) $vd['maintenance_cost'];
                    $totExpensesCost += (float) $vd['total_expenses'];
                }
            @endphp
            <div class="rp-card">
                <div class="rp-card-header flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rp-header-icon"><i class="fas fa-id-card"></i></div>
                        <div>
                            <h5 class="rp-card-title mb-0">
                                Detail Kendaraan
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-1" id="vehicleDetailCountBadge">{{ count($vehicleDetails) }} Kendaraan</span>
                            </h5>
                            <small class="text-muted">Spesifikasi unit, perolehan, masa berlaku dokumen, dan statistik kumulatif seluruh unit terpilih</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="position-relative" style="min-width: 260px;">
                            <i class="fas fa-search position-absolute text-muted" style="left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px;"></i>
                            <input type="text" id="vehicleDetailSearchInput" class="form-control form-control-sm" placeholder="Cari nama, plat, merek, STNK, KIR..." style="padding-left: 31px; border-radius: 8px; height: 33px;">
                        </div>
                    </div>
                </div>

                <div class="table-responsive rp-veh-detail-scroll">
                    <table class="table rp-table mb-0" id="vehicleDetailReportTable">
                        <thead>
                            <tr>
                                <th class="rp-col-sticky-no">#</th>
                                <th class="rp-sortable rp-col-sticky-veh" data-veh-sort="name">Kendaraan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="ownership_label">Kepemilikan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="location_name">Lokasi <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="status_label">Status <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="brand">Brand <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="vehicle_type">Type <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="model">Model <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-center rp-sortable" data-veh-sort="year">Year <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-center rp-sortable" data-veh-sort="purchase_year">Tahun Perolehan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="purchase_price">Harga Perolehan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="color">Color <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="chassis_number">Chassis Number <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="engine_number">Engine Number <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="stnk_number">STNK Number <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="stnk_expiry_sort">STNK Expiry <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="kir_number">KIR Number <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="kir_expiry_sort">KIR Expiry <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="gps_expiry_sort">GPS Expiry <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="engine_type">Engine Type <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-veh-sort="transmission">Transmission <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="tank_capacity">Tank Capacity <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="latest_odometer">Latest Odometer <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="total_fuel_fills">Total Fuel Fills <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="avg_fuel_efficiency">Avg Consumption <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="total_maintenance">Total Maintenance <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="fuel_cost">Fuel Cost <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="maintenance_cost">Cost Maintenance <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end rp-sortable" data-veh-sort="total_expenses">Total Expenses <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="rpVehicleDetailBody">
                            @forelse($vehicleDetails as $idx => $vd)
                            <tr>
                                <td class="text-muted rp-col-sticky-no">{{ $idx + 1 }}</td>
                                <td class="rp-col-sticky-veh">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $vd['brand_logo'] }}" alt="" class="rp-brand-logo">
                                        <div>
                                            <a href="{{ $vd['url'] }}" class="rp-veh-link">{{ $vd['name'] }}</a>
                                            <div class="text-muted" style="font-size: 11.5px;">{{ $vd['license_plate'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="rp-own-badge {{ $vd['ownership_type'] === 'investor' ? 'is-investor' : 'is-company' }}">{{ $vd['ownership_label'] }}</span>
                                </td>
                                <td>{{ $vd['location_name'] }}</td>
                                <td>
                                    <span class="rp-status-badge {{ $vd['is_active'] ? 'is-active' : 'is-inactive' }}">{{ $vd['status_label'] }}</span>
                                </td>
                                <td>{{ $vd['brand'] }}</td>
                                <td>{{ $vd['vehicle_type'] }}</td>
                                <td>{{ $vd['model'] }}</td>
                                <td class="text-center">{{ $vd['year'] ?? '-' }}</td>
                                <td class="text-center fw-semibold">{{ $vd['purchase_year'] ?? '-' }}</td>
                                <td class="text-end fw-semibold text-primary">{{ $vd['purchase_price'] !== null ? $fmtRp($vd['purchase_price']) : '-' }}</td>
                                <td>{{ $vd['color'] }}</td>
                                <td class="font-monospace small">{{ $vd['chassis_number'] }}</td>
                                <td class="font-monospace small">{{ $vd['engine_number'] }}</td>
                                <td class="font-monospace small">{{ $vd['stnk_number'] }}</td>
                                <td>{{ $vd['stnk_expiry_date'] }}</td>
                                <td class="font-monospace small">{{ $vd['kir_number'] }}</td>
                                <td>{{ $vd['kir_expiry_date'] }}</td>
                                <td>{{ $vd['gps_expiry_date'] }}</td>
                                <td>{{ $vd['engine_type'] }}</td>
                                <td>{{ $vd['transmission'] }}</td>
                                <td class="text-end">{{ $vd['tank_capacity'] !== null ? number_format($vd['tank_capacity'], 0, ',', '.') . ' L' : '-' }}</td>
                                <td class="text-end fw-medium">{{ number_format($vd['latest_odometer'], 0, ',', '.') }} km</td>
                                <td class="text-end">{{ number_format($vd['total_fuel_fills']) }}</td>
                                <td class="text-end">{{ number_format($vd['avg_fuel_efficiency'], 1) }} km/L</td>
                                <td class="text-end">{{ number_format($vd['total_maintenance']) }}</td>
                                <td class="text-end">{{ $fmtRp($vd['fuel_cost']) }}</td>
                                <td class="text-end text-service">{{ $fmtRp($vd['maintenance_cost']) }}</td>
                                <td class="text-end fw-bold text-expense">{{ $fmtRp($vd['total_expenses']) }}</td>
                                <td class="rp-note-cell text-muted small" title="{{ $vd['notes'] }}">{{ $vd['notes'] }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="30" class="text-center py-5 text-muted">
                                    <i class="fas fa-truck fa-2x mb-2 opacity-25 d-block"></i>
                                    Tidak ada kendaraan yang sesuai filter
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($vehicleDetails) > 0)
                        <tfoot id="rpVehicleDetailFoot">
                            <tr>
                                <td class="rp-col-sticky-no"></td>
                                <td class="rp-col-sticky-veh fw-bold">TOTAL ({{ count($vehicleDetails) }} Unit)</td>
                                <td colspan="8"></td>
                                <td class="text-end fw-bold text-primary">{{ $fmtRp($totPurchasePrice) }}</td>
                                <td colspan="12"></td>
                                <td class="text-end fw-bold">{{ number_format($totFuelFills) }}</td>
                                <td></td>
                                <td class="text-end fw-bold">{{ number_format($totMaintCount) }}</td>
                                <td class="text-end fw-bold">{{ $fmtRp($totFuelCost) }}</td>
                                <td class="text-end fw-bold text-service">{{ $fmtRp($totMaintCost) }}</td>
                                <td class="text-end fw-bold text-expense">{{ $fmtRp($totExpensesCost) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                        @else
                        <tfoot id="rpVehicleDetailFoot"></tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: ORDER REPORT -->
        <div class="tab-pane fade" id="tabOrderReport" role="tabpanel">
            @php
                $orderItems = $orderDetails ?? [];
                $ordActiveCount = 0;
                $ordOverdueCount = 0;
                $ordDoneCount = 0;
                $ordTotPrice = 0.0;
                $ordTotPhotos = 0;
                foreach ($orderItems as $oi) {
                    $ordTotPrice += (float) ($oi['total_price'] ?? 0);
                    $ordTotPhotos += (int) ($oi['photos_count'] ?? 0);
                    if (!empty($oi['is_overdue'])) {
                        $ordOverdueCount++;
                    }
                    if (($oi['status_raw'] ?? '') === 'active') {
                        $ordActiveCount++;
                    } elseif (($oi['status_raw'] ?? '') === 'completed') {
                        $ordDoneCount++;
                    }
                }
            @endphp
            <div class="rp-card">
                <div class="rp-card-header flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rp-header-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <h5 class="rp-card-title mb-0">
                                Detail Order
                                <span class="badge bg-primary bg-opacity-10 text-primary ms-1" id="orderDetailCountBadge">{{ count($orderItems) }} Order</span>
                            </h5>
                            <small class="text-muted">Seluruh detail order kendaraan, pelanggan, durasi kontrak, tarif, status, dan serah terima</small>
                        </div>
                    </div>

                    <div class="rp-log-summary-pills">
                        <span class="rp-log-sum-chip is-income">
                            Active: <strong id="orderSumActiveVal">{{ number_format($ordActiveCount) }}</strong>
                        </span>
                        <span class="rp-log-sum-chip is-cost">
                            Lewat Jatuh Tempo: <strong id="orderSumOverdueVal">{{ number_format($ordOverdueCount) }}</strong>
                        </span>
                        <span class="rp-log-sum-chip">
                            Selesai: <strong id="orderSumDoneVal">{{ number_format($ordDoneCount) }}</strong>
                        </span>
                        <span class="rp-log-sum-chip is-net">
                            Estimasi Nilai: <strong id="orderSumPriceVal">{{ $fmtRp($ordTotPrice) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- Order Filter & Search Toolbar -->
                <div class="rp-log-toolbar">
                    <div class="rp-kind-pills" id="orderStatusPills" role="group" aria-label="Filter Status Order">
                        <button type="button" class="rp-kind-pill is-active" data-order-status="all">Semua</button>
                        <button type="button" class="rp-kind-pill" data-order-status="active">Active</button>
                        <button type="button" class="rp-kind-pill" data-order-status="overdue">Lewat Jatuh Tempo</button>
                        <button type="button" class="rp-kind-pill" data-order-status="due_soon">Due Soon</button>
                        <button type="button" class="rp-kind-pill" data-order-status="completed">Completed</button>
                        <button type="button" class="rp-kind-pill" data-order-status="cancelled">Cancelled</button>
                    </div>

                    <div class="rp-log-controls">
                        <select id="orderRentalTypeFilter" class="form-select form-select-sm rp-log-select" title="Filter Jenis Sewa">
                            <option value="all">Semua Jenis Sewa</option>
                            <option value="Sewa Harian">Sewa Harian</option>
                            <option value="Sewa Bulanan">Sewa Bulanan</option>
                        </select>

                        <select id="orderSortSelect" class="form-select form-select-sm rp-log-select" title="Urutan Order">
                            <option value="created_desc">Dibuat (Terbaru)</option>
                            <option value="created_asc">Dibuat (Terlama)</option>
                            <option value="start_desc">Start Date (Terbaru)</option>
                            <option value="start_asc">Start Date (Terlama)</option>
                            <option value="end_asc">End Date (Terdekat)</option>
                            <option value="end_desc">End Date (Terjauh)</option>
                            <option value="price_desc">Estimasi Biaya (Terbesar)</option>
                            <option value="price_asc">Estimasi Biaya (Terkecil)</option>
                            <option value="vehicle_asc">Kendaraan (A-Z)</option>
                        </select>

                        <div class="input-group input-group-sm rp-log-search-group">
                            <input type="text"
                                   id="orderDetailSearchInput"
                                   class="form-control"
                                   placeholder="Cari ID, kendaraan, plat, pelanggan, PIC..."
                                   autocomplete="off">
                            <button type="button" class="btn btn-primary" id="orderSearchBtn" title="Cari order">
                                <i class="fas fa-search me-1"></i>Cari
                            </button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="orderResetFilterBtn" title="Reset filter order">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive rp-veh-detail-scroll">
                    <table class="table rp-table mb-0" id="orderDetailReportTable">
                        <thead>
                            <tr>
                                <th class="rp-col-sticky-no">#</th>
                                <th class="rp-col-sticky-order">ID Order</th>
                                <th class="rp-sortable" data-ord-sort="vehicle">Kendaraan <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th>Kepemilikan</th>
                                <th>Lokasi</th>
                                <th>Pelanggan</th>
                                <th>PIC &amp; Kontak</th>
                                <th>Jenis Sewa</th>
                                <th class="rp-sortable" data-ord-sort="start">Start Date <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="rp-sortable" data-ord-sort="end">End Date <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th class="text-end">Durasi</th>
                                <th>Sisa / Keterlambatan</th>
                                <th>Status</th>
                                <th class="text-end rp-sortable" data-ord-sort="price">Estimasi Biaya <i class="fas fa-sort ms-1 opacity-50"></i></th>
                                <th>Tgl Selesai Aktual</th>
                                <th class="text-end">Foto</th>
                                <th class="rp-sortable" data-ord-sort="created">Dibuat Pada <i class="fas fa-sort ms-1 opacity-50"></i></th>
                            </tr>
                        </thead>
                        <tbody id="rpOrderDetailBody">
                            @forelse($orderItems as $idx => $ord)
                            @php
                                $stClr = $ord['status_color'] ?? 'secondary';
                                $stBadgeCls = match ($stClr) {
                                    'danger'  => 'bg-danger bg-opacity-10 text-danger',
                                    'warning' => 'bg-warning bg-opacity-10 text-warning',
                                    'success' => 'bg-success bg-opacity-10 text-success',
                                    default   => 'bg-secondary bg-opacity-10 text-secondary',
                                };
                            @endphp
                            <tr>
                                <td class="text-muted rp-col-sticky-no">{{ $idx + 1 }}</td>
                                <td class="rp-col-sticky-order">
                                    <a href="{{ $ord['url'] }}" class="rp-veh-link">{{ $ord['order_code'] }}</a>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="{{ $ord['brand_logo'] }}" alt="" class="rp-brand-logo">
                                        <div>
                                            <a href="{{ $ord['vehicle_url'] }}" class="rp-veh-link">{{ $ord['vehicle_name'] }}</a>
                                            <div class="text-muted" style="font-size: 11.5px;">
                                                {{ $ord['license_plate'] }}{{ $ord['vehicle_year'] ? ' • ' . $ord['vehicle_year'] : '' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="rp-own-badge {{ $ord['ownership_type'] === 'investor' ? 'is-investor' : 'is-company' }}">{{ $ord['ownership_label'] }}</span>
                                </td>
                                <td>{{ $ord['location_name'] }}</td>
                                <td>
                                    <div class="fw-medium text-dark">{{ ($ord['company_name'] ?? '-') !== '-' ? $ord['company_name'] : $ord['customer_name'] }}</div>
                                    @if(($ord['company_name'] ?? '-') !== '-' && $ord['customer_name'] !== $ord['company_name'])
                                        <small class="text-muted">{{ $ord['customer_name'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-dark">{{ $ord['pic_name'] }}</div>
                                    @if(($ord['contact_number'] ?? '-') !== '-')
                                        <small class="text-muted">{{ $ord['contact_number'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $ord['rental_type'] === 'Sewa Harian' ? 'bg-info bg-opacity-10 text-info' : 'bg-warning bg-opacity-10 text-warning' }}">
                                        {{ $ord['rental_type'] }}
                                    </span>
                                </td>
                                <td>{{ $ord['start_date'] }}</td>
                                <td>{{ $ord['end_date'] }}</td>
                                <td class="text-end">{{ number_format($ord['total_days']) }} hari</td>
                                <td class="small {{ !empty($ord['is_overdue']) ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $ord['remaining_label'] }}</td>
                                <td>
                                    <span class="badge {{ $stBadgeCls }}">{{ $ord['status_text'] }}</span>
                                </td>
                                <td class="text-end fw-semibold text-primary">{{ $fmtRp($ord['total_price']) }}</td>
                                <td class="text-muted small">{{ $ord['completed_at'] }}</td>
                                <td class="text-end">
                                    <a href="{{ $ord['url'] }}" class="text-decoration-none fw-medium">{{ number_format($ord['photos_count']) }} Foto</a>
                                </td>
                                <td class="text-muted small">{{ $ord['created_at'] }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="17" class="text-center py-5 text-muted">
                                    <i class="fas fa-clipboard-list fa-2x mb-2 opacity-25 d-block"></i>
                                    Tidak ada data order pada filter ini
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if(count($orderItems) > 0)
                        <tfoot id="rpOrderDetailFoot">
                            <tr>
                                <td class="rp-col-sticky-no"></td>
                                <td class="rp-col-sticky-order fw-bold">TOTAL ({{ count($orderItems) }})</td>
                                <td colspan="11"></td>
                                <td class="text-end fw-bold text-primary">{{ $fmtRp($ordTotPrice) }}</td>
                                <td></td>
                                <td class="text-end fw-bold">{{ number_format($ordTotPhotos) }} Foto</td>
                                <td></td>
                            </tr>
                        </tfoot>
                        @else
                        <tfoot id="rpOrderDetailFoot"></tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Filter Kendaraan (Gambar 2 Style, Raja Fleet Blue Theme) -->
<div class="modal fade" id="reportVehicleModal" tabindex="-1" aria-labelledby="reportVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
        <div class="modal-content rp-modal-card">
            <div class="rp-modal-header">
                <h5 class="rp-modal-title" id="reportVehicleModalLabel">Kendaraan</h5>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="rp-modal-icon-btn" id="rpToggleVehicleSearchBtn" title="Cari kendaraan / investor">
                        <i class="fas fa-search"></i>
                    </button>
                    <button type="button" class="rp-modal-icon-btn" data-bs-dismiss="modal" aria-label="Close" title="Tutup">
                        <i class="fas fa-times" style="font-size: 16px;"></i>
                    </button>
                </div>
            </div>

            <div class="rp-modal-search-box" id="rpVehicleSearchBox">
                <input type="text"
                       id="rpVehicleSearchInput"
                       class="form-control form-control-sm"
                       placeholder="Cari nama panggilan, plat nomor, atau investor..."
                       autocomplete="off">
            </div>

            <div class="rp-checklist" id="rpVehicleChecklist">
                <!-- Presets -->
                <div class="rp-checklist-group">Filter Cepat</div>
                <label class="rp-check-row" data-search="all semua kendaraan">
                    <input type="checkbox" class="rp-checkbox rp-chk-preset" value="all" {{ in_array('all', $selectedTokens, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-semibold text-dark" style="font-size: 14px;">All</div>
                        <div class="text-muted" style="font-size: 11.5px;">Semua kendaraan ({{ $vehicleOptions->count() }})</div>
                    </div>
                </label>
                <label class="rp-check-row" data-search="all active aktif semua kendaraan aktif">
                    <input type="checkbox" class="rp-checkbox rp-chk-preset" value="all_active" {{ in_array('all_active', $selectedTokens, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-semibold text-dark" style="font-size: 14px;">All Active</div>
                        <div class="text-muted" style="font-size: 11.5px;">Semua kendaraan aktif ({{ $vehicleOptions->where('is_active', true)->count() }})</div>
                    </div>
                </label>
                <label class="rp-check-row" data-search="all inactive nonaktif tidak aktif">
                    <input type="checkbox" class="rp-checkbox rp-chk-preset" value="all_inactive" {{ in_array('all_inactive', $selectedTokens, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-semibold text-dark" style="font-size: 14px;">All Inactive</div>
                        <div class="text-muted" style="font-size: 11.5px;">Semua kendaraan nonaktif ({{ $vehicleOptions->where('is_active', false)->count() }})</div>
                    </div>
                </label>

                @if(!($isInvestorUser ?? false))
                <!-- Ownership -->
                <div class="rp-checklist-group">Kepemilikan</div>
                <label class="rp-check-row" data-search="milik perusahaan company owned">
                    <input type="checkbox" class="rp-checkbox rp-chk-custom" value="company" {{ in_array('company', $selectedTokens, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-medium text-dark" style="font-size: 14px;">Milik Perusahaan</div>
                        <div class="text-muted" style="font-size: 11.5px;">Company Owned ({{ $companyVehicleCount }})</div>
                    </div>
                </label>
                @foreach($investorOptions as $inv)
                <label class="rp-check-row" data-search="investor {{ strtolower($inv->name) }}">
                    <input type="checkbox" class="rp-checkbox rp-chk-custom" value="investor_{{ $inv->id }}" {{ in_array('investor_' . $inv->id, $selectedTokens, true) ? 'checked' : '' }}>
                    <div>
                        <div class="fw-medium text-dark" style="font-size: 14px;">Investor - {{ $inv->name }}</div>
                        <div class="text-muted" style="font-size: 11.5px;">Investor • {{ $inv->vehicles_count ?? 0 }} kendaraan</div>
                    </div>
                </label>
                @endforeach
                @endif

                <!-- All Vehicles List -->
                <div class="rp-checklist-group">Daftar Kendaraan</div>
                @foreach($vehicleOptions as $veh)
                @php
                    $vOwnText = ($veh->ownership_type === 'investor')
                        ? ('Investor - ' . ($veh->investor->name ?? 'Investor'))
                        : 'Milik Perusahaan';
                @endphp
                <label class="rp-check-row" data-search="{{ strtolower(($veh->name ?? '') . ' ' . ($veh->license_plate ?? '') . ' ' . $vOwnText) }}">
                    <input type="checkbox" class="rp-checkbox rp-chk-custom" value="vehicle_{{ $veh->id }}" {{ in_array('vehicle_' . $veh->id, $selectedTokens, true) ? 'checked' : '' }}>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-medium text-dark text-truncate" style="font-size: 13.5px;">
                            {{ $veh->name }}
                            @if(!$veh->is_active)
                                <span class="badge bg-secondary bg-opacity-25 text-secondary ms-1" style="font-size: 10px;">Nonaktif</span>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size: 11.5px;">{{ $veh->license_plate ?: '-' }} • {{ $vOwnText }}</div>
                    </div>
                </label>
                @endforeach
            </div>

            <div class="rp-modal-footer">
                <span class="text-muted small" id="rpVehicleModalHint"></span>
                <button type="button" class="rp-btn-select" id="rpApplyVehicleFilterBtn">SELECT</button>
            </div>
        </div>
    </div>
</div>

@include('partials.period-filter-modal', [
    'modalId'      => 'reportPeriodModal',
    'idPrefix'     => 'rpPeriod',
    'activePeriod' => $period,
    'startValue'   => $start ?? '',
    'endValue'     => $end ?? '',
])

<style>
/* Raja Fleet Blue/Indigo Theme Overrides & Report Layout */
.report-page {
    padding-bottom: 24px;
}

.rp-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    padding: 0 20px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.rp-nav-tabs {
    border-bottom: none;
    gap: 6px;
}

.rp-nav-tabs .nav-link {
    border: none;
    border-bottom: 3px solid transparent;
    background: transparent;
    color: #64748b;
    font-weight: 600;
    font-size: 14px;
    padding: 15px 14px;
    transition: all 0.16s ease;
    display: inline-flex;
    align-items: center;
}

.rp-nav-tabs .nav-link:hover {
    color: #2563eb;
}

.rp-nav-tabs .nav-link.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
    background: transparent;
}

.rp-tab-badge {
    margin-left: 8px;
    background: #eff6ff;
    color: #1d4ed8;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
}

.rp-topbar-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 0;
}

.v2-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 13px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 500;
    line-height: 1;
    cursor: pointer;
    transition: all 0.16s ease;
    border: 1px solid #e4e4e7;
    background: #ffffff;
    color: #18181b;
    text-decoration: none;
    white-space: nowrap;
}

.v2-btn:hover {
    background: #f4f4f5;
    border-color: #d4d4d8;
    color: #09090b;
}

.rp-filter-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.rp-filter-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 36px;
    padding: 0 14px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    cursor: pointer;
    transition: all 0.16s ease;
}

.rp-filter-pill:hover {
    border-color: #93c5fd;
    background: #f8fafc;
}

.rp-filter-pill.is-active {
    border-color: #2563eb;
    background: #eff6ff;
    color: #1d4ed8;
}

.rp-pill-caret {
    font-size: 10px;
    color: #94a3b8;
}

.rp-filter-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 12.5px;
    color: #64748b;
}

.rp-meta-dot {
    color: #cbd5e1;
}

.rp-section-label {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    display: flex;
    align-items: center;
    padding-left: 10px;
    border-left: 3px solid #2563eb;
}

/* 5 KPI Cards Grid */
.rp-summary-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

@media (max-width: 1280px) {
    .rp-summary-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .rp-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .rp-summary-grid {
        grid-template-columns: 1fr;
    }
}

.rp-kpi-card {
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-top: 3px solid #cbd5e1;
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: transform 0.16s ease, box-shadow 0.16s ease;
}

.rp-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
}

.rp-kpi-income  { border-top-color: #16a34a; }
.rp-kpi-service { border-top-color: #ef4444; }
.rp-kpi-expense { border-top-color: #f97316; }
.rp-kpi-cost    { border-top-color: #e11d48; }
.rp-kpi-profit  { border-top-color: #2563eb; }
.rp-kpi-profit.is-loss { border-top-color: #dc2626; }

.rp-kpi-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}

.rp-kpi-title {
    font-size: 12.5px;
    font-weight: 600;
    color: #64748b;
}

.rp-kpi-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
}

.icon-income  { background: #f0fdf4; color: #16a34a; }
.icon-service { background: #fef2f2; color: #ef4444; }
.icon-expense { background: #fff7ed; color: #f97316; }
.icon-cost    { background: #fff1f2; color: #e11d48; }
.icon-profit  { background: #eff6ff; color: #2563eb; }
.rp-kpi-profit.is-loss .icon-profit { background: #fef2f2; color: #dc2626; }

.rp-kpi-value {
    font-size: 19px;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 4px;
    word-break: break-word;
}

.rp-kpi-sub {
    font-size: 11.5px;
    color: #94a3b8;
}

.text-income  { color: #15803d; }
.text-service { color: #dc2626; }
.text-expense { color: #ea580c; }
.text-cost    { color: #be123c; }

/* Card & Table */
.rp-card {
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.rp-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}

.rp-header-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #eff6ff;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}

.rp-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
}

/* Pie & Split Legend */
.rp-pie-wrap {
    position: relative;
    height: 235px;
    max-width: 260px;
    margin: 0 auto;
}

.rp-pie-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    text-align: center;
    padding: 0 26px;
}

.rp-pie-center-label {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

.rp-pie-center-val {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin-top: 2px;
}

.rp-split-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.rp-split-row {
    padding: 10px 14px;
    border: 1px solid #f1f5f9;
    border-radius: 10px;
    background: #fcfcfd;
}

.rp-split-row.is-baseline {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #f8fafc;
    border-color: #e2e8f0;
}

.rp-split-main {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 8px;
}

.rp-split-left {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.rp-dot {
    width: 10px;
    height: 10px;
    border-radius: 999px;
    flex-shrink: 0;
}

.rp-split-name {
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
}

.rp-split-hint {
    font-size: 11.5px;
    color: #64748b;
}

.rp-split-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

.rp-split-amount {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
}

.rp-split-pct {
    min-width: 54px;
    text-align: right;
    font-size: 13px;
    font-weight: 700;
    color: #475569;
}

.rp-split-bar-track {
    width: 100%;
    height: 6px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
}

.rp-split-bar-fill {
    height: 100%;
    border-radius: 999px;
    transition: width 0.3s ease;
}

/* Table */
.rp-table thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 14px;
    white-space: nowrap;
}

.rp-table tbody td {
    padding: 12px 14px;
    vertical-align: middle;
    font-size: 13px;
    border-bottom: 1px solid #f1f5f9;
    white-space: nowrap;
}

.rp-table tbody tr:hover {
    background: #f8fafc;
}

.rp-table tfoot td {
    background: #f8fafc;
    border-top: 2px solid #e2e8f0;
    padding: 13px 14px;
    font-size: 13.5px;
    white-space: nowrap;
}

.rp-sortable {
    cursor: pointer;
    user-select: none;
}

.rp-sortable:hover {
    color: #2563eb;
}

.rp-brand-logo {
    width: 24px;
    height: 24px;
    object-fit: contain;
    flex-shrink: 0;
}

.rp-veh-link {
    font-weight: 600;
    color: #0f172a;
    text-decoration: none;
}

.rp-veh-link:hover {
    color: #2563eb;
    text-decoration: underline;
}

.rp-own-badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
}

.rp-own-badge.is-company {
    background: #eff6ff;
    color: #1d4ed8;
}

.rp-own-badge.is-investor {
    background: #f5f3ff;
    color: #6d28d9;
}

.rp-status-badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
}

.rp-status-badge.is-active {
    background: #ecfdf5;
    color: #047857;
}

.rp-status-badge.is-inactive {
    background: #f1f5f9;
    color: #475569;
}

.rp-veh-detail-scroll {
    overflow-x: auto;
    position: relative;
}

.rp-col-sticky-no {
    position: sticky;
    left: 0;
    width: 46px;
    min-width: 46px;
    max-width: 46px;
    z-index: 2;
    background: #fff;
}

.rp-col-sticky-veh {
    position: sticky;
    left: 46px;
    min-width: 210px;
    z-index: 2;
    background: #fff;
    box-shadow: 2px 0 6px -2px rgba(15, 23, 42, 0.08);
}

.rp-table thead th.rp-col-sticky-no,
.rp-table thead th.rp-col-sticky-veh,
.rp-table tfoot td.rp-col-sticky-no,
.rp-table tfoot td.rp-col-sticky-veh {
    background: #f8fafc;
    z-index: 3;
}

.rp-table tbody tr:hover td.rp-col-sticky-no,
.rp-table tbody tr:hover td.rp-col-sticky-veh {
    background: #f8fafc;
}

.rp-note-cell {
    max-width: 240px;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Log Transaksi Toolbar & Badges */
.rp-log-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.rp-kind-pills {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
}

.rp-kind-pill {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
    padding: 5px 12px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.rp-kind-pill:hover {
    border-color: #93c5fd;
    color: #1d4ed8;
}

.rp-kind-pill.is-active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}

.rp-log-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.rp-log-select {
    width: auto;
    min-width: 170px;
    border-radius: 8px;
    height: 33px;
    font-size: 12.5px;
}

.rp-log-search-group {
    flex: 1 1 260px;
    max-width: 380px;
}

.rp-log-search-group .form-control {
    height: 33px;
    border-top-left-radius: 8px;
    border-bottom-left-radius: 8px;
    font-size: 12.5px;
}

.rp-log-search-group .btn {
    height: 33px;
    font-size: 12.5px;
    font-weight: 600;
}

.rp-log-summary-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.rp-log-sum-chip {
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
}

.rp-log-sum-chip.is-income strong { color: #16a34a; }
.rp-log-sum-chip.is-cost strong { color: #dc2626; }
.rp-log-sum-chip.is-net strong { color: #2563eb; }
.rp-log-sum-chip.is-loss strong { color: #dc2626; }

.rp-kind-badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
}

.rp-kind-badge.is-income {
    background: #dcfce7;
    color: #15803d;
}

.rp-kind-badge.is-service {
    background: #fee2e2;
    color: #b91c1c;
}

.rp-kind-badge.is-expense {
    background: #fef3c7;
    color: #b45309;
}

/* Vehicle Modal (Raja Fleet Blue Theme - NOT Drivvo green) */
.rp-modal-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18);
    overflow: hidden;
}

.rp-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
}

.rp-modal-title {
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

.rp-modal-icon-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 8px;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.rp-modal-icon-btn:hover {
    background: #eff6ff;
}

.rp-modal-search-box {
    display: none;
    padding: 10px 20px;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
}

.rp-modal-search-box.show {
    display: block;
}

.rp-checklist {
    max-height: 360px;
    overflow-y: auto;
    padding-bottom: 6px;
}

.rp-checklist-group {
    padding: 8px 20px 4px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: #64748b;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
}

.rp-check-row {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 11px 20px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    user-select: none;
    transition: background 0.14s ease;
}

.rp-check-row:hover {
    background: #f8fafc;
}

.rp-checkbox {
    appearance: none;
    -webkit-appearance: none;
    width: 19px;
    height: 19px;
    border: 2px solid #94a3b8;
    border-radius: 5px;
    background: #ffffff;
    cursor: pointer;
    position: relative;
    flex-shrink: 0;
    transition: all 0.14s ease;
}

.rp-checkbox:checked {
    background: #2563eb;
    border-color: #2563eb;
}

.rp-checkbox:checked::after {
    content: "";
    position: absolute;
    left: 5px;
    top: 1.5px;
    width: 5px;
    height: 9px;
    border: solid #ffffff;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.rp-modal-footer {
    padding: 14px 20px 16px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.rp-btn-select {
    background: #2563eb;
    color: #ffffff;
    border: none;
    border-radius: 999px;
    padding: 8px 26px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: background 0.15s ease;
}

.rp-btn-select:hover {
    background: #1d4ed8;
}

/* Override shared period-filter-modal teal accents to Raja Fleet Blue inside Reports */
#reportPeriodModal .ownership-icon-btn,
#reportPeriodModal .period-opt-row.is-selected,
#reportPeriodModal .period-opt-row .period-check-icon,
#reportPeriodModal .drivvo-outlined-field:focus-within label {
    color: #2563eb;
}

#reportPeriodModal .period-opt-row.is-selected {
    background: #eff6ff;
    color: #1d4ed8;
}

#reportPeriodModal .btn-ownership-select {
    background: #2563eb;
}

#reportPeriodModal .btn-ownership-select:hover {
    background: #1d4ed8;
}

#reportPeriodModal .drivvo-outlined-field:focus-within {
    border-color: #2563eb;
}

.rp-col-sticky-order {
    position: sticky;
    left: 46px;
    min-width: 96px;
    z-index: 2;
    background: #fff;
    box-shadow: 2px 0 6px -2px rgba(15, 23, 42, 0.08);
}

.rp-table thead th.rp-col-sticky-order,
.rp-table tfoot td.rp-col-sticky-order {
    background: #f8fafc;
    z-index: 3;
}

.rp-table tbody tr:hover td.rp-col-sticky-order {
    background: #f8fafc;
}

.rp-content-wrap.is-loading {
    opacity: 0.55;
    pointer-events: none;
    transition: opacity 0.15s ease;
}
</style>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = @json(route('reports.index'));
    const exportGeneralUrl = @json(route('reports.download.general'));
    const exportDetailUrl = @json(route('reports.download.detail'));
    const exportVehicleUrl = @json(route('reports.download.vehicle'));
    const exportOrderUrl = @json(route('reports.download.order'));

    const state = {
        vehicles: @json($selectedTokens),
        period: @json($period),
        start: @json($start ?? ''),
        end: @json($end ?? ''),
        rows: @json($vehicleRows),
        vehicleDetails: @json($vehicleDetails),
        orderDetails: @json($orderDetails ?? []),
        logs: @json($details['logs'] ?? []),
        logCategories: @json($details['categories'] ?? []),
        sortKey: 'name',
        sortDir: 'asc',
        vehSortKey: 'name',
        vehSortDir: 'asc',
        logKind: 'all',
        logCategory: 'all',
        logSort: 'entry_desc',
        logQuery: '',
        orderStatus: 'all',
        orderRentalType: 'all',
        orderSort: 'created_desc',
        orderQuery: '',
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtRp(val) {
        const num = Number(val) || 0;
        const formatted = 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Math.abs(num)));
        return num < 0 ? '-' + formatted : formatted;
    }

    function fmtPct(val) {
        return (Number(val) || 0).toFixed(1) + '%';
    }

    function buildQueryParams(extra) {
        const params = new URLSearchParams();
        const toks = (state.vehicles && state.vehicles.length) ? state.vehicles : ['all_active'];
        toks.forEach(t => params.append('vehicles[]', t));
        params.set('period', state.period);
        if (state.period === 'custom' && state.start && state.end) {
            params.set('start', state.start);
            params.set('end', state.end);
        }
        if (extra && extra.partial) {
            params.set('partial', '1');
        }
        return params;
    }

    // ---- Tabs Export Switcher ----
    const btnExportGeneral = document.getElementById('btnExportGeneral');
    const btnExportDetail = document.getElementById('btnExportDetail');
    const btnExportVehicle = document.getElementById('btnExportVehicle');
    const btnExportOrder = document.getElementById('btnExportOrder');
    const periodTriggerEl = document.getElementById('rpPeriodTriggerBtn');
    const metaPeriodChipEl = document.getElementById('rpMetaPeriodChip');
    const metaPeriodDotEl = document.getElementById('rpMetaPeriodDot');
    const metaRecordDotEl = document.getElementById('rpMetaRecordDot');
    const metaRecordChipEl = document.getElementById('rpMetaRecordChip');
    const metaVehicleSummaryChipEl = document.getElementById('rpMetaVehicleSummaryChip');
    const metaVehicleSummaryTextEl = document.getElementById('rpMetaVehicleSummaryText');

    function setActiveReportTab(tabName) {
        btnExportGeneral?.classList.toggle('d-none', tabName !== 'perf');
        btnExportDetail?.classList.toggle('d-none', tabName !== 'perf' && tabName !== 'detail');
        btnExportVehicle?.classList.toggle('d-none', tabName !== 'vehicle');
        btnExportOrder?.classList.toggle('d-none', tabName !== 'order');

        const hidePeriod = tabName === 'vehicle' || tabName === 'order';
        periodTriggerEl?.classList.toggle('d-none', hidePeriod);
        metaPeriodChipEl?.classList.toggle('d-none', hidePeriod);
        metaPeriodDotEl?.classList.toggle('d-none', hidePeriod);
        metaRecordDotEl?.classList.toggle('d-none', hidePeriod);
        metaRecordChipEl?.classList.toggle('d-none', hidePeriod);
        metaVehicleSummaryChipEl?.classList.toggle('d-none', !hidePeriod);
        if (metaVehicleSummaryTextEl && hidePeriod) {
            metaVehicleSummaryTextEl.textContent = tabName === 'order'
                ? 'Seluruh Riwayat Order & Kontrak Sewa Unit'
                : 'Data Master, Perolehan & Statistik Kumulatif Unit';
        }
    }

    document.getElementById('tab-perf-btn')?.addEventListener('shown.bs.tab', () => setActiveReportTab('perf'));
    document.getElementById('tab-detail-btn')?.addEventListener('shown.bs.tab', () => setActiveReportTab('detail'));
    document.getElementById('tab-vehicle-btn')?.addEventListener('shown.bs.tab', () => setActiveReportTab('vehicle'));
    document.getElementById('tab-order-btn')?.addEventListener('shown.bs.tab', () => setActiveReportTab('order'));

    btnExportGeneral?.addEventListener('click', function () {
        window.location.href = exportGeneralUrl + '?' + buildQueryParams().toString();
    });
    btnExportDetail?.addEventListener('click', function () {
        const params = buildQueryParams();
        if (state.logKind && state.logKind !== 'all') params.set('kind', state.logKind);
        if (state.logCategory && state.logCategory !== 'all') params.set('category', state.logCategory);
        if (state.logQuery) params.set('q', state.logQuery);
        if (state.logSort && state.logSort !== 'entry_desc') params.set('log_sort', state.logSort);
        window.location.href = exportDetailUrl + '?' + params.toString();
    });
    btnExportVehicle?.addEventListener('click', function () {
        window.location.href = exportVehicleUrl + '?' + buildQueryParams().toString();
    });
    btnExportOrder?.addEventListener('click', function () {
        const params = buildQueryParams();
        if (state.orderStatus && state.orderStatus !== 'all') params.set('order_status', state.orderStatus);
        if (state.orderRentalType && state.orderRentalType !== 'all') params.set('rental_type', state.orderRentalType);
        if (state.orderQuery) params.set('q', state.orderQuery);
        if (state.orderSort && state.orderSort !== 'created_desc') params.set('order_sort', state.orderSort);
        window.location.href = exportOrderUrl + '?' + params.toString();
    });

    // ---- Vehicle Filter Modal (Gambar 2 interaction) ----
    const presetChks = Array.from(document.querySelectorAll('.rp-chk-preset'));
    const customChks = Array.from(document.querySelectorAll('.rp-chk-custom'));
    const vehHintEl  = document.getElementById('rpVehicleModalHint');
    const vehSearchBtn = document.getElementById('rpToggleVehicleSearchBtn');
    const vehSearchBox = document.getElementById('rpVehicleSearchBox');
    const vehSearchInp = document.getElementById('rpVehicleSearchInput');

    function updateVehicleModalHint() {
        if (!vehHintEl) return;
        const checkedPresets = presetChks.filter(c => c.checked);
        const checkedCustoms = customChks.filter(c => c.checked);
        if (checkedPresets.length > 0) {
            const labels = { all: 'Semua Kendaraan', all_active: 'All Active', all_inactive: 'All Inactive' };
            vehHintEl.textContent = labels[checkedPresets[0].value] || checkedPresets[0].value;
        } else if (checkedCustoms.length > 0) {
            vehHintEl.textContent = checkedCustoms.length + ' filter dipilih';
        } else {
            vehHintEl.textContent = 'All Active';
        }
    }

    presetChks.forEach(chk => {
        chk.addEventListener('change', function () {
            if (this.checked) {
                presetChks.forEach(p => { if (p !== this) p.checked = false; });
                customChks.forEach(c => { c.checked = false; });
            } else if (!presetChks.some(p => p.checked) && !customChks.some(c => c.checked)) {
                const activeDefault = presetChks.find(p => p.value === 'all_active');
                if (activeDefault) activeDefault.checked = true;
            }
            updateVehicleModalHint();
        });
    });

    customChks.forEach(chk => {
        chk.addEventListener('change', function () {
            if (this.checked) {
                presetChks.forEach(p => { p.checked = false; });
            } else if (!customChks.some(c => c.checked) && !presetChks.some(p => p.checked)) {
                const activeDefault = presetChks.find(p => p.value === 'all_active');
                if (activeDefault) activeDefault.checked = true;
            }
            updateVehicleModalHint();
        });
    });
    updateVehicleModalHint();

    vehSearchBtn?.addEventListener('click', function () {
        vehSearchBox?.classList.toggle('show');
        if (vehSearchBox?.classList.contains('show')) {
            vehSearchInp?.focus();
        } else if (vehSearchInp) {
            vehSearchInp.value = '';
            document.querySelectorAll('#rpVehicleChecklist .rp-check-row').forEach(r => r.style.display = 'flex');
        }
    });

    vehSearchInp?.addEventListener('input', function () {
        const kw = this.value.trim().toLowerCase();
        document.querySelectorAll('#rpVehicleChecklist .rp-check-row').forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            row.style.display = (!kw || hay.includes(kw)) ? 'flex' : 'none';
        });
    });

    document.getElementById('reportVehicleModal')?.addEventListener('show.bs.modal', function () {
        const activeTokens = (state.vehicles && state.vehicles.length) ? state.vehicles : ['all_active'];
        presetChks.forEach(c => { c.checked = activeTokens.includes(c.value); });
        customChks.forEach(c => { c.checked = activeTokens.includes(c.value); });
        if (vehSearchInp) {
            vehSearchInp.value = '';
            document.querySelectorAll('#rpVehicleChecklist .rp-check-row').forEach(r => r.style.display = 'flex');
        }
        vehSearchBox?.classList.remove('show');
        updateVehicleModalHint();
    });

    document.getElementById('rpApplyVehicleFilterBtn')?.addEventListener('click', function () {
        const chosenPresets = presetChks.filter(c => c.checked).map(c => c.value);
        const chosenCustoms = customChks.filter(c => c.checked).map(c => c.value);
        state.vehicles = chosenPresets.length ? [chosenPresets[0]] : (chosenCustoms.length ? chosenCustoms : ['all_active']);

        const modalEl = document.getElementById('reportVehicleModal');
        if (modalEl && window.bootstrap) {
            window.bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        refreshReport();
    });

    // ---- Period Modal ----
    window.initPeriodFilterModal?.({
        modalId: 'reportPeriodModal',
        todayStr: @json(date('Y-m-d')),
        monthStartStr: @json(date('Y-m-01')),
        getState: () => ({ period: state.period, start: state.start, end: state.end }),
        onApply: ({ period, start, end }) => {
            state.period = period;
            if (period === 'custom') {
                state.start = start;
                state.end = end;
            }
            refreshReport();
        }
    });

    // ---- Pie Chart ----
    const pieCanvas = document.getElementById('performancePieChart');
    let pieChart = null;

    function buildPieConfig(pie) {
        if (pie.chart_mode === 'income_split') {
            return {
                labels: ['Service', 'Pengeluaran', 'Laba Bersih'],
                values: [pie.service_cost, pie.expense_cost, Math.max(0, pie.profit)],
                colors: ['#ef4444', '#f97316', '#2563eb'],
                incomeTotal: pie.total_income,
            };
        }
        if ((pie.service_cost + pie.expense_cost) > 0) {
            return {
                labels: ['Service', 'Pengeluaran'],
                values: [pie.service_cost, pie.expense_cost],
                colors: ['#ef4444', '#f97316'],
                incomeTotal: pie.total_income,
            };
        }
        return {
            labels: ['Belum ada data'],
            values: [1],
            colors: ['#e2e8f0'],
            incomeTotal: 0,
            empty: true,
        };
    }

    function initOrUpdatePie(pie) {
        if (!pieCanvas || typeof Chart === 'undefined') return;
        const cfg = buildPieConfig(pie);

        if (!pieChart) {
            pieChart = new Chart(pieCanvas, {
                type: 'doughnut',
                data: {
                    labels: cfg.labels,
                    datasets: [{
                        data: cfg.values,
                        backgroundColor: cfg.colors,
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverOffset: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: !cfg.empty,
                            callbacks: {
                                label: function (ctx) {
                                    const val = ctx.parsed || 0;
                                    const denom = cfg.incomeTotal > 0 ? cfg.incomeTotal : (cfg.values.reduce((a, b) => a + b, 0) || 1);
                                    const pct = ((val / denom) * 100).toFixed(1);
                                    return ctx.label + ': ' + fmtRp(val) + ' (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });
        } else {
            pieChart.data.labels = cfg.labels;
            pieChart.data.datasets[0].data = cfg.values;
            pieChart.data.datasets[0].backgroundColor = cfg.colors;
            pieChart.options.plugins.tooltip.enabled = !cfg.empty;
            pieChart.options.plugins.tooltip.callbacks.label = function (ctx) {
                const val = ctx.parsed || 0;
                const denom = cfg.incomeTotal > 0 ? cfg.incomeTotal : (cfg.values.reduce((a, b) => a + b, 0) || 1);
                const pct = ((val / denom) * 100).toFixed(1);
                return ctx.label + ': ' + fmtRp(val) + ' (' + pct + '%)';
            };
            pieChart.update();
        }
    }

    initOrUpdatePie(@json($pie));

    // ---- Table Search & Sorting ----
    const tblSearchInput = document.getElementById('vehicleTableSearchInput');
    const hideZeroChk = document.getElementById('hideZeroVehiclesChk');

    function renderVehicleTable() {
        const tbody = document.getElementById('rpVehicleTableBody');
        const tfoot = document.getElementById('rpVehicleTableFooter');
        const countBadge = document.getElementById('vehicleTableCountBadge');
        if (!tbody) return;

        const kw = (tblSearchInput?.value || '').trim().toLowerCase();
        const hideZero = !!(hideZeroChk?.checked);

        const filtered = (state.rows || []).filter(r => {
            if (hideZero && r.income === 0 && r.service === 0 && r.expense === 0) return false;
            if (kw) {
                const hay = (r.name + ' ' + r.license_plate + ' ' + r.ownership_label).toLowerCase();
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        filtered.sort((a, b) => {
            const av = a[state.sortKey];
            const bv = b[state.sortKey];
            if (typeof av === 'number' && typeof bv === 'number') {
                return state.sortDir === 'asc' ? (av - bv) : (bv - av);
            }
            return state.sortDir === 'asc'
                ? String(av).localeCompare(String(bv))
                : String(bv).localeCompare(String(av));
        });

        if (countBadge) countBadge.textContent = filtered.length + ' Kendaraan';

        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-car fa-2x mb-2 opacity-25 d-block"></i>Tidak ada kendaraan yang sesuai filter</td></tr>';
            if (tfoot) tfoot.classList.add('d-none');
            return;
        }

        let sumInc = 0, sumSvc = 0, sumExp = 0, sumCost = 0, sumProfit = 0;
        tbody.innerHTML = filtered.map((r, i) => {
            sumInc += r.income;
            sumSvc += r.service;
            sumExp += r.expense;
            sumCost += r.total_cost;
            sumProfit += r.profit;
            const ownCls = r.ownership_type === 'investor' ? 'is-investor' : 'is-company';
            const profCls = r.profit < 0 ? 'text-danger' : 'text-primary';
            const inactiveBadge = r.is_active ? '' : '<span class="badge bg-secondary bg-opacity-25 text-secondary ms-1" style="font-size:10px;">Nonaktif</span>';

            return `<tr>
                <td class="text-muted">${i + 1}</td>
                <td><span class="rp-own-badge ${ownCls}">${escapeHtml(r.ownership_label)}</span></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="${escapeHtml(r.brand_logo)}" alt="" class="rp-brand-logo">
                        <div>
                            <a href="${escapeHtml(r.url)}" class="rp-veh-link">${escapeHtml(r.name)}</a>
                            <div class="text-muted" style="font-size:11.5px;">${escapeHtml(r.license_plate)} ${inactiveBadge}</div>
                        </div>
                    </div>
                </td>
                <td class="text-end fw-medium text-income">${fmtRp(r.income)}</td>
                <td class="text-end">${fmtRp(r.service)}</td>
                <td class="text-end">${fmtRp(r.expense)}</td>
                <td class="text-end fw-semibold text-cost">${fmtRp(r.total_cost)}</td>
                <td class="text-end fw-bold ${profCls}">${fmtRp(r.profit)}</td>
            </tr>`;
        }).join('');

        if (tfoot) {
            tfoot.classList.remove('d-none');
            tfoot.querySelector('td:first-child').textContent = 'TOTAL (' + filtered.length + ' Kendaraan)';
            document.getElementById('tfootIncomeVal').textContent = fmtRp(sumInc);
            document.getElementById('tfootServiceVal').textContent = fmtRp(sumSvc);
            document.getElementById('tfootExpenseVal').textContent = fmtRp(sumExp);
            document.getElementById('tfootCostVal').textContent = fmtRp(sumCost);
            const tfProf = document.getElementById('tfootProfitVal');
            tfProf.textContent = fmtRp(sumProfit);
            tfProf.className = 'text-end fw-bold ' + (sumProfit < 0 ? 'text-danger' : 'text-primary');
        }
    }

    tblSearchInput?.addEventListener('input', renderVehicleTable);
    hideZeroChk?.addEventListener('change', renderVehicleTable);

    document.querySelectorAll('#vehiclePerformanceTable th.rp-sortable').forEach(th => {
        th.addEventListener('click', function () {
            const key = this.dataset.sortKey;
            if (!key) return;
            if (state.sortKey === key) {
                state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                state.sortKey = key;
                state.sortDir = (key === 'name' || key === 'ownership_label') ? 'asc' : 'desc';
            }
            renderVehicleTable();
        });
    });

    function populateLogCategories() {
        const sel = document.getElementById('logCategoryFilter');
        if (!sel) return;
        const cats = state.logCategories || [];
        const current = state.logCategory || 'all';
        const options = ['<option value="all">Semua Kategori</option>']
            .concat(cats.map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`));
        sel.innerHTML = options.join('');
        state.logCategory = cats.includes(current) ? current : 'all';
        sel.value = state.logCategory;
    }

    function renderTransactionLogTable() {
        const tbody = document.getElementById('rpTransactionLogBody');
        const tfoot = document.getElementById('rpTransactionLogFoot');
        const badge = document.getElementById('logCountBadge');
        const resetBtn = document.getElementById('logResetFilterBtn');
        if (!tbody || !tfoot) return;

        const kind = state.logKind || 'all';
        const cat = (state.logCategory || 'all').toLowerCase();
        const kw = (state.logQuery || '').trim().toLowerCase();
        const sortMode = state.logSort || 'entry_desc';

        const hasSubFilter = kind !== 'all' || cat !== 'all' || kw !== '' || sortMode !== 'entry_desc';
        resetBtn?.classList.toggle('d-none', !hasSubFilter);

        let list = (state.logs || []).filter(r => {
            if (kind !== 'all' && r.kind !== kind) return false;
            if (cat !== 'all' && String(r.category || '').toLowerCase() !== cat) return false;
            if (kw) {
                const hay = [
                    r.ownership_label, r.vehicle_status, r.entry_at, r.date,
                    r.kind_label, r.vehicle, r.plate, r.category, r.customer,
                    r.description, r.user_name, r.payment_method, r.place
                ].join(' ').toLowerCase();
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        list = [...list].sort((a, b) => {
            if (sortMode === 'entry_asc') return String(a.entry_sort).localeCompare(String(b.entry_sort));
            if (sortMode === 'date_desc') return String(b.date_sort).localeCompare(String(a.date_sort)) || String(b.entry_sort).localeCompare(String(a.entry_sort));
            if (sortMode === 'date_asc') return String(a.date_sort).localeCompare(String(b.date_sort)) || String(a.entry_sort).localeCompare(String(b.entry_sort));
            if (sortMode === 'amount_desc') return (Number(b.amount) - Number(a.amount)) || String(b.entry_sort).localeCompare(String(a.entry_sort));
            if (sortMode === 'amount_asc') return (Number(a.amount) - Number(b.amount)) || String(b.entry_sort).localeCompare(String(a.entry_sort));
            return String(b.entry_sort).localeCompare(String(a.entry_sort));
        });

        let sumInc = 0, sumCost = 0;
        list.forEach(r => {
            if (r.kind === 'income') sumInc += Number(r.amount || 0);
            else sumCost += Number(r.amount || 0);
        });
        const sumNet = sumInc - sumCost;

        if (badge) badge.textContent = new Intl.NumberFormat('id-ID').format(list.length) + ' Transaksi';
        const sumIncEl = document.getElementById('logSumIncomeVal');
        const sumCostEl = document.getElementById('logSumCostVal');
        const sumNetEl = document.getElementById('logSumNetVal');
        const sumNetChip = document.getElementById('logSumNetChip');
        if (sumIncEl) sumIncEl.textContent = fmtRp(sumInc);
        if (sumCostEl) sumCostEl.textContent = fmtRp(sumCost);
        if (sumNetEl) sumNetEl.textContent = fmtRp(sumNet);
        if (sumNetChip) sumNetChip.className = 'rp-log-sum-chip ' + (sumNet < 0 ? 'is-loss' : 'is-net');

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-5 text-muted"><i class="fas fa-inbox fa-2x mb-2 opacity-25 d-block"></i>Tidak ada data transaksi pada filter ini</td></tr>';
            tfoot.innerHTML = '';
            return;
        }

        tbody.innerHTML = list.map((it, idx) => {
            const kindCls = it.kind === 'income' ? 'is-income' : (it.kind === 'service' ? 'is-service' : 'is-expense');
            const amtCls = it.kind === 'income' ? 'text-income' : (it.kind === 'service' ? 'text-service' : 'text-expense');
            const signed = Number(it.signed_amount || 0);
            const signedText = signed > 0 ? ('+' + fmtRp(signed)) : fmtRp(signed);
            const odoText = Number(it.odometer || 0) > 0 ? (new Intl.NumberFormat('id-ID').format(Math.round(it.odometer)) + ' km') : '-';
            const userHtml = (it.user_name && it.user_name !== '-') ? `<small class="text-muted"><i class="far fa-user me-1"></i>${escapeHtml(it.user_name)}</small>` : '';
            const timeHtml = it.time ? `<small class="text-muted">${escapeHtml(it.time)}</small>` : '';
            const custHtml = (it.customer && it.customer !== '-') ? `<small class="text-muted"><i class="far fa-building me-1"></i>${escapeHtml(it.customer)}</small>` : '';
            const placeHtml = (it.place && it.place !== '-') ? `<small class="text-muted"><i class="fas fa-location-dot me-1"></i>${escapeHtml(it.place)}</small>` : '';
            const descShort = String(it.description || '-').slice(0, 80);

            return `<tr>
                <td class="text-muted">${idx + 1}</td>
                <td><div class="fw-medium text-dark">${escapeHtml(it.entry_at)}</div>${userHtml}</td>
                <td><div>${escapeHtml(it.date)}</div>${timeHtml}</td>
                <td><span class="rp-kind-badge ${kindCls}">${escapeHtml(it.kind_label)}</span></td>
                <td><div class="fw-medium">${escapeHtml(it.vehicle)}</div><small class="text-muted">${escapeHtml(it.plate)} • ${escapeHtml(it.ownership_label || '')}</small></td>
                <td><div class="fw-medium text-dark">${escapeHtml(it.category)}</div>${custHtml}</td>
                <td><div class="fw-medium text-dark">${escapeHtml(it.payment_method || '-')}</div>${placeHtml}</td>
                <td class="rp-note-cell text-muted small" title="${escapeHtml(it.description)}">${escapeHtml(descShort)}</td>
                <td class="text-end text-muted">${escapeHtml(odoText)}</td>
                <td class="text-end fw-semibold ${amtCls}">${escapeHtml(signedText)}</td>
            </tr>`;
        }).join('');

        tfoot.innerHTML = `<tr>
            <td colspan="9" class="fw-bold text-dark">TOTAL NET (${list.length} Transaksi)</td>
            <td class="text-end fw-bold ${sumNet < 0 ? 'text-danger' : 'text-primary'}">${fmtRp(sumNet)}</td>
        </tr>`;
    }

    function renderDetailsTables(details) {
        state.logs = (details && details.logs) ? details.logs : [];
        state.logCategories = (details && details.categories) ? details.categories : [];
        populateLogCategories();
        renderTransactionLogTable();
    }

    document.querySelectorAll('#logKindPills .rp-kind-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#logKindPills .rp-kind-pill').forEach(b => b.classList.remove('is-active'));
            this.classList.add('is-active');
            state.logKind = this.getAttribute('data-kind') || 'all';
            renderTransactionLogTable();
        });
    });

    document.getElementById('logCategoryFilter')?.addEventListener('change', function () {
        state.logCategory = this.value || 'all';
        renderTransactionLogTable();
    });

    document.getElementById('logSortSelect')?.addEventListener('change', function () {
        state.logSort = this.value || 'entry_desc';
        renderTransactionLogTable();
    });

    const logSearchInp = document.getElementById('logSearchInput');
    logSearchInp?.addEventListener('input', function () {
        state.logQuery = this.value;
        renderTransactionLogTable();
    });
    logSearchInp?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            state.logQuery = this.value;
            renderTransactionLogTable();
        }
    });
    document.getElementById('logSearchBtn')?.addEventListener('click', function () {
        state.logQuery = logSearchInp?.value || '';
        renderTransactionLogTable();
    });
    document.getElementById('logResetFilterBtn')?.addEventListener('click', function () {
        state.logKind = 'all';
        state.logCategory = 'all';
        state.logSort = 'entry_desc';
        state.logQuery = '';
        document.querySelectorAll('#logKindPills .rp-kind-pill').forEach(b => {
            b.classList.toggle('is-active', b.getAttribute('data-kind') === 'all');
        });
        const catEl = document.getElementById('logCategoryFilter');
        const sortEl = document.getElementById('logSortSelect');
        if (catEl) catEl.value = 'all';
        if (sortEl) sortEl.value = 'entry_desc';
        if (logSearchInp) logSearchInp.value = '';
        renderTransactionLogTable();
    });

    document.querySelectorAll('#transactionLogTable .rp-sortable[data-log-sort]').forEach(th => {
        th.addEventListener('click', function () {
            const base = this.getAttribute('data-log-sort');
            if (!base) return;
            state.logSort = state.logSort === `${base}_desc` ? `${base}_asc` : `${base}_desc`;
            const sortEl = document.getElementById('logSortSelect');
            if (sortEl) sortEl.value = state.logSort;
            renderTransactionLogTable();
        });
    });

    async function refreshReport() {
        const wrap = document.getElementById('rpLoadingOverlay');
        wrap?.classList.add('is-loading');

        try {
            const url = baseUrl + '?' + buildQueryParams({ partial: true }).toString();
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();

            const s = data.summary;
            const p = data.pie;
            state.rows = data.vehicleRows || [];
            state.vehicleDetails = data.vehicleDetails || [];
            state.orderDetails = data.orderDetails || [];

            // Header pills & meta
            document.getElementById('rpVehicleBtnLabel').textContent = data.vehicleBtnLabel;
            document.getElementById('rpVehicleTriggerBtn').classList.toggle('is-active', !state.vehicles.includes('all_active'));
            document.getElementById('rpPeriodBtnLabel').textContent = data.periodBtnLabel;
            const periodBtnEl = document.getElementById('rpPeriodTriggerBtn');
            periodBtnEl.classList.toggle('is-active', state.period !== 'this_month');
            periodBtnEl.setAttribute('title', data.periodLabel);
            document.getElementById('rpPeriodFullLabel').textContent = data.periodLabel;
            document.getElementById('rpMetaVehicleCount').textContent = s.vehicle_count;
            document.getElementById('rpMetaRecordCount').textContent = new Intl.NumberFormat('id-ID').format(s.total_records);
            document.getElementById('detailTabCountBadge').textContent = new Intl.NumberFormat('id-ID').format(s.total_records);
            document.getElementById('vehicleTabCountBadge').textContent = state.vehicleDetails.length;
            const orderTabBadge = document.getElementById('orderTabCountBadge');
            if (orderTabBadge) orderTabBadge.textContent = state.orderDetails.length;

            // 5 Summary KPI Cards
            document.getElementById('kpiIncomeVal').textContent = fmtRp(s.total_income);
            document.getElementById('kpiIncomeSub').textContent = new Intl.NumberFormat('id-ID').format(s.income_count) + ' transaksi pendapatan';
            document.getElementById('kpiServiceVal').textContent = fmtRp(s.service_cost);
            document.getElementById('kpiServiceSub').textContent = new Intl.NumberFormat('id-ID').format(s.service_count) + ' transaksi servis';
            document.getElementById('kpiExpenseVal').textContent = fmtRp(s.expense_cost);
            document.getElementById('kpiExpenseSub').textContent = new Intl.NumberFormat('id-ID').format(s.expense_count) + ' transaksi pengeluaran';
            document.getElementById('kpiTotalCostVal').textContent = fmtRp(s.total_cost);

            const profitCard = document.getElementById('kpiProfitCard');
            const profitVal = document.getElementById('kpiProfitVal');
            profitCard.classList.toggle('is-loss', !!s.is_loss);
            document.getElementById('kpiProfitHeading').textContent = s.is_loss ? 'Rugi Bersih' : 'Laba Bersih';
            profitVal.textContent = fmtRp(s.profit);
            profitVal.className = 'rp-kpi-value ' + (s.is_loss ? 'text-danger' : 'text-primary');

            // Pie Chart & Breakdown
            document.getElementById('piePeriodCaption').textContent = 'Perbandingan Service, Pengeluaran, dan Laba/Rugi terhadap Total Pendapatan (' + data.periodLabel + ')';
            document.getElementById('pieCenterLabel').textContent = p.chart_mode === 'income_split' ? 'Total Pendapatan' : 'Total Biaya';
            document.getElementById('pieCenterVal').textContent = fmtRp(p.chart_mode === 'income_split' ? p.total_income : p.total_cost);

            document.getElementById('pieRowIncomeVal').textContent = fmtRp(p.total_income);
            document.getElementById('pieRowIncomePct').textContent = fmtPct(p.total_income_pct);
            document.getElementById('pieRowServiceVal').textContent = fmtRp(p.service_cost);
            document.getElementById('pieRowServicePct').textContent = fmtPct(p.service_pct);
            document.getElementById('pieBarService').style.width = Math.min(100, Math.max(0, p.service_pct)) + '%';

            document.getElementById('pieRowExpenseVal').textContent = fmtRp(p.expense_cost);
            document.getElementById('pieRowExpensePct').textContent = fmtPct(p.expense_pct);
            document.getElementById('pieBarExpense').style.width = Math.min(100, Math.max(0, p.expense_pct)) + '%';

            document.getElementById('pieDotProfit').style.background = p.is_loss ? '#dc2626' : '#2563eb';
            document.getElementById('pieRowProfitLabel').textContent = p.is_loss ? 'Rugi (Pendapatan - Total Biaya)' : 'Laba (Pendapatan - Total Biaya)';
            const pieProfVal = document.getElementById('pieRowProfitVal');
            const pieProfPct = document.getElementById('pieRowProfitPct');
            pieProfVal.textContent = fmtRp(p.profit);
            pieProfVal.className = 'rp-split-amount ' + (p.is_loss ? 'text-danger' : 'text-primary');
            pieProfPct.textContent = fmtPct(p.profit_pct);
            pieProfPct.className = 'rp-split-pct ' + (p.is_loss ? 'text-danger' : 'text-primary');
            const barProf = document.getElementById('pieBarProfit');
            barProf.style.width = Math.min(100, Math.abs(p.profit_pct)) + '%';
            barProf.style.background = p.is_loss ? '#dc2626' : '#2563eb';

            const noticeBox = document.getElementById('pieFallbackNotice');
            const noticeText = document.getElementById('pieFallbackNoticeText');
            if (p.total_income <= 0) {
                noticeText.textContent = 'Total Pendapatan bernilai Rp 0 pada periode/kendaraan ini, grafik menampilkan komposisi biaya.';
                noticeBox.classList.remove('d-none');
            } else if (p.is_loss) {
                noticeText.textContent = 'Total Biaya melebihi Total Pendapatan (Rugi), grafik menampilkan komposisi Service vs Pengeluaran.';
                noticeBox.classList.remove('d-none');
            } else {
                noticeBox.classList.add('d-none');
            }

            initOrUpdatePie(p);
            renderVehicleTable();
            renderVehicleDetailTable();
            renderOrderDetailTable();
            if (data.details) renderDetailsTables(data.details);

            const cleanQs = buildQueryParams().toString();
            window.history.replaceState(null, '', baseUrl + (cleanQs ? '?' + cleanQs : ''));
        } catch (err) {
            window.location.href = baseUrl + '?' + buildQueryParams().toString();
        } finally {
            wrap?.classList.remove('is-loading');
        }
    }

    // ---- Vehicle Report Tab: Search, Sort & Render ----
    function escVeh(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fmtNumId(v, decimals = 0) {
        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(Number(v || 0));
    }

    function renderVehicleDetailTable() {
        const tbody = document.getElementById('rpVehicleDetailBody');
        const tfoot = document.getElementById('rpVehicleDetailFoot');
        const badge = document.getElementById('vehicleDetailCountBadge');
        if (!tbody || !tfoot) return;

        const kw = (document.getElementById('vehicleDetailSearchInput')?.value || '').trim().toLowerCase();
        let list = (state.vehicleDetails || []).filter(r => {
            if (!kw) return true;
            const hay = [
                r.name, r.license_plate, r.ownership_label, r.location_name,
                r.brand, r.vehicle_type, r.model, r.year, r.purchase_year,
                r.color, r.chassis_number, r.engine_number, r.stnk_number,
                r.kir_number, r.engine_type, r.transmission, r.notes
            ].join(' ').toLowerCase();
            return hay.includes(kw);
        });

        const key = state.vehSortKey || 'name';
        const dir = state.vehSortDir === 'desc' ? -1 : 1;
        list = [...list].sort((a, b) => {
            const va = a[key];
            const vb = b[key];
            const emptyA = va === null || va === undefined || va === '' || va === '-';
            const emptyB = vb === null || vb === undefined || vb === '' || vb === '-';
            if (emptyA && emptyB) return 0;
            if (emptyA) return 1;
            if (emptyB) return -1;
            if (typeof va === 'number' && typeof vb === 'number') {
                return (va - vb) * dir;
            }
            return String(va).localeCompare(String(vb), 'id', { numeric: true }) * dir;
        });

        if (badge) badge.textContent = list.length + ' Kendaraan';

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="30" class="text-center py-5 text-muted"><i class="fas fa-truck fa-2x mb-2 opacity-25 d-block"></i>Tidak ada kendaraan yang sesuai filter</td></tr>';
            tfoot.innerHTML = '';
            return;
        }

        let totPrice = 0, totFuel = 0, totMaint = 0, totFuelCost = 0, totMaintCost = 0, totExp = 0;
        tbody.innerHTML = list.map((r, idx) => {
            totPrice += Number(r.purchase_price || 0);
            totFuel += Number(r.total_fuel_fills || 0);
            totMaint += Number(r.total_maintenance || 0);
            totFuelCost += Number(r.fuel_cost || 0);
            totMaintCost += Number(r.maintenance_cost || 0);
            totExp += Number(r.total_expenses || 0);

            const ownClass = r.ownership_type === 'investor' ? 'is-investor' : 'is-company';
            const stClass = r.is_active ? 'is-active' : 'is-inactive';
            const priceCell = r.purchase_price !== null ? fmtRp(r.purchase_price) : '-';
            const tankCell = r.tank_capacity !== null ? fmtNumId(r.tank_capacity, 0) + ' L' : '-';

            return `<tr>
                <td class="text-muted rp-col-sticky-no">${idx + 1}</td>
                <td class="rp-col-sticky-veh">
                    <div class="d-flex align-items-center gap-2">
                        <img src="${escVeh(r.brand_logo)}" alt="" class="rp-brand-logo">
                        <div>
                            <a href="${escVeh(r.url)}" class="rp-veh-link">${escVeh(r.name)}</a>
                            <div class="text-muted" style="font-size: 11.5px;">${escVeh(r.license_plate)}</div>
                        </div>
                    </div>
                </td>
                <td><span class="rp-own-badge ${ownClass}">${escVeh(r.ownership_label)}</span></td>
                <td>${escVeh(r.location_name)}</td>
                <td><span class="rp-status-badge ${stClass}">${escVeh(r.status_label)}</span></td>
                <td>${escVeh(r.brand)}</td>
                <td>${escVeh(r.vehicle_type)}</td>
                <td>${escVeh(r.model)}</td>
                <td class="text-center">${escVeh(r.year ?? '-')}</td>
                <td class="text-center fw-semibold">${escVeh(r.purchase_year ?? '-')}</td>
                <td class="text-end fw-semibold text-primary">${escVeh(priceCell)}</td>
                <td>${escVeh(r.color)}</td>
                <td class="font-monospace small">${escVeh(r.chassis_number)}</td>
                <td class="font-monospace small">${escVeh(r.engine_number)}</td>
                <td class="font-monospace small">${escVeh(r.stnk_number)}</td>
                <td>${escVeh(r.stnk_expiry_date)}</td>
                <td class="font-monospace small">${escVeh(r.kir_number)}</td>
                <td>${escVeh(r.kir_expiry_date)}</td>
                <td>${escVeh(r.gps_expiry_date)}</td>
                <td>${escVeh(r.engine_type)}</td>
                <td>${escVeh(r.transmission)}</td>
                <td class="text-end">${escVeh(tankCell)}</td>
                <td class="text-end fw-medium">${fmtNumId(r.latest_odometer, 0)} km</td>
                <td class="text-end">${fmtNumId(r.total_fuel_fills, 0)}</td>
                <td class="text-end">${Number(r.avg_fuel_efficiency || 0).toFixed(1)} km/L</td>
                <td class="text-end">${fmtNumId(r.total_maintenance, 0)}</td>
                <td class="text-end">${fmtRp(r.fuel_cost)}</td>
                <td class="text-end text-service">${fmtRp(r.maintenance_cost)}</td>
                <td class="text-end fw-bold text-expense">${fmtRp(r.total_expenses)}</td>
                <td class="rp-note-cell text-muted small" title="${escVeh(r.notes)}">${escVeh(r.notes)}</td>
            </tr>`;
        }).join('');

        tfoot.innerHTML = `<tr>
            <td class="rp-col-sticky-no"></td>
            <td class="rp-col-sticky-veh fw-bold">TOTAL (${list.length} Unit)</td>
            <td colspan="8"></td>
            <td class="text-end fw-bold text-primary">${fmtRp(totPrice)}</td>
            <td colspan="12"></td>
            <td class="text-end fw-bold">${fmtNumId(totFuel, 0)}</td>
            <td></td>
            <td class="text-end fw-bold">${fmtNumId(totMaint, 0)}</td>
            <td class="text-end fw-bold">${fmtRp(totFuelCost)}</td>
            <td class="text-end fw-bold text-service">${fmtRp(totMaintCost)}</td>
            <td class="text-end fw-bold text-expense">${fmtRp(totExp)}</td>
            <td></td>
        </tr>`;
    }

    document.getElementById('vehicleDetailSearchInput')?.addEventListener('input', renderVehicleDetailTable);
    document.querySelectorAll('#vehicleDetailReportTable .rp-sortable[data-veh-sort]').forEach(th => {
        th.addEventListener('click', function () {
            const key = this.getAttribute('data-veh-sort');
            if (!key) return;
            if (state.vehSortKey === key) {
                state.vehSortDir = state.vehSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                state.vehSortKey = key;
                state.vehSortDir = 'asc';
            }
            renderVehicleDetailTable();
        });
    });

    // ---- Order Report Tab: Filter, Search, Sort & Render ----
    function renderOrderDetailTable() {
        const tbody = document.getElementById('rpOrderDetailBody');
        const tfoot = document.getElementById('rpOrderDetailFoot');
        const badge = document.getElementById('orderDetailCountBadge');
        const resetBtn = document.getElementById('orderResetFilterBtn');
        if (!tbody || !tfoot) return;

        const statusFilter = state.orderStatus || 'all';
        const rentType = state.orderRentalType || 'all';
        const kw = (state.orderQuery || '').trim().toLowerCase();
        const sortMode = state.orderSort || 'created_desc';

        const hasSub = statusFilter !== 'all' || rentType !== 'all' || kw !== '' || sortMode !== 'created_desc';
        resetBtn?.classList.toggle('d-none', !hasSub);

        let list = (state.orderDetails || []).filter(r => {
            if (statusFilter !== 'all') {
                if (statusFilter === 'active' && r.status_raw !== 'active') return false;
                if (statusFilter === 'overdue' && !r.is_overdue) return false;
                if (statusFilter === 'due_soon' && !r.is_due_soon) return false;
                if (statusFilter === 'completed' && r.status_raw !== 'completed') return false;
                if (statusFilter === 'cancelled' && r.status_raw !== 'cancelled') return false;
            }
            if (rentType !== 'all' && r.rental_type !== rentType) return false;
            if (kw) {
                const hay = [
                    r.order_code, r.vehicle_name, r.license_plate, r.ownership_label,
                    r.location_name, r.customer_name, r.company_name, r.pic_name,
                    r.contact_number, r.rental_type, r.status_text
                ].join(' ').toLowerCase();
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        list = [...list].sort((a, b) => {
            if (sortMode === 'created_asc') return String(a.created_sort).localeCompare(String(b.created_sort)) || (a.id - b.id);
            if (sortMode === 'start_desc') return String(b.start_date_sort).localeCompare(String(a.start_date_sort));
            if (sortMode === 'start_asc') return String(a.start_date_sort).localeCompare(String(b.start_date_sort));
            if (sortMode === 'end_desc') return String(b.end_date_sort).localeCompare(String(a.end_date_sort));
            if (sortMode === 'end_asc') return String(a.end_date_sort).localeCompare(String(b.end_date_sort));
            if (sortMode === 'price_desc') return Number(b.total_price || 0) - Number(a.total_price || 0);
            if (sortMode === 'price_asc') return Number(a.total_price || 0) - Number(b.total_price || 0);
            if (sortMode === 'vehicle_asc') return String(a.vehicle_name).localeCompare(String(b.vehicle_name), 'id', { numeric: true });
            if (sortMode === 'vehicle_desc') return String(b.vehicle_name).localeCompare(String(a.vehicle_name), 'id', { numeric: true });
            return String(b.created_sort).localeCompare(String(a.created_sort)) || (b.id - a.id);
        });

        let actCnt = 0, ovdCnt = 0, doneCnt = 0, totPrice = 0, totPhotos = 0;
        list.forEach(r => {
            totPrice += Number(r.total_price || 0);
            totPhotos += Number(r.photos_count || 0);
            if (r.is_overdue) ovdCnt++;
            if (r.status_raw === 'active') actCnt++;
            else if (r.status_raw === 'completed') doneCnt++;
        });

        if (badge) badge.textContent = list.length + ' Order';
        const elAct = document.getElementById('orderSumActiveVal');
        const elOvd = document.getElementById('orderSumOverdueVal');
        const elDon = document.getElementById('orderSumDoneVal');
        const elPrc = document.getElementById('orderSumPriceVal');
        if (elAct) elAct.textContent = fmtNumId(actCnt, 0);
        if (elOvd) elOvd.textContent = fmtNumId(ovdCnt, 0);
        if (elDon) elDon.textContent = fmtNumId(doneCnt, 0);
        if (elPrc) elPrc.textContent = fmtRp(totPrice);

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="17" class="text-center py-5 text-muted"><i class="fas fa-clipboard-list fa-2x mb-2 opacity-25 d-block"></i>Tidak ada data order pada filter ini</td></tr>';
            tfoot.innerHTML = '';
            return;
        }

        const stMap = {
            danger: 'bg-danger bg-opacity-10 text-danger',
            warning: 'bg-warning bg-opacity-10 text-warning',
            success: 'bg-success bg-opacity-10 text-success',
        };

        tbody.innerHTML = list.map((o, idx) => {
            const ownCls = o.ownership_type === 'investor' ? 'is-investor' : 'is-company';
            const stCls = stMap[o.status_color] || 'bg-secondary bg-opacity-10 text-secondary';
            const rentCls = o.rental_type === 'Sewa Harian' ? 'bg-info bg-opacity-10 text-info' : 'bg-warning bg-opacity-10 text-warning';
            const custTitle = (o.company_name && o.company_name !== '-') ? o.company_name : o.customer_name;
            const custSub = (o.company_name && o.company_name !== '-' && o.customer_name !== o.company_name)
                ? `<small class="text-muted">${escapeHtml(o.customer_name)}</small>` : '';
            const contactSub = (o.contact_number && o.contact_number !== '-')
                ? `<small class="text-muted">${escapeHtml(o.contact_number)}</small>` : '';
            const vehYear = o.vehicle_year ? ' • ' + o.vehicle_year : '';

            return `<tr>
                <td class="text-muted rp-col-sticky-no">${idx + 1}</td>
                <td class="rp-col-sticky-order"><a href="${escapeHtml(o.url)}" class="rp-veh-link">${escapeHtml(o.order_code)}</a></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="${escapeHtml(o.brand_logo)}" alt="" class="rp-brand-logo">
                        <div>
                            <a href="${escapeHtml(o.vehicle_url)}" class="rp-veh-link">${escapeHtml(o.vehicle_name)}</a>
                            <div class="text-muted" style="font-size: 11.5px;">${escapeHtml(o.license_plate + vehYear)}</div>
                        </div>
                    </div>
                </td>
                <td><span class="rp-own-badge ${ownCls}">${escapeHtml(o.ownership_label)}</span></td>
                <td>${escapeHtml(o.location_name)}</td>
                <td><div class="fw-medium text-dark">${escapeHtml(custTitle)}</div>${custSub}</td>
                <td><div class="text-dark">${escapeHtml(o.pic_name)}</div>${contactSub}</td>
                <td><span class="badge ${rentCls}">${escapeHtml(o.rental_type)}</span></td>
                <td>${escapeHtml(o.start_date)}</td>
                <td>${escapeHtml(o.end_date)}</td>
                <td class="text-end">${fmtNumId(o.total_days, 0)} hari</td>
                <td class="small ${o.is_overdue ? 'text-danger fw-semibold' : 'text-muted'}">${escapeHtml(o.remaining_label)}</td>
                <td><span class="badge ${stCls}">${escapeHtml(o.status_text)}</span></td>
                <td class="text-end fw-semibold text-primary">${fmtRp(o.total_price)}</td>
                <td class="text-muted small">${escapeHtml(o.completed_at)}</td>
                <td class="text-end"><a href="${escapeHtml(o.url)}" class="text-decoration-none fw-medium">${fmtNumId(o.photos_count, 0)} Foto</a></td>
                <td class="text-muted small">${escapeHtml(o.created_at)}</td>
            </tr>`;
        }).join('');

        tfoot.innerHTML = `<tr>
            <td class="rp-col-sticky-no"></td>
            <td class="rp-col-sticky-order fw-bold">TOTAL (${list.length})</td>
            <td colspan="11"></td>
            <td class="text-end fw-bold text-primary">${fmtRp(totPrice)}</td>
            <td></td>
            <td class="text-end fw-bold">${fmtNumId(totPhotos, 0)} Foto</td>
            <td></td>
        </tr>`;
    }

    document.querySelectorAll('#orderStatusPills .rp-kind-pill').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#orderStatusPills .rp-kind-pill').forEach(b => b.classList.remove('is-active'));
            this.classList.add('is-active');
            state.orderStatus = this.getAttribute('data-order-status') || 'all';
            renderOrderDetailTable();
        });
    });

    document.getElementById('orderRentalTypeFilter')?.addEventListener('change', function () {
        state.orderRentalType = this.value || 'all';
        renderOrderDetailTable();
    });

    document.getElementById('orderSortSelect')?.addEventListener('change', function () {
        state.orderSort = this.value || 'created_desc';
        renderOrderDetailTable();
    });

    const ordSearchInp = document.getElementById('orderDetailSearchInput');
    ordSearchInp?.addEventListener('input', function () {
        state.orderQuery = this.value;
        renderOrderDetailTable();
    });
    ordSearchInp?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            state.orderQuery = this.value;
            renderOrderDetailTable();
        }
    });
    document.getElementById('orderSearchBtn')?.addEventListener('click', function () {
        state.orderQuery = ordSearchInp?.value || '';
        renderOrderDetailTable();
    });
    document.getElementById('orderResetFilterBtn')?.addEventListener('click', function () {
        state.orderStatus = 'all';
        state.orderRentalType = 'all';
        state.orderSort = 'created_desc';
        state.orderQuery = '';
        document.querySelectorAll('#orderStatusPills .rp-kind-pill').forEach(b => {
            b.classList.toggle('is-active', b.getAttribute('data-order-status') === 'all');
        });
        const rtEl = document.getElementById('orderRentalTypeFilter');
        const osEl = document.getElementById('orderSortSelect');
        if (rtEl) rtEl.value = 'all';
        if (osEl) osEl.value = 'created_desc';
        if (ordSearchInp) ordSearchInp.value = '';
        renderOrderDetailTable();
    });

    document.querySelectorAll('#orderDetailReportTable .rp-sortable[data-ord-sort]').forEach(th => {
        th.addEventListener('click', function () {
            const base = this.getAttribute('data-ord-sort');
            if (!base) return;
            state.orderSort = state.orderSort === `${base}_desc` ? `${base}_asc` : `${base}_desc`;
            const osEl = document.getElementById('orderSortSelect');
            if (osEl) osEl.value = state.orderSort;
            renderOrderDetailTable();
        });
    });
});
</script>
@endpush
@endsection
