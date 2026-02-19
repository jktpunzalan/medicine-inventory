@extends('layouts.app')

@section('title', 'Detailed Reports - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <h1>Detailed Monthly Report</h1>
    <p class="text-muted">Consumption and variance analysis</p>
</div>

<!-- Month/Year Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.reports.detailed') }}" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Month</label>
                <select class="form-select" name="month">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                            {{ DateTime::createFromFormat('!m', $m)->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Year</label>
                <select class="form-select" name="year">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-bar-chart"></i> Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Report Data -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            Monthly Consumption Report - 
            {{ DateTime::createFromFormat('!m', $month)->format('F') }} {{ $year }}
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Total Issued</th>
                        <th>Avg Stock</th>
                        <th>Total Variance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report as $item)
                        <tr>
                            <td><code>{{ $item['item_code'] }}</code></td>
                            <td><strong>{{ $item['name'] }}</strong></td>
                            <td>
                                @if($item['category'])
                                    <span class="badge bg-secondary">{{ $item['category'] }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-danger">
                                <strong>{{ number_format($item['total_issued'], 2) }}</strong>
                            </td>
                            <td>{{ number_format($item['avg_stock'], 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $item['total_variance'] > 5 ? 'warning' : 'success' }}">
                                    {{ number_format($item['total_variance'], 2) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No data available for the selected period.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($report) > 0)
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="3" class="text-end">TOTALS:</th>
                            <th class="text-danger">{{ number_format(collect($report)->sum('total_issued'), 2) }}</th>
                            <th>-</th>
                            <th>{{ number_format(collect($report)->sum('total_variance'), 2) }}</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
