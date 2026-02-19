@extends('layouts.app')

@section('title', 'Item Masterlist - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Item Masterlist</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('manager.items.import.form') }}" class="btn btn-outline-primary">
            <i class="bi bi-upload"></i> Import CSV
        </a>
        <a href="{{ route('manager.items.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Item
        </a>
    </div>
</div>

<!-- Stock Status Filter Active Alert -->
@if(request('stock_status'))
<div class="alert alert-{{ request('stock_status') == 'optimal' ? 'success' : (request('stock_status') == 'low' ? 'warning' : 'danger') }} alert-dismissible fade show mb-4" role="alert">
    <i class="bi bi-filter-circle-fill"></i> <strong>Filtered by Stock Status:</strong> 
    @if(request('stock_status') == 'optimal')
        Showing items with <strong>Optimal Stock</strong> levels (above reorder level)
    @elseif(request('stock_status') == 'low')
        Showing items with <strong>Low Stock</strong> (below reorder level, above critical)
    @elseif(request('stock_status') == 'critical')
        Showing items with <strong>Critical/Out of Stock</strong> (at or below critical level)
    @endif
    <a href="{{ route('manager.items.index') }}" class="alert-link ms-2">Clear filter</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Info Alert -->
<div class="alert alert-info alert-dismissible fade show mb-4" role="alert">
    <i class="bi bi-info-circle"></i> <strong>Note:</strong> Reorder Level and Critical Level are set to default values (100 and 50 respectively) for new items. These are <strong>NOT automatically calculated</strong> from consumption data. Click the edit button to manually adjust levels based on your facility's needs, lead times, and consumption patterns.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.items.index') }}" class="row g-3">
            <div class="col-md-3">
                <input type="text" 
                       class="form-control" 
                       name="search" 
                       placeholder="Search by name or code..." 
                       value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="stock_status">
                    <option value="">All Stock Levels</option>
                    <option value="optimal" {{ request('stock_status') == 'optimal' ? 'selected' : '' }}>✅ Optimal</option>
                    <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>⚠️ Low Stock</option>
                    <option value="critical" {{ request('stock_status') == 'critical' ? 'selected' : '' }}>🔴 Critical/Out</option>
                </select>
            </div>
            <div class="col-md-2">
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-secondary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
            <div class="col-md-1">
                <a href="{{ route('manager.items.index') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Items Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th class="text-end">On Hand</th>
                        <th title="Manual default: 100. Edit to adjust.">Reorder Level</th>
                        <th title="Manual default: 50. Edit to adjust.">Critical Level</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                @if($item->molecule && $item->molecule != $item->name)
                                    <br><small class="text-muted">{{ Str::limit($item->molecule, 50) }}</small>
                                @endif
                            </td>
                            <td>
                                @if($item->category)
                                    <span class="badge bg-secondary">{{ $item->category }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end">{{ $item->on_hand !== null ? number_format($item->on_hand, 0) : '-' }}</td>
                            <td>{{ $item->reorder_level }}</td>
                            <td>{{ $item->critical_level }}</td>
                            <td>
                                @if($item->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>
                                @if(!empty($item->atc_code))
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('manager.forecasting.show.atc', $item->atc_code) }}"
                                           class="btn btn-outline-secondary">
                                            <i class="bi bi-graph-up"></i>
                                        </a>
                                        <a href="{{ route('manager.monitor.items.show', $item->item_code ?? $item->atc_code) }}"
                                           class="btn btn-outline-dark"
                                           target="_blank"
                                           rel="noopener">
                                            <i class="bi bi-display"></i>
                                        </a>
                                        <a href="{{ route('manager.items.edit', ['item' => $item->atc_code]) }}" 
                                           class="btn btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('manager.items.destroy', ['item' => $item->atc_code]) }}" 
                                              method="POST" 
                                              onsubmit="return confirm('Are you sure you want to delete this item?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted" title="This item is missing an ATC code and cannot be edited via this page.">
                                        ATC code missing
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No items found. 
                                @if(request()->has('search') || request()->has('category') || request()->has('status'))
                                    <a href="{{ route('manager.items.index') }}">Clear filters</a> or 
                                @endif
                                <a href="{{ route('manager.items.create') }}">Add new item</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="mt-3">
            {{ $items->links() }}
        </div>
    </div>
</div>
@endsection
