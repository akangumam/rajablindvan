@extends('layouts.drivvo')

@section('title', 'Detail Kendaraan - ' . $vehicle->name)

@push('styles')
<style>
    .v2-page {
        max-width: 1280px;
        margin: 0 auto;
    }

    .v2-top-header {
        margin-bottom: 14px;
    }

    .v2-top-title {
        font-size: 22px;
        font-weight: 700;
        color: #09090b;
        letter-spacing: -0.02em;
        margin: 0;
    }

    .v2-top-subtitle {
        font-size: 13px;
        color: #71717a;
        margin: 2px 0 0 0;
    }

    .v2-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        color: #71717a;
        margin-bottom: 14px;
    }

    .v2-breadcrumb a {
        color: #52525b;
        text-decoration: none;
        font-weight: 500;
    }

    .v2-breadcrumb a:hover {
        color: #2563eb;
    }

    .v2-card {
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgba(9, 9, 11, 0.04);
    }

    .v2-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #f4f4f5;
    }

    .v2-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #09090b;
        margin: 0;
    }

    /* Smooth modern buttons (V.2) */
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
        text-decoration: none;
        cursor: pointer;
        transition: all 0.16s ease;
        border: 1px solid #e4e4e7;
        background: #ffffff;
        color: #18181b;
        white-space: nowrap;
    }

    .v2-btn:hover {
        background: #f4f4f5;
        border-color: #d4d4d8;
        color: #09090b;
    }

    .v2-btn-primary {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .v2-btn-primary:hover {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
    }

    .v2-btn-soft-blue {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .v2-btn-soft-blue:hover {
        background: #dbeafe;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .v2-btn-danger-soft {
        background: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    .v2-btn-danger-soft:hover {
        background: #fee2e2;
        color: #b91c1c;
    }

    .v2-btn-icon {
        width: 34px;
        padding: 0;
    }

    /* Hero Media Gallery */
    .v2-hero {
        padding: 18px;
        margin-bottom: 18px;
    }

    .v2-media-main {
        position: relative;
        width: 100%;
        height: 248px;
        border-radius: 10px;
        overflow: hidden;
        background: #f8fafc;
        border: 1px solid #e4e4e7;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .v2-media-main img.v2-main-photo {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .v2-media-empty {
        text-align: center;
        padding: 20px;
        color: #71717a;
    }

    .v2-media-empty img {
        max-width: 64px;
        max-height: 64px;
        object-fit: contain;
        margin-bottom: 10px;
        opacity: 0.85;
    }

    .v2-overlay-pill {
        position: absolute;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 9px;
        border-radius: 7px;
        background: rgba(9, 9, 11, 0.68);
        color: #ffffff;
        backdrop-filter: blur(4px);
    }

    .v2-overlay-tl { top: 10px; left: 10px; }
    .v2-overlay-tr { top: 10px; right: 10px; }

    .v2-overlay-cover {
        background: rgba(217, 119, 6, 0.92);
        color: #ffffff;
    }

    .v2-overlay-btn {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background: rgba(255, 255, 255, 0.94);
        color: #18181b;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        cursor: pointer;
    }

    .v2-overlay-btn:hover {
        background: #ffffff;
    }

    .v2-overlay-actions {
        position: absolute;
        top: 10px;
        right: 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        z-index: 3;
    }

    .v2-overlay-action {
        height: 28px;
        padding: 0 9px;
        border-radius: 7px;
        border: 1px solid rgba(255, 255, 255, 0.75);
        background: rgba(255, 255, 255, 0.92);
        color: #18181b;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
        backdrop-filter: blur(4px);
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .v2-overlay-action:hover {
        background: #ffffff;
        color: #09090b;
    }

    .v2-overlay-action.is-danger {
        color: #dc2626;
    }

    .v2-overlay-action.is-danger:hover {
        background: #fef2f2;
        color: #b91c1c;
    }
        background: #ffffff;
    }

    .v2-thumbs-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
        margin-top: 10px;
    }

    .v2-thumb-item {
        position: relative;
        height: 54px;
        border-radius: 8px;
        overflow: hidden;
        border: 2px solid transparent;
        background: #f4f4f5;
        cursor: pointer;
        padding: 0;
        transition: border-color 0.15s ease, transform 0.15s ease;
    }

    .v2-thumb-item.is-active {
        border-color: #2563eb;
    }

    .v2-thumb-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .v2-thumb-more {
        position: absolute;
        inset: 0;
        background: rgba(9, 9, 11, 0.56);
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Hero Summary Column */
    .v2-brand-chip {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .v2-brand-avatar {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: #eef2ff;
        border: 1px solid #e0e7ff;
        color: #3730a3;
        font-size: 12.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .v2-brand-avatar img {
        width: 22px;
        height: 22px;
        object-fit: contain;
    }

    .v2-vehicle-heading {
        font-size: 20px;
        font-weight: 700;
        color: #09090b;
        letter-spacing: -0.02em;
        margin: 12px 0 6px 0;
    }

    .v2-meta-pills {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }

    .v2-plate-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 6px;
        background: #f8fafc;
        border: 1px solid #e4e4e7;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        font-weight: 700;
        color: #18181b;
    }

    .v2-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .v2-status-active   { background: #dcfce7; color: #166534; }
    .v2-status-rented   { background: #fef3c7; color: #92400e; }
    .v2-status-inactive { background: #f4f4f5; color: #52525b; }

    .v2-location-text {
        font-size: 12.5px;
        color: #71717a;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .v2-hero-spec-box {
        background: #fcfcfd;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 12px 14px;
    }

    .v2-hero-spec-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f4f4f5;
    }

    .v2-hero-spec-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #09090b;
    }

    .v2-hero-spec-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px 14px;
    }

    .v2-spec-label {
        font-size: 10.5px;
        color: #71717a;
        margin-bottom: 1px;
    }

    .v2-spec-val {
        font-size: 12.5px;
        font-weight: 600;
        color: #18181b;
        word-break: break-word;
    }

    .v2-hero-person-box {
        margin-top: 12px;
        padding: 11px 14px;
        background: #fcfcfd;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .v2-hero-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-top: 12px;
    }

    .v2-person-chip {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .v2-person-avatar {
        width: 32px;
        height: 32px;
        border-radius: 999px;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        color: #27272a;
        font-size: 11.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Statistics Segmented Switcher */
    .v2-stats-section {
        margin-bottom: 18px;
    }

    .v2-stats-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }

    .v2-section-heading {
        font-size: 14.5px;
        font-weight: 600;
        color: #09090b;
        margin: 0;
    }

    .v2-segmented {
        display: inline-flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 9px;
        padding: 3px;
        gap: 2px;
    }

    .v2-seg-btn {
        border: none;
        background: transparent;
        color: #52525b;
        font-size: 12px;
        font-weight: 500;
        padding: 5px 11px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .v2-seg-btn:hover {
        color: #09090b;
        background: #f4f4f5;
    }

    .v2-seg-btn.active {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
    }

    .v2-stat-card {
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 12px;
        padding: 15px 16px;
        height: 100%;
    }

    .v2-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }

    .v2-stat-label {
        font-size: 12px;
        color: #71717a;
        font-weight: 500;
    }

    .v2-stat-icon {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12.5px;
        flex-shrink: 0;
    }

    .v2-stat-value {
        font-size: 20px;
        font-weight: 700;
        color: #09090b;
        letter-spacing: -0.02em;
        line-height: 1.2;
    }

    .v2-stat-sub {
        font-size: 11.5px;
        color: #71717a;
        margin-top: 4px;
    }

    /* Tabs */
    .v2-tabs-nav {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 14px;
        flex-wrap: wrap;
        border-bottom: 1px solid #e4e4e7;
        padding-bottom: 8px;
    }

    .v2-tab-btn {
        border: 1px solid transparent;
        background: transparent;
        color: #52525b;
        font-size: 13px;
        font-weight: 500;
        padding: 7px 13px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .v2-tab-btn:hover {
        background: #f4f4f5;
        color: #09090b;
    }

    .v2-tab-btn.active {
        background: #ffffff;
        border-color: #e4e4e7;
        color: #09090b;
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    .v2-tab-count {
        font-size: 11px;
        font-weight: 600;
        padding: 1px 6px;
        border-radius: 999px;
        background: #f4f4f5;
        color: #52525b;
    }

    /* Activity List */
    .v2-act-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #f4f4f5;
    }

    .v2-act-item:last-child {
        border-bottom: none;
    }

    .v2-act-icon {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .v2-act-icon-income  { background: #dcfce7; color: #16a34a; }
    .v2-act-icon-fuel    { background: #fef3c7; color: #d97706; }
    .v2-act-icon-service { background: #fee2e2; color: #dc2626; }
    .v2-act-icon-expense { background: #ffedd5; color: #ea580c; }

    .v2-act-badge {
        display: inline-flex;
        align-items: center;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 6px;
        letter-spacing: 0.25px;
    }

    .v2-act-badge-income  { background: #dcfce7; color: #166534; }
    .v2-act-badge-fuel    { background: #fef3c7; color: #92400e; }
    .v2-act-badge-service { background: #fee2e2; color: #991b1b; }
    .v2-act-badge-expense { background: #ffedd5; color: #9a3412; }

    .v2-act-meta {
        font-size: 11.5px;
        color: #71717a;
        display: flex;
        flex-wrap: wrap;
        gap: 6px 12px;
        margin-top: 4px;
    }

    .v2-act-note {
        font-size: 12px;
        font-style: italic;
        color: #71717a;
        margin-top: 4px;
    }

    .v2-act-amount {
        font-size: 13.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* Key-value Specification grid inside right card */
    .v2-kv-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px 16px;
        padding: 16px 18px;
    }

    @media (max-width: 768px) {
        .v2-hero-spec-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .v2-media-main {
            height: 205px;
        }
    }
</style>
@endpush

@section('content')
@php
    $brandLogoPath = $vehicle->getBrandLogo();
    $hasCustomBrandLogo = !str_ends_with($brandLogoPath, 'default.svg') && file_exists(public_path($brandLogoPath));
    $brandInitials = strtoupper(mb_substr(trim($vehicle->brand ?: $vehicle->name), 0, 2));
    $statusLabel = !$vehicle->is_active ? 'INACTIVE' : ($vehicle->isCurrentlyBooked() ? 'RENTED' : 'ACTIVE');
    $statusCss   = !$vehicle->is_active ? 'v2-status-inactive' : ($vehicle->isCurrentlyBooked() ? 'v2-status-rented' : 'v2-status-active');

    $activeStatPeriod = isset($period) ? (string) $period : 'all';
    $totalHistoryCount = $vehicle->maintenances->count() + $vehicle->expenses->count() + $vehicle->incomes->count() + $vehicle->fuelFills->count();

    // Expiry status calculator helper
    $buildExpiryMeta = function ($dateVal, int $warnThresholdDays = 30) {
        if (!$dateVal) {
            return ['set' => false, 'date_str' => 'Not Set', 'days' => null, 'sisa' => '-', 'chip_cls' => '', 'status_label' => 'Belum Diisi', 'badge_cls' => 'bg-secondary'];
        }
        $dt = \Carbon\Carbon::parse($dateVal);
        $days = (int) now()->startOfDay()->diffInDays($dt->copy()->startOfDay(), false);
        if ($days < 0) {
            return ['set' => true, 'date_str' => $dt->format('d M Y'), 'days' => $days, 'sisa' => 'Lewat ' . abs($days) . ' hr', 'chip_cls' => 'is-expired', 'status_label' => 'EXPIRED', 'badge_cls' => 'bg-danger'];
        }
        if ($days <= $warnThresholdDays) {
            return ['set' => true, 'date_str' => $dt->format('d M Y'), 'days' => $days, 'sisa' => $days . ' hari', 'chip_cls' => 'is-warn', 'status_label' => 'PERINGATAN', 'badge_cls' => 'bg-warning text-dark'];
        }
        return ['set' => true, 'date_str' => $dt->format('d M Y'), 'days' => $days, 'sisa' => $days . ' hari', 'chip_cls' => 'is-ok', 'status_label' => 'AMAN', 'badge_cls' => 'bg-success'];
    };

    $stnkMeta = $buildExpiryMeta($vehicle->stnk_expiry_date, 30);
    $kirMeta  = $buildExpiryMeta($vehicle->kir_expiry_date, 30);
    $gpsMeta  = $buildExpiryMeta($vehicle->gps_expiry_date, 7);

    $firstDriver = $vehicle->assignedDrivers->first();
@endphp

<div class="v2-page py-3 px-2 px-md-3">
    <!-- Top Header & Breadcrumb -->
    <div class="v2-top-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="v2-top-title">Detail Kendaraan</h1>
            <p class="v2-top-subtitle">Informasi lengkap kendaraan</p>
        </div>
        <a href="{{ route('vehicles.index') }}" class="v2-btn">
            <i class="fas fa-arrow-left" style="font-size: 11px;"></i> Kembali ke Daftar
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" style="padding: 12px;"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-3" role="alert" style="border-radius: 10px; font-size: 13px;">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" style="padding: 12px;"></button>
        </div>
    @endif

    <div class="v2-breadcrumb">
        <a href="{{ route('vehicles.index') }}">Kendaraan</a>
        <span>›</span>
        <span class="text-dark fw-semibold">{{ $vehicle->name }}</span>
    </div>

    <!-- HERO SUMMARY CARD -->
    <div class="v2-card v2-hero">
        <div class="row g-4 align-items-start">
            <!-- Left: Dedicated Vehicle Cover Photo (strictly 1 photo from vehicles.photo_path) -->
            <div class="col-lg-5">
                @php
                    $coverUrl = $vehicle->cover_photo_url;
                @endphp
                <div class="v2-media-main" id="v2MainMediaBox"
                     @if($coverUrl) onclick="openPhotoLightbox(@js($coverUrl), @js($vehicle->name))" @endif>
                    @if($coverUrl)
                        <img id="v2MainHeroImg"
                             src="{{ $coverUrl }}"
                             data-caption="{{ $vehicle->name }}"
                             alt="{{ $vehicle->name }}"
                             class="v2-main-photo">
                        <span class="v2-overlay-pill v2-overlay-tl v2-overlay-cover" id="v2HeroBadge">
                            <i class="fas fa-star"></i> Cover
                        </span>
                        @if(auth()->user()->canManageVehicles())
                        <div class="v2-overlay-actions" onclick="event.stopPropagation();">
                            <button type="button" class="v2-overlay-action" onclick="openUploadCoverPhotoModal()" title="Ganti Foto Cover">
                                <i class="fas fa-camera"></i> Ganti
                            </button>
                            <button type="button" class="v2-overlay-action is-danger" onclick="confirmDeleteCoverPhoto()" title="Hapus Foto Cover">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </div>
                        @endif
                        @if($galleryPhotos->count() > 1)
                        <button type="button" class="v2-overlay-btn" onclick="event.stopPropagation(); switchV2Tab('tab-galeri');">
                            <i class="fas fa-images"></i> Lihat galeri ({{ $galleryPhotos->count() }})
                        </button>
                        @endif
                    @else
                        <div class="v2-media-empty">
                            @if($hasCustomBrandLogo)
                                <img src="{{ asset($brandLogoPath) }}" alt="{{ $vehicle->brand }}">
                            @else
                                <div class="mb-2"><i class="fas fa-car" style="font-size: 32px; color: #cbd5e1;"></i></div>
                            @endif
                            <div class="fw-semibold text-dark" style="font-size: 13px;">Belum ada foto cover</div>
                            <div style="font-size: 11.5px;" class="mb-3">Unggah 1 foto utama kendaraan</div>
                            @if(auth()->user()->canManageVehicles())
                            <button type="button" class="v2-btn v2-btn-soft-blue" style="height: 30px; font-size: 12px;" onclick="event.stopPropagation(); openUploadCoverPhotoModal();">
                                <i class="fas fa-camera"></i> Upload Foto
                            </button>
                            @endif
                        </div>
                    @endif
                </div>

                @if(($vehicle->ownership_type === 'investor' && $vehicle->investor) || $firstDriver || auth()->user()->isPengelola())
                <div class="v2-hero-person-box">
                    @if($vehicle->ownership_type === 'investor' && $vehicle->investor)
                        <div class="v2-person-chip">
                            <div class="v2-person-avatar">{{ strtoupper(mb_substr($vehicle->investor->name, 0, 2)) }}</div>
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: #09090b;">{{ $vehicle->investor->name }}</div>
                                <div style="font-size: 11px; color: #71717a;">Investor • Share {{ $vehicle->investor->investment_percentage }}%</div>
                            </div>
                        </div>
                        @if(auth()->user()->hasRole(['super_admin']))
                        <a href="{{ route('settings.investors.show', ['investor' => $vehicle->investor, 'from_vehicle' => $vehicle->id]) }}" class="v2-btn" style="height: 30px; font-size: 12px;">
                            <i class="fas fa-chart-line text-primary"></i> Laporan
                        </a>
                        @endif
                    @elseif($firstDriver)
                        <div class="v2-person-chip">
                            <div class="v2-person-avatar">{{ strtoupper(mb_substr($firstDriver->name, 0, 2)) }}</div>
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: #09090b;">{{ $firstDriver->name }}</div>
                                <div style="font-size: 11px; color: #71717a;">Driver Kendaraan</div>
                            </div>
                        </div>
                        @if(auth()->user()->isPengelola())
                        <a href="{{ route('vehicles.assign-drivers', $vehicle->id) }}" class="v2-btn" style="height: 30px; font-size: 12px;">Ganti</a>
                        @endif
                    @else
                        <div class="v2-person-chip">
                            <div class="v2-person-avatar"><i class="fas fa-user text-muted" style="font-size: 12px;"></i></div>
                            <div>
                                <div style="font-size: 12.5px; font-weight: 600; color: #09090b;">Sopir Belum Diatur</div>
                                <div style="font-size: 11px; color: #71717a;">Penugasan Driver</div>
                            </div>
                        </div>
                        <a href="{{ route('vehicles.assign-drivers', $vehicle->id) }}" class="v2-btn" style="height: 30px; font-size: 12px;">
                            <i class="fas fa-user-plus text-primary"></i> Atur Sopir
                        </a>
                    @endif
                </div>
                @endif
            </div>

            <!-- Right: Info + Actions + Key Specs -->
            <div class="col-lg-7">
                <!-- Header Actions Row -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="v2-brand-chip">
                        <div class="v2-brand-avatar">
                            @if($hasCustomBrandLogo)
                                <img src="{{ asset($brandLogoPath) }}" alt="{{ $vehicle->brand }}">
                            @else
                                {{ $brandInitials }}
                            @endif
                        </div>
                        <span style="font-size: 13px; font-weight: 600; color: #3f3f46;">{{ $vehicle->brand ?: '-' }}</span>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        @if(auth()->user()->canUseAddNew())
                        <div class="dropdown">
                            <button type="button" class="v2-btn v2-btn-soft-blue dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-plus"></i> Tambah Data
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm p-1" style="border-radius: 10px; border: 1px solid #e4e4e7; font-size: 13px;">
                                @if(auth()->user()->canManageServices())
                                <li>
                                    <a class="dropdown-item rounded-2 py-2" href="{{ route('maintenances.create-for-vehicle', $vehicle) }}">
                                        <i class="fas fa-wrench text-danger me-2"></i>Servis
                                    </a>
                                </li>
                                @endif
                                @if(auth()->user()->canManageExpenses())
                                <li>
                                    <a class="dropdown-item rounded-2 py-2" href="{{ route('expenses.create-for-vehicle', $vehicle) }}">
                                        <i class="fas fa-receipt text-warning me-2"></i>Pengeluaran
                                    </a>
                                </li>
                                @endif
                                @if(auth()->user()->canManageIncomes())
                                <li>
                                    <a class="dropdown-item rounded-2 py-2" href="{{ route('incomes.create-for-vehicle', $vehicle) }}">
                                        <i class="fas fa-money-bill-wave text-success me-2"></i>Pendapatan
                                    </a>
                                </li>
                                @endif
                                @if(auth()->user()->canManageFuelFills())
                                <li>
                                    <a class="dropdown-item rounded-2 py-2" href="{{ route('fuel-fills.create-for-vehicle', $vehicle) }}">
                                        <i class="fas fa-gas-pump text-primary me-2"></i>Isi BBM
                                    </a>
                                </li>
                                @endif
                            </ul>
                        </div>
                        @endif

                        @if(auth()->user()->canManageVehicles())
                        <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="v2-btn v2-btn-primary">
                            <i class="fas fa-pencil-alt" style="font-size: 11px;"></i> Edit
                        </a>
                        @endif

                        @if(auth()->user()->canViewFinancials())
                        <a href="{{ route('vehicles.export-pdf', $vehicle->id) }}" class="v2-btn" target="_blank">
                            <i class="fas fa-file-pdf text-danger"></i> Download PDF
                        </a>
                        @endif

                        @if(auth()->user()->canManageVehicles() || auth()->user()->isPengelola())
                        <div class="dropdown">
                            <button type="button" class="v2-btn v2-btn-icon" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lainnya">
                                <i class="fas fa-ellipsis-h"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm p-1" style="border-radius: 10px; border: 1px solid #e4e4e7; font-size: 13px;">
                                @if(auth()->user()->isPengelola())
                                <li>
                                    <a class="dropdown-item rounded-2 py-2" href="{{ route('vehicles.assign-drivers', $vehicle->id) }}">
                                        <i class="fas fa-user-check text-primary me-2"></i>Atur Sopir
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <button type="button" class="dropdown-item rounded-2 py-2" onclick="openUploadDocumentModal()">
                                        <i class="fas fa-file-upload text-info me-2"></i>Upload Dokumen
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item rounded-2 py-2" onclick="openUploadBarcodeModal()">
                                        <i class="fas fa-qrcode text-success me-2"></i>{{ $vehicle->barcode_path ? 'Ganti Barcode BBM' : 'Upload Barcode BBM' }}
                                    </button>
                                </li>
                                @if(auth()->user()->canManageVehicles())
                                <li>
                                    <button type="button" class="dropdown-item rounded-2 py-2" onclick="openUploadCoverPhotoModal()">
                                        <i class="fas fa-camera text-primary me-2"></i>{{ $vehicle->photo_path ? 'Ganti Foto Cover' : 'Upload Foto Cover' }}
                                    </button>
                                </li>
                                @if($vehicle->photo_path)
                                <li>
                                    <button type="button" class="dropdown-item rounded-2 py-2 text-danger" onclick="confirmDeleteCoverPhoto()">
                                        <i class="fas fa-trash me-2"></i>Hapus Foto Cover
                                    </button>
                                </li>
                                @endif
                                @endif
                                @if(auth()->user()->canDeleteVehicles())
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('vehicles.destroy', $vehicle->id) }}"
                                          method="POST"
                                          data-confirm="{{ __('common.confirm_delete_vehicle') }}"
                                          data-confirm-title="{{ __('common.delete_vehicle') }}"
                                          data-confirm-entity="{{ $vehicle->name }}"
                                          data-confirm-note="Tindakan ini tidak dapat dibatalkan."
                                          data-confirm-btn="{{ __('common.delete_vehicle') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item rounded-2 py-2 text-danger">
                                            <i class="fas fa-trash me-2"></i>Hapus Kendaraan
                                        </button>
                                    </form>
                                </li>
                                @endif
                            </ul>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Vehicle Main Title & Badges -->
                <h2 class="v2-vehicle-heading">
                    {{ trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')) ?: $vehicle->name }}
                    @if($vehicle->year) {{ $vehicle->year }} @endif
                </h2>

                <div class="v2-meta-pills">
                    <span class="v2-plate-pill">{{ $vehicle->license_plate ?: '-' }}</span>
                    <span class="v2-status-pill {{ $statusCss }}">
                        <i class="fas fa-circle" style="font-size: 6px;"></i> {{ $statusLabel }}
                    </span>
                    <span class="v2-location-text">
                        <i class="fas fa-map-marker-alt text-muted"></i>
                        {{ $vehicle->location->name ?? 'Lokasi belum diatur' }}
                    </span>
                    @if($vehicle->name && $vehicle->name !== trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')))
                        <span class="text-muted" style="font-size: 12px;">• Kode: <strong class="text-dark">{{ $vehicle->name }}</strong></span>
                    @endif
                </div>

                <!-- Embedded Spesifikasi Box (Kanan Hero) -->
                <div class="v2-hero-spec-box">
                    <div class="v2-hero-spec-head">
                        <span class="v2-hero-spec-title">Spesifikasi</span>
                        @if(auth()->user()->canManageVehicles())
                            <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="text-primary text-decoration-none" style="font-size: 12px; font-weight: 600;">Edit</a>
                        @endif
                    </div>
                    <div class="v2-hero-spec-grid">
                        <div>
                            <div class="v2-spec-label">Merek</div>
                            <div class="v2-spec-val">{{ $vehicle->brand ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Model</div>
                            <div class="v2-spec-val">{{ $vehicle->model ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Tahun</div>
                            <div class="v2-spec-val">{{ $vehicle->year ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Tipe</div>
                            <div class="v2-spec-val">{{ $vehicle->vehicle_type ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">No. Rangka</div>
                            <div class="v2-spec-val" style="font-family: ui-monospace, monospace; font-size: 11.5px;">{{ $vehicle->chassis_number ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">No. Mesin</div>
                            <div class="v2-spec-val" style="font-family: ui-monospace, monospace; font-size: 11.5px;">{{ $vehicle->engine_number ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Nomor STNK</div>
                            <div class="v2-spec-val">{{ $vehicle->stnk_number ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Nomor Uji KIR</div>
                            <div class="v2-spec-val">{{ $vehicle->kir_number ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Bahan Bakar</div>
                            <div class="v2-spec-val">{{ $vehicle->engine_type ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Transmisi</div>
                            <div class="v2-spec-val">{{ $vehicle->transmission ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Kapasitas Tangki</div>
                            <div class="v2-spec-val">{{ $vehicle->tank_capacity ? $vehicle->tank_capacity . ' L' : '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Warna</div>
                            <div class="v2-spec-val">{{ $vehicle->color ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Kepemilikan</div>
                            <div class="v2-spec-val">{{ $vehicle->ownership_type === 'investor' ? 'Investor Owned' : 'Company Owned' }}</div>
                        </div>
                        @if(auth()->user()->canViewFinancials())
                        <div>
                            <div class="v2-spec-label">Tarif Harian</div>
                            <div class="v2-spec-val">{{ $vehicle->daily_rental_rate > 0 ? 'Rp ' . number_format($vehicle->daily_rental_rate, 0, ',', '.') : '-' }}</div>
                        </div>
                        <div>
                            <div class="v2-spec-label">Tarif Bulanan</div>
                            <div class="v2-spec-val">{{ $vehicle->monthly_rental_rate > 0 ? 'Rp ' . number_format($vehicle->monthly_rental_rate, 0, ',', '.') : '-' }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: BARCODE ISI BBM (KIRI) & MASA BERLAKU DOKUMEN (KANAN) -->
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="v2-card h-100">
                <div class="v2-card-header">
                    <h4 class="v2-card-title">Barcode Isi BBM</h4>
                    @if(auth()->user()->canManageVehicles())
                        <button type="button" class="v2-btn" style="height: 30px; font-size: 12px;" onclick="openUploadBarcodeModal()">
                            <i class="fas fa-upload"></i> {{ $vehicle->barcode_path ? 'Ganti Barcode' : 'Upload Barcode' }}
                        </button>
                    @endif
                </div>
                <div class="p-3">
                    @if($vehicle->barcode_path)
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="p-1 bg-white border rounded-3" style="width: 68px; height: 68px; display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="viewBarcodeFullscreen()">
                                    <img src="{{ asset('storage/' . $vehicle->barcode_path) }}"
                                         alt="Vehicle Barcode"
                                         id="vehicleBarcode"
                                         style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 13.5px;">Barcode BBM {{ $vehicle->license_plate }}</div>
                                    <div style="font-size: 12px; color: #71717a;">Klik gambar untuk memperbesar &amp; scan SPBU</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" class="v2-btn" style="height: 30px; font-size: 12px;" onclick="viewBarcodeFullscreen()">
                                    <i class="fas fa-expand"></i> Lihat
                                </button>
                                <a href="{{ asset('storage/' . $vehicle->barcode_path) }}" download="barcode-{{ $vehicle->license_plate }}.png" class="v2-btn" style="height: 30px; font-size: 12px;">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                @if(auth()->user()->canManageVehicles())
                                <button type="button" class="v2-btn v2-btn-danger-soft" style="height: 30px; font-size: 12px;" onclick="confirmDeleteBarcode()">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-light border rounded-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; color: #94a3b8;">
                                    <i class="fas fa-qrcode" style="font-size: 24px;"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 13.5px;">Barcode belum diunggah</div>
                                    <div style="font-size: 12px; color: #71717a;">Upload QR/Barcode subsidi BBM untuk pengisian di SPBU</div>
                                </div>
                            </div>
                            @if(auth()->user()->canManageVehicles())
                            <button type="button" class="v2-btn v2-btn-primary" style="height: 32px;" onclick="openUploadBarcodeModal()">
                                <i class="fas fa-upload"></i> Upload Barcode
                            </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="v2-card h-100">
                <div class="v2-card-header">
                    <h4 class="v2-card-title">Masa Berlaku Dokumen</h4>
                    @if(auth()->user()->canManageVehicles())
                        <button type="button" class="v2-btn" style="height: 30px; font-size: 12px;" onclick="openUpdateExpiryDatesModal()">
                            <i class="fas fa-edit"></i> Update
                        </button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover compact-data-table mb-0">
                        <thead>
                            <tr>
                                <th>Dokumen</th>
                                <th>Berlaku s/d</th>
                                <th>Sisa</th>
                                <th>Status</th>
                                <th class="col-actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $expiryRows = [
                                    ['code' => 'ST', 'name' => 'STNK', 'number' => $vehicle->stnk_number, 'meta' => $stnkMeta, 'color' => '#ea580c'],
                                    ['code' => 'KI', 'name' => 'Uji KIR', 'number' => $vehicle->kir_number, 'meta' => $kirMeta, 'color' => '#16a34a'],
                                    ['code' => 'GP', 'name' => 'GPS', 'number' => null, 'meta' => $gpsMeta, 'color' => '#2563eb'],
                                ];
                            @endphp
                            @foreach($expiryRows as $row)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span style="width: 26px; height: 26px; border-radius: 7px; background: #f4f4f5; color: {{ $row['color'] }}; font-size: 10px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center;">{{ $row['code'] }}</span>
                                        <div>
                                            <div class="fw-semibold" style="font-size: 12.5px;">{{ $row['name'] }}</div>
                                            @if($row['number'])
                                                <div class="text-muted" style="font-size: 11px;">{{ $row['number'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap">{{ $row['meta']['date_str'] }}</td>
                                <td class="text-nowrap">{{ $row['meta']['sisa'] }}</td>
                                <td><span class="badge {{ $row['meta']['badge_cls'] }}">{{ $row['meta']['status_label'] }}</span></td>
                                <td class="col-actions">
                                    @if(auth()->user()->canManageVehicles())
                                    <div class="radial-action-wrap">
                                        <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <div class="radial-ring-menu">
                                            <div class="radial-halo"></div>
                                            <div class="radial-action-item">
                                                <button type="button" class="radial-item-btn btn-edit" onclick="openUpdateExpiryDatesModal()" title="Update Tanggal">
                                                    <i class="fas fa-calendar-check"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->canViewFinancials())
    <!-- STATISTIK KEUANGAN -->
    <div class="v2-stats-section">
        <div class="v2-stats-bar">
            <div class="d-flex align-items-center gap-2">
                <h3 class="v2-section-heading">Statistik Keuangan</h3>
                @if($activeStatPeriod !== 'all')
                    <span class="badge bg-light text-dark border" style="font-weight: 500;">{{ $periodLabel }}</span>
                @endif
            </div>
            <div class="v2-segmented">
                <button type="button" class="v2-seg-btn {{ $activeStatPeriod === 'all' ? 'active' : '' }}" onclick="selectStatPeriod('all')">Semua</button>
                <button type="button" class="v2-seg-btn {{ $activeStatPeriod === 'this_month' ? 'active' : '' }}" onclick="selectStatPeriod('this_month')">Bulan Ini</button>
                <button type="button" class="v2-seg-btn {{ $activeStatPeriod === 'last_month' ? 'active' : '' }}" onclick="selectStatPeriod('last_month')">Bulan Lalu</button>
                <button type="button" class="v2-seg-btn {{ $activeStatPeriod === 'custom' ? 'active' : '' }}" onclick="selectStatPeriod('custom')">Custom</button>
            </div>
        </div>

        <form method="GET" action="{{ route('vehicles.show', $vehicle->id) }}" id="statPeriodForm" class="m-0">
            <input type="hidden" name="stat_period" id="statPeriodInput" value="{{ $activeStatPeriod }}">
            <div id="statCustomDateRow"
                 class="{{ $activeStatPeriod === 'custom' ? 'd-flex' : 'd-none' }} align-items-center flex-wrap gap-2 p-2 mb-3 bg-white border rounded-3">
                <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 220px; max-width: 420px;">
                    <input type="date" name="stat_start" value="{{ $statStart }}" max="{{ date('Y-m-d') }}"
                           placeholder="Tgl Mulai" class="form-control form-control-sm text-center" style="font-size: 12.5px; height: 32px; border-radius: 7px;">
                    <span class="text-muted small"><i class="fas fa-arrow-right"></i></span>
                    <input type="date" name="stat_end" value="{{ $statEnd }}" max="{{ date('Y-m-d') }}"
                           placeholder="Tgl Akhir" class="form-control form-control-sm text-center" style="font-size: 12.5px; height: 32px; border-radius: 7px;">
                </div>
                <button type="submit" class="v2-btn v2-btn-primary" style="height: 32px;">
                    <i class="fas fa-check"></i> Terapkan
                </button>
            </div>
        </form>

        <div class="row g-3">
            <div class="col-md-3 col-6">
                <div class="v2-stat-card">
                    <div class="v2-stat-top">
                        <span class="v2-stat-label">Odometer Terakhir</span>
                        <span class="v2-stat-icon" style="background: #eff6ff; color: #2563eb;"><i class="fas fa-tachometer-alt"></i></span>
                    </div>
                    <div class="v2-stat-value">{{ number_format($stats['latest_odometer']) }} <small style="font-size: 12px; font-weight: 500; color: #71717a;">km</small></div>
                    <div class="v2-stat-sub">Total jarak tempuh</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="v2-stat-card">
                    <div class="v2-stat-top">
                        <span class="v2-stat-label">Pendapatan</span>
                        <span class="v2-stat-icon" style="background: #f0fdf4; color: #16a34a;"><i class="fas fa-chart-line"></i></span>
                    </div>
                    <div class="v2-stat-value">Rp {{ number_format($stats['total_income'], 0, ',', '.') }}</div>
                    <div class="v2-stat-sub">Total pemasukan</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="v2-stat-card">
                    <div class="v2-stat-top">
                        <span class="v2-stat-label">Biaya Servis + Pengeluaran</span>
                        <span class="v2-stat-icon" style="background: #fffbeb; color: #d97706;"><i class="fas fa-receipt"></i></span>
                    </div>
                    <div class="v2-stat-value">Rp {{ number_format($stats['total_cost'], 0, ',', '.') }}</div>
                    <div class="v2-stat-sub">Servis dan operasional</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="v2-stat-card">
                    <div class="v2-stat-top">
                        <span class="v2-stat-label">Balance</span>
                        <span class="v2-stat-icon" style="background: #eef2ff; color: #4f46e5;"><i class="fas fa-wallet"></i></span>
                    </div>
                    <div class="v2-stat-value {{ $stats['balance'] < 0 ? 'text-danger' : '' }}">Rp {{ number_format($stats['balance'], 0, ',', '.') }}</div>
                    <div class="v2-stat-sub">Pendapatan - Biaya</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 4-TAB NAVIGATION BAR -->
    <div class="v2-tabs-nav" id="v2DetailTabs" role="tablist">
        <button type="button" class="v2-tab-btn active" data-v2-tab="tab-ringkasan" onclick="switchV2Tab('tab-ringkasan')">
            <i class="fas fa-th-large"></i> Ringkasan
        </button>
        <button type="button" class="v2-tab-btn" data-v2-tab="tab-riwayat" onclick="switchV2Tab('tab-riwayat')">
            <i class="fas fa-history"></i> Riwayat
            <span class="v2-tab-count">{{ $totalHistoryCount }}</span>
        </button>
        <button type="button" class="v2-tab-btn" data-v2-tab="tab-dokumen" onclick="switchV2Tab('tab-dokumen')">
            <i class="fas fa-folder-open"></i> Dokumen
            <span class="v2-tab-count">{{ $vehicle->documents->count() }}</span>
        </button>
        <button type="button" class="v2-tab-btn" data-v2-tab="tab-galeri" onclick="switchV2Tab('tab-galeri')">
            <i class="fas fa-images"></i> Galeri
            <span class="v2-tab-count">{{ $galleryPhotos->count() }}</span>
        </button>
    </div>

    <!-- TAB PANES -->
    <div id="tab-ringkasan" class="v2-tab-pane">
        <div class="row g-3">
            <div class="col-12">
                <!-- Aktivitas Terakhir -->
                <div class="v2-card">
                    <div class="v2-card-header">
                        <h4 class="v2-card-title">Aktivitas Terakhir</h4>
                        <button type="button" class="btn btn-link p-0 text-primary text-decoration-none" style="font-size: 12.5px; font-weight: 600;" onclick="switchV2Tab('tab-riwayat')">
                            Lihat semua di Riwayat ›
                        </button>
                    </div>
                    <div>
                        @forelse($recentActivities as $act)
                            <div class="v2-act-item">
                                <div class="v2-act-icon {{ $act['icon_cls'] }}">
                                    <i class="{{ $act['icon'] }}"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-semibold text-dark" style="font-size: 13.5px;">{{ $act['title'] }}</div>
                                            <span class="v2-act-badge {{ $act['badge_cls'] }} mt-1">{{ $act['kind'] }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="v2-act-amount {{ $act['is_income'] ? 'text-success' : 'text-danger' }}">
                                                {{ $act['is_income'] ? '+' : '-' }}Rp {{ number_format($act['amount'], 0, ',', '.') }}
                                            </span>
                                            <div class="radial-action-wrap">
                                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="radial-ring-menu">
                                                    <div class="radial-halo"></div>
                                                    <div class="radial-action-item">
                                                        <a href="{{ $act['show_url'] }}" class="radial-item-btn btn-view" title="Lihat Detail">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                    @if(!empty($act['edit_url']))
                                                    <div class="radial-action-item">
                                                        <a href="{{ $act['edit_url'] }}" class="radial-item-btn btn-edit" title="Edit">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="v2-act-meta">
                                        <span><i class="far fa-calendar me-1"></i>{{ $act['date_str'] }}</span>
                                        @if($act['odometer'])
                                            <span><i class="fas fa-tachometer-alt me-1"></i>{{ number_format((float) $act['odometer']) }} km</span>
                                        @endif
                                        @if($act['place'])
                                            <span><i class="fas fa-map-pin me-1"></i>{{ $act['place'] }}</span>
                                        @endif
                                        @if($act['payment'])
                                            <span><i class="far fa-credit-card me-1"></i>{{ $act['payment'] }}</span>
                                        @endif
                                    </div>
                                    @if($act['note'])
                                        <div class="v2-act-note">{{ \Illuminate\Support\Str::limit($act['note'], 110) }}</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-clipboard-list mb-2" style="font-size: 26px; color: #cbd5e1;"></i>
                                <div style="font-size: 13px;">{{ auth()->user()->canViewFinancials() ? 'Belum ada aktivitas servis, BBM, pengeluaran, atau pendapatan' : 'Belum ada aktivitas servis, BBM, atau pengeluaran' }}</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            @if($vehicle->notes)
            <div class="col-12">
                <div class="v2-card">
                    <div class="v2-card-header">
                        <h4 class="v2-card-title">Catatan Kendaraan</h4>
                    </div>
                    <div class="p-3" style="font-size: 13px; color: #52525b;">
                        {{ $vehicle->notes }}
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- TAB: RIWAYAT -->
    <div id="tab-riwayat" class="v2-tab-pane d-none">
        <div class="v2-card">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <ul class="nav nav-pills gap-1" id="vehicleHistorySubTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 px-3" style="font-size: 13px; border-radius: 8px;" data-bs-toggle="pill" data-bs-target="#maintenance" type="button">
                            <i class="fas fa-wrench me-1"></i>Servis ({{ $vehicle->maintenances->count() }})
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3" style="font-size: 13px; border-radius: 8px;" data-bs-toggle="pill" data-bs-target="#expenses" type="button">
                            <i class="fas fa-receipt me-1"></i>Pengeluaran ({{ $vehicle->expenses->count() }})
                        </button>
                    </li>
                    @if(auth()->user()->canViewFinancials())
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3" style="font-size: 13px; border-radius: 8px;" data-bs-toggle="pill" data-bs-target="#income" type="button">
                            <i class="fas fa-money-bill-wave me-1"></i>Pendapatan ({{ $vehicle->incomes->count() }})
                        </button>
                    </li>
                    @endif
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3" style="font-size: 13px; border-radius: 8px;" data-bs-toggle="pill" data-bs-target="#fuelfills" type="button">
                            <i class="fas fa-gas-pump me-1"></i>BBM ({{ $vehicle->fuelFills->count() }})
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content p-3">
                <!-- Subtab Servis -->
                <div class="tab-pane fade show active" id="maintenance">
                    @if($vehicle->maintenances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover compact-data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Tipe</th>
                                        <th>Kategori</th>
                                        <th>Odometer</th>
                                        <th>Biaya</th>
                                        <th>Status</th>
                                        <th class="col-actions">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($vehicle->maintenances->sortByDesc('maintenance_date') as $maintenance)
                                    <tr>
                                        <td>{{ $maintenance->maintenance_date ? $maintenance->maintenance_date->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $maintenance->type }}</td>
                                        <td><span class="badge bg-secondary">{{ $maintenance->category ?? '-' }}</span></td>
                                        <td>{{ number_format((float) $maintenance->odometer) }} km</td>
                                        <td class="fw-bold">Rp {{ number_format((float) $maintenance->cost, 0, ',', '.') }}</td>
                                        <td><span class="badge bg-success">{{ $maintenance->status ?? $maintenance->Status ?? 'Completed' }}</span></td>
                                        <td class="col-actions">
                                            <div class="radial-action-wrap">
                                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="radial-ring-menu">
                                                    <div class="radial-halo"></div>
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('maintenances.show', $maintenance) }}" class="radial-item-btn btn-view" title="Detail Servis">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                    @if(auth()->user()->canManageServices())
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('maintenances.edit', $maintenance) }}" class="radial-item-btn btn-edit" title="Edit Servis">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-wrench mb-2" style="font-size: 28px; color: #cbd5e1;"></i>
                            <div class="mb-3" style="font-size: 13.5px;">Belum ada data servis</div>
                            @if(auth()->user()->canManageServices())
                            <a href="{{ route('maintenances.create-for-vehicle', $vehicle) }}" class="v2-btn v2-btn-primary">
                                <i class="fas fa-plus"></i> Tambah Data Servis
                            </a>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Subtab Pengeluaran -->
                <div class="tab-pane fade" id="expenses">
                    @if($vehicle->expenses->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover compact-data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Kategori</th>
                                        <th>Deskripsi</th>
                                        <th>Jumlah</th>
                                        <th class="col-actions">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($vehicle->expenses->sortByDesc('expense_date') as $expense)
                                    <tr>
                                        <td>{{ $expense->expense_date ? $expense->expense_date->format('d/m/Y') : '-' }}</td>
                                        <td><span class="badge bg-info">{{ $expense->getCategoryLabelAttribute() }}</span></td>
                                        <td>{{ \Illuminate\Support\Str::limit($expense->description, 60) }}</td>
                                        <td class="fw-bold">Rp {{ number_format((float) $expense->amount, 0, ',', '.') }}</td>
                                        <td class="col-actions">
                                            <div class="radial-action-wrap">
                                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="radial-ring-menu">
                                                    <div class="radial-halo"></div>
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('expenses.show', $expense) }}" class="radial-item-btn btn-view" title="Detail Pengeluaran">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                    @if(auth()->user()->canManageExpenses())
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('expenses.edit', $expense) }}" class="radial-item-btn btn-edit" title="Edit Pengeluaran">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-receipt mb-2" style="font-size: 28px; color: #cbd5e1;"></i>
                            <div class="mb-3" style="font-size: 13.5px;">Belum ada data pengeluaran</div>
                            @if(auth()->user()->canManageExpenses())
                            <a href="{{ route('expenses.create-for-vehicle', $vehicle) }}" class="v2-btn v2-btn-primary">
                                <i class="fas fa-plus"></i> Tambah Data Pengeluaran
                            </a>
                            @endif
                        </div>
                    @endif
                </div>

                @if(auth()->user()->canViewFinancials())
                <!-- Subtab Pendapatan -->
                <div class="tab-pane fade" id="income">
                    @if($vehicle->incomes->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover compact-data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Tipe</th>
                                        <th>Jumlah</th>
                                        <th>Catatan</th>
                                        <th class="col-actions">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($vehicle->incomes->sortByDesc('income_date') as $income)
                                    <tr>
                                        <td>{{ $income->income_date ? $income->income_date->format('d/m/Y') : '-' }}</td>
                                        <td><span class="badge bg-success">{{ $income->type }}</span></td>
                                        <td class="fw-bold text-success">Rp {{ number_format((float) $income->amount, 0, ',', '.') }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($income->notes ?? $income->description ?? '-', 60) }}</td>
                                        <td class="col-actions">
                                            <div class="radial-action-wrap">
                                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="radial-ring-menu">
                                                    <div class="radial-halo"></div>
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('incomes.show', $income) }}" class="radial-item-btn btn-view" title="Detail Pendapatan">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                    @if(auth()->user()->canManageIncomes())
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('incomes.edit', $income) }}" class="radial-item-btn btn-edit" title="Edit Pendapatan">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-money-bill-wave mb-2" style="font-size: 28px; color: #cbd5e1;"></i>
                            <div class="mb-3" style="font-size: 13.5px;">Belum ada data pendapatan</div>
                            @if(auth()->user()->canManageIncomes())
                            <a href="{{ route('incomes.create-for-vehicle', $vehicle) }}" class="v2-btn v2-btn-primary">
                                <i class="fas fa-plus"></i> Tambah Data Pendapatan
                            </a>
                            @endif
                        </div>
                    @endif
                </div>
                @endif

                <!-- Subtab BBM -->
                <div class="tab-pane fade" id="fuelfills">
                    @if($vehicle->fuelFills->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover compact-data-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jenis BBM</th>
                                        <th>Liter</th>
                                        <th>Odometer</th>
                                        <th>Total Biaya</th>
                                        <th class="col-actions">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($vehicle->fuelFills->sortByDesc('fill_date') as $fuel)
                                    <tr>
                                        <td>{{ $fuel->fill_date ? $fuel->fill_date->format('d/m/Y') : '-' }}</td>
                                        <td>{{ $fuel->fuel_type ?? '-' }}</td>
                                        <td>{{ $fuel->liters ? number_format((float) $fuel->liters, 1) . ' L' : '-' }}</td>
                                        <td>{{ number_format((float) $fuel->odometer) }} km</td>
                                        <td class="fw-bold">Rp {{ number_format((float) $fuel->total_cost, 0, ',', '.') }}</td>
                                        <td class="col-actions">
                                            <div class="radial-action-wrap">
                                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="radial-ring-menu">
                                                    <div class="radial-halo"></div>
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('fuel-fills.show', $fuel) }}" class="radial-item-btn btn-view" title="Detail BBM">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                    @if(auth()->user()->canManageFuelFills())
                                                    <div class="radial-action-item">
                                                        <a href="{{ route('fuel-fills.edit', $fuel) }}" class="radial-item-btn btn-edit" title="Edit BBM">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-gas-pump mb-2" style="font-size: 28px; color: #cbd5e1;"></i>
                            <div class="mb-3" style="font-size: 13.5px;">Belum ada data pengisian BBM</div>
                            @if(auth()->user()->canManageFuelFills())
                            <a href="{{ route('fuel-fills.create-for-vehicle', $vehicle) }}" class="v2-btn v2-btn-primary">
                                <i class="fas fa-plus"></i> Tambah Data BBM
                            </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- TAB: DOKUMEN -->
    <div id="tab-dokumen" class="v2-tab-pane d-none">
        <div class="v2-card">
            <div class="v2-card-header">
                <h4 class="v2-card-title">Dokumen Kendaraan</h4>
                @if(auth()->user()->canManageVehicles())
                    <button type="button" class="v2-btn v2-btn-primary" onclick="openUploadDocumentModal()">
                        <i class="fas fa-plus"></i> Upload Dokumen
                    </button>
                @endif
            </div>
            <div class="p-3">
                @if($vehicle->documents && $vehicle->documents->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover compact-data-table mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Dokumen</th>
                                    <th>Tipe</th>
                                    <th>Ukuran</th>
                                    <th class="col-actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vehicle->documents as $doc)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="{{ $doc->file_icon }}"></i>
                                            <span class="fw-semibold">{{ $doc->document_name }}</span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-secondary">{{ $doc->document_type }}</span></td>
                                    <td>{{ $doc->file_size_formatted }}</td>
                                    <td class="col-actions">
                                        <div class="radial-action-wrap">
                                            <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="radial-ring-menu">
                                                <div class="radial-halo"></div>
                                                <div class="radial-action-item">
                                                    <a href="{{ asset('storage/' . $doc->document_path) }}" target="_blank" class="radial-item-btn btn-view" title="Lihat Dokumen">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                                <div class="radial-action-item">
                                                    <a href="{{ asset('storage/' . $doc->document_path) }}" download="{{ $doc->document_name }}" class="radial-item-btn btn-download" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                </div>
                                                @if(auth()->user()->canDeleteRecords())
                                                <div class="radial-action-item">
                                                    <button type="button" class="radial-item-btn btn-delete" onclick="confirmDeleteVehicleDocument({{ $doc->id }})" title="Hapus Dokumen">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-file-alt mb-2" style="font-size: 30px; color: #cbd5e1;"></i>
                        <div class="mb-3" style="font-size: 13.5px;">Belum ada dokumen kendaraan yang diupload</div>
                        @if(auth()->user()->canManageVehicles())
                            <button type="button" class="v2-btn v2-btn-primary" onclick="openUploadDocumentModal()">
                                <i class="fas fa-upload"></i> Upload Dokumen Pertama
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- TAB: GALERI -->
    <div id="tab-galeri" class="v2-tab-pane d-none">
        <div class="v2-card">
            <div class="v2-card-header">
                <h4 class="v2-card-title">Galeri Foto Kendaraan</h4>
                @if(auth()->user()->canManageVehicles())
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="v2-btn v2-btn-soft-blue" onclick="openUploadCoverPhotoModal()">
                            <i class="fas fa-camera"></i> {{ $vehicle->photo_path ? 'Ganti Foto Cover' : 'Upload Foto Cover' }}
                        </button>
                        @if($vehicle->photo_path)
                        <button type="button" class="v2-btn v2-btn-danger-soft" onclick="confirmDeleteCoverPhoto()">
                            <i class="fas fa-trash"></i> Hapus Cover
                        </button>
                        @endif
                    </div>
                @endif
            </div>
            <div class="p-3">
                @if($galleryPhotos->count() > 0)
                    <div class="row g-3">
                        @foreach($galleryPhotos as $photo)
                        <div class="col-lg-3 col-md-4 col-6">
                            <div class="v2-card h-100" style="overflow: hidden; border-radius: 10px;">
                                <div style="height: 165px; background: #f8fafc; overflow: hidden; cursor: pointer; position: relative;"
                                     onclick="openPhotoLightbox(@js($photo['url']), @js($photo['caption']))">
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    <span class="v2-overlay-pill v2-overlay-tl {{ $photo['is_cover'] ? 'v2-overlay-cover' : '' }}">{{ $photo['label'] }}</span>
                                </div>
                                <div class="p-2" style="font-size: 12px; color: #3f3f46;">
                                    <div class="fw-semibold text-truncate">{{ $photo['caption'] }}</div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-images mb-2" style="font-size: 30px; color: #cbd5e1;"></i>
                        <div class="mb-3" style="font-size: 13.5px;">Belum ada foto untuk kendaraan ini</div>
                        @if(auth()->user()->canManageVehicles())
                            <button type="button" class="v2-btn v2-btn-primary" onclick="openUploadCoverPhotoModal()">
                                <i class="fas fa-camera"></i> Upload Foto Cover
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form for Deleting Barcode -->
@if($vehicle->barcode_path)
<form id="deleteBarcodeForm" action="{{ route('vehicles.delete-barcode', $vehicle->id) }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endif

<!-- Hidden Form for Deleting Cover Photo -->
@if($vehicle->photo_path)
<form id="deleteCoverPhotoForm" action="{{ route('vehicles.delete-cover-photo', $vehicle->id) }}" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endif

<!-- Modal Upload Cover Photo -->
<div class="modal fade" id="uploadCoverPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid #e4e4e7;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title" style="font-size: 15px; font-weight: 600;">
                    <i class="fas fa-camera text-primary me-2"></i>{{ $vehicle->photo_path ? 'Ganti Foto Cover Kendaraan' : 'Upload Foto Cover Kendaraan' }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadCoverPhotoForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Pilih Foto Cover Kendaraan</label>
                        <input type="file" class="form-control" name="cover_photo" id="cover_photo_input" accept="image/*" required>
                        <small class="text-muted">Format: JPG, PNG, WebP (Maks: 5MB, otomatis dioptimasi)</small>
                    </div>
                    <div id="coverPhotoPreview" class="text-center mb-2" style="display:none;">
                        <img id="coverPhotoPreviewImg" src="" alt="Preview Cover" style="max-width: 100%; max-height: 220px; border-radius: 8px; border: 1px solid #e4e4e7; object-fit: cover;">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="v2-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="v2-btn v2-btn-primary">
                        <i class="fas fa-upload"></i> {{ $vehicle->photo_path ? 'Simpan Foto Baru' : 'Upload Foto' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload Barcode -->
<div class="modal fade" id="uploadBarcodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid #e4e4e7;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title" style="font-size: 15px; font-weight: 600;"><i class="fas fa-qrcode text-primary me-2"></i>Upload Barcode BBM</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadBarcodeForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Pilih File Barcode</label>
                        <input type="file" class="form-control" name="barcode_image" id="barcode_image" accept="image/*" required>
                        <small class="text-muted">Format: JPG, PNG, GIF (Max: 2MB)</small>
                    </div>
                    <div id="barcodePreview" class="text-center mb-2" style="display:none;">
                        <img id="barcodePreviewImg" src="" alt="Preview" style="max-width: 100%; max-height: 200px; border-radius: 8px; border: 1px solid #e4e4e7;">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="v2-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="v2-btn v2-btn-primary">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Upload Dokumen -->
<div class="modal fade" id="uploadDocumentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid #e4e4e7;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title" style="font-size: 15px; font-weight: 600;"><i class="fas fa-file-alt text-primary me-2"></i>Upload Dokumen Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="uploadDocumentForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Nama Dokumen *</label>
                        <input type="text" class="form-control" name="document_name" id="document_name" placeholder="Contoh: STNK, BPKB, KIR" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Tipe Dokumen *</label>
                        <select class="form-select" name="document_type" id="document_type" required>
                            <option value="">Pilih Tipe</option>
                            <option value="BPKB">BPKB</option>
                            <option value="STNK">STNK</option>
                            <option value="KIR">KIR</option>
                            <option value="Insurance">Insurance</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold" style="font-size: 13px;">File Dokumen *</label>
                        <input type="file" class="form-control" name="vehicle_document" id="vehicle_document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                        <small class="text-muted">Format: PDF, DOC, DOCX, JPG, PNG (Max: 5MB)</small>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="v2-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="v2-btn v2-btn-primary">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Update Expiry Dates -->
<div class="modal fade" id="updateExpiryDatesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: 1px solid #e4e4e7;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title" style="font-size: 15px; font-weight: 600;"><i class="fas fa-calendar-check text-primary me-2"></i>Update Masa Berlaku Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="updateExpiryDatesForm">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Masa Berlaku STNK</label>
                        <input type="date" class="form-control" name="stnk_expiry_date" id="stnk_expiry_date" value="{{ $vehicle->stnk_expiry_date ? \Carbon\Carbon::parse($vehicle->stnk_expiry_date)->format('Y-m-d') : '' }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Masa Berlaku Uji KIR</label>
                        <input type="date" class="form-control" name="kir_expiry_date" id="kir_expiry_date" value="{{ $vehicle->kir_expiry_date ? \Carbon\Carbon::parse($vehicle->kir_expiry_date)->format('Y-m-d') : '' }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Masa Berlaku GPS</label>
                        <input type="date" class="form-control" name="gps_expiry_date" id="gps_expiry_date" value="{{ $vehicle->gps_expiry_date ? \Carbon\Carbon::parse($vehicle->gps_expiry_date)->format('Y-m-d') : '' }}">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="v2-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="v2-btn v2-btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function switchV2Tab(tabId) {
    document.querySelectorAll('#v2DetailTabs .v2-tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.v2Tab === tabId);
    });
    document.querySelectorAll('.v2-tab-pane').forEach(pane => {
        pane.classList.toggle('d-none', pane.id !== tabId);
    });
}

function selectHeroPhoto(btn, url, label, isCover, index, total, caption) {
    const mainImg = document.getElementById('v2MainHeroImg');
    const badge   = document.getElementById('v2HeroBadge');
    const counter = document.getElementById('v2HeroCounter');
    if (mainImg) {
        mainImg.src = url;
        mainImg.dataset.caption = caption || '';
    }
    if (badge) {
        badge.classList.toggle('v2-overlay-cover', !!isCover);
        badge.innerHTML = isCover ? '<i class="fas fa-star"></i> Cover' : '';
        if (!isCover) badge.textContent = label || '';
    }
    if (counter) {
        counter.textContent = index + ' / ' + total;
    }
    document.querySelectorAll('.v2-thumb-item').forEach(el => el.classList.remove('is-active'));
    btn.classList.add('is-active');
}

function openPhotoLightbox(url, caption, lightSurface) {
    if (!url) return;
    const overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(9,9,11,0.92);z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px;cursor:zoom-out;';

    const closeBtn = document.createElement('button');
    closeBtn.innerHTML = '<i class="fas fa-times"></i>';
    closeBtn.style.cssText = 'position:absolute;top:18px;right:18px;width:38px;height:38px;border-radius:999px;border:1px solid rgba(255,255,255,0.2);background:rgba(255,255,255,0.12);color:#fff;font-size:16px;cursor:pointer;';

    const img = document.createElement('img');
    img.src = url;
    img.style.cssText = lightSurface
        ? 'max-width:100%;max-height:68vh;object-fit:contain;display:block;margin:0 auto;'
        : 'max-width:92%;max-height:82vh;object-fit:contain;border-radius:10px;box-shadow:0 20px 50px rgba(0,0,0,0.5);';

    overlay.appendChild(closeBtn);

    if (lightSurface) {
        const frame = document.createElement('div');
        frame.style.cssText = 'background:#ffffff;padding:28px 32px;border-radius:16px;text-align:center;max-width:92%;box-shadow:0 20px 50px rgba(0,0,0,0.45);cursor:default;';
        frame.appendChild(img);
        if (caption) {
            const cap = document.createElement('div');
            cap.textContent = caption;
            cap.style.cssText = 'margin-top:14px;color:#18181b;font-size:14px;font-weight:600;';
            frame.appendChild(cap);
        }
        overlay.appendChild(frame);
    } else {
        overlay.appendChild(img);
        if (caption) {
            const cap = document.createElement('div');
            cap.textContent = caption;
            cap.style.cssText = 'margin-top:12px;color:#e4e4e7;font-size:13px;font-weight:500;';
            overlay.appendChild(cap);
        }
    }

    const cleanup = () => {
        if (document.body.contains(overlay)) document.body.removeChild(overlay);
        document.removeEventListener('keydown', escHandler);
    };
    const escHandler = (e) => { if (e.key === 'Escape') cleanup(); };
    closeBtn.onclick = cleanup;
    overlay.onclick = (e) => { if (e.target === overlay) cleanup(); };
    document.addEventListener('keydown', escHandler);
    document.body.appendChild(overlay);
}

function viewBarcodeFullscreen() {
    const barcodeImg = document.getElementById('vehicleBarcode');
    if (!barcodeImg) return;
    openPhotoLightbox(barcodeImg.src, '{{ $vehicle->brand }} {{ $vehicle->model }} • {{ $vehicle->license_plate }} (Tunjukkan ke scanner SPBU)', true);
}

function confirmDeleteBarcode() {
    window.shadcnConfirm({
        title: 'Hapus Barcode Kendaraan',
        description: 'Apakah Anda yakin ingin menghapus barcode ini?',
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Hapus Barcode',
        cancelText: 'Batal',
        variant: 'destructive'
    }).then(function(ok) {
        if (ok) {
            document.getElementById('deleteBarcodeForm').submit();
        }
    });
}

function confirmDeleteVehicleDocument(documentId) {
    window.shadcnConfirm({
        title: 'Hapus Dokumen Kendaraan',
        description: 'Apakah Anda yakin ingin menghapus dokumen ini?',
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Hapus Dokumen',
        cancelText: 'Batal',
        variant: 'destructive'
    }).then(function(ok) {
        if (!ok) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/vehicles/documents/${documentId}`;

        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';

        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';

        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    });
}

function openUploadBarcodeModal() {
    new bootstrap.Modal(document.getElementById('uploadBarcodeModal')).show();
}

function openUploadCoverPhotoModal() {
    const input = document.getElementById('cover_photo_input');
    const preview = document.getElementById('coverPhotoPreview');
    if (input) input.value = '';
    if (preview) preview.style.display = 'none';
    new bootstrap.Modal(document.getElementById('uploadCoverPhotoModal')).show();
}

function confirmDeleteCoverPhoto() {
    window.shadcnConfirm({
        title: 'Hapus Foto Cover Kendaraan',
        description: 'Apakah Anda yakin ingin menghapus foto cover kendaraan ini?',
        note: 'Foto cover dapat diunggah kembali kapan saja langsung dari halaman ini.',
        confirmText: 'Ya, Hapus Foto',
        cancelText: 'Batal',
        variant: 'destructive'
    }).then(function(ok) {
        if (ok) {
            document.getElementById('deleteCoverPhotoForm')?.submit();
        }
    });
}

document.getElementById('cover_photo_input')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('coverPhotoPreviewImg').src = ev.target.result;
            document.getElementById('coverPhotoPreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('uploadCoverPhotoForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

    fetch('{{ route("vehicles.upload-cover-photo", $vehicle->id) }}', {
        method: 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    })
    .then(async r => {
        const data = await r.json().catch(() => ({}));
        if (r.ok && data.success) {
            location.reload();
        } else {
            const msg = data?.errors?.cover_photo?.[0] || data?.message || 'Terjadi kesalahan';
            alert('Error: ' + msg);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(() => {
        alert('Gagal upload foto cover. Silakan coba lagi.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

function openUploadDocumentModal() {
    new bootstrap.Modal(document.getElementById('uploadDocumentModal')).show();
}

function openUpdateExpiryDatesModal() {
    new bootstrap.Modal(document.getElementById('updateExpiryDatesModal')).show();
}

document.getElementById('barcode_image')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            document.getElementById('barcodePreviewImg').src = ev.target.result;
            document.getElementById('barcodePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById('uploadBarcodeForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

    fetch('{{ route("vehicles.upload-barcode", $vehicle->id) }}', {
        method: 'POST',
        body: formData,
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Terjadi kesalahan'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(() => {
        alert('Gagal upload barcode. Silakan coba lagi.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

document.getElementById('uploadDocumentForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

    fetch('{{ route("vehicles.upload-document", $vehicle->id) }}', {
        method: 'POST',
        body: formData,
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Terjadi kesalahan'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(() => {
        alert('Gagal upload dokumen. Silakan coba lagi.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

document.getElementById('updateExpiryDatesForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

    fetch('{{ route("vehicles.update-expiry-dates", $vehicle->id) }}', {
        method: 'POST',
        body: formData,
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Terjadi kesalahan'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(() => {
        alert('Gagal update tanggal. Silakan coba lagi.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

function selectStatPeriod(value) {
    const form      = document.getElementById('statPeriodForm');
    const input     = document.getElementById('statPeriodInput');
    const customRow = document.getElementById('statCustomDateRow');
    if (!form || !input) return;

    input.value = value;
    document.querySelectorAll('.v2-seg-btn').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('onclick')?.includes("'" + value + "'"));
    });

    if (value === 'custom') {
        customRow.classList.remove('d-none');
        customRow.classList.add('d-flex');
        const startInput = customRow.querySelector('input[name="stat_start"]');
        const endInput   = customRow.querySelector('input[name="stat_end"]');
        const now        = new Date();
        const yyyy       = now.getFullYear();
        const mm         = String(now.getMonth() + 1).padStart(2, '0');
        const dd         = String(now.getDate()).padStart(2, '0');

        if (startInput && !startInput.value) {
            const defStart = `${yyyy}-${mm}-01`;
            startInput.value = defStart;
            if (startInput._flatpickr) startInput._flatpickr.setDate(defStart, true);
        }
        if (endInput && !endInput.value) {
            const defEnd = `${yyyy}-${mm}-${dd}`;
            endInput.value = defEnd;
            if (endInput._flatpickr) endInput._flatpickr.setDate(defEnd, true);
        }
    } else {
        customRow.classList.add('d-none');
        customRow.classList.remove('d-flex');
        form.submit();
    }
}

document.getElementById('statPeriodForm')?.addEventListener('submit', function(e) {
    const period = document.getElementById('statPeriodInput')?.value || '';
    if (period === 'custom') {
        const start = this.querySelector('input[name="stat_start"]').value;
        const end   = this.querySelector('input[name="stat_end"]').value;
        if (!start || !end) {
            e.preventDefault();
            alert('Silakan tentukan tanggal mulai dan tanggal akhir terlebih dahulu.');
        }
    }
});
</script>
@endpush
@endsection
