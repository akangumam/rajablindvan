<div id="investorResultsContainer">
    <div class="table-responsive">
        <table class="table table-hover compact-data-table">
            <thead>
                <tr>
                    <th>Investor Name</th>
                    <th>Vehicles Count</th>
                    <th>Profit Share</th>
                    <th>Status</th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($investors as $investor)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $investor->name }}</div>
                            @if($investor->id_number)
                                <small class="text-muted">{{ $investor->id_number }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-info">
                                <i class="fas fa-car"></i> {{ $investor->vehicles_count }} Unit
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-success">{{ $investor->investment_percentage }}%</span>
                        </td>
                        <td>
                            @if($investor->status === 'active')
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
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
                                        <a href="{{ route('settings.investors.show', $investor) }}" class="radial-item-btn btn-view" title="Lihat Laporan">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                    </div>
                                    <div class="radial-action-item">
                                        <a href="{{ route('settings.investors.edit', $investor) }}" class="radial-item-btn btn-edit" title="Edit Investor">
                                            <i class="fas fa-pencil-alt"></i>
                                        </a>
                                    </div>
                                    <form action="{{ route('settings.investors.destroy', $investor) }}"
                                          method="POST"
                                          class="radial-action-item"
                                          data-confirm="Apakah Anda yakin ingin menghapus data investor"
                                          data-confirm-title="Hapus Investor"
                                          data-confirm-entity="{{ $investor->name }}"
                                          data-confirm-note="Tindakan ini tidak dapat dibatalkan."
                                          data-confirm-btn="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="radial-item-btn btn-delete" title="Hapus Investor">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            @if(request('search'))
                                <i class="fas fa-search me-1"></i> Tidak ditemukan investor yang cocok dengan "{{ request('search') }}"
                            @else
                                <i class="fas fa-info-circle"></i> No investors data yet
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($investors->hasPages())
        <div class="mt-3">
            {{ $investors->links() }}
        </div>
    @endif
</div>
