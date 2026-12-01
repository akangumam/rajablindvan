<!-- Modal Quick Add Customer -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-labelledby="quickAddCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: none; border-radius: 14px; overflow: hidden; box-shadow: 0 12px 36px rgba(0,0,0,0.18);">
            <div class="modal-header" style="background: linear-gradient(135deg, #1a73e8 0%, #1558b0 100%); color: white; border: none; padding: 16px 22px;">
                <h5 class="modal-title fw-bold mb-0" id="quickAddCustomerModalLabel" style="font-size: 16px;">
                    <i class="fas fa-user-plus me-2"></i>Tambah Customer Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAddCustomerForm">
                <div class="modal-body" style="padding: 20px 22px; background: #fafbfe;">
                    <div id="quickCustomerError" class="alert alert-danger py-2 px-3 small" style="display: none; border-radius: 8px;"></div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Perusahaan / Customer <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" id="qc_company_name" class="form-control" required placeholder="Contoh: PT Makanan Anak Sehat" style="border-radius: 8px;">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama PIC <span class="text-danger">*</span></label>
                            <input type="text" name="pic_name" id="qc_pic_name" class="form-control" required placeholder="Nama penanggung jawab" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">No. Kontak / WA <span class="text-danger">*</span></label>
                            <input type="text" name="contact_number" id="qc_contact_number" class="form-control" required placeholder="08xxxxxxxxxx" style="border-radius: 8px;">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Alamat Perusahaan <span class="text-danger">*</span></label>
                        <textarea name="company_address" id="qc_company_address" class="form-control" rows="2" required placeholder="Alamat lengkap perusahaan" style="border-radius: 8px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 14px 22px; background: white; border-top: 1px solid #eef0f5;">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal" style="border-radius: 8px;">Batal</button>
                    <button type="submit" id="btnSaveQuickCustomer" class="btn btn-primary btn-sm px-4 fw-semibold" style="border-radius: 8px;">
                        <i class="fas fa-save me-1"></i> Simpan Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
