@extends('layouts.app')

@section('title', 'Medicine Monthly Report - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-file-earmark-medical"></i> Medicine Monthly Report</h1>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.reports.medicine-monthly') }}" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Medicine</label>
                <select class="form-select" name="item_id" required>
                    <option value="">Select Medicine...</option>
                    @foreach($items as $item)
                        <option value="{{ $item->atc_code }}" {{ $selectedItemId == $item->atc_code ? 'selected' : '' }}>
                            {{ $item->molecule ?? $item->name }} ({{ $item->atc_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" class="form-control" name="from" value="{{ $from }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" class="form-control" name="to" value="{{ $to }}" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Generate
                </button>
            </div>
        </form>
    </div>
</div>

@if($reportData)
<!-- Export Button -->
<div class="mb-3 text-end">
    <a href="{{ route('manager.reports.medicine-monthly.export', ['item_id' => $selectedItemId, 'from' => $from, 'to' => $to]) }}" 
       class="btn btn-success">
        <i class="bi bi-download"></i> Export CSV
    </a>
</div>

<!-- Item Info -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="bi bi-capsule"></i> {{ $reportData['item']['generic_name'] }}
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <small class="text-muted">ATC Code</small>
                <p class="mb-0"><code>{{ $reportData['item']['atc_code'] }}</code></p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Unit</small>
                <p class="mb-0">{{ $reportData['item']['unit'] }}</p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Category</small>
                <p class="mb-0">{{ $reportData['item']['category'] ?? 'N/A' }}</p>
            </div>
            <div class="col-md-3">
                <small class="text-muted">Period</small>
                <p class="mb-0">{{ $reportData['period']['from'] }} to {{ $reportData['period']['to'] }}</p>
            </div>
        </div>
    </div>
</div>

<!-- Summary KPIs -->
<div class="row mb-4">
    <div class="col-md-2">
        <div class="card stat-card primary h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Beginning Stock</h6>
                <h3 class="mb-0">{{ number_format($reportData['summary']['beginning_stock'], 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card success h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Total Delivered</h6>
                <h3 class="mb-0 text-success">+{{ number_format($reportData['summary']['total_delivered'], 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card danger h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Total Issued</h6>
                <h3 class="mb-0 text-danger">-{{ number_format($reportData['summary']['total_issued'], 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card primary h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">System Closing</h6>
                <h3 class="mb-0">{{ number_format($reportData['summary']['system_closing_stock'], 0) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card h-100">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Physical Count</h6>
                <h3 class="mb-0">
                    @if($reportData['summary']['latest_physical_count'] !== null)
                        {{ number_format($reportData['summary']['latest_physical_count'], 0) }}
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </h3>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card h-100 @if($reportData['summary']['variance'] !== null && $reportData['summary']['variance'] != 0) border-warning @endif">
            <div class="card-body text-center">
                <h6 class="text-muted mb-1">Variance</h6>
                <h3 class="mb-0 @if($reportData['summary']['variance'] !== null && $reportData['summary']['variance'] != 0) text-warning @endif">
                    @if($reportData['summary']['variance'] !== null)
                        {{ $reportData['summary']['variance'] >= 0 ? '+' : '' }}{{ number_format($reportData['summary']['variance'], 0) }}
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </h3>
            </div>
        </div>
    </div>
</div>

<!-- Entry Status Summary -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-4">
                        <small class="text-muted">Expected Days</small>
                        <h5 class="mb-0">{{ $reportData['summary']['expected_days'] }}</h5>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Actual Entries</small>
                        <h5 class="mb-0 text-success">{{ $reportData['summary']['actual_entries'] }}</h5>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Missing Days</small>
                        <h5 class="mb-0 @if($reportData['summary']['missing_days'] > 0) text-danger @endif">
                            {{ $reportData['summary']['missing_days'] }}
                        </h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-info text-white">
                <strong>Forecast Snapshot (End of Period)</strong>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col">
                        <small class="text-muted">Forecast/Mo</small>
                        <h6 class="mb-0">{{ number_format($reportData['forecast_snapshot']['forecast_monthly'], 0) }}</h6>
                    </div>
                    <div class="col">
                        <small class="text-muted">LT Demand</small>
                        <h6 class="mb-0">{{ number_format($reportData['forecast_snapshot']['demand_lead_time'], 0) }}</h6>
                    </div>
                    <div class="col">
                        <small class="text-muted">Safety Stock</small>
                        <h6 class="mb-0">{{ number_format($reportData['forecast_snapshot']['safety_stock'], 0) }}</h6>
                    </div>
                    <div class="col">
                        <small class="text-muted">ROP</small>
                        <h6 class="mb-0">{{ number_format($reportData['forecast_snapshot']['reorder_point'], 0) }}</h6>
                    </div>
                    <div class="col">
                        <small class="text-muted">MOS</small>
                        <h6 class="mb-0">
                            @if($reportData['forecast_snapshot']['months_of_stock'] !== null)
                                {{ number_format($reportData['forecast_snapshot']['months_of_stock'], 1) }}
                            @else
                                N/A
                            @endif
                        </h6>
                    </div>
                    <div class="col">
                        <small class="text-muted">Reorder</small>
                        <h6 class="mb-0">
                            @if($reportData['forecast_snapshot']['reorder_now'])
                                <span class="badge bg-danger">Yes</span>
                            @else
                                <span class="badge bg-success">No</span>
                            @endif
                        </h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daily Detail Table -->
<div class="card">
    <div class="card-header bg-light">
        <strong><i class="bi bi-table"></i> Daily Detail</strong>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th class="text-end">Opening</th>
                        <th class="text-end">Received</th>
                        <th class="text-end">Issued</th>
                        <th class="text-end">Closing</th>
                        <th class="text-end">Physical</th>
                        <th class="text-end">Variance</th>
                        <th>Status</th>
                        <th>Delivery Ref</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reportData['daily_detail'] as $row)
                        <tr class="@if($row['entry_status'] == 'missing') table-warning @endif">
                            <td>{{ $row['inventory_date'] }}</td>
                            <td class="text-end">{{ number_format($row['opening_stock'], 0) }}</td>
                            <td class="text-end text-success">
                                @if($row['received_quantity'] > 0)
                                    +{{ number_format($row['received_quantity'], 0) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end text-danger">
                                @if($row['issued_quantity'] > 0)
                                    -{{ number_format($row['issued_quantity'], 0) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($row['closing_stock'], 0) }}</td>
                            <td class="text-end">
                                @if($row['physical_count'] !== null)
                                    {{ number_format($row['physical_count'], 0) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end @if($row['variance'] != 0) text-warning fw-bold @endif">
                                @if($row['variance'] != 0)
                                    {{ $row['variance'] >= 0 ? '+' : '' }}{{ number_format($row['variance'], 0) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($row['entry_status'] == 'missing')
                                    <span class="badge bg-warning text-dark">Missing</span>
                                @elseif($row['entry_status'] == 'no_movement')
                                    <span class="badge bg-secondary">No Movement</span>
                                @else
                                    <span class="badge bg-success">Normal</span>
                                @endif
                            </td>
                            <td><small>{{ $row['delivery_reference_no'] ?? '-' }}</small></td>
                            <td><small>{{ Str::limit($row['remarks'] ?? '', 30) }}</small></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No daily records found for this period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@else
<!-- No Report Selected -->
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-file-earmark-medical" style="font-size: 4rem; color: #dee2e6;"></i>
        <h4 class="mt-3 text-muted">Select a Medicine and Date Range</h4>
        <p class="text-muted">Use the filters above to generate a monthly report.</p>
    </div>
</div>
@endif
@endsection
