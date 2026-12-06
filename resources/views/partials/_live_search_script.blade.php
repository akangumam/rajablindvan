<script>
(function () {
    const cfg = {
        formId: @json($formId),
        inputId: @json($inputId),
        clearBtnId: @json($clearBtnId ?? 'clearSearch'),
        spinnerId: @json($spinnerId ?? 'searchSpinner'),
        containerId: @json($containerId),
        baseUrl: @json($baseUrl),
        fnName: @json($fnName ?? 'clearSearchInput'),
    };

    let debounceTimer = null;
    let abortCtrl = null;

    function runSearch(term) {
        const spinner = document.getElementById(cfg.spinnerId);
        const clearBtn = document.getElementById(cfg.clearBtnId);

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
        const displayUrl = cfg.baseUrl + (displayQuery ? '?' + displayQuery : '');

        const fetchParams = new URLSearchParams(params);
        fetchParams.set('partial', '1');
        const fetchUrl = cfg.baseUrl + '?' + fetchParams.toString();

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        if (spinner) spinner.style.display = 'inline-block';

        fetch(fetchUrl, {
            signal: abortCtrl.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        })
        .then(r => {
            if (!r.ok) throw new Error('Network error');
            return r.text();
        })
        .then(html => {
            const box = document.getElementById(cfg.containerId);
            if (box && html.includes('id="' + cfg.containerId + '"')) {
                box.outerHTML = html;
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

    window[cfg.fnName] = function (inputId) {
        const input = document.getElementById(inputId || cfg.inputId);
        if (!input) return;
        if (debounceTimer) clearTimeout(debounceTimer);
        input.value = '';
        input.focus();
        runSearch('');
    };

    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById(cfg.inputId);
        const searchForm = document.getElementById(cfg.formId);

        if (searchInput) {
            if (searchInput.value.length > 0 && document.activeElement === searchInput) {
                const len = searchInput.value.length;
                searchInput.setSelectionRange(len, len);
            }

            searchInput.addEventListener('input', function () {
                const term = this.value;
                const clearBtn = document.getElementById(cfg.clearBtnId);
                if (clearBtn) {
                    clearBtn.style.display = term.length > 0 ? 'flex' : 'none';
                }
                if (debounceTimer) clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    runSearch(term);
                }, 220);
            });
        }

        if (searchForm) {
            searchForm.addEventListener('submit', function () {
                if (debounceTimer) clearTimeout(debounceTimer);
            });
        }
    });
})();
</script>
