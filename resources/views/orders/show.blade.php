@extends('layouts.drivvo')

@section('title', 'Detail Order & Serah Terima')

@section('content')
<style>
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

    .v2-btn-soft-green {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #047857;
    }

    .v2-btn-soft-green:hover {
        background: #d1fae5;
        border-color: #6ee7b7;
        color: #065f46;
    }

    .v2-btn-soft-amber {
        background: #fffbeb;
        border-color: #fde68a;
        color: #b45309;
    }

    .v2-btn-soft-amber:hover {
        background: #fef3c7;
        border-color: #fcd34d;
        color: #92400e;
    }
</style>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 bg-white p-4 rounded-3 shadow-sm">
        <div>
            <h1 class="h3 fw-bold mb-1 text-dark">
                <i class="fas fa-clipboard-list text-primary me-2"></i>Detail Order #{{ $order->id }}
            </h1>
            <p class="text-muted mb-0 small">Informasi kontrak sewa &amp; dokumentasi foto serah terima kendaraan</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(auth()->user()->canCompleteOrders())
                @if(strtolower((string) $order->status) === \App\Models\Order::STATUS_ACTIVE)
                    <form action="{{ route('orders.complete', $order) }}" method="POST" class="d-inline" data-confirm="Tandai pesanan ini sebagai selesai?" data-confirm-title="Selesaikan Pesanan" data-confirm-btn="Ya, Selesaikan" data-confirm-variant="default">
                        @csrf
                        <button type="submit" class="v2-btn v2-btn-soft-green">
                            <i class="fas fa-check"></i> Complete Order
                        </button>
                    </form>
                @else
                    <form action="{{ route('orders.activate', $order) }}" method="POST" class="d-inline" data-confirm="Kembalikan pesanan ini ke status Active?" data-confirm-title="Aktifkan Kembali Order" data-confirm-btn="Ya, Aktifkan" data-confirm-variant="default">
                        @csrf
                        <button type="submit" class="v2-btn v2-btn-soft-amber">
                            <i class="fas fa-undo"></i> Kembalikan ke Active
                        </button>
                    </form>
                @endif
            @endif
            @if(auth()->user()->canEditOrders())
                <a href="{{ route('orders.edit', $order) }}" class="v2-btn v2-btn-soft-blue">
                    <i class="fas fa-edit"></i> Edit Order
                </a>
            @endif
            <a href="{{ route('orders.index') }}" class="v2-btn">
                <i class="fas fa-arrow-left" style="font-size: 11px;"></i> Kembali
            </a>
        </div>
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

    <!-- Order Details -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-info-circle text-primary me-2"></i>Informasi Pesanan</h5>
            <span class="badge bg-{{ $order->status_color }} px-3 py-2">{{ $order->status_text }}</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted d-block">Kendaraan</small>
                    <strong class="fs-6">{{ $order->vehicle->name ?? '-' }}</strong>
                    <span class="text-muted ms-1">({{ $order->vehicle->license_plate ?? '-' }} • {{ $order->vehicle->year ?? '-' }})</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block">Pelanggan (Customer)</small>
                    <strong class="fs-6">{{ $order->customer->name ?? '-' }}</strong>
                    @if($order->customer && $order->customer->pic_name)
                        <div class="small text-muted">PIC: {{ $order->customer->pic_name }} ({{ $order->customer->contact_number }})</div>
                    @endif
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Tipe Sewa</small>
                    <span class="badge {{ $order->rental_type === 'Sewa Harian' ? 'bg-info' : 'bg-warning text-dark' }} mt-1">
                        {{ $order->rental_type }}
                    </span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Mulai Kontrak</small>
                    <strong>{{ $order->start_date ? $order->start_date->format('d M Y') : '-' }}</strong>
                </div>
                <div class="col-md-4">
                    <small class="text-muted d-block">Akhir Kontrak</small>
                    <strong>{{ $order->end_date ? $order->end_date->format('d M Y') : '-' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Handover Photos Gallery -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="fas fa-camera text-primary me-2"></i>Foto Serah Terima Kendaraan
                <span class="badge bg-primary bg-opacity-10 text-primary ms-2">{{ $order->photos->count() }} Foto</span>
            </h5>
            @if(auth()->user()->canEditOrders())
                <a href="{{ route('orders.edit', ['order' => $order->id, 'from' => 'show']) }}" class="v2-btn v2-btn-soft-blue" style="height: 31px; font-size: 12px;">
                    <i class="fas fa-plus-circle"></i> Kelola / Tambah Foto
                </a>
            @endif
        </div>
        <div class="card-body p-4">
            @if($order->photos->count() > 0)
                <div class="row g-3">
                    @foreach($order->photos as $photo)
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card h-100 border" style="border-radius: 10px; overflow: hidden;">
                            <a href="{{ $photo->url }}" target="_blank" class="d-block bg-light" style="height: 190px; overflow: hidden;">
                                <img src="{{ $photo->url }}"
                                     alt="{{ $photo->caption ?? $photo->original_name ?? 'Foto Serah Terima' }}"
                                     style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.2s;"
                                     onmouseover="this.style.transform='scale(1.04)'"
                                     onmouseout="this.style.transform='scale(1)'">
                            </a>
                            <div class="card-body p-2">
                                <div class="fw-semibold text-dark small mb-1">
                                    {{ $photo->caption ?: ($photo->original_name ?: 'Foto Serah Terima') }}
                                </div>
                                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 11px;">
                                    <span><i class="far fa-clock me-1"></i>{{ $photo->created_at ? $photo->created_at->format('d M Y H:i') : '-' }}</span>
                                    <a href="{{ $photo->url }}" download="{{ $photo->original_name ?? 'serah-terima.jpg' }}" class="text-primary text-decoration-none" title="Download Foto">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                @php
                    $orderRefDate = $order->completed_at ?? $order->end_date ?? $order->updated_at;
                    $isOldCompletedOrder = strtolower((string) $order->status) === \App\Models\Order::STATUS_COMPLETED
                        && $orderRefDate
                        && $orderRefDate->lte(now()->subDays(90));
                @endphp
                <div class="text-center py-5 text-muted">
                    @if($isOldCompletedOrder)
                        <i class="fas fa-archive fa-3x mb-3 opacity-25"></i>
                        <p class="mb-1 fw-semibold text-dark">Foto serah terima telah dibersihkan otomatis</p>
                        <p class="mb-2 small">Order berstatus selesai lebih dari 90 hari otomatis menghapus file foto serah terima demi efisiensi storage server, sedangkan seluruh riwayat order tetap tersimpan.</p>
                    @else
                        <i class="fas fa-images fa-3x mb-3 opacity-25"></i>
                        <p class="mb-2">Belum ada foto serah terima kendaraan yang diunggah.</p>
                    @endif
                    @if(auth()->user()->canEditOrders())
                        <a href="{{ route('orders.edit', ['order' => $order->id, 'from' => 'show']) }}" class="v2-btn v2-btn-primary">
                            <i class="fas fa-camera"></i> Upload Foto Sekarang
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
