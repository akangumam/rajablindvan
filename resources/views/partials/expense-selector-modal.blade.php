@php
    $selectorExpenseTypes = $expenseTypes ?? \App\Models\ExpenseType::active()->orderBy('name')->get();
@endphp

<!-- Expense Selection Modal -->
<div class="modal fade" id="expenseSelectionModal" tabindex="-1" aria-labelledby="expenseSelectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <div class="d-flex align-items-center gap-3 flex-grow-1 flex-wrap">
                    <h5 class="modal-title mb-0" id="expenseSelectionModalLabel">
                        <i class="fas fa-tags me-2"></i>
                        Jenis Pengeluaran
                    </h5>
                    <div class="input-group" style="max-width: 300px; position: relative;">
                        <span class="input-group-text bg-white border-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text"
                               class="form-control border-0"
                               id="expenseSearchInput"
                               placeholder="Cari pengeluaran..."
                               style="padding-right: 35px; background: white;"
                               autocomplete="off">
                        <button type="button"
                                class="btn position-absolute"
                                style="right: 5px; top: 50%; transform: translateY(-50%); padding: 0; width: 24px; height: 24px; border: none; background: transparent; display: none; z-index: 10;"
                                id="clearExpenseSearch"
                                onclick="document.getElementById('expenseSearchInput').value=''; document.getElementById('clearExpenseSearch').style.display='none'; renderExpenseList('');">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="expense-type-list" id="expenseListContainer"></div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-outline-primary" onclick="openQuickAddExpenseTypeFromModal()">
                    <i class="fas fa-plus me-2"></i>
                    Tambah Baru
                </button>
                <button type="button" class="btn btn-primary px-4" onclick="confirmExpenseSelection()">
                    <i class="fas fa-check me-2"></i>
                    Pilih
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Quick Add Expense Type -->
<div class="modal fade" id="quickAddExpenseTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-tags me-2"></i>Tambah Jenis Pengeluaran Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="quickAddExpenseTypeForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Jenis Pengeluaran <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="new_expense_name_input" class="form-control" required placeholder="Contoh: Pajak Tahunan">
                        <div class="invalid-feedback" id="expenseTypeNameError"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" placeholder="Keterangan singkat (opsional)"></textarea>
                        <div class="invalid-feedback" id="expenseTypeDescriptionError"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
    .expense-type-list {
        padding: 20px;
    }

    .expense-type-item {
        display: flex;
        align-items: center;
        padding: 14px 16px;
        border-bottom: 1px solid #e9ecef;
        transition: background-color 0.2s ease;
        gap: 12px;
    }

    .expense-type-item:hover {
        background-color: #f8f9fa;
    }

    .expense-type-item:last-child {
        border-bottom: none;
    }

    .expense-type-checkbox {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #0d6efd;
        flex-shrink: 0;
    }

    .expense-type-name {
        flex: 1;
        font-size: 15px;
        color: #2c3e50;
        font-weight: 500;
        cursor: pointer;
        margin: 0;
    }

    .expense-type-price-input {
        width: 200px;
        padding: 8px 12px;
        border: 2px solid #dee2e6;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .expense-type-price-input:focus {
        border-color: #0d6efd;
        outline: none;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.1);
    }

    .expense-type-price-input.hidden {
        display: none;
    }

    .selected-expense-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 10px;
    }

    .selected-expense-item:last-child {
        margin-bottom: 0;
    }

    .selected-expense-name {
        font-weight: 500;
        color: #2c3e50;
        flex: 1;
    }

    .selected-expense-price {
        font-weight: 600;
        color: #0d6efd;
        margin-right: 12px;
    }

    .remove-expense-btn {
        background: #dc3545;
        color: white;
        border: none;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .remove-expense-btn:hover {
        background: #bb2d3b;
        transform: scale(1.1);
    }

    @media (max-width: 576px) {
        .expense-type-item {
            flex-wrap: wrap;
        }
        .expense-type-price-input {
            width: 100%;
            margin-left: 32px;
        }
    }
</style>
@endpush

@push('scripts')
@php
    $selectorExpensePayload = $selectorExpenseTypes->map(fn ($expenseType) => [
        'id'     => (\Illuminate\Support\Str::slug($expenseType->name) ?: 'et') . '_' . $expenseType->id,
        'typeId' => (int) $expenseType->id,
        'name'   => (string) $expenseType->name,
    ])->values();
@endphp
<script>
const availableExpenses = @json($selectorExpensePayload);

let selectedExpenses = [];
let expenseSelectionModalInstance = null;
let reopenExpenseModalAfterQuickAdd = false;

function expEscapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function makeExpenseSlug(name) {
    return String(name || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '') || ('exp_' + Math.random().toString(36).slice(2, 8));
}

function formatExpenseDots(raw, isInput = false) {
    if (typeof formatCurrency === 'function') {
        return formatCurrency(raw, isInput);
    }
    const digits = String(raw ?? '').replace(/\D/g, '');
    return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
}

function parseExpenseDots(raw) {
    if (typeof parseCurrency === 'function') {
        return parseCurrency(raw);
    }
    const cleaned = String(raw ?? '').replace(/\./g, '').replace(',', '.');
    return parseFloat(cleaned) || 0;
}

function getExpenseModal() {
    if (!expenseSelectionModalInstance) {
        const modalEl = document.getElementById('expenseSelectionModal');
        if (modalEl) {
            expenseSelectionModalInstance = new bootstrap.Modal(modalEl);
        }
    }
    return expenseSelectionModalInstance;
}

function openExpenseModal() {
    renderExpenseList(document.getElementById('expenseSearchInput')?.value || '');
    getExpenseModal()?.show();
}

function openQuickAddExpenseTypeFromModal() {
    const searchInput  = document.getElementById('expenseSearchInput');
    const quickModalEl = document.getElementById('quickAddExpenseTypeModal');
    if (!quickModalEl) return;

    reopenExpenseModalAfterQuickAdd = true;
    getExpenseModal()?.hide();

    const nameInput = quickModalEl.querySelector('input[name="name"]');
    if (nameInput && searchInput && searchInput.value.trim()) {
        nameInput.value = searchInput.value.trim();
    }

    bootstrap.Modal.getOrCreateInstance(quickModalEl).show();
}

function renderExpenseList(filter = '') {
    const container = document.getElementById('expenseListContainer');
    if (!container) return;
    container.innerHTML = '';

    const needle = String(filter || '').toLowerCase().trim();
    const filtered = availableExpenses.filter(exp => exp.name.toLowerCase().includes(needle));

    if (filtered.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="fas fa-search fa-2x mb-2 opacity-50"></i>
                <p class="mb-2">Jenis pengeluaran tidak ditemukan.</p>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="openQuickAddExpenseTypeFromModal()">
                    <i class="fas fa-plus me-1"></i>Tambah "${expEscapeHtml(filter)}"
                </button>
            </div>
        `;
        return;
    }

    filtered.forEach(exp => {
        const matched = selectedExpenses.find(s => s.id === exp.id || s.name.toLowerCase() === exp.name.toLowerCase());
        const isSelected = Boolean(matched);
        const rawPrice = matched && matched.price !== '' && matched.price !== null && matched.price !== undefined
            ? Number(matched.price)
            : '';
        const formattedPrice = rawPrice !== '' ? formatExpenseDots(rawPrice, false) : '';

        const row = document.createElement('div');
        row.className = 'expense-type-item';
        row.innerHTML = `
            <input type="checkbox"
                   class="expense-type-checkbox"
                   id="exp_check_${expEscapeHtml(exp.id)}"
                   ${isSelected ? 'checked' : ''}
                   onchange="toggleExpenseItem('${expEscapeHtml(exp.id)}', this)">
            <label class="expense-type-name" for="exp_check_${expEscapeHtml(exp.id)}">${expEscapeHtml(exp.name)}</label>
            <input type="text"
                   class="expense-type-price-input ${isSelected ? '' : 'hidden'}"
                   id="exp_price_${expEscapeHtml(exp.id)}"
                   placeholder="Harga (Rp)"
                   value="${expEscapeHtml(formattedPrice)}"
                   inputmode="numeric"
                   oninput="this.value = formatExpenseDots(this.value, true); updateExpenseItemPrice('${expEscapeHtml(exp.id)}', this.value)">
        `;
        container.appendChild(row);
    });
}

function toggleExpenseItem(expId, checkbox) {
    const priceInput = document.getElementById(`exp_price_${expId}`);
    const item = availableExpenses.find(e => e.id === expId);
    if (!item) return;

    if (checkbox.checked) {
        if (priceInput) {
            priceInput.classList.remove('hidden');
            priceInput.focus();
        }
        if (!selectedExpenses.some(s => s.id === expId || s.name.toLowerCase() === item.name.toLowerCase())) {
            selectedExpenses.push({ id: item.id, name: item.name, price: '' });
        }
    } else {
        if (priceInput) {
            priceInput.classList.add('hidden');
            priceInput.value = '';
        }
        selectedExpenses = selectedExpenses.filter(s => s.id !== expId && s.name.toLowerCase() !== item.name.toLowerCase());
    }
}

function updateExpenseItemPrice(expId, formattedPrice) {
    const idx = selectedExpenses.findIndex(s => s.id === expId);
    if (idx !== -1) {
        selectedExpenses[idx].price = String(formattedPrice).trim() === '' ? '' : parseExpenseDots(formattedPrice);
    }
}

function confirmExpenseSelection() {
    updateSelectedExpensesDisplay();
    getExpenseModal()?.hide();
}

function removeExpenseItem(expId) {
    selectedExpenses = selectedExpenses.filter(s => s.id !== expId);
    updateSelectedExpensesDisplay();
}

function syncExpenseExpiryFields() {
    const namesLower = selectedExpenses.map(s => String(s.name || '').toLowerCase());
    const hasStnk = namesLower.some(n => n.includes('stnk'));
    const hasKir  = namesLower.some(n => n.includes('kir'));
    const hasGps  = namesLower.some(n => n.includes('gps'));

    const toggleGroup = (groupId, inputId, active) => {
        const group = document.getElementById(groupId);
        const input = document.getElementById(inputId);
        if (!group || !input) return;
        if (active) {
            group.style.display = 'block';
            if (group.dataset.requireWhenVisible === 'true') {
                input.setAttribute('required', 'required');
            }
        } else {
            group.style.display = 'none';
            input.removeAttribute('required');
            input.classList.remove('is-invalid');
            if (group.dataset.clearOnHide !== 'false') {
                input.value = '';
            }
        }
    };

    toggleGroup('stnkExpiryGroup', 'stnkExpiryDate', hasStnk);
    toggleGroup('kirExpiryGroup', 'kirExpiryDate', hasKir);
    toggleGroup('gpsExpiryGroup', 'gpsExpiryDate', hasGps);
}

function updateSelectedExpensesDisplay() {
    const displayContainer = document.getElementById('selectedExpensesDisplay');
    const listContainer    = document.getElementById('selectedExpensesList');
    const totalDisplay     = document.getElementById('totalExpenseCostDisplay');
    const amountInput      = document.getElementById('amount');
    const hiddenInput      = document.getElementById('selected_expenses');
    const btnText          = document.getElementById('selectExpenseBtnText');

    if (!listContainer || !hiddenInput) return;

    listContainer.innerHTML = '';
    let totalCost = 0;

    if (selectedExpenses.length > 0) {
        if (displayContainer) displayContainer.style.display = 'block';
        if (btnText) btnText.textContent = `${selectedExpenses.length} Pengeluaran Dipilih`;

        selectedExpenses.forEach(exp => {
            const price = parseFloat(exp.price) || 0;
            totalCost += price;

            const itemEl = document.createElement('div');
            itemEl.className = 'selected-expense-item';
            itemEl.innerHTML = `
                <span class="selected-expense-name">${expEscapeHtml(exp.name)}</span>
                <span class="selected-expense-price">Rp ${Math.round(price).toLocaleString('id-ID')}</span>
                <button type="button" class="remove-expense-btn" onclick="removeExpenseItem('${expEscapeHtml(exp.id)}')" title="Hapus item">
                    <i class="fas fa-times"></i>
                </button>
            `;
            listContainer.appendChild(itemEl);
        });
    } else {
        if (displayContainer) displayContainer.style.display = 'none';
        if (btnText) btnText.textContent = 'Pilih Jenis Pengeluaran';
    }

    if (totalDisplay) totalDisplay.textContent = `Rp ${Math.round(totalCost).toLocaleString('id-ID')}`;
    if (amountInput) amountInput.value = totalCost;
    hiddenInput.value = selectedExpenses.length > 0
        ? JSON.stringify(selectedExpenses.map(s => ({ name: s.name, price: parseFloat(s.price) || 0 })))
        : '';

    syncExpenseExpiryFields();
}

document.addEventListener('DOMContentLoaded', function() {
    const hiddenInput = document.getElementById('selected_expenses');
    if (hiddenInput && hiddenInput.value) {
        try {
            const parsed = JSON.parse(hiddenInput.value);
            if (Array.isArray(parsed)) {
                parsed.forEach(item => {
                    const name = String(item?.name ?? '').trim();
                    if (!name) return;
                    let found = availableExpenses.find(e => e.name.toLowerCase() === name.toLowerCase());
                    if (!found) {
                        found = { id: makeExpenseSlug(name), typeId: 0, name: name };
                        availableExpenses.push(found);
                    }
                    selectedExpenses.push({
                        id: found.id,
                        name: found.name,
                        price: (item.price !== null && item.price !== undefined && item.price !== '') ? Number(item.price) : '',
                    });
                });
                availableExpenses.sort((a, b) => a.name.localeCompare(b.name));
            }
        } catch (err) {
            selectedExpenses = [];
        }
    }
    updateSelectedExpensesDisplay();

    const searchInput = document.getElementById('expenseSearchInput');
    const clearBtn    = document.getElementById('clearExpenseSearch');
    searchInput?.addEventListener('input', function(e) {
        if (clearBtn) clearBtn.style.display = this.value ? 'block' : 'none';
        renderExpenseList(e.target.value);
    });

    const quickAddModalEl = document.getElementById('quickAddExpenseTypeModal');
    quickAddModalEl?.addEventListener('hidden.bs.modal', function() {
        if (reopenExpenseModalAfterQuickAdd) {
            reopenExpenseModalAfterQuickAdd = false;
            renderExpenseList(searchInput?.value || '');
            getExpenseModal()?.show();
        }
    });

    document.getElementById('expenseSelectionModal')?.addEventListener('shown.bs.modal', function() {
        searchInput?.focus();
    });

    document.getElementById('quickAddExpenseTypeForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData  = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';

        fetch("{{ route('settings.expense-types.store') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Gagal menyimpan jenis pengeluaran.');
            }
            return data;
        })
        .then(data => {
            if (data.success && data.data) {
                const newName = data.data.name;
                let existing = availableExpenses.find(x => x.name.toLowerCase() === newName.toLowerCase());
                if (!existing) {
                    existing = {
                        id: makeExpenseSlug(newName) + '_' + data.data.id,
                        typeId: Number(data.data.id),
                        name: newName,
                    };
                    availableExpenses.push(existing);
                    availableExpenses.sort((a, b) => a.name.localeCompare(b.name));
                }
                if (!selectedExpenses.some(s => s.id === existing.id)) {
                    selectedExpenses.push({ id: existing.id, name: existing.name, price: '' });
                }
                if (searchInput) searchInput.value = '';
                if (clearBtn) clearBtn.style.display = 'none';
                bootstrap.Modal.getOrCreateInstance(quickAddModalEl)?.hide();
                this.reset();
            } else {
                alert('Error: ' + (data.message || 'Gagal menyimpan data'));
            }
        })
        .catch(err => alert(err.message || 'Gagal menghubungkan ke server'))
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Simpan';
        });
    });
});
</script>
@endpush
