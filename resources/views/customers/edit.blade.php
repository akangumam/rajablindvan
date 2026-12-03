@extends('layouts.drivvo-form', [
    'pageTitle' => __('customer.edit_customer'),
    'pageIcon' => 'fa-users',
    'formAction' => route('customers.update', $customer),
    'formId' => 'customerForm',
    'cancelRoute' => route('customers.index'),
    'hideVehicleSelector' => true,
])

@section('form-fields')
@method('PUT')

<!-- Company Name -->
<div class="mb-3">
    <label for="company_name" class="form-label">
        <i class="fas fa-building" style="color: #5B7C99; margin-right: 8px;"></i>
        Company Name
    </label>
    <input type="text" class="form-control @error('company_name') is-invalid @enderror" id="company_name" name="company_name" value="{{ old('company_name', $customer->company_name) }}" placeholder="Enter company name" required>
    @error('company_name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<!-- Company Address -->
<div class="mb-3">
    <label for="company_address" class="form-label">
        <i class="fas fa-map-marker-alt" style="color: #5B7C99; margin-right: 8px;"></i>
        Company Address
    </label>
    <textarea class="form-control @error('company_address') is-invalid @enderror" id="company_address" name="company_address" rows="3" placeholder="Enter company address" required>{{ old('company_address', $customer->company_address) }}</textarea>
    @error('company_address')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<!-- PIC Name -->
<div class="mb-3">
    <label for="pic_name" class="form-label">
        <i class="far fa-user" style="color: #5B7C99; margin-right: 8px;"></i>
        PIC Name
    </label>
    <input type="text" class="form-control @error('pic_name') is-invalid @enderror" id="pic_name" name="pic_name" value="{{ old('pic_name', $customer->pic_name) }}" placeholder="Enter PIC name" required>
    @error('pic_name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<!-- Contact Number -->
<div class="mb-3">
    <label for="contact_number" class="form-label">
        <i class="fas fa-phone" style="color: #5B7C99; margin-right: 8px;"></i>
        Contact Number
    </label>
    <input type="text" class="form-control @error('contact_number') is-invalid @enderror" id="contact_number" name="contact_number" value="{{ old('contact_number', $customer->contact_number) }}" placeholder="Enter contact number" required>
    @error('contact_number')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<!-- Customer Photo -->
<div class="mb-3">
    <label for="customerPhotoInput" class="form-label">
        <i class="fas fa-camera" style="color: #5B7C99; margin-right: 8px;"></i>
        Foto Pelanggan <span class="text-muted fw-normal small">(Opsional)</span>
    </label>
    <input type="file" class="form-control @error('photo') is-invalid @enderror" id="customerPhotoInput" name="photo" accept="image/*">
    <small class="text-muted">Format: JPG, PNG, WEBP (Maks. 5 MB). Ditampilkan saat baris pesanan di-hover.</small>
    @error('photo')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    @if($customer->photo_path)
        <div class="mt-2 d-flex align-items-center gap-3 flex-wrap">
            <img src="{{ Storage::url($customer->photo_path) }}" alt="Foto Pelanggan Saat Ini" style="width: 84px; height: 84px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0; padding: 2px;">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                <label class="form-check-label text-danger small fw-semibold" for="remove_photo">
                    Hapus foto saat ini
                </label>
            </div>
        </div>
    @endif
    <div id="customerPhotoPreview" class="mt-2" style="display: none;">
        <small class="text-muted d-block mb-1">Foto baru:</small>
        <img id="customerPhotoImg" src="" alt="Pratinjau Foto Pelanggan" style="width: 84px; height: 84px; object-fit: cover; border-radius: 10px; border: 1px solid #e2e8f0; padding: 2px;">
    </div>
</div>
@endsection

@section('additional-scripts')
<script>
document.getElementById('customerPhotoInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const wrap = document.getElementById('customerPhotoPreview');
    const img  = document.getElementById('customerPhotoImg');
    if (file && wrap && img) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            img.src = ev.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else if (wrap) {
        wrap.style.display = 'none';
    }
});
</script>
@endsection





























