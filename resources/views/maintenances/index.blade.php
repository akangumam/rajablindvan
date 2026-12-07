@extends('layouts.drivvo')

@section('title', 'Data Service & Perawatan')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="h4 mb-1 fw-bold">
                            <i class="fas fa-wrench text-primary me-2"></i>
                            Data Service & Perawatan
                        </h2>
                        <p class="text-muted mb-0">Kelola riwayat service dan perawatan kendaraan</p>
                    </div>
                    @if(auth()->user()->canManageServices())
                    <a href="{{ route('maintenances.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Tambah Service
                    </a>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover compact-data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Kendaraan</th>
                                    <th>Jenis Service</th>
                                    <th>Odometer</th>
                                    <th>Biaya</th>
                                    <th class="col-actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maintenances as $key => $maintenance)
                                <tr>
                                    <td>{{ $maintenances->firstItem() + $key }}</td>
                                    <td>{{ $maintenance->maintenance_date ? $maintenance->maintenance_date->format($appDateFormat) : '-' }}</td>
                                    <td>
                                        <strong>{{ $maintenance->vehicle->name ?? '-' }}</strong><br>
                                        <small class="text-muted">{{ $maintenance->vehicle->license_plate ?? '-' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $maintenance->type ?? '-' }}</span>
                                    </td>
                                    <td>{{ number_format($maintenance->odometer ?? 0) }} KM</td>
                                    <td>Rp {{ number_format($maintenance->cost ?? 0, 0, ',', '.') }}</td>
                                    <td class="col-actions">
                                        <div class="radial-action-wrap">
                                            <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="radial-ring-menu">
                                                <div class="radial-halo"></div>
                                                <div class="radial-action-item">
                                                    <a href="{{ route('maintenances.show', $maintenance->id) }}" class="radial-item-btn btn-view" title="Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </div>
                                                @if(Auth::user()->canManageServices())
                                                <div class="radial-action-item">
                                                    <a href="{{ route('maintenances.edit', $maintenance->id) }}" class="radial-item-btn btn-edit" title="Edit">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </a>
                                                </div>
                                                @endif
                                                @if(Auth::user()->canManageUsers())
                                                <form action="{{ route('maintenances.destroy', $maintenance->id) }}" method="POST" class="radial-action-item" data-confirm="Apakah Anda yakin ingin menghapus data servis ini?" data-confirm-title="Hapus Data Servis" data-confirm-entity="{{ $maintenance->vehicle->name ?? '' }}" data-confirm-note="Tindakan ini tidak dapat dibatalkan." data-confirm-btn="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="radial-item-btn btn-delete" title="Hapus">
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
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                        <p class="mb-0">Belum ada data service</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($maintenances->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $maintenances->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
