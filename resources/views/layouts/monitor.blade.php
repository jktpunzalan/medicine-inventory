<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pharmacy Monitor')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        /* Base kiosk theme - dark, high contrast */
        body { background: #0b1220; color: #e7eefc; font-family: system-ui, -apple-system, sans-serif; }
        .monitor-header { background: #0f1b33; border-bottom: 1px solid rgba(255,255,255,0.08); }
        
        /* Stat cards - base */
        .stat { background: #0f1b33; border: 1px solid rgba(255,255,255,0.08); }
        .stat .label { color: rgba(231,238,252,0.75); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat .value { font-size: 1.8rem; font-weight: 700; }
        
        /* Large KPI cards for kiosk glanceability */
        .stat-kpi { background: linear-gradient(145deg, #0f1b33 0%, #1a2744 100%); }
        .stat-kpi .value-xl { font-size: 2.5rem; font-weight: 800; line-height: 1.1; color: #fff; }
        .stat-kpi .value-lg { font-size: 1.6rem; font-weight: 700; line-height: 1.2; color: #fff; }
        .stat-kpi .label { font-size: 0.75rem; margin-bottom: 0.25rem; }
        
        /* Danger state for KPI cards */
        .stat-danger { border-color: rgba(220, 53, 69, 0.5) !important; background: linear-gradient(145deg, #2d1a1f 0%, #3d252a 100%) !important; }
        .stat-danger .value-lg, .stat-danger .value-xl { color: #ff6b7a !important; }
        .stat-danger .muted { color: #ff6b7a !important; }
        
        /* Action badges - larger for visibility */
        .badge-action { font-size: 1.1rem; padding: 0.5rem 0.75rem; font-weight: 600; }
        
        /* Tables - dark theme */
        .table-darkish { background: #0f1b33; border: 1px solid rgba(255,255,255,0.08); }
        .table-darkish th, .table-darkish td { color: #e7eefc; }
        .table-darkish .table { --bs-table-bg: transparent; --bs-table-color: #e7eefc; --bs-table-border-color: rgba(255,255,255,0.1); }
        .table-darkish .table thead th { background: rgba(255,255,255,0.05); color: rgba(231,238,252,0.85); border-bottom-color: rgba(255,255,255,0.15); font-size: 0.75rem; text-transform: uppercase; }
        .table-darkish .table tbody td { color: #e7eefc; border-bottom-color: rgba(255,255,255,0.08); }
        
        /* Muted text */
        .muted { color: rgba(231,238,252,0.7); }
        
        /* Chart wrapper */
        .chart-wrap { background: #0f1b33; border: 1px solid rgba(255,255,255,0.08); padding: 16px; border-radius: 10px; }
        
        /* Links */
        a { color: #8ab4ff; }
        
        /* Severity colors */
        .text-critical { color: #ff6b7a; }
        .text-warning-kiosk { color: #ffc107; }
        .text-ok { color: #4ade80; }
        
        /* Panel headers */
        .h6 { color: rgba(231,238,252,0.9); font-weight: 600; }
        
        /* Border helpers */
        .border-secondary { border-color: rgba(255,255,255,0.1) !important; }
        
        /* Fullscreen mode enhancements */
        :fullscreen body { padding: 1rem; }
        :fullscreen .stat-kpi .value-xl { font-size: 3.5rem; }
        :fullscreen .stat-kpi .value-lg { font-size: 2.2rem; }
        :fullscreen .stat .value { font-size: 2.2rem; }
        :fullscreen .h4 { font-size: 1.75rem; }
        :fullscreen .chart-wrap { padding: 24px; }
        
        /* Responsive adjustments for large screens */
        @media (min-width: 1600px) {
            .stat-kpi .value-xl { font-size: 3rem; }
            .stat-kpi .value-lg { font-size: 2rem; }
            .stat .label { font-size: 0.9rem; }
        }
    </style>
    @stack('head')
</head>
<body>
    <div class="monitor-header px-4 py-3 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            @yield('header_switcher')
            <div>
                <div class="h4 mb-0">@yield('header_title', 'Pharmacy Monitor')</div>
                <div class="muted">@yield('header_subtitle')</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @yield('header_right')
            <button class="btn btn-outline-light btn-sm" type="button" id="fullscreenBtn">Full screen</button>
        </div>
    </div>

    <main class="container-fluid px-4 py-3">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function () {
            const btn = document.getElementById('fullscreenBtn');
            if (!btn) return;

            function updateLabel() {
                btn.textContent = document.fullscreenElement ? 'Exit full screen' : 'Full screen';
            }

            async function toggle() {
                try {
                    if (document.fullscreenElement) {
                        await document.exitFullscreen();
                    } else {
                        await document.documentElement.requestFullscreen();
                    }
                } catch (e) {
                    // ignore
                } finally {
                    updateLabel();
                }
            }

            btn.addEventListener('click', toggle);
            document.addEventListener('fullscreenchange', updateLabel);
            updateLabel();
        })();
    </script>
    @stack('scripts')
</body>
</html>
