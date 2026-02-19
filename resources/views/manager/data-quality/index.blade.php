@extends('layouts.app')

@section('title', 'Data Quality')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Data Quality Dashboard</h1>
            <p class="text-muted mb-0">Detect and correct data inconsistencies</p>
        </div>
    </div>

    <!-- Critical Issues Callout -->
    @php
        $criticalCount = $summary['negative_on_hand'];
        $warningCount = $summary['on_hand_mismatch'] + $summary['duplicate_daily'] + $summary['negative_closing_history'] + ($summary['monthly_consumption_mismatch'] ?? 0);
    @endphp
    @if($criticalCount > 0)
        <div class="alert alert-danger d-flex align-items-center mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div class="flex-grow-1">
                <strong>{{ $criticalCount }} critical issue{{ $criticalCount > 1 ? 's' : '' }} require{{ $criticalCount === 1 ? 's' : '' }} immediate attention</strong>
                <p class="mb-0 small">Items with negative on-hand must be corrected to ensure accurate forecasting and reporting.</p>
            </div>
            <a href="{{ route('manager.data-quality.index', ['filter' => 'NEGATIVE_ON_HAND']) }}" class="btn btn-danger btn-sm">
                View Issues
            </a>
        </div>
    @elseif($warningCount > 0)
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="bi bi-exclamation-circle-fill fs-4 me-3"></i>
            <div class="flex-grow-1">
                <strong>{{ $warningCount }} warning{{ $warningCount > 1 ? 's' : '' }} detected</strong>
                <p class="mb-0 small">Review and resolve these issues to maintain data integrity.</p>
            </div>
            <a href="#issues-table" class="btn btn-warning btn-sm">
                View Issues Below
            </a>
        </div>
    @endif

    <!-- Summary Cards (Clickable Filters) -->
    <div class="row mb-4">
        <div class="col-md-3">
            <a href="{{ route('manager.data-quality.index', ['filter' => 'NEGATIVE_ON_HAND']) }}" class="text-decoration-none">
                <div class="card {{ $summary['negative_on_hand'] > 0 ? 'border-danger' : 'border-success' }} {{ request('filter') === 'NEGATIVE_ON_HAND' ? 'bg-danger bg-opacity-10' : '' }}" style="cursor: pointer;">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Negative On-Hand</h6>
                        <h2 class="mb-0 {{ $summary['negative_on_hand'] > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $summary['negative_on_hand'] }}
                        </h2>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ route('manager.data-quality.index', ['filter' => 'ON_HAND_VS_LAST_CLOSING_MISMATCH']) }}" class="text-decoration-none">
                <div class="card {{ $summary['on_hand_mismatch'] > 0 ? 'border-warning' : 'border-success' }} {{ request('filter') === 'ON_HAND_VS_LAST_CLOSING_MISMATCH' ? 'bg-warning bg-opacity-10' : '' }}" style="cursor: pointer;">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">On-Hand Mismatches</h6>
                        <h2 class="mb-0 {{ $summary['on_hand_mismatch'] > 0 ? 'text-warning' : 'text-success' }}">
                            {{ $summary['on_hand_mismatch'] }}
                        </h2>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ route('manager.data-quality.index', ['filter' => 'DUPLICATE_DAILY_RECORD']) }}" class="text-decoration-none">
                <div class="card {{ $summary['duplicate_daily'] > 0 ? 'border-warning' : 'border-success' }} {{ request('filter') === 'DUPLICATE_DAILY_RECORD' ? 'bg-warning bg-opacity-10' : '' }}" style="cursor: pointer;">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Duplicate Records</h6>
                        <h2 class="mb-0 {{ $summary['duplicate_daily'] > 0 ? 'text-warning' : 'text-success' }}">
                            {{ $summary['duplicate_daily'] }}
                        </h2>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="{{ route('manager.data-quality.index', ['filter' => 'NEGATIVE_CLOSING_STOCK']) }}" class="text-decoration-none">
                <div class="card {{ $summary['negative_closing_history'] > 0 ? 'border-warning' : 'border-success' }} {{ request('filter') === 'NEGATIVE_CLOSING_STOCK' ? 'bg-warning bg-opacity-10' : '' }}" style="cursor: pointer;">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Negative Closing (History)</h6>
                        <h2 class="mb-0 {{ $summary['negative_closing_history'] > 0 ? 'text-warning' : 'text-success' }}">
                            {{ $summary['negative_closing_history'] }}
                        </h2>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3 mt-3">
            <a href="{{ route('manager.data-quality.index', ['filter' => 'MONTHLY_CONSUMPTION_MISMATCH']) }}" class="text-decoration-none">
                <div class="card {{ ($summary['monthly_consumption_mismatch'] ?? 0) > 0 ? 'border-warning' : 'border-success' }} {{ request('filter') === 'MONTHLY_CONSUMPTION_MISMATCH' ? 'bg-warning bg-opacity-10' : '' }}" style="cursor: pointer;">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">Monthly Consumption Mismatch</h6>
                        <h2 class="mb-0 {{ ($summary['monthly_consumption_mismatch'] ?? 0) > 0 ? 'text-warning' : 'text-success' }}">
                            {{ $summary['monthly_consumption_mismatch'] ?? 0 }}
                        </h2>
                    </div>
                </div>
            </a>
        </div>
    </div>

    @if(request('filter'))
        <div class="mb-3">
            <span class="badge bg-secondary fs-6">
                Filtering: {{ str_replace('_', ' ', request('filter')) }}
                <a href="{{ route('manager.data-quality.index') }}" class="text-white ms-2"><i class="bi bi-x"></i></a>
            </span>
        </div>
    @endif

    <div class="row" id="issues-table">
        <!-- Issues List -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Detected Issues</h5>
                    <span class="badge bg-secondary">{{ $issues->count() }} total</span>
                </div>
                <div class="card-body">
                    @if($issues->isEmpty())
                        <div class="text-center py-5">
                            <i class="bi bi-check-circle text-success fs-1"></i>
                            <p class="mt-3 text-muted">No data quality issues detected</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Entity</th>
                                        <th>Issue</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($issues->take(50) as $issue)
                                        <tr>
                                            <td>
                                                <span class="badge bg-{{ $issue['severity'] === 'critical' ? 'danger' : 'warning' }}">
                                                    {{ str_replace('_', ' ', $issue['type']) }}
                                                </span>
                                            </td>
                                            <td>
                                                <strong>{{ $issue['entity_name'] }}</strong>
                                                <br><small class="text-muted">{{ $issue['entity_id'] }}</small>
                                            </td>
                                            <td>
                                                <small>{{ $issue['message'] }}</small>
                                            </td>
                                            <td>
                                                @if($issue['entity_type'] === 'item')
                                                    <a href="{{ route('manager.data-quality.item', $issue['entity_id']) }}" class="btn btn-sm btn-outline-primary">
                                                        View
                                                    </a>
                                                @elseif($issue['entity_type'] === 'daily_inventory' && is_numeric($issue['entity_id']))
                                                    <a href="{{ route('manager.data-quality.daily-inventory', $issue['entity_id']) }}" class="btn btn-sm btn-outline-primary">
                                                        View
                                                    </a>
                                                @elseif($issue['entity_type'] === 'delivery')
                                                    <a href="{{ route('manager.data-quality.delivery', $issue['entity_id']) }}" class="btn btn-sm btn-outline-primary">
                                                        View
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($issues->count() > 50)
                            <p class="text-muted text-center mt-3">Showing first 50 of {{ $issues->count() }} issues</p>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Adjustments -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Adjustments</h5>
                </div>
                <div class="card-body">
                    @if($recentAdjustments->isEmpty())
                        <p class="text-muted text-center py-3">No recent adjustments</p>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($recentAdjustments as $adjustment)
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between">
                                        <strong>{{ $adjustment->item->name ?? $adjustment->atc_code }}</strong>
                                        <span class="badge bg-{{ $adjustment->adjustment_type === 'increase' ? 'success' : ($adjustment->adjustment_type === 'decrease' ? 'danger' : 'info') }}">
                                            {{ $adjustment->adjustment_type === 'increase' ? '+' : ($adjustment->adjustment_type === 'decrease' ? '-' : '') }}{{ $adjustment->quantity }}
                                        </span>
                                    </div>
                                    <small class="text-muted">
                                        {{ $adjustment->reason }}<br>
                                        By {{ $adjustment->creator->name ?? 'Unknown' }} · {{ $adjustment->created_at->diffForHumans() }}
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
