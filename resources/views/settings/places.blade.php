@extends('layouts.drivvo')

@section('title', 'Pengaturan - Tempat')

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
                <a href="{{ route('settings.locations') }}" class="settings-page-menu-link">
                    <i class="fas fa-map-marker-alt" style="color: #e74c3c; font-size: 14px; margin-right: 12px;"></i>
                    Lokasi Cabang
                </a>
            </li>
            <li class="settings-page-menu-item">
                <a href="{{ route('settings.places') }}" class="settings-page-menu-link active">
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
                    <h1 class="settings-page-content-title">Tempat</h1>
                    <p class="settings-page-content-subtitle">Daftar tempat yang digunakan pada form Servis dan Pengeluaran.</p>
                </div>
                <button type="button" class="shadcn-btn shadcn-btn-blue" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Tambah Tempat Baru
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @include('settings.partials._list_search', [
            'placeholder' => 'Cari nama tempat atau alamat...',
            'itemSelector' => '.settings-table-wrap tbody tr[data-id]',
        ])

        <div class="settings-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover mb-0 compact-data-table">
                    <thead>
                        <tr>
                            <th>Tempat</th>
                            <th>Alamat</th>
                            <th>Koordinat</th>
                            <th class="col-actions text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($places as $place)
                        <tr data-id="{{ $place->id }}">
                            <td>
                                <div class="geo-item-cell">
                                    <div class="geo-item-icon is-place">
                                        <i class="fas fa-store-alt"></i>
                                    </div>
                                    <div class="geo-item-name">
                                        {{ $place->name }}
                                    </div>
                                </div>
                            </td>
                            <td class="geo-address-cell">
                                @if($place->address)
                                    {{ $place->address }}
                                @else
                                    <span class="geo-address-empty">Tidak ada alamat</span>
                                @endif
                            </td>
                            <td>
                                @if($place->latitude && $place->longitude)
                                    <a href="https://www.google.com/maps?q={{ $place->latitude }},{{ $place->longitude }}"
                                       target="_blank"
                                       class="shadcn-coord-link"
                                       title="Buka di Google Maps">
                                        <i class="fas fa-map-marker-alt"></i>
                                        {{ number_format($place->latitude, 6) }}, {{ number_format($place->longitude, 6) }}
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
                                            <button type="button" class="radial-item-btn btn-edit" title="Edit" onclick='openEditModal(@json($place))'>
                                                <i class="fas fa-pencil-alt"></i>
                                            </button>
                                        </div>
                                        @if(auth()->user()->canDeleteSettings())
                                        <div class="radial-action-item">
                                            <button type="button" class="radial-item-btn btn-delete" title="Hapus" onclick="confirmDelete({{ $place->id }}, {{ \Illuminate\Support\Js::from($place->name) }})">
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
                                Belum ada tempat. Klik "Tambah Tempat Baru" untuk menambahkan.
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
<div id="PlaceModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="modalTitle">Tambah Tempat Baru</h2>
            <button type="button" class="shadcn-icon-close" aria-label="Tutup" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="PlaceForm">
                <input type="hidden" id="PlaceId" value="">
                <input type="hidden" id="PlaceLatitude" value="">
                <input type="hidden" id="PlaceLongitude" value="">

                <div class="form-group">
                    <label class="form-label">Nama Tempat <span style="color:#dc3545">*</span></label>
                    <input type="text" class="form-control" id="PlaceName" placeholder="Masukkan nama tempat" required>
                    <div class="error-message" id="errorPlaceName">
                        <i class="fas fa-exclamation-circle"></i> Nama tempat harus diisi
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" id="PlaceAddress" placeholder="Masukkan alamat lengkap (opsional)" rows="2"></textarea>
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
            <button type="button" class="shadcn-btn shadcn-btn-primary" onclick="savePlace()">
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
function initMap(lat = -6.2088, lng = 106.8456, hasMarker = false) {
    if (map !== null) {
        map.remove();
        map = null;
        marker = null;
    }

    map = L.map('map').setView([lat, lng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);

    map.on('click', function(e) {
        placeMarker(e.latlng);
    });

    if (hasMarker && lat && lng) {
        placeMarker(L.latLng(lat, lng));
    }

    setTimeout(function() {
        if (map) {
            map.invalidateSize();
        }
    }, 200);
}

// Place marker on map
function placeMarker(latlng) {
    if (marker !== null && map !== null) {
        map.removeLayer(marker);
    }

    if (map !== null) {
        marker = L.marker(latlng).addTo(map);
    }

    currentLat = latlng.lat;
    currentLng = latlng.lng;

    document.getElementById('PlaceLatitude').value = currentLat.toFixed(8);
    document.getElementById('PlaceLongitude').value = currentLng.toFixed(8);

    document.getElementById('displayLatitude').textContent = currentLat.toFixed(8);
    document.getElementById('displayLongitude').textContent = currentLng.toFixed(8);
}

function openAddModal() {
    isEditMode = false;
    document.getElementById('modalTitle').textContent = 'Tambah Tempat Baru';
    document.getElementById('PlaceId').value = '';
    document.getElementById('PlaceName').value = '';
    document.getElementById('PlaceAddress').value = '';
    document.getElementById('PlaceLatitude').value = '';
    document.getElementById('PlaceLongitude').value = '';
    document.getElementById('displayLatitude').textContent = '-';
    document.getElementById('displayLongitude').textContent = '-';
    clearErrors();

    document.getElementById('PlaceModal').classList.add('show');

    setTimeout(function() {
        initMap(-6.2088, 106.8456, false);
    }, 200);
}

function openEditModal(place) {
    isEditMode = true;
    document.getElementById('modalTitle').textContent = 'Edit Tempat';
    document.getElementById('PlaceId').value = place.id;
    document.getElementById('PlaceName').value = place.name || '';
    document.getElementById('PlaceAddress').value = place.address || '';
    document.getElementById('PlaceLatitude').value = place.latitude || '';
    document.getElementById('PlaceLongitude').value = place.longitude || '';

    const hasCoords = place.latitude && place.longitude;
    if (hasCoords) {
        document.getElementById('displayLatitude').textContent = parseFloat(place.latitude).toFixed(8);
        document.getElementById('displayLongitude').textContent = parseFloat(place.longitude).toFixed(8);
    } else {
        document.getElementById('displayLatitude').textContent = '-';
        document.getElementById('displayLongitude').textContent = '-';
    }

    clearErrors();
    document.getElementById('PlaceModal').classList.add('show');

    setTimeout(function() {
        const lat = hasCoords ? parseFloat(place.latitude) : -6.2088;
        const lng = hasCoords ? parseFloat(place.longitude) : 106.8456;
        initMap(lat, lng, hasCoords);
    }, 200);
}

function closeModal() {
    document.getElementById('PlaceModal').classList.remove('show');
    if (map !== null) {
        map.remove();
        map = null;
        marker = null;
    }
}

function savePlace() {
    const id        = document.getElementById('PlaceId').value;
    const name      = document.getElementById('PlaceName').value.trim();
    const address   = document.getElementById('PlaceAddress').value.trim();
    const latitude  = document.getElementById('PlaceLatitude').value;
    const longitude = document.getElementById('PlaceLongitude').value;

    clearErrors();

    if (!name) {
        document.getElementById('PlaceName').classList.add('error');
        document.getElementById('errorPlaceName').classList.add('show');
        return;
    }

    const url    = isEditMode
        ? '{{ route("settings.places.update", ":id") }}'.replace(':id', id)
        : '{{ route("settings.places.store") }}';
    const method = isEditMode ? 'PUT' : 'POST';

    fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            name: name,
            address: address || null,
            latitude: latitude ? parseFloat(latitude) : null,
            longitude: longitude ? parseFloat(longitude) : null
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            closeModal();
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Terjadi kesalahan'));
        }
    })
    .catch(() => alert('Gagal menyimpan data. Silakan coba lagi.'));
}

function confirmDelete(id, name) {
    window.shadcnConfirm({
        title: 'Hapus Tempat',
        description: 'Apakah Anda yakin ingin menghapus',
        entity: name,
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'destructive'
    }).then(function(ok) {
        if (!ok) return;
        fetch('{{ route("settings.places.destroy", ":id") }}'.replace(':id', id), {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Terjadi kesalahan'));
            }
        })
        .catch(() => alert('Gagal menghapus data. Silakan coba lagi.'));
    });
}

function clearErrors() {
    document.querySelectorAll('.form-control.error').forEach(el => el.classList.remove('error'));
    document.querySelectorAll('.error-message.show').forEach(el => el.classList.remove('show'));
}

window.onclick = function(event) {
    if (event.target == document.getElementById('PlaceModal')) closeModal();
}
</script>
@endpush

@endsection
