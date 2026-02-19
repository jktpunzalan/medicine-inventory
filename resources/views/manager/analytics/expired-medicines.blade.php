@extends('layouts.app')

@section('title', 'Expired Medicines Analysis')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Expired Medicines Analysis</h4>
        <p class="text-muted mb-0">Tracking expired stock over the last {{ $months }} months</p>
    </div>
    <a href="{{ route('manager.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
    </a>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-danger">
            <div class="card-body text-center">
                <div class="text-muted small">Total Expired ({{ $months }}m)</div>
                <div class="fs-3 fw-bold text-danger">{{ number_format($totalExpired) }}</div>
                <div class="small text-muted">units</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <div class="text-muted small">Expired Last Month</div>
                <div class="fs-3 fw-bold">{{ number_format($expiredLastMonth) }}</div>
                <div class="small text-muted">units</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <div class="text-muted small">Total Issued ({{ $months }}m)</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($totalIssued) }}</div>
                <div class="small text-muted">units consumed</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card {{ $expiryRate >= 5 ? 'border-danger' : '' }}">
            <div class="card-body text-center">
                <div class="text-muted small">Expiry Rate</div>
                <div class="fs-3 fw-bold {{ $expiryRate >= 5 ? 'text-danger' : '' }}">{{ $expiryRate }}%</div>
                <div class="small text-muted">of total outflow</div>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Trend -->
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0">Monthly Expiry Trend</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        @foreach($monthlyTrend as $month)
                            <th class="text-center" style="min-width: 80px;">{{ \Carbon\Carbon::parse($month->month . '-01')->format('M Y') }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        @foreach($monthlyTrend as $month)
                            <td class="text-center">
                                <span class="text-danger fw-bold">{{ number_format($month->expired) }}</span>
                                <div class="small text-muted">expired</div>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Items with Expired Stock -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Items with Expired Stock</h6>
        <span class="badge bg-secondary">{{ $expiredItems->count() }} items</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Item Code</th>
                        <th>Medicine Name</th>
                        <th class="text-end">Total Expired</th>
                        <th class="text-end">Total Issued</th>
                        <th class="text-end">Expiry Rate</th>
                        <th class="text-end">Current Stock</th>
                        <th>Last Expiry</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expiredItems as $item)
                        <tr>
                            <td>
                                <a href="{{ route('manager.monitor.items.show', $item->atc_code) }}" class="text-decoration-none">
                                    {{ $item->item_code }}
                                </a>
                            </td>
                            <td>
                                <strong>{{ $item->name ?? $item->molecule }}</strong>
                            </td>
                            <td class="text-end">
                                <span class="text-danger fw-bold">{{ number_format($item->total_expired) }}</span>
                            </td>
                            <td class="text-end">{{ number_format($item->total_issued) }}</td>
                            <td class="text-end">
                                <span class="{{ $item->expiry_rate >= 5 ? 'text-danger fw-bold' : '' }}">
                                    {{ $item->expiry_rate }}%
                                </span>
                            </td>
                            <td class="text-end">{{ number_format($item->on_hand ?? 0) }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->last_expiry_date)->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-check-circle fs-3 d-block mb-2 text-success"></i>
                                No expired items recorded in the selected period
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
