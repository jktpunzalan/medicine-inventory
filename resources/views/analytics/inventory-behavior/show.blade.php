@extends('layouts.app')

@section('title', 'Inventory Behavior: ' . ($item->molecule ?? $item->name) . ' - Medicine Inventory System')

@section('content')
@php
    $m = $summary['metrics'] ?? [];
    $vc = $m['volatility_class'] ?? 'INSUFFICIENT_DATA';
    $vcLabel = match($vc) {
        'STABLE' => 'Stable',
        'VARIABLE' => 'Variable',
        'HIGHLY_VOLATILE' => 'Highly Volatile',
        default => 'Insufficient Data',
    };
    $vcClass = match($vc) {
        'STABLE' => 'success',
        'VARIABLE' => 'warning',
        'HIGHLY_VOLATILE' => 'danger',
        default => 'secondary',
    };

    $pettyPct = $m['petty_cash_ratio'] === null ? null : round($m['petty_cash_ratio'] * 100, 1);
    $donPct = $m['donation_utilization_ratio'] === null ? null : round($m['donation_utilization_ratio'] * 100, 1);
    $totalExpired = $m['total_expired_12m'] ?? 0;
    $expiryRate = $m['expiry_rate'] ?? 0;

    $cons = $summary['monthly_consumption'] ?? [];
    $del = $summary['monthly_deliveries_by_source'] ?? [];
    $exp = $summary['monthly_expired'] ?? [];
@endphp

<div class="mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.analytics.inventory-behavior.index') }}">Inventory Behavior</a></li>
            <li class="breadcrumb-item active">{{ $item->molecule ?? $item->name }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h2 class="mb-1">{{ $item->molecule ?? $item->name }}</h2>
            <div class="text-muted">{{ $item->unit }} @if($item->category) • {{ $item->category }} @endif</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-2">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Avg Consumption</div>
                <div class="fs-3 fw-bold">{{ number_format((float) ($m['avg_monthly_consumption'] ?? 0), 0) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Volatility</div>
                <div class="fs-4 fw-bold"><span class="badge text-bg-{{ $vcClass }}">{{ $vcLabel }}</span></div>
                <div class="text-muted">CV: {{ $m['cv'] === null ? '-' : number_format((float) $m['cv'], 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Petty Cash Dependency</div>
                <div class="fs-3 fw-bold">{{ $pettyPct === null ? '-' : ($pettyPct . '%') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Donation Utilization</div>
                <div class="fs-3 fw-bold">{{ $donPct === null ? '-' : ($donPct . '%') }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card h-100 {{ $expiryRate >= 5 ? 'border-danger' : '' }}">
            <div class="card-body">
                <div class="text-muted">Expired (12m)</div>
                <div class="fs-3 fw-bold {{ $expiryRate >= 5 ? 'text-danger' : '' }}">{{ $totalExpired > 0 ? number_format($totalExpired, 0) : '-' }}</div>
                <div class="text-muted small">Rate: {{ $expiryRate > 0 ? ($expiryRate . '%') : '-' }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="h5 mb-0">Monthly Consumption</div>
                    <div class="text-muted small">Last 12 completed months</div>
                </div>
                <canvas id="consumptionChart" height="120"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="h5 mb-0">Monthly Deliveries by Source</div>
                    <div class="text-muted small">Procurement / Petty Cash / Donation</div>
                </div>
                <canvas id="deliveryChart" height="120"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="h5 mb-0">Monthly Expired Quantities</div>
                    <div class="text-muted small">Stock lost to expiry</div>
                </div>
                <canvas id="expiredChart" height="120"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="h5">Interpretation</div>
                <div class="text-muted mb-2">Explainable signals derived from your existing inventory data.</div>

                <div class="mb-2">
                    <span class="fw-semibold">Volatility:</span>
                    <span>
                        @if($vc === 'INSUFFICIENT_DATA')
                            Insufficient non-zero months to compute CV reliably.
                        @elseif($vc === 'HIGHLY_VOLATILE')
                            This item shows high month-to-month variability (CV ≥ {{ config('inventory.volatility.variable_cv_lt') }}).
                        @elseif($vc === 'VARIABLE')
                            This item shows moderate variability ({{ config('inventory.volatility.stable_cv_lt') }} ≤ CV &lt; {{ config('inventory.volatility.variable_cv_lt') }}).
                        @else
                            This item is relatively stable (CV &lt; {{ config('inventory.volatility.stable_cv_lt') }}).
                        @endif
                    </span>
                </div>

                <div class="mb-2">
                    <span class="fw-semibold">Petty cash:</span>
                    <span>
                        @if($pettyPct === null)
                            Not computed because total consumption is zero.
                        @else
                            Petty cash deliveries represent {{ $pettyPct }}% of total consumption (proxy).
                        @endif
                    </span>
                </div>

                <div class="mb-2">
                    <span class="fw-semibold">Donations:</span>
                    <span>
                        @if($donPct === null)
                            No donations received in the last 12 months.
                        @else
                            Donation utilization is {{ $donPct }}% (approximate).
                        @endif
                    </span>
                </div>

                <div>
                    <span class="fw-semibold">Expired stock:</span>
                    <span>
                        @if($totalExpired === 0)
                            No expired stock recorded in the last 12 months.
                        @elseif($expiryRate >= 5)
                            <span class="text-danger">High expiry rate ({{ $expiryRate }}%). {{ $totalExpired }} units lost to expiry. Review storage conditions and ordering quantities.</span>
                        @else
                            {{ $totalExpired }} units expired ({{ $expiryRate }}% of outflow). Within acceptable range.
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@push('scripts')
<script>
(function(){
    const consLabels = @json($cons['labels'] ?? []);
    const consValues = @json($cons['values'] ?? []);

    const delLabels = @json($del['labels'] ?? []);
    const delSeries = @json($del['series'] ?? ['procurement'=>[], 'petty_cash'=>[], 'donation'=>[]]);

    const expLabels = @json($exp['labels'] ?? []);
    const expValues = @json($exp['values'] ?? []);

    const c1 = document.getElementById('consumptionChart');
    if (c1) {
        new Chart(c1.getContext('2d'), {
            type: 'bar',
            data: {
                labels: consLabels,
                datasets: [{
                    label: 'Consumption',
                    data: consValues,
                    backgroundColor: 'rgba(220, 53, 69, 0.75)'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    const c2 = document.getElementById('deliveryChart');
    if (c2) {
        new Chart(c2.getContext('2d'), {
            type: 'bar',
            data: {
                labels: delLabels,
                datasets: [
                    { label: 'Procurement', data: delSeries.procurement || [], backgroundColor: 'rgba(13, 110, 253, 0.75)' },
                    { label: 'Petty Cash', data: delSeries.petty_cash || [], backgroundColor: 'rgba(255, 193, 7, 0.75)' },
                    { label: 'Donation', data: delSeries.donation || [], backgroundColor: 'rgba(25, 135, 84, 0.75)' },
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { enabled: true }
                },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true }
                }
            }
        });
    }

    const c3 = document.getElementById('expiredChart');
    if (c3) {
        new Chart(c3.getContext('2d'), {
            type: 'bar',
            data: {
                labels: expLabels,
                datasets: [{
                    label: 'Expired',
                    data: expValues,
                    backgroundColor: 'rgba(108, 117, 125, 0.75)'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endpush
