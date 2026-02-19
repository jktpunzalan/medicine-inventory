@extends('layouts.app')

@section('title', 'Inventory History - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <h1>Inventory History</h1>
    <p class="text-muted">View and filter daily inventory records</p>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.reports.history') }}" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date" 
                       class="form-control" 
                       name="start_date" 
                       value="{{ $filters['start_date'] }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date" 
                       class="form-control" 
                       name="end_date" 
                       value="{{ $filters['end_date'] }}" 
                       max="{{ date('Y-m-d') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <option value="draft" {{ $filters['status'] == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="submitted" {{ $filters['status'] == 'submitted' ? 'selected' : '' }}>Submitted</option>
                    <option value="reviewed" {{ $filters['status'] == 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Inventory History Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Item</th>
                        <th>Opening</th>
                        <th>Received</th>
                        <th>Issued</th>
                        <th>Closing</th>
                        <th>Physical</th>
                        <th>Variance</th>
                        <th>Status</th>
                        <th>Submitted By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inventories as $inventory)
                        <tr>
                            <td>{{ $inventory->inventory_date->format('Y-m-d') }}</td>
                            <td>
                                @php
                                    $item = $inventory->item;
                                @endphp
                                <strong>{{ $item->name ?? 'Unknown Item' }}</strong>
                                <br>
                                <small class="text-muted">
                                    {{ $item->item_code ?? $inventory->atc_code ?? 'N/A' }}
                                </small>
                            </td>
                            <td>{{ number_format($inventory->opening_stock, 2) }}</td>
                            <td class="text-success">+{{ number_format($inventory->received_quantity, 2) }}</td>
                            <td class="text-danger">-{{ number_format($inventory->issued_quantity, 2) }}</td>
                            <td><strong>{{ number_format($inventory->closing_stock, 2) }}</strong></td>
                            <td>
                                @if(!is_null($inventory->physical_count))
                                    {{ number_format($inventory->physical_count, 2) }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if(!is_null($inventory->physical_count))
                                    <span class="badge bg-{{ abs($inventory->variance) > 0 ? 'warning' : 'success' }}">
                                        {{ number_format($inventory->variance, 2) }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($inventory->status == 'submitted')
                                    <span class="badge bg-success">Submitted</span>
                                @elseif($inventory->status == 'draft')
                                    <span class="badge bg-secondary">Draft</span>
                                @else
                                    <span class="badge bg-primary">Reviewed</span>
                                @endif
                            </td>
                            <td>
                                {{ $inventory->user->name }}
                                <br>
                                <small class="text-muted">{{ $inventory->submitted_at?->format('H:i') ?? '-' }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No inventory records found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="mt-3">
            {{ $inventories->appends($filters)->links() }}
        </div>
    </div>
</div>
@endsection
