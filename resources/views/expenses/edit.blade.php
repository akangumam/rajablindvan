@extends('layouts.drivvo')

@section('title', 'Edit Pengeluaran')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-edit"></i>
                    Edit Pengeluaran
                </h1>
                <p class="page-subtitle mb-0">Perbarui informasi pengeluaran kendaraan</p>
            </div>
            <a href="{{ route('expenses.show', $expense) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>
                Kembali
            </a>
        </div>
    </div>

    <!-- Form Card -->
    <div class="card">
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Terdapat kesalahan:</h6>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form action="{{ route('expenses.update', $expense) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Vehicle Information -->
                <div class="form-section mb-4">
                    <h5 class="section-title">
                        <i class="fas fa-car text-primary me-2"></i>
                        Informasi Kendaraan
                    </h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kendaraan <span class="text-danger">*</span></label>
                        <select name="vehicle_id" class="form-select" required data-searchable data-search-placeholder="Cari nama kendaraan atau no. plat...">
                            @foreach($vehicles as $veh)
                                <option value="{{ $veh->id }}" {{ old('vehicle_id', $expense->vehicle_id) == $veh->id ? 'selected' : '' }}>
                                    {{ $veh->name }} - {{ $veh->license_plate }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Expense Details -->
                <div class="form-section mb-4">
                    <h5 class="section-title">
                        <i class="fas fa-clipboard-list text-primary me-2"></i>
                        Detail Pengeluaran
                    </h5>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                            <input type="date"
                                   name="expense_date"
                                   class="form-control"
                                   value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->format('Y-m-d') : '') }}"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Waktu</label>
                            <input type="time"
                                   name="expense_time"
                                   class="form-control"
                                   value="{{ old('expense_time', $expense->expense_time ? substr((string) $expense->expense_time, 0, 5) : '') }}">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Odometer (km)</label>
                            <div class="input-group">
                                <input type="number"
                                       name="odometer"
                                       class="form-control"
                                       min="0"
                                       value="{{ old('odometer', $expense->odometer) }}">
                                <span class="input-group-text">KM</span>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Jenis Pengeluaran <span class="text-danger">*</span></label>
                            <select name="expense_type_id" class="form-select" required>
                                <option value="">Pilih Jenis Pengeluaran</option>
                                @foreach($expenseTypes as $et)
                                    <option value="{{ $et->id }}" {{ old('category', $expense->category ?? $expense->expense_type) == $et->name ? 'selected' : '' }}>
                                        {{ $et->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tempat / Lokasi</label>
                            <select name="place" class="form-select">
                                <option value="">Pilih Tempat</option>
                                @php $currentPlace = old('place', $expense->place); @endphp
                                @if($currentPlace && !$places->contains('name', $currentPlace))
                                    <option value="{{ $currentPlace }}" selected>{{ $currentPlace }}</option>
                                @endif
                                @foreach($places as $pl)
                                    <option value="{{ $pl->name }}" {{ $currentPlace == $pl->name ? 'selected' : '' }}>
                                        {{ $pl->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Pengguna / Penanggung Jawab</label>
                            <select name="user_id" class="form-select">
                                <option value="">Pilih Pengguna</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ old('user_id', $expense->user_id) == $u->id ? 'selected' : '' }}>
                                        {{ $u->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Metode Pembayaran</label>
                            <select name="payment_method" class="form-select">
                                <option value="">Pilih Metode Pembayaran</option>
                                @php $currentPm = old('payment_method', $expense->payment_method); @endphp
                                @if($currentPm && !$paymentMethods->contains('name', $currentPm))
                                    <option value="{{ $currentPm }}" selected>{{ $currentPm }}</option>
                                @endif
                                @foreach($paymentMethods as $pm)
                                    <option value="{{ $pm->name }}" {{ $currentPm == $pm->name ? 'selected' : '' }}>
                                        {{ $pm->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Jumlah Biaya (Rp) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                       step="any"
                                       name="amount"
                                       class="form-control"
                                       min="0"
                                       value="{{ old('amount', (float) $expense->amount) }}"
                                       required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Catatan tambahan...">{{ old('notes', $expense->notes ?? $expense->description) }}</textarea>
                        </div>

                        <div class="col-12 mb-3">
                            <label class="form-label fw-semibold">Lampiran File (Opsional)</label>
                            <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                            @if($expense->attachment)
                                <small class="text-muted d-block mt-1">
                                    Lampiran saat ini: <a href="{{ asset('storage/' . $expense->attachment) }}" target="_blank">Lihat File</a>
                                </small>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-end pt-3 border-top">
                    <a href="{{ route('expenses.show', $expense) }}" class="btn btn-secondary px-4">
                        <i class="fas fa-times me-2"></i>Batal
                    </a>
                    <button type="submit" class="btn btn-warning px-4 fw-semibold">
                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
