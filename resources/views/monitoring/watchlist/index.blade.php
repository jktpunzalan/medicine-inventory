@extends('layouts.app')

@section('title', 'Watchlist - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Watchlist</h2>
        <div class="text-muted">Medicines requiring attention based on evolving risk signals</div>
    </div>
    <a href="{{ route('manager.monitoring.watchlist.api') }}" class="btn btn-outline-secondary btn-sm" target="_blank">
        <i class="bi bi-code-slash"></i> JSON API
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card h-100 border-danger">
            <div class="card-body text-center">
                <div class="text-muted">High Severity</div>
                <div class="fs-2 fw-bold text-danger">{{ $summary['high_severity'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100 border-warning">
            <div class="card-body text-center">
                <div class="text-muted">Medium Severity</div>
                <div class="fs-2 fw-bold text-warning">{{ $summary['medium_severity'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100 border-success">
            <div class="card-body text-center">
                <div class="text-muted">Low Severity</div>
                <div class="fs-2 fw-bold text-success">{{ $summary['low_severity'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <div class="text-muted">Life-Saving Items</div>
                <div class="fs-2 fw-bold">{{ $summary['life_saving_count'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th>Severity</th>
                        <th>Clinical Criticality</th>
                        <th class="text-end">MOS</th>
                        <th>Stockout Date</th>
                        <th>Key Reasons</th>
                        <th>Quick Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($watchlist as $entry)
                        @php
                            $sevClass = match($entry['severity']) {
                                'HIGH' => 'danger',
                                'MEDIUM' => 'warning',
                                'LOW' => 'success',
                                default => 'secondary',
                            };
                            $critClass = match($entry['clinical_criticality']) {
                                'life_saving' => 'danger',
                                'essential' => 'warning',
                                'supportive' => 'success',
                                default => 'secondary',
                            };
                            $critLabel = match($entry['clinical_criticality']) {
                                'life_saving' => 'Life Saving',
                                'essential' => 'Essential',
                                'supportive' => 'Supportive',
                                default => 'Unknown',
                            };
                            $mos = $entry['supporting_data']['mos'] ?? null;
                            $stockout = $entry['supporting_data']['stockout_date'] ?? null;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $entry['medicine_name'] }}</div>
                                <div class="text-muted small">{{ $entry['item_code'] ?? $entry['item_id'] }}</div>
                            </td>
                            <td><span class="badge text-bg-{{ $sevClass }}">{{ $entry['severity'] }}</span></td>
                            <td><span class="badge text-bg-{{ $critClass }}">{{ $critLabel }}</span></td>
                            <td class="text-end">{{ $mos !== null ? number_format($mos, 1) : '-' }}</td>
                            <td>{{ $stockout ?? '-' }}</td>
                            <td>
                                @foreach($entry['triggers'] as $trigger)
                                    @php
                                        $icon = match($trigger) {
                                            'MOS_BELOW_LEAD_TIME' => 'clock-history',
                                            'STOCKOUT_WITHIN_LEAD_TIME' => 'exclamation-triangle',
                                            'HIGHLY_VOLATILE' => 'graph-up-arrow',
                                            'HIGH_PETTY_CASH' => 'cash-stack',
                                            'HIGH_PROCUREMENT_FAILURE' => 'x-circle',
                                            'CRITICAL_CLINICAL_RISK' => 'heart-pulse',
                                            default => 'flag',
                                        };
                                        $tooltip = match($trigger) {
                                            'MOS_BELOW_LEAD_TIME' => 'MOS below lead time',
                                            'STOCKOUT_WITHIN_LEAD_TIME' => 'Stockout within lead time',
                                            'HIGHLY_VOLATILE' => 'Highly volatile demand',
                                            'HIGH_PETTY_CASH' => 'High petty cash dependency',
                                            'HIGH_PROCUREMENT_FAILURE' => 'High procurement failure',
                                            'CRITICAL_CLINICAL_RISK' => 'Critical clinical risk',
                                            default => $trigger,
                                        };
                                    @endphp
                                    <span class="badge text-bg-secondary" title="{{ $tooltip }}">
                                        <i class="bi bi-{{ $icon }}"></i>
                                    </span>
                                @endforeach
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('manager.monitor.items.show', $entry['item_code'] ?? $entry['item_id']) }}"
                                       class="btn btn-outline-dark" title="Monitor" target="_blank">
                                        <i class="bi bi-display"></i>
                                    </a>
                                    <a href="{{ route('manager.forecasting.show', $entry['item_code'] ?? $entry['item_id']) }}"
                                       class="btn btn-outline-primary" title="Forecasting">
                                        <i class="bi bi-graph-up"></i>
                                    </a>
                                    <a href="{{ route('manager.analytics.scenarios.show', $entry['item_code'] ?? $entry['item_id']) }}"
                                       class="btn btn-outline-secondary" title="Scenario">
                                        <i class="bi bi-sliders"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle fs-1 d-block mb-2"></i>
                                No items on watchlist. All medicines are within acceptable risk parameters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Watchlist Trigger Rules</div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <strong>Inventory Risk</strong>
                <ul class="small mb-2">
                    <li>MOS &lt; Observed Lead Time</li>
                    <li>Stockout Date &lt; Today + Lead Time</li>
                </ul>
                <strong>Behavior Risk</strong>
                <ul class="small mb-0">
                    <li>Volatility class = Highly Volatile</li>
                    <li>Petty cash dependency &gt; 30%</li>
                </ul>
            </div>
            <div class="col-md-6">
                <strong>Procurement Risk</strong>
                <ul class="small mb-2">
                    <li>Procurement failure rate &gt; 20%</li>
                </ul>
                <strong>Clinical Risk</strong>
                <ul class="small mb-0">
                    <li>Life-saving + High clinical risk</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
