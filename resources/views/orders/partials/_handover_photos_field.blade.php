<!-- Foto-foto Kendaraan (Record Serah Terima) -->
<div class="mt-4 pt-3 border-top">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-1 text-dark" style="font-size: 15px;">
                <i class="fas fa-camera text-primary me-2"></i>Foto-foto Kendaraan (Record Serah Terima)
            </h6>
            <small class="text-muted">Tambahkan daftar foto kondisi kendaraan saat serah terima (Depan, Samping, Interior, Odometer, dll).</small>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btnPickHandoverPhotos" style="border-radius: 8px;">
            <i class="fas fa-plus-circle me-1"></i> Tambah Foto
        </button>
    </div>

    @if(isset($existingPhotos) && $existingPhotos->count() > 0)
    <div class="mb-3">
        <label class="form-label small fw-semibold text-muted text-uppercase mb-2">Foto Tersimpan ({{ $existingPhotos->count() }})</label>
        <div class="row g-3" id="existingHandoverPhotosGrid">
            @foreach($existingPhotos as $photo)
            <div class="col-md-4 col-sm-6" id="existingPhotoCard_{{ $photo->id }}">
                <div class="handover-photo-card">
                    <div class="handover-photo-thumb-wrap">
                        <a href="{{ $photo->url }}" target="_blank" title="Lihat foto ukuran penuh">
                            <img src="{{ $photo->url }}" alt="{{ $photo->caption ?? $photo->original_name ?? 'Foto Serah Terima' }}" class="handover-photo-thumb">
                        </a>
                        <label class="handover-delete-toggle" title="Tandai untuk dihapus saat disimpan">
                            <input type="checkbox" name="delete_photo_ids[]" value="{{ $photo->id }}" class="d-none existing-photo-delete-cb" data-card-id="existingPhotoCard_{{ $photo->id }}">
                            <span class="badge bg-danger"><i class="fas fa-trash-alt me-1"></i>Hapus</span>
                        </label>
                    </div>
                    <div class="p-2">
                        <input type="text"
                               name="existing_captions[{{ $photo->id }}]"
                               value="{{ $photo->caption }}"
                               class="form-control form-control-sm"
                               placeholder="Keterangan foto (opsional)..."
                               style="border-radius: 6px; font-size: 12px;">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted text-truncate" style="max-width: 150px; font-size: 11px;">{{ $photo->original_name ?? 'Foto' }}</small>
                            <span class="delete-status-label text-danger fw-semibold" style="display: none; font-size: 11px;">Akan dihapus</span>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Hidden cumulative file input -->
    <input type="file"
           id="handover_photos_input"
           name="handover_photos[]"
           accept="image/jpeg,image/png,image/jpg,image/webp"
           multiple
           class="d-none">

    <!-- Dropzone -->
    <div id="handoverDropzone" class="handover-dropzone">
        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2" style="opacity: 0.75;"></i>
        <div class="fw-semibold text-dark" style="font-size: 13.5px;">Klik atau seret foto kendaraan ke sini</div>
        <div class="text-muted" style="font-size: 12px;">Bisa pilih lebih dari 1 foto (JPG, PNG, WEBP — Maks. 5MB/foto)</div>
    </div>

    @error('handover_photos.*')
        <div class="text-danger small mt-2"><i class="fas fa-exclamation-circle me-1"></i>{{ $message }}</div>
    @enderror

    <!-- Preview List of New Queued Photos -->
    <div id="handoverPhotoPreviewList" class="row g-3 mt-1" style="display: none;"></div>
</div>

<style>
.btn-quick-add-customer {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    font-size: 12.5px;
    font-weight: 600;
    color: #1a73e8;
    background: #eef4ff;
    border: 1px solid #d2e3fc;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-quick-add-customer:hover {
    background: #1a73e8;
    color: #ffffff;
    border-color: #1a73e8;
}

.handover-dropzone {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 22px 16px;
    text-align: center;
    background: #f8fafc;
    cursor: pointer;
    transition: all 0.2s ease;
}

.handover-dropzone:hover,
.handover-dropzone.dragover {
    border-color: #1a73e8;
    background: #f0f6ff;
}

.handover-photo-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    transition: all 0.2s ease;
}

.handover-photo-card.marked-delete {
    opacity: 0.5;
    border-color: #ef4444;
    background: #fef2f2;
}

.handover-photo-thumb-wrap {
    position: relative;
    height: 150px;
    background: #f1f5f9;
    overflow: hidden;
}

.handover-photo-thumb {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.handover-remove-btn,
.handover-delete-toggle {
    position: absolute;
    top: 8px;
    right: 8px;
    cursor: pointer;
    z-index: 2;
}

.handover-remove-btn {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: none;
    background: rgba(220, 38, 38, 0.9);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    transition: transform 0.15s ease;
}

.handover-remove-btn:hover {
    transform: scale(1.1);
    background: #b91c1c;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Handover Multi-Photo Upload Queue
    const fileInput    = document.getElementById('handover_photos_input');
    const dropzone     = document.getElementById('handoverDropzone');
    const pickBtn      = document.getElementById('btnPickHandoverPhotos');
    const previewList  = document.getElementById('handoverPhotoPreviewList');

    let queuedFiles = []; // [{ file, caption, dataUrl }]

    function syncInputFiles() {
        if (!fileInput) return;
        const dt = new DataTransfer();
        queuedFiles.forEach(item => dt.items.add(item.file));
        fileInput.files = dt.files;
    }

    function renderQueuedPreviews() {
        if (!previewList) return;
        previewList.innerHTML = '';

        if (queuedFiles.length === 0) {
            previewList.style.display = 'none';
            return;
        }

        previewList.style.display = 'flex';

        queuedFiles.forEach((item, idx) => {
            const col = document.createElement('div');
            col.className = 'col-md-4 col-sm-6';

            const sizeKB = Math.round(item.file.size / 1024);
            const sizeLabel = sizeKB >= 1024 ? (sizeKB / 1024).toFixed(1) + ' MB' : sizeKB + ' KB';

            col.innerHTML = `
                <div class="handover-photo-card">
                    <div class="handover-photo-thumb-wrap">
                        <img src="${item.dataUrl}" alt="${item.file.name}" class="handover-photo-thumb">
                        <button type="button" class="handover-remove-btn" data-idx="${idx}" title="Hapus foto ini">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="p-2">
                        <input type="text"
                               name="photo_captions[]"
                               value="${(item.caption || '').replace(/"/g, '&quot;')}"
                               class="form-control form-control-sm queued-caption-input"
                               data-idx="${idx}"
                               placeholder="Keterangan (misal: Tampak Depan, KM)..."
                               style="border-radius: 6px; font-size: 12px;">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted text-truncate" style="max-width: 150px; font-size: 11px;">${item.file.name}</small>
                            <small class="text-muted" style="font-size: 11px;">${sizeLabel}</small>
                        </div>
                    </div>
                </div>
            `;
            previewList.appendChild(col);
        });

        previewList.querySelectorAll('.handover-remove-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const idx = parseInt(this.getAttribute('data-idx'), 10);
                queuedFiles.splice(idx, 1);
                syncInputFiles();
                renderQueuedPreviews();
            });
        });

        previewList.querySelectorAll('.queued-caption-input').forEach(inp => {
            inp.addEventListener('input', function() {
                const idx = parseInt(this.getAttribute('data-idx'), 10);
                if (queuedFiles[idx]) {
                    queuedFiles[idx].caption = this.value;
                }
            });
        });
    }

    function addFilesToQueue(files) {
        Array.from(files).forEach(file => {
            if (!file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                queuedFiles.push({
                    file: file,
                    caption: '',
                    dataUrl: e.target.result
                });
                syncInputFiles();
                renderQueuedPreviews();
            };
            reader.readAsDataURL(file);
        });
    }

    if (pickBtn && fileInput) {
        pickBtn.addEventListener('click', () => fileInput.click());
    }
    if (dropzone && fileInput) {
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                addFilesToQueue(e.dataTransfer.files);
            }
        });
    }
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                addFilesToQueue(this.files);
            }
        });
    }

    // 2. Existing photo delete toggle (on Edit page)
    document.querySelectorAll('.existing-photo-delete-cb').forEach(cb => {
        cb.addEventListener('change', function() {
            const cardWrap = document.getElementById(this.getAttribute('data-card-id'));
            if (!cardWrap) return;
            const card = cardWrap.querySelector('.handover-photo-card');
            const label = cardWrap.querySelector('.delete-status-label');
            if (this.checked) {
                card?.classList.add('marked-delete');
                if (label) label.style.display = 'inline';
            } else {
                card?.classList.remove('marked-delete');
                if (label) label.style.display = 'none';
            }
        });
    });

    // 3. Quick Add Customer Modal AJAX
    const quickCustomerForm = document.getElementById('quickAddCustomerForm');
    if (quickCustomerForm) {
        quickCustomerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const errBox  = document.getElementById('quickCustomerError');
            const saveBtn = document.getElementById('btnSaveQuickCustomer');
            errBox.style.display = 'none';
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Menyimpan...';

            const formData = new FormData(quickCustomerForm);

            fetch('{{ route("customers.store") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(async res => {
                const json = await res.json();
                if (!res.ok) {
                    const msg = json.errors
                        ? Object.values(json.errors).flat().join('<br>')
                        : (json.message || 'Gagal menambahkan customer.');
                    throw new Error(msg);
                }
                return json;
            })
            .then(res => {
                if (res.success && res.data) {
                    const customerSelect = document.getElementById('customer_id');
                    const opt = new Option(res.data.name, res.data.id, true, true);
                    customerSelect.add(opt);
                    if (window.jQuery && jQuery(customerSelect).data('select2')) {
                        jQuery(customerSelect).val(res.data.id).trigger('change');
                    } else {
                        customerSelect.value = res.data.id;
                    }
                    quickCustomerForm.reset();
                    const modalEl = document.getElementById('quickAddCustomerModal');
                    const modalInst = bootstrap.Modal.getInstance(modalEl);
                    if (modalInst) modalInst.hide();
                }
            })
            .catch(err => {
                errBox.innerHTML = err.message;
                errBox.style.display = 'block';
            })
            .finally(() => {
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<i class="fas fa-save me-1"></i> Simpan Customer';
            });
        });
    }
});
</script>
