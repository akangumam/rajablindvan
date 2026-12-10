@php
    $initialItemsRaw     = $initialExpenseItems ?? [];
    $initialSelectedJson = old('selected_expenses');
    if ($initialSelectedJson === null && !empty($initialItemsRaw)) {
        $initialSelectedJson = json_encode(array_values($initialItemsRaw));
    }
    $initialSelectedJson = $initialSelectedJson ?? '';
    $initialAmountVal    = old('amount', $initialTotalAmount ?? 0);
@endphp

<!-- Expense Multi-Select Field (Service-style) -->
<div class="col-md-12 mb-3">
    <label class="form-label fw-semibold">
        <i class="fas fa-tags me-2 text-primary"></i>
        Jenis Pengeluaran
        <span class="text-danger">*</span>
    </label>

    <button type="button"
            class="btn btn-outline-primary w-100 py-3 d-flex align-items-center justify-content-center gap-2"
            onclick="openExpenseModal()"
            id="selectExpenseBtn">
        <i class="fas fa-plus-circle"></i>
        <span id="selectExpenseBtnText">Pilih Jenis Pengeluaran</span>
    </button>

    <input type="hidden" name="selected_expenses" id="selected_expenses" value="{{ $initialSelectedJson }}" required>
    <input type="hidden" name="amount" id="amount" value="{{ $initialAmountVal }}">

    @error('selected_expenses')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('expense_type_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('amount')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    <!-- Selected Expenses Display -->
    <div id="selectedExpensesDisplay" class="mt-3" style="display: none;">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-2"></i>Pengeluaran yang Dipilih</span>
                <button type="button" class="btn btn-sm btn-light" onclick="openExpenseModal()">
                    <i class="fas fa-edit"></i> Edit
                </button>
            </div>
            <div class="card-body">
                <div id="selectedExpensesList"></div>
                <div class="border-top pt-3 mt-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong class="fs-5">Total Biaya:</strong>
                        <strong class="fs-4 text-primary" id="totalExpenseCostDisplay">Rp 0</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
