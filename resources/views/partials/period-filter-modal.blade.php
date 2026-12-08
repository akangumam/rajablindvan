@php
    $pfModalId = $modalId ?? 'periodFilterModal';
    $pfPrefix  = $idPrefix ?? $pfModalId;
    $pfPeriod  = $activePeriod ?? 'this_month';
    $pfStart   = $startValue ?? '';
    $pfEnd     = $endValue ?? '';
    $pfOptions = $periodOptions ?? \App\Support\PeriodFilter::options();
@endphp

@once
@push('styles')
<style>
.fin-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 34px;
    padding: 0 13px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
    cursor: pointer;
    transition: all 0.16s ease;
}
.fin-filter-btn:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}
.fin-filter-btn.is-active {
    border-color: #2b8a9b;
    background: #f0fdfa;
    color: #0f766e;
}
.ownership-modal-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 18px 48px rgba(15, 23, 42, 0.18);
    overflow: hidden;
}
.ownership-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
}
.ownership-modal-title {
    font-size: 18px;
    font-weight: 600;
    color: #1e293b;
    margin: 0;
}
.ownership-icon-btn {
    width: 32px;
    height: 32px;
    border: none;
    background: transparent;
    border-radius: 8px;
    color: #0f766e;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s;
}
.ownership-icon-btn:hover {
    background: #f1f5f9;
}
.ownership-list {
    max-height: 320px;
    overflow-y: auto;
    padding: 4px 0;
}
.ownership-modal-footer {
    padding: 14px 20px 18px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.btn-ownership-select {
    background: #388e9c;
    color: #ffffff;
    border: none;
    border-radius: 999px;
    padding: 9px 28px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.6px;
    cursor: pointer;
    transition: background 0.15s ease, transform 0.12s ease;
}
.btn-ownership-select:hover {
    background: #2b7784;
}
.period-opt-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 13px 20px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #334155;
    transition: background 0.15s ease, color 0.15s ease;
    user-select: none;
}
.period-opt-row:hover {
    background: #f8fafc;
}
.period-opt-row.is-selected {
    background: #f0fdfa;
    color: #0f766e;
    font-weight: 600;
}
.period-opt-row .period-check-icon {
    opacity: 0;
    color: #2b8a9b;
    font-size: 13px;
    transition: opacity 0.15s ease;
}
.period-opt-row.is-selected .period-check-icon {
    opacity: 1;
}
.fin-custom-date-box {
    display: none;
    padding: 16px 20px 12px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}
.fin-custom-date-box.show {
    display: block;
}
.drivvo-outlined-field {
    position: relative;
    border: 1.5px solid #94a3b8;
    border-radius: 6px;
    padding: 10px 34px 8px 12px;
    background: #ffffff;
    transition: border-color 0.15s ease;
}
.drivvo-outlined-field:focus-within {
    border-color: #2b8a9b;
}
.drivvo-outlined-field label {
    position: absolute;
    top: -9px;
    left: 10px;
    background: #ffffff;
    padding: 0 5px;
    font-size: 11.5px;
    font-weight: 500;
    color: #64748b;
    line-height: 1.2;
    z-index: 2;
}
.drivvo-outlined-field:focus-within label {
    color: #0f766e;
}
.drivvo-outlined-field input,
.drivvo-outlined-field .flatpickr-input {
    width: 100%;
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    font-size: 14px;
    color: #1e293b;
    background: transparent !important;
    padding: 2px 0 0 !important;
    height: auto !important;
}
.drivvo-outlined-field .drivvo-date-icon {
    position: absolute;
    right: 11px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    pointer-events: none;
    font-size: 14px;
}
.flatpickr-calendar {
    z-index: 1065 !important;
}
</style>
@endpush

@push('scripts')
<script>
window.initPeriodFilterModal = function (opts) {
    const modalEl = document.getElementById(opts.modalId);
    if (!modalEl) return null;

    const rows = Array.from(modalEl.querySelectorAll('.period-opt-row'));
    const customWrapEl = modalEl.querySelector('.fin-custom-date-box');
    const customErrEl = modalEl.querySelector('.fin-custom-date-error');
    const startInput = modalEl.querySelector('.fin-period-start-input');
    const endInput = modalEl.querySelector('.fin-period-end-input');
    const hintEl = modalEl.querySelector('.period-selected-hint');
    const applyBtn = modalEl.querySelector('.btn-apply-period-filter');

    const getState = typeof opts.getState === 'function' ? opts.getState : () => ({ period: 'this_month', start: '', end: '' });
    let draftPeriod = getState().period || 'this_month';

    function setDateField(el, val) {
        if (!el) return;
        el.value = val;
        if (el._flatpickr) {
            el._flatpickr.setDate(val, false);
        }
    }

    function syncDraftUI(selectedPeriod, scrollToCustom) {
        draftPeriod = selectedPeriod;
        let selectedLabel = '';
        rows.forEach(row => {
            const match = row.dataset.period === selectedPeriod;
            row.classList.toggle('is-selected', match);
            if (match) selectedLabel = row.dataset.label || '';
        });
        if (hintEl && selectedLabel) hintEl.textContent = selectedLabel;
        customErrEl?.classList.add('d-none');

        if (selectedPeriod === 'custom') {
            customWrapEl?.classList.add('show');
            if (scrollToCustom) {
                setTimeout(() => customWrapEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50);
            }
        } else {
            customWrapEl?.classList.remove('show');
        }
    }

    modalEl.addEventListener('show.bs.modal', function () {
        const st = getState();
        const todayStr = opts.todayStr || '';
        const monthStartStr = opts.monthStartStr || '';
        setDateField(startInput, st.start || startInput?.value || monthStartStr);
        setDateField(endInput, st.end || endInput?.value || todayStr);
        syncDraftUI(st.period || 'this_month', st.period === 'custom');
    });

    rows.forEach(row => {
        const handleSelect = () => syncDraftUI(row.dataset.period, row.dataset.period === 'custom');
        row.addEventListener('click', handleSelect);
        row.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleSelect();
            }
        });
    });

    applyBtn?.addEventListener('click', function () {
        const s = startInput?.value || '';
        const e = endInput?.value || '';
        if (draftPeriod === 'custom') {
            if (!s || !e) {
                if (customErrEl) {
                    customErrEl.textContent = 'Silakan pilih tanggal mulai dan tanggal akhir terlebih dahulu.';
                    customErrEl.classList.remove('d-none');
                }
                return;
            }
            if (s > e) {
                if (customErrEl) {
                    customErrEl.textContent = 'Tanggal mulai tidak boleh melebihi tanggal akhir.';
                    customErrEl.classList.remove('d-none');
                }
                return;
            }
        }

        if (window.bootstrap) {
            window.bootstrap.Modal.getInstance(modalEl)?.hide();
        }
        if (typeof opts.onApply === 'function') {
            opts.onApply({ period: draftPeriod, start: s, end: e });
        }
    });
};
</script>
@endpush
@endonce

<!-- Modal Filter Periode -->
<div class="modal fade" id="{{ $pfModalId }}" tabindex="-1" aria-labelledby="{{ $pfPrefix }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content ownership-modal-card">
            <div class="ownership-modal-header">
                <h5 class="ownership-modal-title" id="{{ $pfPrefix }}Label">Periode</h5>
                <button type="button" class="ownership-icon-btn" data-bs-dismiss="modal" aria-label="Close" title="Tutup">
                    <i class="fas fa-times" style="font-size: 16px;"></i>
                </button>
            </div>
            <div class="ownership-list" style="max-height: 370px;">
                @foreach($pfOptions as $pKey => $pLabel)
                <div class="period-opt-row {{ $pfPeriod === $pKey ? 'is-selected' : '' }}"
                     data-period="{{ $pKey }}"
                     data-label="{{ $pLabel }}"
                     role="button"
                     tabindex="0">
                    <span>{{ $pLabel }}</span>
                    <i class="fas fa-check period-check-icon"></i>
                </div>
                @endforeach

                <div class="fin-custom-date-box {{ $pfPeriod === 'custom' ? 'show' : '' }}">
                    <div class="alert alert-danger py-2 px-3 small d-none mb-3 fin-custom-date-error" role="alert"></div>
                    <div class="drivvo-outlined-field mb-3">
                        <label for="{{ $pfPrefix }}StartInput">Tanggal Mulai</label>
                        <input type="date" id="{{ $pfPrefix }}StartInput" class="fin-period-start-input" value="{{ $pfStart }}" max="{{ date('Y-m-d') }}">
                        <i class="far fa-calendar drivvo-date-icon"></i>
                    </div>
                    <div class="drivvo-outlined-field">
                        <label for="{{ $pfPrefix }}EndInput">Tanggal Akhir</label>
                        <input type="date" id="{{ $pfPrefix }}EndInput" class="fin-period-end-input" value="{{ $pfEnd }}" max="{{ date('Y-m-d') }}">
                        <i class="far fa-calendar drivvo-date-icon"></i>
                    </div>
                </div>
            </div>
            <div class="ownership-modal-footer">
                <button type="button" class="btn-ownership-select btn-apply-period-filter">
                    TERAPKAN FILTER
                </button>
                <span class="text-muted small period-selected-hint">{{ $pfOptions[$pfPeriod] ?? 'Bulan Ini' }}</span>
            </div>
        </div>
    </div>
</div>
