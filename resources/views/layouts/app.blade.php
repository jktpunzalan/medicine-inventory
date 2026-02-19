<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- Custom CSS - Must load after Bootstrap -->
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ time() }}">
    
    <style>
        body {
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.75rem 1rem;
        }
        .sidebar .nav-link:hover {
            background-color: #e9ecef;
        }
        .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: white;
        }
        .sidebar .nav-link i {
            margin-right: 0.5rem;
        }
        .main-content {
            padding: 2rem;
        }

        body:not(.embed-mode) {
            overflow: hidden;
        }

        body:not(.embed-mode) .main-content {
            height: 100vh;
            overflow-y: auto;
        }
        .stat-card {
            border-left: 4px solid;
        }
        .stat-card.primary {
            border-left-color: #0d6efd;
        }
        .stat-card.success {
            border-left-color: #198754;
        }
        .stat-card.warning {
            border-left-color: #ffc107;
        }
        .stat-card.danger {
            border-left-color: #dc3545;
        }
        
        /* Fix pagination arrow sizes - force override Bootstrap defaults */
        .pagination {
            font-size: 0.875rem !important;
        }
        .pagination .page-link {
            padding: 0.375rem 0.75rem !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
        }
        .pagination .page-item:first-child .page-link,
        .pagination .page-item:last-child .page-link {
            font-size: 0.875rem !important;
        }
        /* Fix arrow symbols specifically */
        .pagination svg {
            width: 0.875rem !important;
            height: 0.875rem !important;
        }
        .pagination .page-link::before,
        .pagination .page-link::after {
            font-size: 0.875rem !important;
        }
        /* Notification dropdown - use data-bs-boundary and proper container */
        .notification-dropdown-menu {
            z-index: 99999 !important;
        }
        /* Ensure main content doesn't create stacking context issues */
        .col-md-9, .col-lg-10 {
            position: relative;
            z-index: 1;
        }
        .sidebar {
            z-index: 1000;
        }
    </style>
    
    @stack('styles')
</head>
<body class="{{ request()->boolean('embed') ? 'embed-mode' : '' }}">
    @php
        $isEmbed = request()->boolean('embed');
    @endphp
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            @auth
            @if(!$isEmbed)
            @php
                $demandAnalyticsActive = request()->routeIs('manager.reports.detailed') 
                    || request()->routeIs('manager.reports.medicine-monthly') 
                    || request()->routeIs('manager.analytics.inventory-behavior.*')
                    || request()->routeIs('manager.analytics.procurement-performance.*')
                    || request()->routeIs('manager.analytics.clinical-risk.*')
                    || request()->routeIs('manager.analytics.expired-medicines.*');

                $operationsActive = request()->routeIs('manager.dashboard')
                    || request()->routeIs('manager.items.*')
                    || request()->routeIs('manager.reports.history')
                    || request()->routeIs('manager.inventory.variance-review.*')
                    || request()->routeIs('manager.data-quality.*')
                    || request()->routeIs('manager.notifications.*');

                $analyticsActive = $demandAnalyticsActive
                    || request()->routeIs('manager.forecasting.*')
                    || request()->routeIs('manager.analytics.procurement-performance.*')
                    || request()->routeIs('manager.analytics.clinical-risk.*')
                    || request()->routeIs('manager.analytics.expired-medicines.*');

                $procurementActive = request()->routeIs('manager.procurement.*');

                $monitoringActive = request()->routeIs('manager.monitoring.watchlist.*')
                    || request()->routeIs('manager.analytics.scenarios.*');
            @endphp
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3 d-flex flex-column" style="height: 100vh;">
                    <div class="px-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="small text-muted text-uppercase mb-1" style="font-size: 0.65rem; letter-spacing: 0.5px;">{{ config('app.name') }}</div>
                                <div class="fw-semibold">{{ Auth::user()->name }}</div>
                            </div>
                            <!-- Notifications Bell -->
                            <div class="dropdown">
                                <button class="btn btn-link text-dark position-relative p-0" type="button" id="notificationDropdown" data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false">
                                    <i class="bi bi-bell fs-5"></i>
                                    @php
                                        $unreadCount = Auth::user()->unreadNotifications()->count();
                                    @endphp
                                    @if($unreadCount > 0)
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                        </span>
                                    @endif
                                </button>
                                <div class="dropdown-menu dropdown-menu-end shadow notification-dropdown-menu" style="width: 320px; max-height: 400px; overflow-y: auto;" aria-labelledby="notificationDropdown">
                                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                        <h6 class="mb-0">Notifications</h6>
                                        @if($unreadCount > 0)
                                            <form action="{{ route('manager.notifications.mark-all-read') }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-link btn-sm p-0 text-muted">Mark all read</button>
                                            </form>
                                        @endif
                                    </div>
                                    @php
                                        $recentNotifications = Auth::user()->notifications()->orderByDesc('created_at')->limit(10)->get();
                                    @endphp
                                    @forelse($recentNotifications as $notification)
                                        <a href="{{ $notification->data['link_url'] ?? '#' }}" 
                                           class="dropdown-item py-2 {{ $notification->read_at ? '' : 'bg-light' }}"
                                           onclick="event.preventDefault(); document.getElementById('mark-read-{{ $notification->id }}').submit(); window.location.href='{{ $notification->data['link_url'] ?? '#' }}';">
                                            <div class="d-flex">
                                                <span class="badge bg-{{ ($notification->data['severity'] ?? 'info') === 'critical' ? 'danger' : (($notification->data['severity'] ?? 'info') === 'warning' ? 'warning' : 'info') }} me-2" style="width: 8px; height: 8px; padding: 0; border-radius: 50%;"></span>
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold small">{{ $notification->data['title'] ?? 'Notification' }}</div>
                                                    <div class="text-muted small text-truncate" style="max-width: 250px;">{{ $notification->data['message'] ?? '' }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">{{ $notification->created_at->diffForHumans() }}</div>
                                                </div>
                                            </div>
                                        </a>
                                        <form id="mark-read-{{ $notification->id }}" action="{{ route('manager.notifications.mark-read', $notification->id) }}" method="POST" class="d-none">@csrf</form>
                                    @empty
                                        <div class="dropdown-item text-center text-muted py-4">
                                            <i class="bi bi-bell-slash fs-4 d-block mb-2"></i>
                                            No notifications
                                        </div>
                                    @endforelse
                                    <div class="border-top px-3 py-2 text-center">
                                        <a href="{{ route('manager.notifications.index') }}" class="text-decoration-none small">View all notifications</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex-grow-1 overflow-auto">
                        <div class="px-3 pt-3 pb-1">
                            <a class="text-decoration-none text-muted text-uppercase fw-semibold d-flex justify-content-between align-items-center {{ $operationsActive ? '' : 'collapsed' }}" style="font-size: 0.7rem; letter-spacing: 0.5px;" data-bs-toggle="collapse" href="#operationsMenu" role="button" aria-expanded="{{ $operationsActive ? 'true' : 'false' }}" aria-controls="operationsMenu">
                                <span>Operations</span>
                                <i class="bi bi-chevron-down small"></i>
                            </a>
                        </div>
                        <div class="collapse {{ $operationsActive ? 'show' : '' }}" id="operationsMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.dashboard') ? 'active' : '' }}" 
                                       href="{{ route('manager.dashboard') }}">
                                        <i class="bi bi-speedometer2"></i>
                                        Dashboard
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.items.*') ? 'active' : '' }}" 
                                       href="{{ route('manager.items.index') }}">
                                        <i class="bi bi-capsule"></i>
                                        Medicines (Masterlist)
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.reports.history') ? 'active' : '' }}" 
                                       href="{{ route('manager.reports.history') }}">
                                        <i class="bi bi-clock-history"></i>
                                        Inventory Records
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.inventory.variance-review.*') ? 'active' : '' }}" 
                                       href="{{ route('manager.inventory.variance-review.index') }}">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Variance Review
                                        @php
                                            $pendingReviewCount = \App\Models\DailyInventory::where('variance_status', 'pending_review')->count();
                                        @endphp
                                        @if($pendingReviewCount > 0)
                                            <span class="badge bg-warning text-dark ms-1">{{ $pendingReviewCount }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.data-quality.*') ? 'active' : '' }}" 
                                       href="{{ route('manager.data-quality.index') }}">
                                        <i class="bi bi-shield-check"></i>
                                        Data Quality
                                        @php
                                            $negativeOnHandCount = \App\Models\Item::where('on_hand', '<', 0)->where('is_active', true)->count();
                                        @endphp
                                        @if($negativeOnHandCount > 0)
                                            <span class="badge bg-danger ms-1">{{ $negativeOnHandCount }}</span>
                                        @endif
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="px-3 pt-3 pb-1">
                            <a class="text-decoration-none text-muted text-uppercase fw-semibold d-flex justify-content-between align-items-center {{ $analyticsActive ? '' : 'collapsed' }}" style="font-size: 0.7rem; letter-spacing: 0.5px;" data-bs-toggle="collapse" href="#analyticsMenu" role="button" aria-expanded="{{ $analyticsActive ? 'true' : 'false' }}" aria-controls="analyticsMenu">
                                <span>Analytics & Insights</span>
                                <i class="bi bi-chevron-down small"></i>
                            </a>
                        </div>
                        <div class="collapse {{ $analyticsActive ? 'show' : '' }}" id="analyticsMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link d-flex justify-content-between align-items-center {{ $demandAnalyticsActive ? '' : 'collapsed' }}" 
                                       data-bs-toggle="collapse" 
                                       href="#demandAnalyticsMenu" 
                                       role="button" 
                                       aria-expanded="{{ $demandAnalyticsActive ? 'true' : 'false' }}" 
                                       aria-controls="demandAnalyticsMenu">
                                        <span><i class="bi bi-bar-chart-line"></i> Demand & Inventory Analytics</span>
                                        <i class="bi bi-chevron-down small"></i>
                                    </a>
                                    <div class="collapse {{ $demandAnalyticsActive ? 'show' : '' }}" id="demandAnalyticsMenu">
                                        <ul class="nav flex-column ms-3 border-start">
                                            <li class="nav-item">
                                                <a class="nav-link py-1 {{ request()->routeIs('manager.reports.detailed') ? 'active' : '' }}" 
                                                   href="{{ route('manager.reports.detailed') }}">
                                                    <i class="bi bi-file-bar-graph"></i>
                                                    Detailed Reports
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link py-1 {{ request()->routeIs('manager.reports.medicine-monthly') ? 'active' : '' }}" 
                                                   href="{{ route('manager.reports.medicine-monthly') }}">
                                                    <i class="bi bi-calendar3"></i>
                                                    Medicine Monthly
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link py-1 {{ request()->routeIs('manager.analytics.inventory-behavior.*') ? 'active' : '' }}"
                                                   href="{{ route('manager.analytics.inventory-behavior.index') }}">
                                                    <i class="bi bi-activity"></i>
                                                    Inventory Behavior
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.forecasting.*') ? 'active' : '' }}" 
                                       href="{{ route('manager.forecasting.index') }}">
                                        <i class="bi bi-graph-up-arrow"></i>
                                        Forecasting & Learning
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.analytics.procurement-performance.*') ? 'active' : '' }}"
                                       href="{{ route('manager.analytics.procurement-performance.index') }}">
                                        <i class="bi bi-clipboard-data"></i>
                                        Procurement Analytics
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.analytics.clinical-risk.*') ? 'active' : '' }}"
                                       href="{{ route('manager.analytics.clinical-risk.index') }}">
                                        <i class="bi bi-heart-pulse"></i>
                                        Clinical Risk Intelligence
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.analytics.expired-medicines.*') ? 'active' : '' }}"
                                       href="{{ route('manager.analytics.expired-medicines.index') }}">
                                        <i class="bi bi-calendar-x"></i>
                                        Expired Medicine Analysis
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="px-3 pt-3 pb-1">
                            <a class="text-decoration-none text-muted text-uppercase fw-semibold d-flex justify-content-between align-items-center {{ $procurementActive ? '' : 'collapsed' }}" style="font-size: 0.7rem; letter-spacing: 0.5px;" data-bs-toggle="collapse" href="#procurementMenu" role="button" aria-expanded="{{ $procurementActive ? 'true' : 'false' }}" aria-controls="procurementMenu">
                                <span>Procurement</span>
                                <i class="bi bi-chevron-down small"></i>
                            </a>
                        </div>
                        <div class="collapse {{ $procurementActive ? 'show' : '' }}" id="procurementMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.procurement.index') ? 'active' : '' }}" 
                                       href="{{ route('manager.procurement.index') }}">
                                        <i class="bi bi-bag-check"></i>
                                        Procurement Workspace
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.procurement.batches') || request()->routeIs('manager.procurement.show') ? 'active' : '' }}" 
                                       href="{{ route('manager.procurement.batches') }}">
                                        <i class="bi bi-journal-text"></i>
                                        Procurement History & Outcomes
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="px-3 pt-3 pb-1">
                            <a class="text-decoration-none text-muted text-uppercase fw-semibold d-flex justify-content-between align-items-center {{ $monitoringActive ? '' : 'collapsed' }}" style="font-size: 0.7rem; letter-spacing: 0.5px;" data-bs-toggle="collapse" href="#monitoringMenu" role="button" aria-expanded="{{ $monitoringActive ? 'true' : 'false' }}" aria-controls="monitoringMenu">
                                <span>Monitoring & Planning</span>
                                <i class="bi bi-chevron-down small"></i>
                            </a>
                        </div>
                        <div class="collapse {{ $monitoringActive ? 'show' : '' }}" id="monitoringMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.monitoring.watchlist.*') ? 'active' : '' }}"
                                       href="{{ route('manager.monitoring.watchlist.index') }}">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Watchlist
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('manager.analytics.scenarios.*') ? 'active' : '' }}"
                                       href="{{ route('manager.analytics.scenarios.index') }}">
                                        <i class="bi bi-sliders"></i>
                                        Scenario Planning
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="border-top mt-2">
                        <ul class="nav flex-column">
                            <li class="nav-item">
                                <form action="{{ route('manager.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                                        <i class="bi bi-box-arrow-right"></i>
                                        Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            @endif
            @endauth
            
            <!-- Main Content -->
            <main class="{{ $isEmbed ? 'col-12' : 'col-md-9 ms-sm-auto col-lg-10' }} px-md-4 main-content">
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                
                @yield('content')
            </main>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Auto Logout on Inactivity -->
    <script>
        (function() {
            let inactivityTime = function () {
                let time;
                let warningTime;
                const TIMEOUT_DURATION = 30 * 60 * 1000; // 30 minutes
                const WARNING_DURATION = 5 * 60 * 1000;  // 5 minutes before logout
                
                // Reset timers on user activity
                window.onload = resetTimer;
                document.onmousemove = resetTimer;
                document.onkeypress = resetTimer;
                document.onscroll = resetTimer;
                document.onclick = resetTimer;

                function showWarning() {
                    const remaining = Math.floor((TIMEOUT_DURATION - WARNING_DURATION) / 60000);
                    if (confirm(`You will be logged out in ${remaining} minutes due to inactivity. Click OK to stay logged in.`)) {
                        resetTimer();
                    }
                }

                function logout() {
                    // Create and submit logout form
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route("manager.logout") }}';
                    
                    const csrfToken = document.createElement('input');
                    csrfToken.type = 'hidden';
                    csrfToken.name = '_token';
                    csrfToken.value = '{{ csrf_token() }}';
                    
                    form.appendChild(csrfToken);
                    document.body.appendChild(form);
                    form.submit();
                }

                function resetTimer() {
                    clearTimeout(time);
                    clearTimeout(warningTime);
                    warningTime = setTimeout(showWarning, WARNING_DURATION);
                    time = setTimeout(logout, TIMEOUT_DURATION);
                }
            };

            inactivityTime();
        })();
    </script>

    <script>
        // Fix notification dropdown z-index by moving to body when shown
        document.addEventListener('DOMContentLoaded', function() {
            const dropdownEl = document.getElementById('notificationDropdown');
            if (dropdownEl) {
                const dropdownMenu = dropdownEl.nextElementSibling;
                
                dropdownEl.addEventListener('show.bs.dropdown', function() {
                    // Move dropdown menu to body to escape stacking contexts
                    document.body.appendChild(dropdownMenu);
                    
                    // Position dropdown near the button
                    const rect = dropdownEl.getBoundingClientRect();
                    dropdownMenu.style.position = 'fixed';
                    dropdownMenu.style.top = (rect.bottom + 5) + 'px';
                    dropdownMenu.style.left = Math.max(10, rect.left - 200) + 'px';
                    dropdownMenu.style.zIndex = '99999';
                });
                
                dropdownEl.addEventListener('hidden.bs.dropdown', function() {
                    // Move back to original parent
                    dropdownEl.parentNode.appendChild(dropdownMenu);
                    dropdownMenu.style.position = '';
                    dropdownMenu.style.top = '';
                    dropdownMenu.style.left = '';
                });
            }
        });
    </script>
    
    @stack('scripts')
</body>
</html>
