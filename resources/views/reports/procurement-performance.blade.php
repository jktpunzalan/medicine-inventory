@extends('layouts.app')

@section('title', 'Procurement Performance - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <h1>Procurement Performance</h1>
    <p class="text-muted">Outcome summary and lead time statistics</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.reports.procurement-performance') }}" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="{{ $filters['start_date'] }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="{{ $filters['end_date'] }}">
            </div>
            <div class="col-md-3 align-self-end">
                <button class="btn btn-primary" type="submit">Apply</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Total Lines</h6>
                <h3 class="mb-0">{{ number_format($data['summary']['total'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Awarded</h6>
                <h3 class="mb-0 text-success">{{ number_format($data['summary']['awarded'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Failed</h6>
                <h3 class="mb-0 text-danger">{{ number_format($data['summary']['failed'] ?? 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <h6 class="text-muted mb-1">Success Rate</h6>
                <h3 class="mb-0">
                    @if(($data['summary']['success_rate'] ?? null) !== null)
                        {{ number_format(($data['summary']['success_rate'] * 100), 1) }}%
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </h3>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-light">
        <strong>Lead Time (Awarded)</strong>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">Average</div>
                    <div class="h4 mb-0">
                        @if(($data['lead_time']['avg_days'] ?? null) !== null)
                            {{ number_format($data['lead_time']['avg_days'], 2) }} days
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">Minimum</div>
                    <div class="h4 mb-0">
                        @if(($data['lead_time']['min_days'] ?? null) !== null)
                            {{ number_format($data['lead_time']['min_days'], 0) }} days
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <div class="text-muted small">Maximum</div>
                    <div class="h4 mb-0">
                        @if(($data['lead_time']['max_days'] ?? null) !== null)
                            {{ number_format($data['lead_time']['max_days'], 0) }} days
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light">
        <strong>Outcomes by Month</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Awarded</th>
                        <th class="text-end">Failed</th>
                        <th class="text-end">Pending</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($data['by_month'] ?? []) as $row)
                        <tr>
                            <td>{{ $row->ym }}</td>
                            <td class="text-end">{{ number_format($row->total) }}</td>
                            <td class="text-end">{{ number_format($row->awarded) }}</td>
                            <td class="text-end">{{ number_format($row->failed) }}</td>
                            <td class="text-end">{{ number_format($row->pending) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No data in the selected range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
