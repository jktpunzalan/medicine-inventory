@extends('layouts.app')

@section('title', 'Procurement Performance - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Procurement Performance</h2>
        <div class="text-muted">Procurement Effectiveness & Supply Chain Learning</div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Award Rate</div>
                <div class="fs-2 fw-bold text-success">
                    {{ $outcomeSummary['award_rate'] !== null ? number_format($outcomeSummary['award_rate'] * 100, 1) . '%' : '-' }}
                </div>
                <div class="small text-muted">{{ $outcomeSummary['awarded'] }} awarded / {{ $outcomeSummary['awarded'] + $outcomeSummary['failed'] + ($outcomeSummary['cancelled'] ?? 0) }} decided</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Avg Lead Time</div>
                <div class="fs-2 fw-bold">{{ $avgLeadTimeDays !== null ? $avgLeadTimeDays . ' days' : '-' }}</div>
                <div class="small text-muted">From awarded procurements</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Forecast Accuracy</div>
                <div class="fs-2 fw-bold">
                    {{ $forecastAccuracy['within_20_pct_rate'] !== null ? $forecastAccuracy['within_20_pct_rate'] . '%' : '-' }}
                </div>
                <div class="small text-muted">Within ±20% of actual</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted">Pending Procurements</div>
                <div class="fs-2 fw-bold text-warning">{{ $outcomeSummary['pending'] }}</div>
                <div class="small text-muted">Awaiting outcome</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Award vs Failed</div>
                <canvas id="outcomeChart" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Outcome Trend</div>
                <canvas id="outcomeTrendChart" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="h5">Lead Time Trend</div>
                <canvas id="leadTimeTrendChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="h5 mb-3">Per-Item Procurement Statistics</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th class="text-end"># Procurements</th>
                        <th class="text-end">Award %</th>
                        <th class="text-end">Avg Lead Time</th>
                        <th class="text-end">Forecast Error</th>
                        <th>Flags</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        @php
                            $awardPct = $r['award_rate'] !== null ? round($r['award_rate'] * 100, 1) : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r['medicine_name'] }}</div>
                                <div class="text-muted small">{{ $r['item_code'] ?? $r['atc_code'] }}</div>
                            </td>
                            <td class="text-end">{{ $r['total_procurements'] }}</td>
                            <td class="text-end">{{ $awardPct !== null ? $awardPct . '%' : '-' }}</td>
                            <td class="text-end">{{ $r['avg_lead_time_days'] !== null ? $r['avg_lead_time_days'] . ' days' : '-' }}</td>
                            <td class="text-end">{{ $r['forecast_error_pct'] !== null ? $r['forecast_error_pct'] . '%' : '-' }}</td>
                            <td>
                                @if(in_array('HIGH_FAILURE_RATE', $r['flags']))
                                    <span class="badge text-bg-danger" title="High Failure Rate">HF</span>
                                @endif
                                @if(in_array('HIGH_LEAD_TIME_VARIABILITY', $r['flags']))
                                    <span class="badge text-bg-warning" title="High Lead Time Variability">LV</span>
                                @endif
                                @if(in_array('FORECAST_BIAS', $r['flags']))
                                    <span class="badge text-bg-info" title="Persistent Forecast Bias">FB</span>
                                @endif
                                @if(empty($r['flags']))
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('manager.analytics.procurement-performance.show', $r['item_code'] ?? $r['atc_code']) }}">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-muted">No procurement data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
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
    const outcomeData = @json($outcomeSummary);
    const outcomeTrend = @json($outcomeTrend);
    const leadTimeTrend = @json($leadTimeTrend);

    const c1 = document.getElementById('outcomeChart');
    if (c1) {
        new Chart(c1.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Awarded', 'Failed', 'Cancelled', 'Pending'],
                datasets: [{
                    data: [outcomeData.awarded, outcomeData.failed, outcomeData.cancelled || 0, outcomeData.pending],
                    backgroundColor: ['rgba(25, 135, 84, 0.8)', 'rgba(220, 53, 69, 0.8)', 'rgba(108, 117, 125, 0.8)', 'rgba(255, 193, 7, 0.8)']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    const c2 = document.getElementById('outcomeTrendChart');
    if (c2 && outcomeTrend.labels && outcomeTrend.labels.length > 0) {
        new Chart(c2.getContext('2d'), {
            type: 'bar',
            data: {
                labels: outcomeTrend.labels,
                datasets: [
                    { label: 'Awarded', data: outcomeTrend.awarded, backgroundColor: 'rgba(25, 135, 84, 0.75)' },
                    { label: 'Failed', data: outcomeTrend.failed, backgroundColor: 'rgba(220, 53, 69, 0.75)' },
                    { label: 'Cancelled', data: outcomeTrend.cancelled || [], backgroundColor: 'rgba(108, 117, 125, 0.75)' },
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } },
                scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
            }
        });
    }

    const c3 = document.getElementById('leadTimeTrendChart');
    if (c3 && leadTimeTrend.labels && leadTimeTrend.labels.length > 0) {
        new Chart(c3.getContext('2d'), {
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
})();
</script>
@endpush
