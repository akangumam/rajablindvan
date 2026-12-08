
    <!-- Currency Formatting Script -->
    <script>
        // Helper functions
        window.formatCurrency = function(value, isInput = false) {
            if (!value && value !== 0) return '';
            let str = value.toString();

            if (!isInput) {
                // Initial load: logic to convert SQL float to ID format.
                // Skip if string is already formatted with Indonesian thousands dots (e.g. "137.600" or "1.250.000").
                if (typeof value === 'string' && /^\d{1,3}(\.\d{3})+$/.test(str.trim())) {
                    str = str.trim().replace(/\./g, '');
                } else if (str.indexOf('.') !== -1 && str.indexOf(',') === -1) {
                    // Standard SQL float (dot decimal, no comma) -> convert dot to comma
                    str = str.replace('.', ',');
                }
            } else {
                // Input event: User is typing.
                // Dots are thousands separators. Remove them.
                str = str.replace(/\./g, '');
            }

            // Split integer and decimal parts
            let parts = str.split(',');
            let integerPart = parts[0].replace(/\D/g, ''); // Keep only digits
            let decimalPart = parts.length > 1 ? ',' + parts[1].replace(/\D/g, '') : '';

            // Format integer part with thousands separator (dot)
            if (integerPart) {
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }

            return integerPart + decimalPart;
        };

        window.parseCurrency = function(value) {
            if (!value) return 0;
            // Remove dots (thousands), replace comma with dot (decimal)
            let clean = value.toString().replace(/\./g, '').replace(',', '.');
            return parseFloat(clean) || 0;
        };

        window.setCurrencyInputValue = function(input, value) {
            if (!input) return;
            input.value = typeof window.formatCurrency === 'function' ? window.formatCurrency(value, false) : value;
            input.dataset.currencyFormatted = 'true';
        };

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize formatting for all currency inputs
            const currencyInputs = document.querySelectorAll('.currency-input');

            currencyInputs.forEach(input => {
                // Initial format (skip if already formatted programmatically before this listener)
                if (input.value && input.dataset.currencyFormatted !== 'true') {
                    input.value = formatCurrency(input.value, false);
                    input.dataset.currencyFormatted = 'true';
                }

                // Input listener
                input.addEventListener('input', function(e) {
                    let cursorPosition = this.selectionStart;
                    let oldLen = this.value.length;

                    let originalVal = this.value;
                    // Pass true to indicate this is user input
                    let formatted = formatCurrency(originalVal, true);
                    this.dataset.currencyFormatted = 'true';

                    if (originalVal !== formatted) {
                        this.value = formatted;

                        // Attempt to preserve cursor position logic (basic)
                        let newLen = formatted.length;
                        let newPos = cursorPosition + (newLen - oldLen);
                        if (newPos < 0) newPos = 0;
                        this.setSelectionRange(newPos, newPos);
                    }
                });
            });

            // Clean up on form submit
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (e.defaultPrevented) {
                        return;
                    }
                    const inputs = this.querySelectorAll('.currency-input');
                    inputs.forEach(input => {
                        if (input.value === undefined || input.value === null || input.value.toString().trim() === '') {
                            return;
                        }
                        input.value = parseCurrency(input.value);
                    });
                });
            });
        });
    </script>
