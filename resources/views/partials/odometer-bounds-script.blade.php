@once
<script>
window.initOdometerBoundsWatcher = function (cfg) {
    const vehicleEl  = document.getElementById(cfg.vehicleInputId || 'vehicle_id');
    const dateEl     = document.getElementById(cfg.dateInputId);
    const timeEl     = cfg.timeInputId ? document.getElementById(cfg.timeInputId) : null;
    const odoEl      = document.getElementById(cfg.odometerInputId || 'odometer');
    const displayEl  = document.getElementById(cfg.displayElId || 'lastOdometerDisplay');
    const valueEl    = document.getElementById(cfg.valueElId || 'lastOdometerValue');
    const helpEl     = cfg.helpElId ? document.getElementById(cfg.helpElId) : null;
    const baseUrl    = @json(url('vehicles'));

    if (!vehicleEl || !odoEl) return null;

    let currentBounds = { min: null, min_date: null, max: null, max_date: null, latest: 0 };
    let fetchSeq = 0;

    function fmtNum(n) {
        if (n === null || n === undefined) return '';
        return Math.round(Number(n)).toLocaleString('id-ID');
    }

    function parseOdo(raw) {
        if (raw === null || raw === undefined) return NaN;
        const s = String(raw).trim();
        if (!s) return NaN;
        if (cfg.formatWithDots && typeof window.parseCurrency === 'function') {
            return window.parseCurrency(s);
        }
        return parseFloat(s.replace(/\./g, '').replace(',', '.'));
    }

    function renderBoundsLabel() {
        const { min, min_date, max, max_date, latest } = currentBounds;
        let text = '';
        if (min !== null && max !== null) {
            text = `Rentang valid: ${fmtNum(min)} – ${fmtNum(max)} KM`;
        } else if (min !== null) {
            text = `Min: ${fmtNum(min)} KM (${min_date})`;
        } else if (max !== null) {
            text = `Maks: ${fmtNum(max)} KM (${max_date})`;
        } else if (latest > 0) {
            text = `Last: ${fmtNum(latest)} KM`;
        }

        if (displayEl && valueEl) {
            if (text) {
                valueEl.textContent = text;
                displayEl.style.display = 'inline-block';
            } else {
                displayEl.style.display = 'none';
            }
        }
        if (helpEl) {
            helpEl.textContent = text;
            helpEl.classList.remove('text-danger');
        }
    }

    function validateLive() {
        const val = parseOdo(odoEl.value);
        if (isNaN(val)) {
            odoEl.classList.remove('is-invalid');
            renderBoundsLabel();
            return true;
        }
        if (currentBounds.min !== null && val < currentBounds.min) {
            odoEl.classList.add('is-invalid');
            if (helpEl) {
                helpEl.textContent = `Odometer tidak boleh lebih kecil dari ${fmtNum(currentBounds.min)} KM (${currentBounds.min_date}).`;
                helpEl.classList.add('text-danger');
            }
            return false;
        }
        if (currentBounds.max !== null && val > currentBounds.max) {
            odoEl.classList.add('is-invalid');
            if (helpEl) {
                helpEl.textContent = `Odometer tidak boleh lebih besar dari ${fmtNum(currentBounds.max)} KM (${currentBounds.max_date}).`;
                helpEl.classList.add('text-danger');
            }
            return false;
        }
        odoEl.classList.remove('is-invalid');
        renderBoundsLabel();
        return true;
    }

    async function refreshBounds() {
        const vid = vehicleEl.value;
        if (!vid) {
            currentBounds = { min: null, min_date: null, max: null, max_date: null, latest: 0 };
            renderBoundsLabel();
            return;
        }
        const dateVal = dateEl?.value || '';
        const timeVal = timeEl?.value || '';
        const seq = ++fetchSeq;
        const qs = new URLSearchParams();
        if (dateVal) qs.set('date', dateVal);
        if (timeVal) qs.set('time', timeVal);

        try {
            const res = await fetch(`${baseUrl}/${encodeURIComponent(vid)}/odometer-bounds?${qs.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            if (!res.ok || seq !== fetchSeq) return;
            const data = await res.json();
            currentBounds = {
                min: data.min !== null && data.min !== undefined ? Number(data.min) : null,
                min_date: data.min_date || null,
                max: data.max !== null && data.max !== undefined ? Number(data.max) : null,
                max_date: data.max_date || null,
                latest: Number(data.latest || 0),
            };
            odoEl.removeAttribute('min');
            validateLive();
        } catch (err) {
            // Server-side validation still enforces chronological odometer rules
        }
    }

    odoEl.removeAttribute('min');
    odoEl.addEventListener('input', validateLive);
    dateEl?.addEventListener('change', refreshBounds);
    timeEl?.addEventListener('change', refreshBounds);

    return { refresh: refreshBounds, validate: validateLive };
};
</script>
@endonce
