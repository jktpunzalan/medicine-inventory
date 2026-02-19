@extends('layouts.app')

@section('title', 'Variance Review')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Variance Review</h1>
            <p class="text-muted mb-0">Review and approve inventory entries with discrepancies</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-warning mb-1">Pending Review</h6>
                            <h2 class="mb-0">{{ $counts['pending_review'] }}</h2>
                        </div>
                        <div class="bg-warning bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-hourglass-split text-warning fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-info mb-1">Flagged</h6>
                            <h2 class="mb-0">{{ $counts['flagged'] }}</h2>
                        </div>
                        <div class="bg-info bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-flag text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-danger mb-1">Rejected</h6>
                            <h2 class="mb-0">{{ $counts['rejected'] }}</h2>
                        </div>
                        <div class="bg-danger bg-opacity-10 rounded-circle p-3">
                            <i class="bi bi-x-circle text-danger fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('manager.inventory.variance-review.index') }}" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="pending_review" {{ request('status') === 'pending_review' ? 'selected' : '' }}>Pending Review</option>
                        <option value="flagged" {{ request('status') === 'flagged' ? 'selected' : '' }}>Flagged</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Submitted By</label>
                    <select name="user_id" class="form-select">
                        <option value="">All</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Item Code</label>
                    <input type="text" name="atc_code" class="form-control" value="{{ request('atc_code') }}" placeholder="ATC Code">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="{{ route('manager.inventory.variance-review.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card">
        <div class="card-body">
            @if($inventories->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-check-circle text-success fs-1"></i>
                    <p class="mt-3 text-muted">No entries requiring review</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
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
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inventories as $inventory)
                                <tr>
                                    <td>{{ $inventory->inventory_date->format('M d, Y') }}</td>
                                    <td>
                                        <strong>{{ $inventory->item->name ?? $inventory->atc_code }}</strong>
                                        <br><small class="text-muted">{{ $inventory->atc_code }}</small>
                                    </td>
                                    <td>{{ number_format($inventory->opening_stock, 2) }}</td>
                                    <td class="text-success">+{{ number_format($inventory->received_quantity, 2) }}</td>
                                    <td class="text-danger">-{{ number_format($inventory->issued_quantity, 2) }}</td>
                                    <td>{{ number_format($inventory->closing_stock, 2) }}</td>
                                    <td>{{ $inventory->physical_count !== null ? number_format($inventory->physical_count, 2) : '-' }}</td>
                                    <td>
                                        @if($inventory->variance !== null)
                                            <span class="{{ $inventory->variance != 0 ? ($inventory->variance > 0 ? 'text-success' : 'text-danger') : '' }}">
                                                {{ $inventory->variance > 0 ? '+' : '' }}{{ number_format($inventory->variance, 2) }}
                                                @if($inventory->variance_percent !== null)
                                                    <br><small>({{ number_format($inventory->variance_percent, 1) }}%)</small>
                                                @endif
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $inventory->variance_status_color }}">
                                            {{ $inventory->variance_status_label }}
                                        </span>
                                        @if($inventory->flags)
                                            <br>
                                            @foreach($inventory->flags as $flag)
                                                <small class="badge bg-secondary">{{ str_replace('_', ' ', $flag) }}</small>
                                            @endforeach
                                        @endif
                                    </td>
                                    <td>
                                        {{ $inventory->user->name ?? 'Unknown' }}
                                        <br><small class="text-muted">{{ $inventory->submitted_at?->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        <a href="{{ route('manager.inventory.variance-review.show', $inventory) }}" class="btn btn-sm btn-outline-primary">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $inventories->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
