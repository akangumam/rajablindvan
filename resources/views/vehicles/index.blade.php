@extends('layouts.drivvo')

@section('title', __('vehicle.title'))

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
    .btn-add-vehicle {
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
    .btn-add-vehicle:hover {
        background: #3498db;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
    }
    .vehicle-table-container {
        background: white;
        border-radius: 12px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .vehicle-table {
        width: 100%;
        margin: 0;
    }
    .vehicle-table thead {
        background: #f8f9fa;
        border-bottom: 2px solid #e9ecef;
    }
    .vehicle-table thead th {
        padding: 11px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: #495057;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border: none;
        white-space: nowrap;
    }
    .sortable-header {
        cursor: pointer;
        user-select: none;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .sortable-header:hover {
        color: #3498db;
    }
    .sort-icon {
        font-size: 10px;
        transition: transform 0.2s ease;
    }
    .sort-icon.desc {
        transform: rotate(180deg);
    }
    .vehicle-table tbody td {
        padding: 11px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f0f0f0;
        font-size: 13px;
        color: #2c3e50;
    }
    .vehicle-table tbody tr:last-child td {
        border-bottom: none;
    }
    .vehicle-table tbody tr:hover {
        background: #f8f9fa;
    }
    .vehicle-icon-cell {
        width: 44px;
        text-align: center;
        color: #6c757d;
    }
    .vehicle-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
    }
    .vehicle-name {
        font-weight: 600;
        color: #3498db;
        text-decoration: none;
        font-size: 13px;
        cursor: pointer;
        line-height: 1.35;
        display: inline-block;
        max-width: 210px;
        word-break: break-word;
    }
    .vehicle-name:hover {
        text-decoration: underline;
    }
    .brand-logo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        flex-shrink: 0;
    }
    .brand-logo img {
        width: 28px;
        height: 28px;
        object-fit: contain;
    }
    .brand-name {
        font-weight: 500;
        color: #333;
        font-size: 13px;
    }
    .model-text {
        color: #666;
        font-size: 13px;
    }
    .last-update {
        color: #999;
        font-size: 12.5px;
    }
    .Status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }
    .Status-Active {
        background: #d4edda;
        color: #155724;
    }
    .Status-nonActive {
        background: #f8d7da;
        color: #721c24;
        letter-spacing: 0.5px;
        font-weight: 600;
    }
    .info-row {
        padding: 14px 20px;
        border-bottom: 1px solid #f8f9fa;
        background: white;
    }
    .info-row:last-of-type {
        border-bottom: none;
    }
    .info-label {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 4px;
        font-weight: 500;
    }
    .info-value {
        font-size: 17px;
        font-weight: 700;
        color: #212529;
        line-height: 1.2;
    }
    .action-btn {
        flex: 1;
        padding: 14px 8px;
        border: none;
        background: #f8f9fa;
        color: #495057;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .action-btn:hover {
        background: #e9ecef;
        color: #212529;
        text-decoration: none;
    }
    .action-btn.primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: 700;
    }
    .action-btn.primary:hover {
        background: linear-gradient(135deg, #5568d3 0%, #653a8a 100%);
        color: white;
        transform: scale(1.02);
    }
    .action-btn i {
        font-size: 16px;
    }
    .inactive-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(255, 193, 7, 0.95);
        color: #000;
        padding: 6px 14px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        letter-spacing: 0.3px;
    }
    .menu-btn {
        width: 36px;
        height: 36px;
        padding: 0;
        border: 1px solid rgba(255,255,255,0.3);
        background: rgba(255,255,255,0.2);
        color: white;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        font-size: 18px;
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
        background: #3498db;
        color: white;
    }
    .action-icon-btn:hover {
        background: #2980b9;
        transform: translateY(-1px);
    }
    .action-icon-btn.btn-assign {
        background: #9b59b6;
    }
    .action-icon-btn.btn-assign:hover {
        background: #8e44ad;
    }
    .action-icon-btn.btn-download {
        background: #27ae60;
    }
    .action-icon-btn.btn-download:hover {
        background: #229954;
    }
    .action-icon-btn.btn-view {
        background: #9b59b6;
    }
    .action-icon-btn.btn-view:hover {
        background: #8e44ad;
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
    .search-form {
        margin-bottom: 20px;
    }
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
    .search-btn {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        background: #3498db;
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .search-btn:hover {
        background: #2980b9;
    }
    .clear-search-btn {
        position: absolute;
        right: 48px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: #95a5a6;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 14px;
    }
    .clear-search-btn:hover {
        color: #e74c3c;
    }
    .pagination-wrapper {
        margin-top: 24px;
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: white;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    .pagination-info {
        color: #666;
        font-size: 14px;
    }
    .pagination-controls {
        display: flex;
        gap: 8px;
        align-items: center;
    }
    .pagination-btn {
        padding: 8px 16px;
        border: 1px solid #e9ecef;
        background: white;
        color: #3498db;
        text-decoration: none;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .pagination-btn:hover:not(.disabled) {
        background: #3498db;
        color: white;
        border-color: #3498db;
    }
    .pagination-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        color: #999;
    }
    .pagination-numbers {
        display: flex;
        gap: 4px;
    }
    .pagination-number {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        color: #333;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
        background: white;
    }
    .pagination-number:hover {
        border-color: #3498db;
        color: #3498db;
        background: #f8f9fa;
    }
    .pagination-number.active {
        background: #3498db;
        color: white;
        border-color: #3498db;
    }

    /* Mobile Responsive Styles */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px 15px;
            gap: 16px;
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

        .btn-add-vehicle {
            width: 100%;
            justify-content: center;
            display: flex;
        }

        .filters-section {
            flex-direction: column;
            gap: 12px;
        }

        .search-container {
            width: 100%;
        }

        /* Hide table, show card view */
        .vehicle-table-container table {
            display: none;
        }

        /* Card view for mobile */
        .vehicle-mobile-cards {
            display: block;
        }

        .vehicle-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .vehicle-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        .vehicle-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .vehicle-card-subtitle {
            font-size: 13px;
            color: #7f8c8d;
        }

        .vehicle-card-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }

        .vehicle-card-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .vehicle-card-label {
            font-size: 11px;
            color: #95a5a6;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .vehicle-card-value {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 500;
        }

        .vehicle-card-actions {
            display: flex;
            gap: 8px;
            padding-top: 12px;
            border-top: 1px solid #f0f0f0;
        }

        .vehicle-card-actions .btn {
            flex: 1;
            font-size: 13px;
            padding: 8px 12px;
            justify-content: center;
        }

        .pagination-wrapper {
            flex-direction: column;
            gap: 16px;
            padding: 15px;
        }

        .pagination-controls {
            width: 100%;
            justify-content: space-between;
        }

        .pagination-numbers {
            display: none;
        }
    }

    @media (max-width: 480px) {
        .page-title {
            font-size: 20px;
        }

        .vehicle-card {
            padding: 12px;
        }

        .vehicle-card-title {
            font-size: 15px;
        }

        .vehicle-card-body {
            grid-template-columns: 1fr;
        }

        .vehicle-card-actions {
            flex-direction: column;
        }
    }

    /* Desktop: hide mobile cards */
    @media (min-width: 769px) {
        .vehicle-mobile-cards {
            display: none;
        }
    }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-car"></i>
            {{ __('common.vehicles') }}
        </h1>
        <p class="page-subtitle">{{ __('common.manage_fleet_vehicles') }}</p>
    </div>
    @if(auth()->user()->canManageVehicles())
    <a href="{{ route('vehicles.create') }}" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> {{ __('common.add_new_vehicle') }}
    </a>
    @endif
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Search Form -->
<form id="vehicleSearchForm" action="{{ route('vehicles.index') }}" method="GET" class="search-form">
    @if(request('sort_by'))
        <input type="hidden" name="sort_by" value="{{ request('sort_by') }}">
    @endif
    @if(request('sort_order'))
        <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
    @endif
    <div class="search-input-wrapper position-relative">
        <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #999; z-index: 1;"></i>
        <input type="text"
               id="vehicleSearch"
               name="search"
               class="search-input"
               placeholder="{{ __('common.search_vehicles') }}"
               value="{{ request('search') }}"
               autocomplete="off"
               style="padding-left: 40px; padding-right: 58px;"
               autofocus>
        <i id="searchSpinner" class="fas fa-spinner fa-spin position-absolute" style="right: 38px; top: 50%; transform: translateY(-50%); color: #3b82f6; font-size: 13px; display: none;"></i>
        <button type="button"
                id="clearSearch"
                class="clear-search-btn position-absolute"
                onclick="clearSearchInput('vehicleSearch')"
                style="right: 12px; top: 50%; transform: translateY(-50%); padding: 0; width: 24px; height: 24px; border: none; background: transparent; display: {{ request('search') ? 'flex' : 'none' }};">
            <i class="fas fa-times text-muted"></i>
        </button>
    </div>
</form>

@include('vehicles.partials._list')

@push('scripts')
<script>
function confirmDelete(event, vehicleName) {
    return window.confirmFormSubmit(event, {
        title: @js(__('common.delete_vehicle')),
        description: @js(__('common.confirm_delete_vehicle')),
        entity: vehicleName,
        note: 'Tindakan ini tidak dapat dibatalkan.',
        confirmText: @js(__('common.delete_vehicle')),
        cancelText: @js(__('common.cancel')),
        variant: 'destructive'
    });
}

let vehicleSearchTimer = null;
let vehicleSearchAbort = null;

function runLiveVehicleSearch(term) {
    const spinner = document.getElementById('searchSpinner');
    const clearBtn = document.getElementById('clearSearch');
    const form = document.getElementById('vehicleSearchForm');
    const baseUrl = form ? form.action : '{{ route("vehicles.index") }}';

    if (clearBtn) {
        clearBtn.style.display = term.length > 0 ? 'flex' : 'none';
    }

    const currentParams = new URLSearchParams(window.location.search);
    const params = new URLSearchParams();
    if (term.trim() !== '') {
        params.set('search', term.trim());
    }
    if (currentParams.get('sort_by')) {
        params.set('sort_by', currentParams.get('sort_by'));
    }
    if (currentParams.get('sort_order')) {
        params.set('sort_order', currentParams.get('sort_order'));
    }

    const displayQuery = params.toString();
    const displayUrl = baseUrl + (displayQuery ? '?' + displayQuery : '');

    const fetchParams = new URLSearchParams(params);
    fetchParams.set('partial', '1');
    const fetchUrl = baseUrl + '?' + fetchParams.toString();

    if (vehicleSearchAbort) {
        vehicleSearchAbort.abort();
    }
    vehicleSearchAbort = new AbortController();
    if (spinner) spinner.style.display = 'inline-block';

    fetch(fetchUrl, {
        signal: vehicleSearchAbort.signal,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html'
        }
    })
    .then(response => {
        if (!response.ok) throw new Error('Network error');
        return response.text();
    })
    .then(html => {
        const currentContainer = document.getElementById('vehicleResultsContainer');
        if (currentContainer && html.includes('id="vehicleResultsContainer"')) {
            currentContainer.outerHTML = html;
            window.history.replaceState({}, '', displayUrl);
        }
    })
    .catch(err => {
        if (err && err.name === 'AbortError') return;
    })
    .finally(() => {
        if (spinner) spinner.style.display = 'none';
    });
}

function clearSearchInput(inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (vehicleSearchTimer) clearTimeout(vehicleSearchTimer);
    input.value = '';
    input.focus();
    runLiveVehicleSearch('');
}

// Live server-side debounced search without requiring Enter
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('vehicleSearch');
    const searchForm = document.getElementById('vehicleSearchForm');

    if (searchInput) {
        if (searchInput.value.length > 0 && document.activeElement === searchInput) {
            const len = searchInput.value.length;
            searchInput.setSelectionRange(len, len);
        }

        searchInput.addEventListener('input', function() {
            const term = this.value;
            const clearBtn = document.getElementById('clearSearch');
            if (clearBtn) {
                clearBtn.style.display = term.length > 0 ? 'flex' : 'none';
            }
            if (vehicleSearchTimer) {
                clearTimeout(vehicleSearchTimer);
            }
            vehicleSearchTimer = setTimeout(function() {
                runLiveVehicleSearch(term);
            }, 220);
        });
    }

    if (searchForm) {
        searchForm.addEventListener('submit', function() {
            if (vehicleSearchTimer) {
                clearTimeout(vehicleSearchTimer);
            }
        });
    }
});
</script>
@endpush
@endsection
























