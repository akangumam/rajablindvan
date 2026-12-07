@extends('layouts.drivvo')

@section('title', 'Pengaturan - Lokasi Cabang')

@push('styles')
@include('settings.partials._geo_settings_styles')
@endpush

@section('content')
<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">
        <i class="fas fa-cog"></i>
        Pengaturan
    </h1>
    <p class="page-subtitle">Konfigurasi preferensi aplikasi dan opsi format</p>
</div>

<div class="settings-page-layout">
    <div class="settings-page-sidebar">
        <div class="settings-page-sidebar-header">
            <h2 class="settings-page-sidebar-title">Pengaturan</h2>
        </div>
        <ul class="settings-page-menu">
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.format') }}" class="settings-page-menu-link">
                    <i class="fas fa-sliders-h" style="color: #667eea; font-size: 14px; margin-right: 12px;"></i>
                    Format Aplikasi
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.account') }}" class="settings-page-menu-link">
                    <i class="fas fa-user-circle" style="color: #3498db; font-size: 14px; margin-right: 12px;"></i>
                    Akun Saya
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.file-storage') }}" class="settings-page-menu-link">
                    <i class="fas fa-folder-open" style="color: #f39c12; font-size: 14px; margin-right: 12px;"></i>
                    File dan Penyimpanan
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.locations') }}" class="settings-page-menu-link active">
                    <i class="fas fa-map-marker-alt" style="color: #e74c3c; font-size: 14px; margin-right: 12px;"></i>
                    Lokasi Cabang
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.places') }}" class="settings-page-menu-link">
                    <i class="fas fa-store-alt" style="color: #e67e22; font-size: 14px; margin-right: 12px;"></i>
                    Tempat
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.income-types') }}" class="settings-page-menu-link">
                    <i class="fas fa-wallet" style="color: #9b59b6; font-size: 14px; margin-right: 12px;"></i>
                    Jenis Pendapatan
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.service-types') }}" class="settings-page-menu-link">
                    <i class="fas fa-wrench" style="color: #3498db; font-size: 14px; margin-right: 12px;"></i>
                    Jenis Services
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.expense-types') }}" class="settings-page-menu-link">
                    <i class="fas fa-receipt" style="color: #e67e22; font-size: 14px; margin-right: 12px;"></i>
                    Jenis Pengeluaran
                </a>
            </li>
            @if(auth()->user()->hasRole(['super_admin']))
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.investors.index') }}" class="settings-page-menu-link">
                    <i class="fas fa-user-tie" style="color: #f39c12; font-size: 14px; margin-right: 12px;"></i>
                    Investor
                </a>
            </li>
            @endif
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.payment-methods') }}" class="settings-page-menu-link">
                    <i class="fas fa-credit-card" style="color: #9b59b6; font-size: 14px; margin-right: 12px;"></i>
                    Metode Pembayaran
                </a>
            </li>
        </ul>
    </div>

    <div class="settings-page-content">
        <div class="settings-page-content-header">
            <div class="settings-header-bar">
                <div>
                    <h1 class="settings-page-content-title">Lokasi Cabang</h1>
                    <p class="settings-page-content-subtitle">Daftar lokasi cabang dan titik koordinat operasional kendaraan.</p>
                </div>
                <button type="button" class="shadcn-btn shadcn-btn-blue" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Tambah Lokasi Cabang
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @include('settings.partials._list_search', [
            'placeholder' => 'Cari lokasi cabang, kode, atau alamat...',
            'itemSelector' => '.settings-table-wrap tbody tr[data-id]',
        ])

        <div class="settings-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover mb-0 compact-data-table">
                    <thead>
                        <tr>
                            <th>Lokasi Cabang</th>
                            <th>Alamat</th>
                            <th>Koordinat</th>
                            <th class="col-actions text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($locations as $location)
                        <tr data-id="{{ $location->id }}">
                            <td>
                                <div class="geo-item-cell">
                                    <div class="geo-item-icon is-location">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="geo-item-name">
                                        {{ $location->name }}
                                        @if($location->code)
                                            <span class="geo-item-code">{{ $location->code }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="geo-address-cell">
                                @if($location->address)
                                    {{ $location->address }}
                                @else
                                    <span class="geo-address-empty">Tidak ada alamat</span>
                                @endif
                            </td>
                            <td>
                                @if($location->latitude && $location->longitude)
                                    <a href="https://www.google.com/maps?q={{ $location->latitude }},{{ $location->longitude }}"
                                       target="_blank"
                                       class="shadcn-coord-link"
                                       title="Buka di Google Maps">
                                        <i class="fas fa-map-marker-alt"></i>
                                        {{ number_format($location->latitude, 6) }}, {{ number_format($location->longitude, 6) }}
                                    </a>
                                @else
                                    <span class="no-coordinates">Belum ada koordinat</span>
                                @endif
                            </td>
                            <td class="col-actions">
                                <div class="radial-action-wrap">
                                    <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="radial-ring-menu">
                                        <div class="radial-halo"></div>
                                        <div class="radial-action-item">
                                            <button type="button" class="radial-item-btn btn-edit" title="Edit" onclick='openEditModal(@json($location))'>
                                                <i class="fas fa-pencil-alt"></i>
                                            </button>
                                        </div>
                                        @if(auth()->user()->canDeleteSettings())
                                        <div class="radial-action-item">
                                            <button type="button" class="radial-item-btn btn-delete" title="Hapus" onclick="confirmDelete({{ $location->id }}, {{ \Illuminate\Support\Js::from($location->name) }})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                Belum ada lokasi cabang. Klik "Tambah Lokasi Cabang" untuk menambahkan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="LokasiModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="modalTitle">Tambah Lokasi Cabang Baru</h2>
            <button type="button" class="shadcn-icon-close" aria-label="Tutup" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="LokasiForm">
                <input type="hidden" id="LokasiId" value="">
                <input type="hidden" id="LokasiLatitude" value="">
                <input type="hidden" id="LokasiLongitude" value="">

                <div class="form-group">
                    <label class="form-label">Nama Lokasi Cabang <span class="required">*</span></label>
                    <input type="text" class="form-control" id="LokasiName" placeholder="Masukkan nama lokasi cabang" required>
                    <div class="error-message" id="errorLokasiName">
                        <i class="fas fa-exclamation-circle"></i>
                        Nama lokasi cabang harus diisi
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Kode Lokasi Cabang <span class="required">*</span></label>
                    <input type="text" class="form-control" id="LokasiCode" placeholder="Contoh: JKT, BDG" required>
                    <div class="error-message" id="errorLokasiCode">
                        <i class="fas fa-exclamation-circle"></i>
                        Kode lokasi cabang harus diisi
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat <span class="required">*</span></label>
                    <textarea class="form-control" id="LokasiAddress" placeholder="Masukkan alamat lengkap" rows="2" required></textarea>
                    <div class="error-message" id="errorLokasiAddress">
                        <i class="fas fa-exclamation-circle"></i>
                        Alamat harus diisi
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Telepon</label>
                    <input type="text" class="form-control" id="LokasiPhone" placeholder="Nomor telepon (opsional)">
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Manager</label>
                    <input type="text" class="form-control" id="LokasiManager" placeholder="Nama manager (opsional)">
                </div>

                <div class="form-group">
                    <label class="form-label">Pin Lokasi pada Peta</label>
                    <div class="map-info">
                        <i class="fas fa-info-circle"></i>
                        Klik pada peta untuk menandai lokasi. Pin akan menunjukkan koordinat yang tepat.
                    </div>
                    <div id="map"></div>
                    <div class="coordinates-display">
                        <div class="coordinate-box">
                            <div class="coordinate-label">Latitude</div>
                            <div class="coordinate-value" id="displayLatitude">-</div>
                        </div>
                        <div class="coordinate-box">
                            <div class="coordinate-label">Longitude</div>
                            <div class="coordinate-value" id="displayLongitude">-</div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="shadcn-btn shadcn-btn-outline" onclick="closeModal()">Batal</button>
            <button type="button" class="shadcn-btn shadcn-btn-primary" onclick="SIMPANLokasi()">
                <i class="fas fa-check"></i> Simpan
            </button>
        </div>
    </div>
</div>

@push('scripts')
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
     integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
     crossorigin=""></script>

<script>
let isEditMode = false;
let map = null;
let marker = null;
let currentLat = -6.2088;  // Default to Jakarta
let currentLng = 106.8456;

// Initialize map
function initMap(lat = -6.2088, lng = 106.8456) {
    // Remove existing map if any
    if (map !== null) {
        map.remove();
    }

    // Create map
    map = L.map('map').setView([lat, lng], 13);

    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);

    // Add click event to map
    map.on('click', function(e) {
        placeMarker(e.latlng);
    });

    // Place initial marker if coordinates exist
    if (lat && lng) {
        placeMarker(L.latLng(lat, lng));
    }

    // Fix map display issues
    setTimeout(function() {
        map.invalidateSize();
    }, 100);
}

// Place marker on map
function placeMarker(latlng) {
    // Remove existing marker
    if (marker !== null) {
        map.removeLayer(marker);
    }

    // Add new marker
    marker = L.marker(latlng).addTo(map);

    // Update coordinates
    currentLat = latlng.lat;
    currentLng = latlng.lng;

    // Update hidden inputs
    document.getElementById('LokasiLatitude').value = currentLat.toFixed(8);
    document.getElementById('LokasiLongitude').value = currentLng.toFixed(8);

    // Update display
    document.getElementById('displayLatitude').textContent = currentLat.toFixed(8);
    document.getElementById('displayLongitude').textContent = currentLng.toFixed(8);
}

function openAddModal() {
    isEditMode = false;
    document.getElementById('modalTitle').textContent = 'Tambah Lokasi Cabang Baru';
    document.getElementById('LokasiId').value = '';
    document.getElementById('LokasiName').value = '';
    document.getElementById('LokasiCode').value = '';
    document.getElementById('LokasiAddress').value = '';
    document.getElementById('LokasiPhone').value = '';
    document.getElementById('LokasiManager').value = '';
    document.getElementById('LokasiLatitude').value = '';
    document.getElementById('LokasiLongitude').value = '';
    document.getElementById('displayLatitude').textContent = '-';
    document.getElementById('displayLongitude').textContent = '-';

    document.getElementById('LokasiModal').classList.add('show');

    // Initialize map with default location (Jakarta)
    setTimeout(function() {
        initMap(-6.2088, 106.8456);
    }, 200);
}

function openEditModal(location) {
    isEditMode = true;
    document.getElementById('modalTitle').textContent = 'Edit Lokasi Cabang';
    document.getElementById('LokasiId').value = location.id;
    document.getElementById('LokasiName').value = location.name || '';
    document.getElementById('LokasiCode').value = location.code || '';
    document.getElementById('LokasiAddress').value = location.address || '';
    document.getElementById('LokasiPhone').value = location.phone || '';
    document.getElementById('LokasiManager').value = location.manager_name || '';
    document.getElementById('LokasiLatitude').value = location.latitude || '';
    document.getElementById('LokasiLongitude').value = location.longitude || '';

    // Update coordinate display
    if (location.latitude && location.longitude) {
        document.getElementById('displayLatitude').textContent = parseFloat(location.latitude).toFixed(8);
        document.getElementById('displayLongitude').textContent = parseFloat(location.longitude).toFixed(8);
    } else {
        document.getElementById('displayLatitude').textContent = '-';
        document.getElementById('displayLongitude').textContent = '-';
    }

    document.getElementById('LokasiModal').classList.add('show');

    // Initialize map with existing coordinates or default
    setTimeout(function() {
        const lat = location.latitude ? parseFloat(location.latitude) : -6.2088;
        const lng = location.longitude ? parseFloat(location.longitude) : 106.8456;
        initMap(lat, lng);
    }, 200);
}

function closeModal() {
    document.getElementById('LokasiModal').classList.remove('show');
    // Clean up map
    if (map !== null) {
        map.remove();
        map = null;
        marker = null;
    }
}

function SIMPANLokasi() {
    const id = document.getElementById('LokasiId').value;
    const name = document.getElementById('LokasiName').value.trim();
    const code = document.getElementById('LokasiCode').value.trim();
    const address = document.getElementById('LokasiAddress').value.trim();
    const phone = document.getElementById('LokasiPhone').value.trim();
    const manager = document.getElementById('LokasiManager').value.trim();
    const latitude = document.getElementById('LokasiLatitude').value;
    const longitude = document.getElementById('LokasiLongitude').value;

    // Reset all error states
    clearValidationErrors();

    let hasError = false;

    // Validate nama lokasi cabang
    if (!name) {
        showValidationError('LokasiName', 'errorLokasiName');
        hasError = true;
    }

    // Validate kode lokasi cabang
    if (!code) {
        showValidationError('LokasiCode', 'errorLokasiCode');
        hasError = true;
    }

    // Validate alamat
    if (!address) {
        showValidationError('LokasiAddress', 'errorLokasiAddress');
        hasError = true;
    }

    // If there are validation errors, stop here
    if (hasError) {
        return;
    }

    const url = isEditMode
        ? '{{ route("settings.locations.update", ":id") }}'.replace(':id', id)
        : '{{ route("settings.locations.store") }}';

    const method = isEditMode ? 'PUT' : 'POST';

    const data = {
        name: name,
        code: code,
        address: address,
        phone: phone || null,
        manager_name: manager || null,
        latitude: latitude || null,
        longitude: longitude || null
    };

    fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeModal();
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Something went wrong'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Gagal menyimpan data. Silakan coba lagi.');
    });
}

// Show validation error
function showValidationError(fieldId, errorId) {
    const field = document.getElementById(fieldId);
    const error = document.getElementById(errorId);

    if (field) {
        field.classList.add('error');
        // Remove error class when user starts typing
        field.addEventListener('input', function() {
            field.classList.remove('error');
            if (error) {
                error.classList.remove('show');
            }
        }, { once: true });
    }

    if (error) {
        error.classList.add('show');
    }
}

// Clear all validation errors
function clearValidationErrors() {
    // Remove error class from all inputs
    document.querySelectorAll('.form-control.error').forEach(function(el) {
        el.classList.remove('error');
    });

    // Hide all error messages
    document.querySelectorAll('.error-message.show').forEach(function(el) {
        el.classList.remove('show');
    });
}

function confirmDelete(id, name) {
    window.shadcnConfirm({
        title: 'Hapus Lokasi Cabang',
        description: 'Apakah Anda yakin ingin menghapus lokasi cabang',
        entity: name,
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'destructive'
    }).then(function(ok) {
        if (!ok) return;
        fetch('{{ route("settings.locations.destroy", ":id") }}'.replace(':id', id), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (response.ok && data.success) {
                alert(data.message || 'Lokasi cabang berhasil dihapus.');
                location.reload();
            } else {
                alert(data.message || 'Gagal menghapus data lokasi cabang.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Gagal menghubungkan ke server. Silakan coba lagi.');
        });
    });
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('LokasiModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>
@endpush

@endsection
