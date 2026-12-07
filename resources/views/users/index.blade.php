@extends('layouts.drivvo')

@section('title', 'Manajemen Pengguna')

@section('content')
<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .page-title {
        font-size: 32px;
        font-weight: 700;
        color: #2c3e50;
        margin: 0 0 8px 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .page-title i {
        font-size: 28px;
        color: #007bff;
    }
    .page-subtitle {
        font-size: 15px;
        color: #7f8c8d;
        margin: 0;
        font-weight: 400;
    }
    .search-icon {
        color: #3498db;
        font-size: 24px;
    }
    .btn-add-user {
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
        text-decoration: none;
        display: inline-block;
    }
    .btn-add-user:hover {
        background: #3498db;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
    }
    .user-table-container {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .user-table {
        width: 100%;
        margin: 0;
    }
    .user-table thead {
        background: #f8f9fa;
        border-bottom: 2px solid #e9ecef;
    }
    .user-table thead th {
        padding: 11px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: #495057;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border: none;
        white-space: nowrap;
    }
    .user-table tbody td {
        padding: 11px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f0f0f0;
        font-size: 13px;
        color: #2c3e50;
    }
    .user-table tbody tr:last-child td {
        border-bottom: none;
    }
    .user-table tbody tr:hover {
        background: #f8f9fa;
    }
    .user-name {
        font-weight: 600;
        color: #2c3e50;
        font-size: 13px;
    }
    .user-email {
        color: #6c757d;
        font-size: 13px;
    }
    .user-title {
        color: #6c757d;
        font-size: 12.5px;
        font-style: italic;
    }
    .badge-role {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.2px;
    }
    .badge-admin {
        background: #e3f2fd;
        color: #1976d2;
    }
    .badge-manager {
        background: #fff3e0;
        color: #f57c00;
    }
    .badge-driver {
        background: #f3e5f5;
        color: #7b1fa2;
    }
    .badge-status {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.2px;
    }
    .badge-active {
        background: #d4edda;
        color: #155724;
    }
    .badge-inactive {
        background: #f8d7da;
        color: #721c24;
    }
    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }
    .action-icon-btn {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 16px;
        color: white;
    }
    .action-icon-btn:hover {
        transform: translateY(-1px);
    }
    .action-icon-btn.btn-view {
        background: #17a2b8;
    }
    .action-icon-btn.btn-view:hover {
        background: #138496;
    }
    .action-icon-btn.btn-edit {
        background: #3498db;
    }
    .action-icon-btn.btn-edit:hover {
        background: #2980b9;
    }
    .action-icon-btn.btn-delete {
        background: #e74c3c;
    }
    .action-icon-btn.btn-delete:hover {
        background: #c0392b;
    }
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        min-height: 400px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .empty-icon {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 60px;
        margin-bottom: 24px;
        box-shadow: 0 8px 24px rgba(102, 126, 234, 0.3);
    }
    .empty-title {
        font-size: 24px;
        font-weight: 700;
        color: #333;
        margin-bottom: 12px;
    }
    .empty-description {
        font-size: 15px;
        color: #999;
        margin-bottom: 24px;
    }

    /* Custom Pagination Style */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        background: white;
        border-top: 1px solid #e9ecef;
        margin-top: -1px;
    }

    .pagination-info {
        color: #6c757d;
        font-size: 14px;
    }

    .pagination-links {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .pagination-links .page-link {
        padding: 8px 16px;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        color: #6c757d;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
        background: white;
    }

    .pagination-links .page-link:hover {
        background: #f8f9fa;
        border-color: #3498db;
        color: #3498db;
    }

    .pagination-links .page-link.active {
        background: #3498db;
        color: white;
        border-color: #3498db;
    }

    .pagination-links .page-link.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }

    /* Mobile Responsive Styles */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px 15px;
            gap: 15px;
        }

        .page-title {
            font-size: 24px;
        }

        .page-title i {
            font-size: 22px;
        }

        .page-subtitle {
            font-size: 13px;
        }

        .btn-add-user {
            width: 100%;
            text-align: center;
        }

        /* Hide table, show card layout */
        .user-table-container {
            overflow: visible;
        }

        .user-table thead {
            display: none;
        }

        .user-table tbody {
            display: block;
        }

        .user-table tbody tr {
            display: block;
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            background: white;
        }

        .user-table tbody td {
            display: block;
            padding: 8px 0;
            border: none;
            text-align: left !important;
        }

        .user-table tbody td::before {
            content: attr(data-label);
            font-weight: 600;
            color: #6c757d;
            font-size: 11px;
            text-transform: uppercase;
            display: block;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }

        .user-table tbody td:first-child {
            display: none; /* Hide number column */
        }

        .action-buttons {
            justify-content: flex-start;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
        }

        .pagination-container {
            flex-direction: column;
            gap: 15px;
            padding: 15px;
        }

        .pagination-info {
            text-align: center;
            font-size: 13px;
        }

        .pagination-links {
            flex-wrap: wrap;
            justify-content: center;
        }

        .pagination-links .page-link {
            padding: 6px 12px;
            font-size: 13px;
        }

        .empty-state {
            padding: 40px 15px;
            min-height: 300px;
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            font-size: 40px;
        }

        .empty-title {
            font-size: 20px;
        }

        .empty-description {
            font-size: 14px;
        }
    }

    @media (max-width: 480px) {
        .page-header {
            padding: 15px 10px;
        }

        .page-title {
            font-size: 20px;
        }

        .action-icon-btn {
            width: 40px;
            height: 40px;
            font-size: 14px;
        }

        .badge-role,
        .badge-status {
            font-size: 11px;
            padding: 5px 12px;
        }
    }

    /* Search Input Styling */
    .search-input-wrapper {
        position: relative;
        max-width: 400px;
    }
    .search-input {
        width: 100%;
        padding: 10px 40px 10px 16px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    .search-input:focus {
        outline: none;
        border-color: #3498db;
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-users-cog"></i>
            Manajemen Pengguna
        </h1>
        <p class="page-subtitle">Kelola pengguna sistem dan perizinan mereka</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> Tambah Pengguna Baru
    </a>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i>
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Search Bar -->
<div class="search-input-wrapper position-relative" style="margin-bottom: 20px;">
    <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #999; z-index: 1;"></i>
    <input type="text"
           id="userSearch"
           class="search-input"
           placeholder="Search by name, email, or position..."
           style="padding-left: 40px; padding-right: 40px;"
           autofocus>
    <button type="button"
            id="clearUserSearch"
            class="btn btn-sm position-absolute"
            style="right: 12px; top: 50%; transform: translateY(-50%); padding: 0; width: 24px; height: 24px; border: none; background: transparent; display: none;">
        <i class="fas fa-times text-muted"></i>
    </button>
</div>

@if($users->count() > 0)
<div class="user-table-container">
    <table class="user-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Jabatan/Posisi</th>
                <th>Tipe Pengguna/Otorisasi</th>
                <th>Status</th>
                <th style="text-align: center; width: 72px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $index => $user)
            <tr>
                <td>{{ $users->firstItem() + $index }}</td>
                <td data-label="Name">
                    <div class="user-name">{{ $user->name }}</div>
                </td>
                <td data-label="Email">
                    <div class="user-email">{{ $user->email }}</div>
                </td>
                <td data-label="Title">
                    <div class="user-title">{{ $user->title ?? '-' }}</div>
                </td>
                <td data-label="Role">
                    @if($user->role == 'super_admin')
                        <span class="badge-role badge-admin">Super Admin</span>
                    @elseif($user->role == 'admin')
                        <span class="badge-role badge-admin" style="background: #fce4ec; color: #c2185b;">Admin</span>
                    @elseif($user->role == 'manager')
                        <span class="badge-role badge-manager">Sales</span>
                    @elseif($user->role == 'operator')
                        <span class="badge-role badge-driver">Operation</span>
                    @elseif($user->role == 'investor')
                        <span class="badge-role" style="background: #fef3c7; color: #b45309;">Investor</span>
                    @else
                        <span class="badge-role" style="background: #f5f5f5; color: #666;">User</span>
                    @endif
                </td>
                <td data-label="Status">
                    @if(($user->status ?? 'active') == 'active' || $user->is_active)
                        <span class="badge-status badge-active">Aktif</span>
                    @else
                        <span class="badge-status badge-inactive">Tidak Aktif</span>
                    @endif
                </td>
                <td data-label="Actions" style="text-align: center;">
                    <div class="radial-action-wrap">
                        <button type="button" class="radial-trigger-btn" aria-expanded="false" title="Menu Aksi">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="radial-ring-menu">
                            <div class="radial-halo"></div>
                            <div class="radial-action-item">
                                <a href="{{ route('users.show', $user) }}" class="radial-item-btn btn-view" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                            <div class="radial-action-item">
                                <a href="{{ route('users.edit', $user) }}" class="radial-item-btn btn-edit" title="Edit Pengguna">
                                    <i class="fas fa-pencil-alt"></i>
                                </a>
                            </div>
                            @if($user->id !== auth()->id())
                            <form action="{{ route('users.destroy', $user) }}" method="POST" class="radial-action-item" onsubmit="return confirmDelete(event, '{{ $user->name }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="radial-item-btn btn-delete" title="Hapus Pengguna">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($users->hasPages())
    <div class="pagination-container">
        <div class="pagination-info">
            Menampilkan {{ $users->firstItem() }} sampai {{ $users->lastItem() }} dari {{ $users->total() }} hasil
        </div>
        <div class="pagination-links">
            {{-- Previous Page Link --}}
            @if ($users->onFirstPage())
                <span class="page-link disabled">
                    <i class="fas fa-chevron-left"></i> Sebelumnya
                </span>
            @else
                <a href="{{ $users->previousPageUrl() }}" class="page-link">
                    <i class="fas fa-chevron-left"></i> Sebelumnya
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach(range(1, $users->lastPage()) as $page)
                @if($page == $users->currentPage())
                    <span class="page-link active">{{ $page }}</span>
                @else
                    <a href="{{ $users->url($page) }}" class="page-link">{{ $page }}</a>
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($users->hasMorePages())
                <a href="{{ $users->nextPageUrl() }}" class="page-link">
                    Selanjutnya <i class="fas fa-chevron-right"></i>
                </a>
            @else
                <span class="page-link disabled">
                    Selanjutnya <i class="fas fa-chevron-right"></i>
                </span>
            @endif
        </div>
    </div>
    @endif
</div>

@else
<div class="empty-state">
    <div class="empty-icon">
        <i class="fas fa-users-cog" style="color: white;"></i>
    </div>
    <h3 class="empty-title">Belum Ada Pengguna</h3>
    <p class="empty-description">
        Mulai dengan menambahkan pengguna pertama untuk mengelola sistem.
    </p>
    <a href="{{ route('users.create') }}" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> Tambah Pengguna Pertama
    </a>
</div>
@endif

@push('scripts')
<script>
function confirmDelete(event, userName) {
    return window.confirmFormSubmit(event, {
        title: 'Hapus Pengguna',
        description: 'Apakah Anda yakin ingin menghapus pengguna',
        entity: userName,
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: 'Ya, Hapus Pengguna',
        cancelText: 'Batal',
        variant: 'destructive'
    });
}

// Live search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('userSearch');
    const clearBtn = document.getElementById('clearUserSearch');
    const tableRows = document.querySelectorAll('.user-table tbody tr');

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const searchText = e.target.value.toLowerCase();

            // Show/hide clear button
            if (clearBtn) {
                clearBtn.style.display = searchText ? 'block' : 'none';
            }

            // Filter table rows
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchText)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        // Clear button functionality
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                this.style.display = 'none';

                // Show all rows
                tableRows.forEach(row => {
                    row.style.display = '';
                });

                searchInput.focus();
            });
        }
    }
});
</script>
@endpush
@endsection
