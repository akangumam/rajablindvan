@extends('layouts.drivvo')

@section('title', __('common.rental_data'))

@section('content')
<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    .page-title {
        font-size: 28px;
        font-weight: 700;
        color: #333;
        margin: 0;
    }
    .btn-add {
        background: white;
        border: 2px solid #3498db;
        color: #3498db;
        padding: 10px 24px;
        border-radius: 8px;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 14px;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
    }
    .btn-add:hover {
        background: #3498db;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
    }
</style>

<div class="page-header">
    <h1 class="page-title">{{ __('common.rentals') }}</h1>
    <a href="{{ route('rentals.create') }}" class="btn-add">
        {{ __('common.add_new_rental') }}
    </a>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($rentals->count() > 0)
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 compact-data-table">
                <thead>
                    <tr>
                        <th>{{ __('common.rental_code') }}</th>
                        <th>{{ __('common.customer') }}</th>
                        <th>{{ __('common.vehicle') }}</th>
                        <th>{{ __('common.period') }}</th>
                        <th>{{ __('common.type') }}</th>
                        <th>{{ __('common.duration') }}</th>
                        <th>{{ __('common.total') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th class="col-actions">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rentals as $rental)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $rental->rental_code }}</div>
                            <small class="text-muted">{{ $rental->created_at->format('d M Y') }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $rental->customer->name }}</div>
                            <small class="text-muted">{{ $rental->customer->phone }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $rental->vehicle->name }}</div>
                            <small class="text-muted">{{ $rental->vehicle->license_plate }}</small>
                        </td>
                        <td>
                            <div>{{ $rental->start_date->format('d M Y') }}</div>
                            <div>{{ $rental->end_date->format('d M Y') }}</div>
                            @if($rental->isOverdue())
                                <small class="text-danger">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    Overdue {{ $rental->getDaysOverdue() }} hari
                                </small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary">{{ $rental->getRentalTypeLabel() }}</span>
                        </td>
                        <td>
                            <span class="badge bg-info">{{ $rental->duration_days }} days</span>
                        </td>
                        <td>
                            <div class="fw-bold">Rp {{ number_format($rental->getFinalAmount(), 0, ',', '.') }}</div>
                            @if($rental->additional_charges > 0)
                                <small class="text-muted">
                                    +{{ number_format($rental->additional_charges, 0, ',', '.') }}
                                </small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $rental->Status_class }}">
                                {{ $rental->Status_label }}
                            </span>
                        </td>
                        <td class="col-actions">
                            <div class="radial-action-wrap">
                                <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="radial-ring-menu">
                                    <div class="radial-halo"></div>
                                    <div class="radial-action-item">
                                        <a class="radial-item-btn btn-view" href="{{ route('rentals.show', $rental) }}" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                    @if($rental->Status === 'reserved')
                                    <div class="radial-action-item">
                                        <a class="radial-item-btn btn-edit" href="{{ route('rentals.edit', $rental) }}" title="Edit">
                                            <i class="fas fa-pencil-alt"></i>
                                        </a>
                                    </div>
                                    @endif
                                    @if($rental->canBeStarted())
                                    <div class="radial-action-item">
                                        <button type="button" class="radial-item-btn btn-start" data-bs-toggle="modal" data-bs-target="#startRentalModal{{ $rental->id }}" title="Start Rental">
                                            <i class="fas fa-play"></i>
                                        </button>
                                    </div>
                                    @endif
                                    @if($rental->canBeCompleted())
                                    <div class="radial-action-item">
                                        <button type="button" class="radial-item-btn btn-warning-action" data-bs-toggle="modal" data-bs-target="#completeRentalModal{{ $rental->id }}" title="Selesaikan Rental">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </div>
                                    @endif
                                    @if($rental->Status !== 'active')
                                    <form action="{{ route('rentals.destroy', $rental) }}" method="POST"
                                          class="radial-action-item"
                                          data-confirm="Apakah Anda yakin ingin menghapus data rental ini?"
                                          data-confirm-title="Hapus Rental"
                                          data-confirm-entity="{{ $rental->rental_code }}"
                                          data-confirm-note="Tindakan ini tidak dapat dibatalkan."
                                          data-confirm-btn="Ya, Hapus">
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

                    <!-- Start Rental Modal -->
                    @if($rental->canBeStarted())
                    <div class="modal fade" id="startRentalModal{{ $rental->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('rentals.start', $rental) }}" method="POST">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title">Start Rental - {{ $rental->rental_code }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Current Odometer (km)</label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="actual_start_odometer" 
                                                   min="{{ $rental->start_odometer }}" 
                                                   value="{{ $rental->start_odometer }}" 
                                                   step="0.1" 
                                                   required>
                                            <small class="text-muted">Minimum: {{ number_format($rental->start_odometer) }} km</small>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">CANCEL</button>
                                        <button type="submit" class="btn btn-success">Start Rental</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Complete Rental Modal -->
                    @if($rental->canBeCompleted())
                    <div class="modal fade" id="completeRentalModal{{ $rental->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('rentals.complete', $rental) }}" method="POST">
                                    @csrf
                                    <div class="modal-header">
                                        <h5 class="modal-title">Endkan Rental - {{ $rental->rental_code }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">End Odometer (km) <span class="text-danger">*</span></label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="end_odometer" 
                                                   min="{{ $rental->start_odometer }}" 
                                                   step="0.1" 
                                                   required>
                                            <small class="text-muted">Minimum: {{ number_format($rental->start_odometer) }} km</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Additional Expenses (Rp)</label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="additional_charges" 
                                                   min="0" 
                                                   step="1000"
                                                   placeholder="0">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Notes Additional Expenses</label>
                                            <textarea class="form-control" 
                                                      name="additional_charges_notes" 
                                                      rows="2" 
                                                      placeholder="Denda, bahan bakar, dll..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">CANCEL</button>
                                        <button type="submit" class="btn btn-warning">Endkan Rental</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<div class="d-flex justify-content-center mt-4">
    {{ $rentals->links() }}
</div>

@else
<div class="text-center py-5">
    <div class="empty-icon mx-auto" style="background: #eef2ff; color: #4f46e5; box-shadow: none;">
        <i class="fas fa-calendar-check"></i>
    </div>
    <h3 class="mt-2" style="font-size: 18px; font-weight: 700;">Belum ada data Rental</h3>
    <p class="text-muted" style="font-size: 13.5px;">Mulai dengan menambahkan rental pertama Anda.</p>
    <a href="{{ route('rentals.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus me-1"></i>
        Add First Rental
    </a>
</div>
@endif
@endsection



























