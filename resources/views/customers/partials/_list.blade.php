<div id="customerResultsContainer">
@if($customers->count() > 0)
<div class="user-table-container">
    <table class="user-table">
        <thead>
            @php
                $sortBase = request()->except(['sort_by', 'sort_order', 'page', 'partial']);
                $activeSortBy = $sortBy ?? 'company_name';
                $activeSortOrder = $sortOrder ?? 'asc';
                $mkSort = fn($field) => route('customers.index', array_merge($sortBase, [
                    'sort_by'    => $field,
                    'sort_order' => ($activeSortBy === $field && $activeSortOrder === 'asc') ? 'desc' : 'asc',
                ]));
                $sortIcon = function($field) use ($activeSortBy, $activeSortOrder) {
                    if ($activeSortBy === $field) {
                        $dir = $activeSortOrder === 'asc' ? 'up' : 'down';
                        return '<i class="fas fa-sort-' . $dir . ' sort-icon"></i>';
                    }
                    return '<i class="fas fa-sort sort-icon text-muted opacity-25"></i>';
                };
            @endphp
            <tr>
                <th>#</th>
                <th>
                    <a href="{{ $mkSort('company_name') }}" class="sortable-header">
                        Company Name
                        {!! $sortIcon('company_name') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('company_address') }}" class="sortable-header">
                        Company Address
                        {!! $sortIcon('company_address') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('pic_name') }}" class="sortable-header">
                        PIC Name
                        {!! $sortIcon('pic_name') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('contact_number') }}" class="sortable-header">
                        Contact Number
                        {!! $sortIcon('contact_number') !!}
                    </a>
                </th>
                <th>
                    <a href="{{ $mkSort('is_active') }}" class="sortable-header">
                        Active
                        {!! $sortIcon('is_active') !!}
                    </a>
                </th>
                <th style="text-align: center; width: 72px;">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($customers as $index => $customer)
            @php
                $cPreviewPayload = [
                    'mode' => 'customer',
                    'customerPhoto' => $customer->photo_url,
                    'customerInitials' => $customer->initials,
                    'title' => $customer->company_name ?? $customer->name,
                    'subtitle' => trim(($customer->pic_name ? 'PIC: ' . $customer->pic_name : '') . ($customer->contact_number ?? $customer->phone ? (($customer->pic_name ? ' • ' : '') . ($customer->contact_number ?? $customer->phone)) : '')),
                ];
            @endphp
            <tr data-hover-preview='@json($cPreviewPayload)'>
                <td class="text-center text-muted" style="width: 44px;">{{ ($customers->currentPage() - 1) * $customers->perPage() + $index + 1 }}</td>
                <td data-label="Company Name">
                    <div class="user-name">{{ $customer->company_name ?? $customer->name }}</div>
                </td>
                <td data-label="Company Address">
                    <div class="user-email">{{ $customer->company_address ?? '-' }}</div>
                </td>
                <td data-label="PIC Name">
                    <div style="color: #666;">{{ $customer->pic_name ?? '-' }}</div>
                </td>
                <td data-label="Contact Number" class="text-nowrap">
                    <div style="color: #666;">{{ $customer->contact_number ?? $customer->phone ?? '-' }}</div>
                </td>
                <td data-label="Active">
                    <span class="Status-badge {{ $customer->is_active ? 'Status-Active' : 'Status-nonActive' }}">
                        {{ $customer->is_active ? 'Ya' : 'Tidak' }}
                    </span>
                </td>
                <td data-label="Actions" class="text-center">
                    @php
                        $activeRentals = $customer->getActiveRentals()->count();
                        $canEditCustomer = auth()->user()->canManageCustomers();
                        $canDeleteCustomer = ($activeRentals == 0 && auth()->user()->canDeleteCustomers());
                    @endphp
                    @if($canEditCustomer || $canDeleteCustomer)
                    <div class="radial-action-wrap">
                        <button type="button"
                                class="radial-trigger-btn"
                                aria-expanded="false"
                                title="Aksi">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="radial-ring-menu">
                            <div class="radial-halo"></div>
                            @if($canEditCustomer)
                            <div class="radial-action-item">
                                <a href="{{ route('customers.edit', $customer) }}" class="radial-item-btn btn-edit" title="{{ __('customer.edit_customer') }}">
                                    <i class="fas fa-pencil-alt"></i>
                                </a>
                            </div>
                            @endif
                            @if($canDeleteCustomer)
                            <div class="radial-action-item">
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="m-0" onsubmit="return confirmDelete(event, @js($customer->company_name ?? $customer->name))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="radial-item-btn btn-delete" title="{{ __('customer.delete_customer') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Custom Pagination -->
@if($customers->hasPages())
<div class="pagination-wrapper">
    <div class="pagination-info">
        Showing {{ $customers->firstItem() }} to {{ $customers->lastItem() }} of {{ $customers->total() }} results
    </div>

    <div class="pagination-controls">
        @if($customers->onFirstPage())
            <span class="pagination-btn disabled">
                <i class="fas fa-chevron-left"></i> Previous
            </span>
        @else
            <a href="{{ $customers->previousPageUrl() }}" class="pagination-btn">
                <i class="fas fa-chevron-left"></i> Previous
            </a>
        @endif

        <div class="pagination-numbers">
            @foreach(range(1, $customers->lastPage()) as $page)
                @if($page == $customers->currentPage())
                    <span class="pagination-number active">{{ $page }}</span>
                @else
                    <a href="{{ $customers->url($page) }}" class="pagination-number">{{ $page }}</a>
                @endif
            @endforeach
        </div>

        @if($customers->hasMorePages())
            <a href="{{ $customers->nextPageUrl() }}" class="pagination-btn">
                Next <i class="fas fa-chevron-right"></i>
            </a>
        @else
            <span class="pagination-btn disabled">
                Next <i class="fas fa-chevron-right"></i>
            </span>
        @endif
    </div>
</div>
@endif

@else
<div class="empty-state">
    <div class="empty-icon">👥</div>
    <h3 class="empty-title">
        @if(request('search'))
            {{ __('common.no_results') }}
        @else
            Belum ada data pelanggan
        @endif
    </h3>
    <p class="empty-description">
        @if(request('search'))
            {{ __('common.no_results_message', ['keyword' => request('search')]) }}
        @else
            Mulai dengan menambahkan pelanggan pertama untuk mengelola penyewaan.
        @endif
    </p>
    @if(request('search'))
        <a href="{{ route('customers.index') }}" class="btn btn-secondary px-4">
            <i class="fas fa-arrow-left me-2"></i>{{ __('common.back_to_all') }}
        </a>
    @else
        <a href="{{ route('customers.create') }}" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> {{ strtoupper(__('customer.add_first')) }}
        </a>
    @endif
</div>
@endif
</div>
