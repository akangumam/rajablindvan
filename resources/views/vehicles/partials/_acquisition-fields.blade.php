@php
    $editingVehicle = $vehicle ?? null;
    $priceDefault = ($editingVehicle && $editingVehicle->purchase_price !== null)
        ? (float) $editingVehicle->purchase_price
        : '';
    $yearDefault = $editingVehicle ? $editingVehicle->purchase_year : '';
@endphp

<!-- Row 3.2: Harga Perolehan & Tahun Perolehan -->
<div class="row">
    <div class="col-md-6 mb-4">
        <label class="form-label">Harga Perolehan</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="text"
                   class="form-control currency-input @error('purchase_price') is-invalid @enderror"
                   name="purchase_price"
                   value="{{ old('purchase_price', $priceDefault) }}"
                   placeholder="Contoh: 250.000.000"
                   inputmode="numeric">
        </div>
        @error('purchase_price')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-4">
        <label class="form-label">Tahun Perolehan</label>
        <select class="form-select @error('purchase_year') is-invalid @enderror" name="purchase_year">
            <option value="">Pilih tahun perolehan</option>
            @for($y = date('Y') + 1; $y >= 1980; $y--)
                <option value="{{ $y }}" {{ (string) old('purchase_year', $yearDefault) === (string) $y ? 'selected' : '' }}>{{ $y }}</option>
            @endfor
        </select>
        @error('purchase_year')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
