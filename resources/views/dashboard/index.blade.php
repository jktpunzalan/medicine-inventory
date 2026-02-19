@extends('layouts.app')

@section('title', 'Dashboard - Medicine Inventory System')

@section('content')
{{-- ============================================================
     HEADER ROW (Z-Shape Top): Title + Controls
     ============================================================ --}}
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    {{-- TOP-LEFT: Page title + current period --}}
    <div>
        <h1 class="h2 mb-0"><i class="bi bi-speedometer2"></i> Dashboard</h1>
        <small class="text-muted">Last 30 days • {{ Carbon\Carbon::now()->format('M d, Y') }}</small>
    </div>
    
    {{-- TOP-RIGHT: Controls + system status --}}
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('manager.notifications.index') }}" class="btn btn-outline-secondary btn-sm position-relative">
            <i class="bi bi-bell"></i>
            @php $unreadCount = auth()->user()->unreadNotifications()->count(); @endphp
            @if($unreadCount > 0)
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
            @endif
        </a>
        <button type="button" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-calendar3"></i> {{ Carbon\Carbon::now()->format('F Y') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise"></i>
        </button>
    </div>
</div>

{{-- ============================================================
     ROW 1: ACTION KPIs (Reverse Pyramid Level 1)
     "What requires action now?"
     ============================================================ --}}
<div class="row g-3 mb-4">
    {{-- Critical/Out of Stock --}}
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Critical / Out" 
            :value="($stockStatus['aggregated']['critical'] + $stockStatus['aggregated']['out_of_stock'])" 
            subtitle="Urgent action"
            icon="bi-x-octagon-fill"
            variant="danger"
            :href="route('manager.items.index') . '?stock_status=critical'" />
    </div>
    
    {{-- Items Below ROP (Reorder Now) --}}
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Below ROP" 
            :value="$procurementList->count()" 
            subtitle="Need reorder"
            icon="bi-cart-dash"
            variant="danger"
            :href="route('manager.forecasting.index') . '?reorder_status=reorder'" />
    </div>
    
    {{-- Low Stock --}}
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Low Stock" 
            :value="$stockStatus['aggregated']['low']" 
            subtitle="Watch list"
            icon="bi-exclamation-triangle"
            variant="warning"
            :href="route('manager.items.index') . '?stock_status=low'" />
    </div>
    
    {{-- Data Quality Issues --}}
    @php
        $dataQualityCount = 0;
        try {
            $dqSummary = app(\App\Services\DataQuality\DataQualityRuleEngine::class)->getSummary();
            $dataQualityCount = ($dqSummary['critical'] ?? 0) + ($dqSummary['warning'] ?? 0);
        } catch (\Exception $e) {}
    @endphp
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Data Issues" 
            :value="$dataQualityCount" 
            subtitle="Review needed"
            icon="bi-shield-exclamation"
            :variant="$dataQualityCount > 0 ? 'warning' : 'success'"
            :href="route('manager.data-quality.index')" />
    </div>
    
    {{-- Optimal Stock --}}
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Optimal Stock" 
            :value="$stockStatus['aggregated']['optimal']" 
            subtitle="Good level"
            icon="bi-check-circle"
            variant="success"
            :href="route('manager.items.index') . '?stock_status=optimal'" />
    </div>
    
    {{-- Total Items --}}
    <div class="col-6 col-md-4 col-xl-2">
        <x-kpi-card 
            title="Total Items" 
            :value="$stats['total_items']" 
            subtitle="In masterlist"
            icon="bi-box-seam"
            variant="primary"
            :href="route('manager.items.index')" />
    </div>
</div>

{{-- ============================================================
     ROW 2: PRIMARY VISUAL + TOP ALERTS (Z-Shape Mid)
     ============================================================ --}}
<div class="row g-3 mb-4">
    {{-- MID-LEFT (LARGE): Primary Chart - For Procurement List --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-danger text-white py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-cart-check"></i> Items Requiring Procurement</h6>
                <a href="{{ route('manager.forecasting.index') }}?reorder_status=reorder" class="btn btn-sm btn-light py-0">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Generic Name</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">MOS</th>
                                <th class="text-end">ROP</th>
                                <th class="text-end">Suggested Qty</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($procurementList as $forecast)
                                <tr onclick="window.location='{{ route('manager.forecasting.show', $forecast->atcCode) }}'" style="cursor: pointer;">
                                    <td>
                                        <span class="text-truncate d-inline-block" style="max-width: 200px;">{{ $forecast->genericName }}</span>
                                    </td>
                                    <td class="text-end">{{ number_format($forecast->onHand, 0) }}</td>
                                    <td class="text-end">
                                        @if($forecast->monthsOfStock !== null)
                                            <span class="@if($forecast->monthsOfStock <= 1) text-danger fw-bold @elseif($forecast->monthsOfStock <= 2) text-warning @endif">
                                                {{ number_format($forecast->monthsOfStock, 1) }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-muted">{{ number_format($forecast->reorderPoint, 0) }}</td>
                                    <td class="text-end text-primary fw-bold">{{ number_format($forecast->suggestedOrderQty, 0) }}</td>
                                    <td class="text-center">
                                        @if($forecast->reorderNow)
                                            <span class="badge bg-danger">Order Now</span>
                                        @else
                                            <span class="badge bg-secondary">Watch</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-success py-4">
                                        <i class="bi bi-check-circle" style="font-size: 1.5rem;"></i>
                                        <div class="mt-2">All items adequately stocked</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    {{-- MID-RIGHT (COMPACT): Top Alerts list --}}
    <div class="col-lg-4">
        @php
            $topAlerts = collect($alerts)->take(8)->map(fn($alert) => [
                'name' => $alert,
                'severity' => str_contains(strtolower($alert), 'critical') || str_contains(strtolower($alert), 'out of stock') ? 'critical' : 'warning',
                'reason' => 'Stock level alert',
                'href' => route('manager.items.index') . '?stock_status=critical',
            ])->all();
        @endphp
        <x-alert-list 
            title="Stock Alerts" 
            :alerts="$topAlerts" 
            :maxItems="8"
            emptyMessage="No stock alerts at this time." />
    </div>
</div>

{{-- ============================================================
     ROW 3: SUPPORTING ANALYTICS (Reverse Pyramid Level 2)
     "Why is it risky / what changed?"
     ============================================================ --}}
<div class="row g-3 mb-4">
    {{-- LEFT: Monthly Consumption Snapshot --}}
    <div class="col-md-4">
        <x-snapshot-panel 
            title="Consumption Snapshot"
            icon="bi-graph-up"
            :detailsHref="route('manager.analytics.inventory-behavior.index')"
            :items="[
                ['label' => 'This Month', 'value' => number_format($monthlyData['current']), 'class' => 'text-primary'],
                ['label' => 'Previous Month', 'value' => number_format($monthlyData['previous'])],
                ['label' => 'Change', 'value' => ($monthlyData['change'] >= 0 ? '+' : '') . $monthlyData['change'] . '%', 'class' => $monthlyData['change'] >= 0 ? 'text-success' : 'text-danger'],
                ['label' => 'Fast Movers', 'value' => $fastMovers->count()],
            ]" />
    </div>
    
    {{-- CENTER: Expired Summary --}}
    <div class="col-md-4">
        @php
            $expiredItems = isset($expiredSummary) ? [
                ['label' => 'Expired (12m)', 'value' => number_format($expiredSummary['total_expired_12m'] ?? 0), 'class' => ($expiredSummary['expiry_rate_12m'] ?? 0) >= 5 ? 'text-danger' : ''],
                ['label' => 'Last Month', 'value' => number_format($expiredSummary['expired_last_month'] ?? 0)],
                ['label' => 'Expiry Rate', 'value' => ($expiredSummary['expiry_rate_12m'] ?? 0) . '%', 'class' => ($expiredSummary['expiry_rate_12m'] ?? 0) >= 5 ? 'text-danger' : ''],
            ] : [
                ['label' => 'Expired (12m)', 'value' => '0'],
                ['label' => 'Last Month', 'value' => '0'],
                ['label' => 'Expiry Rate', 'value' => '0%'],
            ];
        @endphp
        <x-snapshot-panel 
            title="Expired Stock Summary"
            icon="bi-calendar-x"
            :detailsHref="route('manager.analytics.expired-medicines.index')"
            :items="$expiredItems" />
    </div>
    
    {{-- RIGHT: Data Quality Snapshot --}}
    <div class="col-md-4">
        @php
            $dqItems = [
                ['label' => 'Critical Issues', 'value' => $dqSummary['critical'] ?? 0, 'class' => ($dqSummary['critical'] ?? 0) > 0 ? 'text-danger' : ''],
                ['label' => 'Warnings', 'value' => $dqSummary['warning'] ?? 0, 'class' => ($dqSummary['warning'] ?? 0) > 0 ? 'text-warning' : ''],
                ['label' => 'Pending Reviews', 'value' => $dqSummary['pending_review'] ?? 0],
            ];
        @endphp
        <x-snapshot-panel 
            title="Data Quality"
            icon="bi-shield-check"
            :detailsHref="route('manager.data-quality.index')"
            :items="$dqItems" />
    </div>
</div>

{{-- ============================================================
     ROW 4: OPERATIONAL TABLES (Reverse Pyramid Level 3)
     "Details and drilldowns"
     ============================================================ --}}
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light py-2">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3 active" data-bs-toggle="tab" data-bs-target="#tab-fast-movers" type="button">
                            <i class="bi bi-lightning-charge"></i> Fast Movers
                            @if($fastMovers->count() > 0)
                                <span class="badge bg-warning text-dark ms-1">{{ $fastMovers->count() }}</span>
                            @endif
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3" data-bs-toggle="tab" data-bs-target="#tab-top-consumed" type="button">
                            <i class="bi bi-list-ol"></i> Top Consumed
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3" data-bs-toggle="tab" data-bs-target="#tab-recent-activity" type="button">
                            <i class="bi bi-clock-history"></i> Recent Activity
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3" data-bs-toggle="tab" data-bs-target="#tab-spikes" type="button">
                            <i class="bi bi-graph-up-arrow"></i> Demand Spikes
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body p-0">
                <div class="tab-content">
                    {{-- Tab 1: Fast Movers --}}
                    <div class="tab-pane fade show active" id="tab-fast-movers">
                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Generic Name</th>
                                        <th class="text-end">On Hand</th>
                                        <th class="text-end">Forecast/Mo</th>
                                        <th class="text-end">MOS</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($fastMovers as $item)
                                        <tr onclick="window.location='{{ route('manager.forecasting.show', $item['forecast']->atcCode) }}'" style="cursor: pointer;">
                                            <td><small>{{ Str::limit($item['forecast']->genericName, 35) }}</small></td>
                                            <td class="text-end">{{ number_format($item['forecast']->onHand, 0) }}</td>
                                            <td class="text-end">{{ number_format($item['forecast']->forecastMonthly, 0) }}</td>
                                            <td class="text-end">
                                                @if($item['forecast']->monthsOfStock !== null)
                                                    {{ number_format($item['forecast']->monthsOfStock, 1) }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($item['mos_status'] == 'Critical')
                                                    <span class="badge bg-danger">Critical</span>
                                                @elseif($item['mos_status'] == 'Watch')
                                                    <span class="badge bg-warning text-dark">Watch</span>
                                                @else
                                                    <span class="badge bg-success">OK</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-3">No fast moving items data</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    {{-- Tab 2: Top Consumed --}}
                    <div class="tab-pane fade" id="tab-top-consumed">
                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>#</th>
                                        <th>Item Name</th>
                                        <th class="text-end">Last 30 Days</th>
                                        <th class="text-end">Previous</th>
                                        <th class="text-end">Change</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topConsumed as $index => $item)
                                        <tr style="cursor: pointer;" onclick="window.location='{{ route('manager.items.edit', $item->atc_code) }}'">
                                            <td>{{ $index + 1 }}</td>
                                            <td><small>{{ Str::limit($item->item->name ?? 'Unknown', 30) }}</small></td>
                                            <td class="text-end fw-bold">{{ number_format($item->total_consumed) }}</td>
                                            <td class="text-end text-muted">{{ number_format($item->previous_consumed ?? 0) }}</td>
                                            <td class="text-end">
                                                @php $change = $item->previous_consumed > 0 ? (($item->total_consumed - $item->previous_consumed) / $item->previous_consumed) * 100 : 0; @endphp
                                                @if($change > 0)
                                                    <span class="text-danger"><i class="bi bi-arrow-up"></i> +{{ number_format(abs($change), 1) }}%</span>
                                                @elseif($change < 0)
                                                    <span class="text-success"><i class="bi bi-arrow-down"></i> {{ number_format($change, 1) }}%</span>
                                                @else
                                                    <span class="text-muted">0%</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $latest = \App\Models\DailyInventory::where('atc_code', $item->atc_code)->latest('inventory_date')->first();
                                                    $stock = $latest ? $latest->closing_stock : ($item->item->on_hand ?? 0);
                                                @endphp
                                                @if($stock == 0)
                                                    <span class="badge bg-danger">Out</span>
                                                @elseif($stock <= ($item->item->critical_level ?? 50))
                                                    <span class="badge bg-warning text-dark">Critical</span>
                                                @else
                                                    <span class="badge bg-success">OK</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-3">No consumption data available</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    {{-- Tab 3: Recent Activity --}}
                    <div class="tab-pane fade" id="tab-recent-activity">
                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Date</th>
                                        <th>Item</th>
                                        <th>User</th>
                                        <th class="text-end">Opening</th>
                                        <th class="text-end">Issued</th>
                                        <th class="text-end">Closing</th>
                                        <th class="text-end">Variance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentInventories as $inventory)
                                        <tr>
                                            <td>{{ $inventory->inventory_date->format('M d') }}</td>
                                            <td><small>{{ Str::limit($inventory->item->name ?? '', 25) }}</small></td>
                                            <td><small>{{ $inventory->user->name ?? '' }}</small></td>
                                            <td class="text-end">{{ number_format($inventory->opening_stock) }}</td>
                                            <td class="text-end">{{ number_format($inventory->issued_quantity) }}</td>
                                            <td class="text-end">{{ number_format($inventory->closing_stock) }}</td>
                                            <td class="text-end">
                                                @if($inventory->variance > 0)
                                                    <span class="text-danger">+{{ $inventory->variance }}</span>
                                                @elseif($inventory->variance < 0)
                                                    <span class="text-warning">{{ $inventory->variance }}</span>
                                                @else
                                                    <span class="text-success">0</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted py-3">No recent activities</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    {{-- Tab 4: Demand Spikes --}}
                    <div class="tab-pane fade" id="tab-spikes">
                        <div class="p-2">
                            <form method="GET" action="{{ route('manager.dashboard') }}" class="d-flex align-items-center mb-2">
                                <label class="me-2 small text-muted">Month:</label>
                                <select name="demand_month" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                                    @for($i = 1; $i <= 12; $i++)
                                        <option value="{{ $i }}" {{ $selectedMonth == $i ? 'selected' : '' }}>Month {{ $i }}{{ $i == 12 ? ' (Recent)' : '' }}</option>
                                    @endfor
                                </select>
                            </form>
                        </div>
                        <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Generic Name</th>
                                        <th class="text-end">Consumption</th>
                                        <th class="text-end">Avg</th>
                                        <th class="text-end">Threshold</th>
                                        <th class="text-center">Spike</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($demandByMonth as $item)
                                        <tr>
                                            <td><small>{{ Str::limit($item['generic_name'], 30) }}</small></td>
                                            <td class="text-end fw-bold text-danger">{{ number_format($item['month_consumption'], 0) }}</td>
                                            <td class="text-end text-muted">{{ number_format($item['non_zero_mean'], 0) }}</td>
                                            <td class="text-end text-muted">{{ number_format($item['spike_threshold'], 0) }}</td>
                                            <td class="text-center"><span class="badge bg-danger"><i class="bi bi-graph-up-arrow"></i></span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-3">No demand spikes detected for Month {{ $selectedMonth }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    });
</script>
@endpush
