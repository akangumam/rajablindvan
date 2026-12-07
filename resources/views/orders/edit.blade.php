@extends('layouts.drivvo')

@section('title', 'Edit Order')

@section('content')
@php
    $fromShow = request('from') === 'show' || old('redirect_to') === 'show';
    $cancelUrl = $fromShow ? route('orders.show', $order->id) : route('orders.index');
@endphp
<div class="container-fluid">
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-pencil-alt"></i> Edit Order
        </h1>
        <p class="page-subtitle">Update order information &amp; handover photos</p>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Order Information</h5>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger mb-3">
                    <strong><i class="fas fa-exclamation-triangle me-1"></i> Gagal menyimpan perubahan order:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('orders.update', $order->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @if($fromShow)
                    <input type="hidden" name="redirect_to" value="show">
                @endif

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="vehicle_id" class="form-label">1. Vehicle Name <span class="text-danger">*</span></label>
                        <select class="form-select @error('vehicle_id') is-invalid @enderror" id="vehicle_id" name="vehicle_id" required>
                            <option value="">Select Vehicle</option>
                            @foreach($vehicles as $vehicle)
                            @php
                                $vehicleActiveList = ($activeSchedules[$vehicle->id] ?? []);
                                $firstActive = $vehicleActiveList[0] ?? null;
                            @endphp
                            <option value="{{ $vehicle->id }}" {{ (old('vehicle_id', $order->vehicle_id) == $vehicle->id) ? 'selected' : '' }}>
                                {{ $vehicle->name }} - {{ $vehicle->license_plate }}@if($firstActive) (Order Aktif lain: {{ $firstActive['start_label'] }} - {{ $firstActive['end_label'] }})@endif
                            </option>
                            @endforeach
                        </select>
                        @error('vehicle_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">2. License Plate</label>
                        <input type="text" class="form-control" id="license_plate_display" readonly value="{{ $order->vehicle->license_plate ?? '-' }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">3. Year of Manufacture</label>
                        <input type="text" class="form-control" id="year_display" readonly value="{{ $order->vehicle->year ?? '-' }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="customer_id" class="form-label mb-0">4. Customer <span class="text-danger">*</span></label>
                            @if(auth()->user()->canManageCustomers())
                            <button type="button" class="btn-quick-add-customer" data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal">
                                <i class="fas fa-plus-circle"></i> Tambah Customer
                            </button>
                            @endif
                        </div>
                        <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                            <option value="">Select Customer</option>
                            @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (old('customer_id', $order->customer_id) == $customer->id) ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="rental_type" class="form-label">5. Tipe Sewa <span class="text-danger">*</span></label>
                        <select class="form-select @error('rental_type') is-invalid @enderror" id="rental_type" name="rental_type" required>
                            <option value="">Select Type</option>
                            <option value="Sewa Harian" {{ old('rental_type', $order->rental_type) == 'Sewa Harian' ? 'selected' : '' }}>Sewa Harian</option>
                            <option value="Sewa Bulanan" {{ old('rental_type', $order->rental_type) == 'Sewa Bulanan' ? 'selected' : '' }}>Sewa Bulanan</option>
                        </select>
                        @error('rental_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        @if(auth()->user()->canCompleteOrders())
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="active" {{ old('status', strtolower($order->status)) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="completed" {{ old('status', strtolower($order->status)) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', strtolower($order->status)) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @else
                        <input type="text" class="form-control bg-light" value="{{ ucfirst(strtolower($order->status)) }}" readonly>
                        <small class="text-muted">Status order hanya dapat diubah oleh Super Admin / Admin.</small>
                        @endif
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="start_date" class="form-label">6. Start Contract <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" value="{{ old('start_date', $order->start_date->format('Y-m-d')) }}" required>
                        @error('start_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="end_date" class="form-label">End Contract <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('end_date') is-invalid @enderror" id="end_date" name="end_date" value="{{ old('end_date', $order->end_date->format('Y-m-d')) }}" required>
                        @error('end_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @include('orders.partials._schedule_warning_banner')

                @include('orders.partials._handover_photos_field', ['existingPhotos' => $order->photos])

                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <button type="submit" id="submitOrderBtn" class="btn btn-success px-4">
                        <i class="fas fa-check me-1"></i> Save Changes
                    </button>
                    <a href="{{ $cancelUrl }}" class="btn btn-secondary px-4">
                        <i class="fas fa-times me-1"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

@if(auth()->user()->canManageCustomers())
@include('orders.partials._quick_add_customer_modal')
@endif

<style>
.page-header {
    margin-bottom: 1.5rem;
}

.page-title {
    font-size: 1.75rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 0.25rem;
}

.page-subtitle {
    color: #6c757d;
    font-size: 0.95rem;
    margin-bottom: 0;
}

.card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.card-header {
    background-color: #fff;
    border-bottom: 2px solid #f0f0f0;
    padding: 1rem 1.5rem;
}

.form-label {
    font-weight: 500;
    color: #495057;
    margin-bottom: 0.5rem;
}

.text-danger {
    color: #dc3545 !important;
}
</style>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#vehicle_id').select2({
        theme: 'bootstrap-5',
        placeholder: "Select Vehicle",
        allowClear: true,
        width: '100%'
    });

    $('#customer_id').select2({
        theme: 'bootstrap-5',
        placeholder: "Select Customer",
        allowClear: true,
        width: '100%'
    });

    const vehicles = @json($vehicles);

    $('#vehicle_id').on('change', function() {
        const selectedId = $(this).val();
        const vehicle = vehicles.find(v => v.id == selectedId);

        if (vehicle) {
            $('#license_plate_display').val(vehicle.license_plate || '-');
            $('#year_display').val(vehicle.year || '-');
        } else {
            $('#license_plate_display').val('');
            $('#year_display').val('');
        }
    });
});
</script>
@include('orders.partials._schedule_guard_script')
@endpush
@endsection
