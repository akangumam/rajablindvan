<script>
(function () {
    const activeSchedules = @json($activeSchedules ?? []);
    const form = document.querySelector('form[action*="orders"]');
    const submitBtn = document.getElementById('submitOrderBtn');
    const statusSelect = document.getElementById('status');
    const banner = document.getElementById('order-schedule-warning');
    const icon = document.getElementById('order-schedule-icon');
    const msgEl = document.getElementById('order-schedule-message');

    function escapeHtml(text) {
        return String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function evaluateScheduleConflict() {
        if (!banner || !msgEl) return false;

        const vehicleId = $('#vehicle_id').val();
        const startDate = $('#start_date').val();
        const endDate = $('#end_date').val();
        const isActiveOrder = !statusSelect || String(statusSelect.value).toLowerCase() === 'active';
        const schedules = vehicleId ? (activeSchedules[vehicleId] || []) : [];

        if (!vehicleId || schedules.length === 0) {
            banner.className = 'alert d-none mt-2 mb-3';
            if (submitBtn) submitBtn.disabled = false;
            return false;
        }

        const overlapping = (isActiveOrder && startDate && endDate && endDate >= startDate)
            ? schedules.find(s => s.start_date <= endDate && s.end_date >= startDate)
            : null;

        if (overlapping) {
            banner.className = 'alert alert-danger mt-2 mb-3';
            if (icon) icon.className = 'fas fa-exclamation-triangle mt-1';
            msgEl.innerHTML =
                '<strong>Bentrok Jadwal Order Aktif!</strong><br>' +
                'Kendaraan ini sedang memiliki order aktif <strong>#' + overlapping.id + '</strong> (' +
                escapeHtml(overlapping.customer_name) + ') pada periode <strong>' +
                escapeHtml(overlapping.start_label) + ' s/d ' + escapeHtml(overlapping.end_label) +
                '</strong>. Selesaikan order tersebut dahulu atau pilih tanggal di luar periode aktif.';
            if (submitBtn) submitBtn.disabled = true;
            return true;
        }

        const listItems = schedules.map(s =>
            '<li>Order #' + s.id + ' &mdash; ' + escapeHtml(s.customer_name) +
            ' (' + escapeHtml(s.start_label) + ' s/d ' + escapeHtml(s.end_label) + ')</li>'
        ).join('');

        banner.className = 'alert alert-warning mt-2 mb-3';
        if (icon) icon.className = 'fas fa-calendar-alt mt-1';
        msgEl.innerHTML =
            '<strong>Info Jadwal Aktif Kendaraan:</strong>' +
            '<ul class="mb-0 ps-3 mt-1">' + listItems + '</ul>';
        if (submitBtn) submitBtn.disabled = false;
        return false;
    }

    $(document).ready(function () {
        // Fix jQuery 3.6 + Select2 4.1.0-rc.0 focus bug so typing works immediately when dropdown opens
        $(document).on('select2:open', function () {
            setTimeout(function () {
                const searchField = document.querySelector('.select2-container--open .select2-search__field');
                if (searchField) {
                    searchField.focus();
                }
            }, 0);
        });

        $('#vehicle_id, #start_date, #end_date, #status').on('change input', evaluateScheduleConflict);
        evaluateScheduleConflict();

        if (form) {
            form.addEventListener('submit', function (e) {
                if (evaluateScheduleConflict()) {
                    e.preventDefault();
                    banner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (submitBtn) {
                    if (submitBtn.dataset.submitted === '1') {
                        e.preventDefault();
                        return;
                    }
                    submitBtn.dataset.submitted = '1';
                    submitBtn.disabled = true;
                }
            });
        }
    });
})();
</script>
