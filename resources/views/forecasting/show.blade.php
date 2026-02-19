@extends('layouts.app')

@section('title', 'Forecasting: ' . ($item->molecule ?? $item->name) . ' - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.forecasting.index') }}">Forecasting</a></li>
            <li class="breadcrumb-item active">{{ $item->molecule ?? $item->name }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h1><i class="bi bi-graph-up-arrow"></i> {{ $item->molecule ?? $item->name }}</h1>
            <p class="text-muted mb-0">
                <code>{{ $item->item_code }}</code> &bull; {{ $item->unit }} 
                @if($item->category) &bull; {{ $item->category }} @endif
            </p>
        </div>
        <div>
            <a href="{{ route('manager.monitor.items.show', $item->item_code ?? $item->atc_code) }}"
               class="btn btn-outline-dark"
               target="_blank"
               rel="noopener">
                <i class="bi bi-display"></i> Monitor
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- KPI Cards -->
    <div class="col-md-4">
        <div class="row g-3">
            <div class="col-6">
                <div class="card stat-card primary">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">On Hand</h6>
                        <h3 class="mb-0">{{ number_format($forecast->onHand, 0) }}</h3>
                        <small class="text-muted">{{ $item->unit }}</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card stat-card {{ $forecast->reorderNow ? 'danger' : 'success' }}">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Reorder Point</h6>
                        <h3 class="mb-0">{{ number_format($forecast->reorderPoint, 0) }}</h3>
                        <small class="text-muted">{{ $forecast->reorderNow ? 'Order Now!' : 'Stock OK' }}</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card stat-card warning">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Forecast/Month</h6>
                        <h3 class="mb-0">{{ number_format($forecast->forecastMonthly, 0) }}</h3>
                        @php $basis = $forecast->demandBasis ?? 'DERIVED'; @endphp
                        <small class="text-muted">
                            {{ $basis === 'MONTHLY_UPLOAD' ? 'monthly submitted' : 'avg (non-zero)' }}
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card stat-card {{ $forecast->monthsOfStock !== null && $forecast->monthsOfStock <= 3 ? 'danger' : 'primary' }}">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Months of Stock</h6>
                        <h3 class="mb-0">
                            @if($forecast->monthsOfStock !== null)
                                {{ number_format($forecast->monthsOfStock, 1) }}
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </h3>
                        <small class="text-muted">MOS</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Suggested Order</h6>
                        <h3 class="mb-0 text-primary">{{ number_format($forecast->suggestedOrderQty, 0) }}</h3>
                        <small class="text-muted">{{ $item->unit }}</small>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Confidence</h6>
                        <h3 class="mb-0">
                            <span class="badge 
                                @if($forecast->confidence == 'HIGH') bg-success
                                @elseif($forecast->confidence == 'MEDIUM') bg-warning text-dark
                                @else bg-secondary
                                @endif fs-6">
                                {{ $forecast->confidence }}
                            </span>
                        </h3>
                        <small class="text-muted">{{ $forecast->nonZeroMonthCount }}/12 months data</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Projected Dates -->
        <div class="card mt-3">
            <div class="card-header bg-light">
                <strong><i class="bi bi-calendar-event"></i> Projected Dates</strong>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="text-muted small">Recommended Procurement Date</label>
                    <h5 class="mb-0">
                        @if($projectedProcurementDate)
                            @if($projectedProcurementDate == now()->format('Y-m-d'))
                                <span class="text-danger">Today (Order Now!)</span>
                            @else
                                {{ \Carbon\Carbon::parse($projectedProcurementDate)->format('M d, Y') }}
                            @endif
                        @else
                            <span class="text-muted">N/A (no consumption)</span>
                        @endif
                    </h5>
                </div>
                <hr>
                <div>
                    <label class="text-muted small">Projected Stockout Date</label>
                    <h5 class="mb-0">
                        @if($projectedStockoutDate)
                            @php $stockoutDate = \Carbon\Carbon::parse($projectedStockoutDate); @endphp
                            <span class="@if($stockoutDate->isPast() || $stockoutDate->isToday()) text-danger @elseif($stockoutDate->diffInMonths(now()) <= 3) text-warning @endif">
                                {{ $stockoutDate->format('M d, Y') }}
                            </span>
                        @else
                            <span class="text-muted">N/A (no consumption)</span>
                        @endif
                    </h5>
                </div>
            </div>
        </div>

        <!-- Parameters Info -->
        <div class="card mt-3">
            <div class="card-header bg-light">
                <strong><i class="bi bi-gear"></i> Forecast Parameters</strong>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-7">Lead Time</dt>
                    <dd class="col-5">{{ $formula['lead_time_months'] }} months</dd>
                    <dt class="col-7">Observed Lead Time</dt>
                    <dd class="col-5">
                        @if(!empty($observedLeadTimeDays) && !empty($observedLeadTimeMonths))
                            {{ number_format($observedLeadTimeDays, 2) }} days ({{ $observedLeadTimeMonths }} months)
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </dd>
                    <dt class="col-7">Safety Stock</dt>
                    <dd class="col-5">{{ $formula['safety_stock_months'] }} months</dd>
                    <dt class="col-7">Target Coverage</dt>
                    <dd class="col-5">{{ $formula['target_months'] }} months</dd>
                    <dt class="col-7">Target Stock</dt>
                    <dd class="col-5">{{ number_format($forecast->targetStock, 0) }}</dd>
                </dl>
                @if(!empty($observedLeadTimeMonths))
                    <div class="text-muted small mt-2">
                        Forecast lead time is based on observed awarded procurement outcomes when available.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-light">
                <strong><i class="bi bi-bar-chart-line"></i> Consumption & Deliveries (Last 12 Months)</strong>
                @if(!empty($rangeStart) && !empty($rangeEnd))
                    <div class="text-muted small">{{ $rangeStart }} to {{ $rangeEnd }}</div>
                @endif
            </div>
            <div class="card-body">
                <canvas id="consumptionChart" height="200"></canvas>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-light">
                <strong><i class="bi bi-table"></i> Monthly Data</strong>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Month</th>
                                <th class="text-end">Consumption</th>
                                <th class="text-end">Deliveries</th>
                                <th class="text-end">Petty Cash</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthLabels as $index => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-end">{{ number_format($monthlyConsumption[$index] ?? 0, 0) }}</td>
                                    <td class="text-end">{{ number_format($monthlyDeliveries[$index] ?? 0, 0) }}</td>
                                    <td class="text-end">{{ number_format($monthlyPettyCash[$index] ?? 0, 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th>Total</th>
                                <th class="text-end">{{ number_format(array_sum($monthlyConsumption), 0) }}</th>
                                <th class="text-end">{{ number_format(array_sum($monthlyDeliveries), 0) }}</th>
                                <th class="text-end">{{ number_format(array_sum($monthlyPettyCash ?? []), 0) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $months = array_pad(array_slice((array) $monthlyConsumption, 0, 12), 12, 0.0);
    $months = array_map(fn($v) => (float) ($v ?? 0), $months);
    $nonZeroMonths = array_values(array_filter($months, fn($v) => $v > 0));
    $nonZeroCount = count($nonZeroMonths);
    $nonZeroMean = $nonZeroCount > 0 ? (array_sum($nonZeroMonths) / $nonZeroCount) : 0.0;

    $leadTimeMonths = (int) ($formula['lead_time_months'] ?? 3);
    $safetyStockMonths = (int) ($formula['safety_stock_months'] ?? 1);
    $targetMonths = (int) ($formula['target_months'] ?? 3);

    $demandLeadTime = $leadTimeMonths * $nonZeroMean;
    $safetyStock = $safetyStockMonths * $nonZeroMean;
    $reorderPoint = $demandLeadTime + $safetyStock;
    $targetStock = ($targetMonths * $nonZeroMean) + $safetyStock;
    $suggestedQty = max(0, $targetStock - (float) $forecast->onHand);
@endphp

<div class="row mt-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light">
                <strong><i class="bi bi-calculator"></i> Computation Breakdown</strong>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted small mb-1">Inputs used (Month 1..12 consumption)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    @for($i = 1; $i <= 12; $i++)
                                        <th class="text-end">M{{ $i }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach($months as $v)
                                        <td class="text-end">{{ number_format($v, 0) }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-muted small mt-2">
                        Non-zero months: <strong>{{ $nonZeroCount }}</strong> / 12
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Forecast/Month (Non-zero Mean)</div>
                    <div>
                        <code>ForecastMonthly = SUM(nonZeroMonths) / COUNT(nonZeroMonths)</code>
                    </div>
                    <div class="mt-1">
                        <code>{{ number_format(array_sum($nonZeroMonths), 2) }} / {{ $nonZeroCount > 0 ? $nonZeroCount : 0 }} = {{ number_format($nonZeroMean, 2) }}</code>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Safety Stock</div>
                    <div><code>SafetyStock = SafetyStockMonths × ForecastMonthly</code></div>
                    <div class="mt-1"><code>{{ $safetyStockMonths }} × {{ number_format($nonZeroMean, 2) }} = {{ number_format($safetyStock, 2) }}</code></div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Reorder Point (ROP)</div>
                    <div><code>ROP = (LeadTimeMonths × ForecastMonthly) + SafetyStock</code></div>
                    <div class="mt-1"><code>({{ $leadTimeMonths }} × {{ number_format($nonZeroMean, 2) }}) + {{ number_format($safetyStock, 2) }} = {{ number_format($reorderPoint, 2) }}</code></div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small mb-1">Target Stock</div>
                    <div><code>TargetStock = (TargetMonths × ForecastMonthly) + SafetyStock</code></div>
                    <div class="mt-1"><code>({{ $targetMonths }} × {{ number_format($nonZeroMean, 2) }}) + {{ number_format($safetyStock, 2) }} = {{ number_format($targetStock, 2) }}</code></div>
                </div>

                <div>
                    <div class="text-muted small mb-1">Suggested Order Quantity</div>
                    <div><code>SuggestedQty = max(0, TargetStock − OnHand)</code></div>
                    <div class="mt-1"><code>max(0, {{ number_format($targetStock, 2) }} − {{ number_format((float) $forecast->onHand, 2) }}) = {{ number_format($suggestedQty, 2) }}</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .stat-card {
        border-left: 4px solid;
    }
    .stat-card.primary { border-left-color: #0d6efd; }
    .stat-card.success { border-left-color: #198754; }
    .stat-card.warning { border-left-color: #ffc107; }
    .stat-card.danger { border-left-color: #dc3545; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('consumptionChart').getContext('2d');

    const monthKeys = @json($monthKeys ?? []);
    const procurementMarkers = @json($procurementMarkers ?? []);
    const procurementStartMarkers = @json($procurementStartMarkers ?? []);

    const procurementMarkerPlugin = {
        id: 'procurementMarkerPlugin',
        afterDatasetsDraw(chart) {
            const hasDeliveryMarkers = procurementMarkers && procurementMarkers.length > 0;
            const hasStartMarkers = procurementStartMarkers && procurementStartMarkers.length > 0;

            if ((!hasDeliveryMarkers && !hasStartMarkers) || !monthKeys || monthKeys.length === 0) {
                return;
            }

            const {ctx, chartArea, scales} = chart;
            const xScale = scales.x;

            ctx.save();

            const drawMarker = (m, color, labelPrefix, labelYOffset) => {
                const idx = monthKeys.indexOf(m.month_key);
                if (idx < 0) {
                    return;
                }

                const x = xScale.getPixelForTick(idx);

                ctx.strokeStyle = color;
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(x, chartArea.top);
                ctx.lineTo(x, chartArea.bottom);
                ctx.stroke();

                ctx.fillStyle = color;
                ctx.font = '11px sans-serif';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'top';
                ctx.fillText(`${labelPrefix}${m.date}`, x + 4, chartArea.top + 4 + labelYOffset);
            };

            if (hasDeliveryMarkers) {
                procurementMarkers.forEach((m) => drawMarker(m, 'rgba(13, 110, 253, 0.9)', 'DEL: ', 0));
            }

            if (hasStartMarkers) {
                procurementStartMarkers.forEach((m) => drawMarker(m, 'rgba(255, 193, 7, 0.95)', 'START: ', 14));
            }

            ctx.restore();
        }
    };
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($monthLabels),
            datasets: [
                {
                    label: 'Consumption',
                    data: @json($monthlyConsumption),
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Deliveries',
                    data: @json($monthlyDeliveries),
                    backgroundColor: 'rgba(25, 135, 84, 0.7)',
                    borderColor: 'rgba(25, 135, 84, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Petty Cash',
                    data: @json($monthlyPettyCash ?? []),
                    backgroundColor: 'rgba(13, 202, 240, 0.7)',
                    borderColor: 'rgba(13, 202, 240, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Expired',
                    data: @json($monthlyExpired ?? []),
                    backgroundColor: 'rgba(108, 117, 125, 0.7)',
                    borderColor: 'rgba(108, 117, 125, 1)',
                    borderWidth: 1
                },
                {
                    label: 'For Replacement',
                    data: @json($monthlyForReplacement ?? []),
                    backgroundColor: 'rgba(245, 158, 11, 0.7)',
                    borderColor: 'rgba(245, 158, 11, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Replacement Deliveries',
                    data: @json($monthlyReplacementDeliveries ?? []),
                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                    borderColor: 'rgba(139, 92, 246, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: '{{ $item->unit }}'
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            }
        },
        plugins: [procurementMarkerPlugin]
    });
});
</script>
@endpush
