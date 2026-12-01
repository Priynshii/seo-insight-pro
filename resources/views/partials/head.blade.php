<script>
    // Page dikhne se pehle theme lagao, taaki screen flash na ho
    (function () {
        var theme = 'system';
        try { theme = localStorage.getItem('theme') || 'system'; } catch (e) {}
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    :root, [data-bs-theme="light"] {
        --brand: #0d9488; --brand-dark: #0f766e; --brand-soft: rgba(13, 148, 136, .12); --accent: #6366f1;
        --bs-primary: #0d9488; --bs-primary-rgb: 13, 148, 136;
        --bs-link-color: #0f766e; --bs-link-color-rgb: 15, 118, 110; --bs-link-hover-color: #115e59; --bs-link-hover-color-rgb: 17, 94, 89;
        --bs-body-font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        --bs-tertiary-bg: #f3f6fb; --surface: #ffffff; --bs-body-bg-rgb: 255, 255, 255;
        --bs-focus-ring-color: rgba(13, 148, 136, .25);
    }
    [data-bs-theme="dark"] {
        --brand: #14b8a6; --brand-dark: #2dd4bf; --brand-soft: rgba(20, 184, 166, .16); --accent: #818cf8;
        --bs-primary: #14b8a6; --bs-primary-rgb: 20, 184, 166;
        --bs-link-color: #5eead4; --bs-link-color-rgb: 94, 234, 212; --bs-link-hover-color: #99f6e4; --bs-link-hover-color-rgb: 153, 246, 228;
        --bs-body-bg: #0b1220; --bs-body-bg-rgb: 11, 18, 32; --bs-tertiary-bg: #0b1220; --surface: #111a2e;
        --bs-body-color: #e2e8f0; --bs-border-color: #1e293b; --bs-border-color-translucent: rgba(148, 163, 184, .16);
        --bs-secondary-color: rgba(203, 213, 225, .72);
        --bs-focus-ring-color: rgba(20, 184, 166, .3);
    }
    body { background: var(--bs-tertiary-bg); font-feature-settings: 'cv11', 'ss01'; }
    h1, h2, h3, h4, h5, h6 { letter-spacing: -.01em; }

    .btn-primary { --bs-btn-bg: var(--brand); --bs-btn-border-color: var(--brand); --bs-btn-color: #fff; --bs-btn-hover-bg: var(--brand-dark); --bs-btn-hover-border-color: var(--brand-dark); --bs-btn-hover-color: #fff; --bs-btn-active-bg: var(--brand-dark); --bs-btn-active-border-color: var(--brand-dark); --bs-btn-disabled-bg: var(--brand); --bs-btn-disabled-border-color: var(--brand); }
    [data-bs-theme="dark"] .btn-primary { --bs-btn-color: #04201d; --bs-btn-hover-color: #04201d; --bs-btn-active-color: #04201d; --bs-btn-disabled-color: #04201d; }
    .btn-outline-primary { --bs-btn-color: var(--brand-dark); --bs-btn-border-color: var(--brand); --bs-btn-hover-bg: var(--brand); --bs-btn-hover-border-color: var(--brand); --bs-btn-hover-color: #fff; --bs-btn-active-bg: var(--brand); --bs-btn-active-border-color: var(--brand); --bs-btn-active-color: #fff; }
    [data-bs-theme="dark"] .btn-outline-primary { --bs-btn-hover-color: #04201d; --bs-btn-active-color: #04201d; }
    .btn { transition: transform .08s ease, box-shadow .15s ease, background-color .15s ease; font-weight: 500; }
    .btn:active:not(:disabled) { transform: scale(.97); }
    .form-control:focus, .form-select:focus { border-color: var(--brand); box-shadow: 0 0 0 .2rem var(--brand-soft); }
    .form-check-input:checked { background-color: var(--brand); border-color: var(--brand); }
    .nav-pills { --bs-nav-pills-link-active-bg: var(--brand); --bs-nav-pills-link-active-color: #fff; }
    [data-bs-theme="dark"] .nav-pills { --bs-nav-pills-link-active-color: #04201d; }

    .card { --bs-card-bg: var(--surface); border-color: var(--bs-border-color-translucent); border-radius: .85rem; }
    .panel { border: 1px solid var(--bs-border-color-translucent); border-radius: .85rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 4px 14px rgba(15, 23, 42, .04); background: var(--surface); }
    [data-bs-theme="dark"] .panel { box-shadow: none; }
    .table { --bs-table-bg: transparent; }
    .table > thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color); font-weight: 600; border-bottom-width: 1px; }
    .dropdown-menu { border-radius: .7rem; border-color: var(--bs-border-color-translucent); box-shadow: 0 10px 30px rgba(15, 23, 42, .12); }
    .modal-content { border-radius: 1rem; }

    .kpi { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; }
    .kpi-icon { width: 2.25rem; height: 2.25rem; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center; background: var(--brand-soft); color: var(--brand); }
    .chart-box { position: relative; height: 320px; }
    .spark-box { position: relative; height: 38px; margin-top: .35rem; }
    .brand-mark { width: 2rem; height: 2rem; border-radius: .6rem; background: linear-gradient(135deg, #14b8a6, #6366f1); color: #fff; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .avatar { width: 2.1rem; height: 2.1rem; border-radius: 50%; background: var(--brand-soft); color: var(--brand); font-weight: 600; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .demo-badge { font-size: .7rem; letter-spacing: .03em; }
    [data-lucide] { width: 1.1em; height: 1.1em; vertical-align: -.15em; }

    .app-shell { display: flex; min-height: 100vh; }
    .sidebar { width: 252px; flex: 0 0 252px; background: #0f172a; color: #cbd5e1; position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; padding: 1.1rem .9rem; }
    .sidebar .brand { color: #fff; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: .6rem; padding: .25rem .5rem 1.1rem; }
    .side-label { font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; color: #64748b; padding: .9rem .75rem .35rem; }
    .side-link { display: flex; align-items: center; gap: .65rem; padding: .55rem .75rem; border-radius: .6rem; color: #cbd5e1; text-decoration: none; font-size: .92rem; margin-bottom: 2px; transition: background-color .15s ease, color .15s ease; }
    .side-link:hover { background: rgba(255, 255, 255, .07); color: #fff; }
    .side-link.active { background: rgba(20, 184, 166, .18); color: #5eead4; }
    .side-foot { margin-top: auto; font-size: .8rem; color: #94a3b8; padding: .75rem; border-top: 1px solid rgba(255, 255, 255, .08); }
    .app-main { flex: 1 1 auto; min-width: 0; }
    .topbar { position: sticky; top: 0; z-index: 1020; background: rgba(var(--bs-body-bg-rgb), .88); backdrop-filter: blur(8px); border-bottom: 1px solid var(--bs-border-color-translucent); }
    .sidebar-offcanvas { background: #0f172a; color: #cbd5e1; width: 270px; }

    .cmd-item { cursor: pointer; border-radius: .55rem; }
    .cmd-item.active, .cmd-item:hover { background: var(--brand-soft); }
    th[data-sort] { cursor: pointer; user-select: none; white-space: nowrap; }
    th[data-sort]:hover { color: var(--brand); }
    th[data-sort] .sort-mark { opacity: .35; font-size: .75em; }
    th[data-sort].sorted .sort-mark { opacity: 1; color: var(--brand); }

    .hero { background: radial-gradient(900px 400px at 85% -10%, rgba(99, 102, 241, .35), transparent 60%), radial-gradient(700px 380px at 0% 0%, rgba(20, 184, 166, .30), transparent 60%), #0b1220; color: #e2e8f0; }
    .hero .lead { color: #94a3b8; }
    .hero .text-secondary { color: #94a3b8 !important; }
    .hero .card .text-secondary { color: var(--bs-secondary-color) !important; }
    .feature-icon { width: 2.6rem; height: 2.6rem; border-radius: .75rem; background: var(--brand-soft); color: var(--brand); display: inline-flex; align-items: center; justify-content: center; }
    .step-no { width: 2rem; height: 2rem; border-radius: 50%; background: var(--brand); color: #fff; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; }
    .preview { background: #111a2e; border: 1px solid rgba(148, 163, 184, .2); border-radius: 1rem; padding: 1rem; box-shadow: 0 20px 60px rgba(0, 0, 0, .35); }

    .fade-up { animation: fadeUp .35s ease both; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .fade-up { animation: none; } .btn, .side-link { transition: none; } }
</style>
