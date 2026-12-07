<style>
.settings-search-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

.settings-search-box {
    position: relative;
    flex: 1 1 280px;
    max-width: 400px;
}

.settings-search-box .settings-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #71717a;
    font-size: 13px;
    pointer-events: none;
}

.settings-search-input {
    width: 100%;
    height: 38px;
    padding: 8px 34px 8px 36px;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    font-size: 13.5px;
    color: #18181b;
    background: #ffffff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.settings-search-input:focus {
    outline: none;
    border-color: #18181b;
    box-shadow: 0 0 0 2px rgba(24, 24, 27, 0.12);
}

.settings-search-clear {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 24px;
    height: 24px;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: #71717a;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
}

.settings-search-clear:hover {
    background: #f4f4f5;
    color: #18181b;
}

.settings-search-meta {
    font-size: 12.5px;
    color: #71717a;
    white-space: nowrap;
}

.settings-search-empty {
    display: none;
    margin-top: 12px;
    padding: 20px 16px;
    text-align: center;
    border: 1px dashed #d4d4d8;
    border-radius: 8px;
    background: #fafafa;
    color: #71717a;
    font-size: 13.5px;
}
</style>

<div class="settings-search-toolbar">
    <div class="settings-search-box">
        <i class="fas fa-search settings-search-icon"></i>
        <input type="text"
               id="settingsSearchInput"
               class="settings-search-input"
               placeholder="{{ $placeholder ?? 'Cari data...' }}"
               autocomplete="off">
        <button type="button"
                id="settingsSearchClear"
                class="settings-search-clear"
                title="Hapus pencarian"
                aria-label="Hapus pencarian">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div id="settingsSearchMeta" class="settings-search-meta" style="display: none;"></div>
</div>

<div id="settingsSearchEmpty" class="settings-search-empty">
    <i class="fas fa-search me-1"></i> Tidak ditemukan data yang cocok dengan kata kunci "<strong id="settingsSearchKeyword"></strong>".
</div>

<script>
(function () {
    const itemSelector = @json($itemSelector);
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('settingsSearchInput');
        const clearBtn = document.getElementById('settingsSearchClear');
        const metaEl = document.getElementById('settingsSearchMeta');
        const emptyEl = document.getElementById('settingsSearchEmpty');
        const keywordEl = document.getElementById('settingsSearchKeyword');

        if (!input) return;

        function applySettingsFilter() {
            const raw = input.value;
            const term = raw.trim().toLowerCase();
            const items = document.querySelectorAll(itemSelector);
            let visible = 0;

            items.forEach(function (el) {
                const text = (el.textContent || '').toLowerCase();
                const match = term === '' || text.includes(term);
                el.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            if (clearBtn) {
                clearBtn.style.display = raw.length > 0 ? 'inline-flex' : 'none';
            }

            if (metaEl) {
                if (term !== '' && items.length > 0) {
                    metaEl.textContent = 'Menampilkan ' + visible + ' dari ' + items.length + ' data';
                    metaEl.style.display = 'block';
                } else {
                    metaEl.style.display = 'none';
                }
            }

            if (emptyEl && keywordEl) {
                if (term !== '' && items.length > 0 && visible === 0) {
                    keywordEl.textContent = raw.trim();
                    emptyEl.style.display = 'block';
                } else {
                    emptyEl.style.display = 'none';
                }
            }
        }

        input.addEventListener('input', applySettingsFilter);

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                applySettingsFilter();
                input.focus();
            });
        }
    });
})();
</script>
