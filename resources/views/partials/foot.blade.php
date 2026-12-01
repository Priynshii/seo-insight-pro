<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<script>
    (function () {
        try { if (window.lucide) { lucide.createIcons(); } } catch (e) {}

        // Theme: Light / Dark / System
        function applyTheme(theme) {
            try { localStorage.setItem('theme', theme); } catch (e) {}
            var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            document.dispatchEvent(new CustomEvent('themechange'));
        }
        document.querySelectorAll('[data-theme]').forEach(function (el) {
            el.addEventListener('click', function () { applyTheme(el.dataset.theme); });
        });

        // Tooltips (modal ke andar nahi)
        try {
            document.querySelectorAll('[title]').forEach(function (el) {
                if (el.closest('.modal') || !el.getAttribute('title')) { return; }
                new bootstrap.Tooltip(el, { trigger: 'hover' });
            });
        } catch (e) {}

        // Toasts aur copy
        document.querySelectorAll('.js-toast').forEach(function (el) { new bootstrap.Toast(el, { delay: 5000 }).show(); });
        window.showCopied = function () {
            var el = document.getElementById('copy-toast');
            if (el) { bootstrap.Toast.getOrCreateInstance(el, { delay: 1800 }).show(); }
        };
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (navigator.clipboard) { navigator.clipboard.writeText(btn.dataset.copy).then(window.showCopied); }
            });
        });

        // List ke rows ka live filter (clients, websites)
        document.querySelectorAll('[data-row-filter]').forEach(function (input) {
            var table = document.getElementById(input.dataset.rowFilter);
            if (!table) { return; }
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase(), shown = 0;
                table.querySelectorAll('tbody tr[data-search]').forEach(function (row) {
                    var match = q === '' || row.dataset.search.indexOf(q) !== -1;
                    row.classList.toggle('d-none', !match);
                    if (match) { shown++; }
                });
                var none = table.querySelector('.js-nomatch');
                if (none) { none.classList.toggle('d-none', shown > 0); }
            });
        });

        // Command menu: Ctrl/Cmd + K
        var modalEl = document.getElementById('cmd');
        if (modalEl) {
            var input = document.getElementById('cmd-input');
            var items = Array.prototype.slice.call(modalEl.querySelectorAll('.cmd-item'));
            var empty = document.getElementById('cmd-empty');
            var active = 0;

            function visible() { return items.filter(function (i) { return !i.classList.contains('d-none'); }); }
            function mark() { visible().forEach(function (el, n) { el.classList.toggle('active', n === active); }); }

            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
            modalEl.addEventListener('shown.bs.modal', function () { input.value = ''; input.dispatchEvent(new Event('input')); input.focus(); });
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                items.forEach(function (i) { i.classList.toggle('d-none', q !== '' && i.dataset.label.indexOf(q) === -1); });
                empty.classList.toggle('d-none', visible().length > 0);
                active = 0; mark();
            });
            input.addEventListener('keydown', function (e) {
                var list = visible();
                if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, list.length - 1); mark(); }
                if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); mark(); }
                if (e.key === 'Enter' && list[active]) { e.preventDefault(); list[active].click(); }
            });
            var out = document.getElementById('cmd-logout');
            if (out) { out.addEventListener('click', function () { document.getElementById('logout-form').submit(); }); }
            modalEl.querySelectorAll('[data-theme]').forEach(function (el) {
                el.addEventListener('click', function () { bootstrap.Modal.getInstance(modalEl).hide(); });
            });
        }
    })();
</script>
