@extends('layouts.app')

@section('title', 'Procurement Performance: ' . ($item->molecule ?? $item->name) . ' - Medicine Inventory System')

@section('content')
<div class="mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.analytics.procurement-performance.index') }}">Procurement Performance</a></li>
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
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Award Rate</div>
                <div class="fs-3 fw-bold text-success">
                    {{ $outcomeStats['award_rate'] !== null ? number_format($outcomeStats['award_rate'] * 100, 1) . '%' : '-' }}
                </div>
                <div class="small text-muted">{{ $outcomeStats['awarded'] }} / {{ $outcomeStats['awarded'] + $outcomeStats['failed'] + ($outcomeStats['cancelled'] ?? 0) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Avg Lead Time</div>
                <div class="fs-3 fw-bold">{{ $leadTimeStats['avg_lead_time_days'] !== null ? $leadTimeStats['avg_lead_time_days'] . ' days' : '-' }}</div>
                <div class="small text-muted">From {{ $leadTimeStats['count'] }} awarded</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Last Lead Time</div>
                <div class="fs-3 fw-bold">
                    @if(count($leadTimeTrend['values']) > 0)
                        {{ end($leadTimeTrend['values']) }} days
                    @else
                        -
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Avg Forecast Error</div>
                <div class="fs-3 fw-bold">
                    {{ $forecastAccuracy['has_data'] && $forecastAccuracy['avg_percent_error'] !== null ? $forecastAccuracy['avg_percent_error'] . '%' : '-' }}
                </div>
                <div class="small text-muted">
                    @if($forecastAccuracy['has_data'])
                        MAPE: {{ $forecastAccuracy['mape'] }}%
                    @else
                        No snapshot data
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Lead Time Over Time</div>
                <canvas id="leadTimeTrendChart" height="180"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Lead Time Distribution</div>
                <canvas id="leadTimeDistChart" height="180"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Forecast vs Actual</div>
                <canvas id="forecastVsActualChart" height="180"></canvas>
            </div>
        </div>
    </div>
</div>

@if(count($interpretations) > 0)
<div class="card mb-3">
    <div class="card-body">
        <div class="h5">Interpretation</div>
        <ul class="mb-0">
            @foreach($interpretations as $interp)
                <li>{{ $interp }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="card">
    <div class="card-body">
        <div class="h5">Procurement Statistics</div>
        <table class="table table-sm">
            <tbody>
                <tr>
                    <td class="text-muted">Total Procurements</td>
                    <td class="fw-bold">{{ $outcomeStats['total'] }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Awarded</td>
                    <td class="fw-bold text-success">{{ $outcomeStats['awarded'] }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Failed</td>
                    <td class="fw-bold text-danger">{{ $outcomeStats['failed'] }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Cancelled</td>
                    <td class="fw-bold text-secondary">{{ $outcomeStats['cancelled'] ?? 0 }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Pending</td>
                    <td class="fw-bold text-warning">{{ $outcomeStats['pending'] }}</td>
                </tr>
                <tr>
                    <td class="text-muted">Lead Time Min / Max</td>
                    <td class="fw-bold">
                        {{ $leadTimeStats['min_lead_time_days'] !== null ? $leadTimeStats['min_lead_time_days'] : '-' }}
                        /
                        {{ $leadTimeStats['max_lead_time_days'] !== null ? $leadTimeStats['max_lead_time_days'] : '-' }} days
                    </td>
                </tr>
                <tr>
                    <td class="text-muted">Lead Time Std Dev</td>
                    <td class="fw-bold">{{ $leadTimeStats['std_dev'] !== null ? $leadTimeStats['std_dev'] . ' days' : '-' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@push('scripts')
<script>
(function(){
    const leadTimeTrend = @json($leadTimeTrend);
    const leadTimeDist = @json($leadTimeDistribution);
    const forecastSeries = @json($forecastErrorSeries);

    const c1 = document.getElementById('leadTimeTrendChart');
    if (c1 && leadTimeTrend.labels && leadTimeTrend.labels.length > 0) {
        new Chart(c1.getContext('2d'), {
            type: 'line',
            data: {
                labels: leadTimeTrend.labels,
                datasets: [{
                    label: 'Lead Time (days)',
                    data: leadTimeTrend.values,
                    borderColor: 'rgba(13, 110, 253, 1)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const c2 = document.getElementById('leadTimeDistChart');
    if (c2 && leadTimeDist.labels && leadTimeDist.labels.length > 0) {
        new Chart(c2.getContext('2d'), {
            type: 'bar',
            data: {
                labels: leadTimeDist.labels,
                datasets: [{
                    label: 'Count',
                    data: leadTimeDist.values,
                    backgroundColor: 'rgba(25, 135, 84, 0.75)'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const c3 = document.getElementById('forecastVsActualChart');
    if (c3 && forecastSeries.labels && forecastSeries.labels.length > 0) {
        new Chart(c3.getContext('2d'), {
            type: 'line',
            data: {
                labels: forecastSeries.labels,
                datasets: [
                    {
                        label: 'Forecasted',
                        data: forecastSeries.forecasted,
                        borderColor: 'rgba(13, 110, 253, 1)',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        fill: false,
                        tension: 0.3
                    },
                    {
                        label: 'Actual',
                        data: forecastSeries.actual,
                        borderColor: 'rgba(25, 135, 84, 1)',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        fill: false,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
})();
</script>
@endpush
