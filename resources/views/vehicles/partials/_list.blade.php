<div id="vehicleResultsContainer">
@if($vehicles->count() > 0)
<div class="vehicle-table-container">
    <table class="vehicle-table">
        <thead>
            @php
                $sortBase = request()->except(['sort_by', 'sort_order', 'page', 'partial']);
                $mkSort = fn($field) => route('vehicles.index', array_merge($sortBase, [
                    'sort_by'    => $field,
                    'sort_order' => (request('sort_by') == $field && request('sort_order') == 'asc') ? 'desc' : 'asc',
                ]));
                $sortIcon = function($field) {
                    if (request('sort_by') == $field || (!request('sort_by') && $field == 'name')) {
                        return '<i class="fas fa-arrow-up sort-icon ' . (request('sort_order') == 'desc' ? 'desc' : '') . '"></i>';
                    }
                    return '<i class="fas fa-sort sort-icon" style="opacity:0.3;"></i>';
                };
            @endphp
            <tr>
                <th>#</th>
                <th>
                    <a href="{{ $mkSort('name') }}" class="sortable-header">
                        {{ __('common.nickname') }}
                        {!! $sortIcon('name') !!}
                    </a>
                </th>
                <th style="white-space: nowrap; min-width: 130px;">{{ __('common.license_plate') }}</th>
                <th>
                    <a href="{{ $mkSort('year') }}" class="sortable-header">
                        {{ __('common.year') }}
                        {!! $sortIcon('year') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('brand') }}" class="sortable-header">
                        {{ __('common.brand') }}
                        {!! $sortIcon('brand') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('model') }}" class="sortable-header">
                        {{ __('common.model') }}
                        {!! $sortIcon('model') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('vehicle_type') }}" class="sortable-header">
                        {{ __('common.type') }}
                        {!! $sortIcon('vehicle_type') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('is_active') }}" class="sortable-header">
                        {{ __('common.status') }}
                        {!! $sortIcon('is_active') !!}
                    </a>
                </th>
                <th style="text-align: center; width: 72px;">{{ __('common.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($vehicles as $index => $vehicle)
            @php
                $vCoverUrl = $vehicle->cover_photo_url;
                $vBadgeLabel = !$vehicle->is_active ? __('common.inactive') : ($vehicle->isCurrentlyBooked() ? __('common.rented') : __('common.available'));
                $vBadgeClass = !$vehicle->is_active ? 'status-danger' : ($vehicle->isCurrentlyBooked() ? 'status-warning' : 'status-success');
                $vPreviewPayload = [
                    'mode' => 'vehicle',
                    'image' => $vCoverUrl,
                    'fallbackLogo' => $vehicle->getBrandLogoUrl(),
                    'tag' => $vCoverUrl ? 'Foto Cover' : ($vehicle->brand ?: 'Kendaraan'),
                    'title' => $vehicle->name,
                    'subtitle' => trim(($vehicle->license_plate ?: '-') . ' • ' . ($vehicle->vehicle_type ?: $vehicle->model) . ($vehicle->year ? ' (' . $vehicle->year . ')' : '')),
                    'badge' => $vBadgeLabel,
                    'badgeClass' => $vBadgeClass,
                ];
            @endphp
            <tr data-hover-preview='@json($vPreviewPayload)'>
                <td class="vehicle-icon-cell">{{ ($vehicles->currentPage() - 1) * $vehicles->perPage() + $index + 1 }}</td>
                <td>
                    <a href="{{ route('vehicles.show', $vehicle->id) }}" class="vehicle-name">
                        {{ $vehicle->name }}
                    </a>
                </td>
                <td style="white-space: nowrap;">
                    <span style="font-weight: 500; color: #333; text-transform: uppercase;">{{ $vehicle->license_plate ?: '-' }}</span>
                </td>
                <td style="white-space: nowrap;">
                    <span style="color: #666;">{{ $vehicle->year ?: '-' }}</span>
                </td>
                <td>
                    <span class="brand-name" style="font-weight: 500; color: #333;">{{ $vehicle->brand }}</span>
                </td>
                <td class="model-text">{{ $vehicle->model }}</td>
                <td>
                    <span style="font-weight: 500; color: #333;">{{ $vehicle->vehicle_type ?: '-' }}</span>
                </td>
                <td>
                    @if(!$vehicle->is_active)
                        <span class="Status-badge Status-nonActive">{{ __('common.inactive') }}</span>
                    @elseif($vehicle->isCurrentlyBooked())
                        <span class="Status-badge" style="background: #ffebee; color: #c62828;">{{ __('common.rented') }}</span>
                    @else
                        <span class="Status-badge Status-Active" style="background: #e8f5e9; color: #2e7d32;">{{ __('common.available') }}</span>
                    @endif
                </td>
                <td class="text-center">
                    <div class="radial-action-wrap">
                        <button type="button"
                                class="radial-trigger-btn"
                                aria-expanded="false"
                                title="Aksi">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="radial-ring-menu">
                            <div class="radial-halo"></div>
                            <div class="radial-action-item">
                                @if($vehicle->barcode_path)
                                <a href="{{ asset('storage/' . $vehicle->barcode_path) }}"
                                   download="barcode-{{ $vehicle->license_plate }}.{{ pathinfo($vehicle->barcode_path, PATHINFO_EXTENSION) }}"
                                   class="radial-item-btn btn-download"
                                   title="Download Barcode">
                                    <i class="fas fa-download"></i>
                                </a>
                                @else
                                <button type="button"
                                        class="radial-item-btn btn-download"
                                        title="Barcode tidak tersedia"
                                        disabled>
                                    <i class="fas fa-download"></i>
                                </button>
                                @endif
                            </div>
                            <div class="radial-action-item">
                                <a href="{{ route('vehicles.show', $vehicle->id) }}"
                                   class="radial-item-btn btn-view"
                                   title="{{ __('common.view_details') }}">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                            @if(auth()->user()->canManageVehicles())
                            <div class="radial-action-item">
                                <a href="{{ route('vehicles.edit', $vehicle->id) }}"
                                   class="radial-item-btn btn-edit"
                                   title="{{ __('common.edit_vehicle') }}">
                                    <i class="fas fa-pencil-alt"></i>
                                </a>
                            </div>
                            @endif
                            @if(auth()->user()->canDeleteVehicles())
                            <div class="radial-action-item">
                                <form action="{{ route('vehicles.destroy', $vehicle->id) }}" method="POST" class="m-0" onsubmit="return confirmDelete(event, '{{ $vehicle->name }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="radial-item-btn btn-delete" title="{{ __('common.delete_vehicle') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Mobile Card View -->
    <div class="vehicle-mobile-cards">
        @foreach($vehicles as $index => $vehicle)
        <div class="vehicle-card">
            <div class="vehicle-card-header">
                <div>
                    <div class="vehicle-card-title">
                        <a href="{{ route('vehicles.show', $vehicle->id) }}" style="color: inherit; text-decoration: none;">
                            {{ $vehicle->name }}
                        </a>
                    </div>
                    <div class="vehicle-card-subtitle">{{ $vehicle->license_plate }}</div>
                </div>
                @if(!$vehicle->is_active)
                    <span class="Status-badge Status-nonActive">{{ __('common.inactive') }}</span>
                @elseif($vehicle->isCurrentlyBooked())
                    <span class="Status-badge" style="background: #ffebee; color: #c62828;">{{ __('common.rented') }}</span>
                @else
                    <span class="Status-badge Status-Active" style="background: #e8f5e9; color: #2e7d32;">{{ __('common.available') }}</span>
                @endif
            </div>

            <div class="vehicle-card-body">
                <div class="vehicle-card-field">
                    <div class="vehicle-card-label">{{ __('common.type') }}</div>
                    <div class="vehicle-card-value">{{ $vehicle->vehicle_type ?: '-' }}</div>
                </div>
                <div class="vehicle-card-field">
                    <div class="vehicle-card-label">{{ __('common.year') }}</div>
                    <div class="vehicle-card-value">{{ $vehicle->year ?: '-' }}</div>
                </div>
                <div class="vehicle-card-field">
                    <div class="vehicle-card-label">{{ __('common.brand') }}</div>
                    <div class="vehicle-card-value">{{ $vehicle->brand }}</div>
                </div>
                <div class="vehicle-card-field">
                    <div class="vehicle-card-label">{{ __('common.model') }}</div>
                    <div class="vehicle-card-value">{{ $vehicle->model }}</div>
                </div>
            </div>

            <div class="vehicle-card-actions">
                <a href="{{ route('vehicles.show', $vehicle->id) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-eye me-1"></i> {{ __('common.view_details') }}
                </a>
                @if(auth()->user()->canManageVehicles())
                <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="btn btn-sm btn-warning">
                    <i class="fas fa-pencil-alt me-1"></i> {{ __('common.edit') }}
                </a>
                @endif
                @if(auth()->user()->canDeleteVehicles())
                <form action="{{ route('vehicles.destroy', $vehicle->id) }}" method="POST" class="d-inline" style="flex: 1;" onsubmit="return confirmDelete(event, '{{ $vehicle->name }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" style="width: 100%;">
                        <i class="fas fa-trash me-1"></i> {{ __('common.delete') }}
                    </button>
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- Custom Pagination -->
@if($vehicles->hasPages())
<div class="pagination-wrapper">
    <div class="pagination-info">
        {{ __('common.showing') }} {{ $vehicles->firstItem() }} {{ __('common.to') }} {{ $vehicles->lastItem() }} {{ __('common.of') }} {{ $vehicles->total() }} {{ __('common.results') }}
    </div>

    <div class="pagination-controls">
        <!-- Previous Button -->
        @if($vehicles->onFirstPage())
            <span class="pagination-btn disabled">
                <i class="fas fa-chevron-left"></i> {{ __('common.previous') }}
            </span>
        @else
            <a href="{{ $vehicles->previousPageUrl() }}" class="pagination-btn">
                <i class="fas fa-chevron-left"></i> {{ __('common.previous') }}
            </a>
        @endif

        <!-- Page Numbers -->
        <div class="pagination-numbers">
            @foreach(range(1, $vehicles->lastPage()) as $page)
                @if($page == $vehicles->currentPage())
                    <span class="pagination-number active">{{ $page }}</span>
                @else
                    <a href="{{ $vehicles->url($page) }}" class="pagination-number">{{ $page }}</a>
                @endif
            @endforeach
        </div>

        <!-- Next Button -->
        @if($vehicles->hasMorePages())
            <a href="{{ $vehicles->nextPageUrl() }}" class="pagination-btn">
                {{ __('common.next') }} <i class="fas fa-chevron-right"></i>
            </a>
        @else
            <span class="pagination-btn disabled">
                {{ __('common.next') }} <i class="fas fa-chevron-right"></i>
            </span>
        @endif
    </div>
</div>
@endif

@else
<div class="empty-state">
    <div class="empty-icon">🚗</div>
    <h3 class="empty-title">
        @if(request('search'))
            {{ __('common.no_results') }}
        @else
            {{ __('common.no_vehicles') }}
        @endif
    </h3>
    <p class="empty-description">
        @if(request('search'))
            {{ __('common.no_results_message', ['keyword' => request('search')]) }}
        @else
            {{ __('common.no_vehicles_message') }}
        @endif
    </p>
    @if(request('search'))
        <a href="{{ route('vehicles.index') }}" class="btn btn-secondary px-4">
            <i class="fas fa-arrow-left me-2"></i>{{ __('common.back_to_all') }}
        </a>
    @elseif(auth()->user()->canCreateVehicles())
        <a href="{{ route('vehicles.create') }}" class="btn btn-primary btn-lg px-4">
            <i class="fas fa-plus-circle me-2"></i>{{ __('common.add_first_vehicle') }}
        </a>
    @endif
</div>
@endif
</div>
