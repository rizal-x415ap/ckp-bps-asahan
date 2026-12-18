<script>
    (function () {
        if (window.__ckpAntiDoubleSubmitBound) return;
        window.__ckpAntiDoubleSubmitBound = true;
        const SPINNER_HTML = '<svg class="animate-spin inline-block w-3.5 h-3.5 mr-1.5 -mt-0.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>Memproses...';

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            if (form.dataset.allowResubmit === 'true') return;

            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return;

            if (form.dataset.submitting === '1') {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }

            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                return;
            }

            form.dataset.submitting = '1';
            const submitter = e.submitter || null;

            setTimeout(function () {
                const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])');
                buttons.forEach(function (btn) {
                    btn.dataset.wasDisabled = btn.disabled ? '1' : '0';
                    btn.disabled = true;
                    btn.classList.add('opacity-60', 'cursor-not-allowed');
                });

                if (submitter && !submitter.dataset.noLoadingText) {
                    if (submitter.tagName === 'BUTTON') {
                        submitter.dataset.origHtml = submitter.innerHTML;
                        submitter.innerHTML = SPINNER_HTML;
                    } else if (submitter.tagName === 'INPUT') {
                        submitter.dataset.origVal = submitter.value;
                        submitter.value = 'Memproses...';
                    }
                }
            }, 0);
        }, true);

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
                delete form.dataset.submitting;
                const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])');
                buttons.forEach(function (btn) {
                    if (btn.dataset.wasDisabled !== '1') {
                        btn.disabled = false;
                    }
                    delete btn.dataset.wasDisabled;
                    btn.classList.remove('opacity-60', 'cursor-not-allowed');
                    if (btn.dataset.origHtml !== undefined) {
                        btn.innerHTML = btn.dataset.origHtml;
                        delete btn.dataset.origHtml;
                    }
                    if (btn.dataset.origVal !== undefined) {
                        btn.value = btn.dataset.origVal;
                        delete btn.dataset.origVal;
                    }
                });
            });
        });
    })();
</script>
