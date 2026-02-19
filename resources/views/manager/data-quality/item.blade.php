@extends('layouts.app')

@section('title', 'Data Quality - ' . $item->name)

@section('content')
<div class="container-fluid">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.data-quality.index') }}">Data Quality</a></li>
            <li class="breadcrumb-item active">{{ $item->atc_code }}</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">{{ $item->name }}</h1>
            <p class="text-muted mb-0">{{ $item->atc_code }} · {{ $item->unit }}</p>
        </div>
        <div>
            <span class="badge bg-{{ $item->on_hand < 0 ? 'danger' : 'success' }} fs-6">
                On-Hand: {{ number_format($item->on_hand, 2) }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif

    <div class="row">
        <!-- Issues for this item -->
        <div class="col-lg-8">
            @if($issues->isNotEmpty())
                <div class="card mb-4 border-warning">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Issues Detected</h5>
                    </div>
                    <div class="card-body">
                        @foreach($issues as $issue)
                            <div class="alert alert-{{ $issue['severity'] === 'critical' ? 'danger' : 'warning' }} mb-2">
                                <strong>{{ str_replace('_', ' ', $issue['type']) }}</strong><br>
                                {{ $issue['message'] }}<br>
                                <small class="text-muted">Suggested: {{ $issue['suggested_action'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Recent Inventory Records -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Recent Inventory Records</h5>
                </div>
                <div class="card-body">
                    @if($recentInventory->isEmpty())
                        <p class="text-muted">No inventory records found.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Opening</th>
                                        <th>Received</th>
                                        <th>Issued</th>
                                        <th>Closing</th>
                                        <th>Physical</th>
                                        <th>Variance</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentInventory as $inv)
                                        <tr class="{{ $inv->is_superseded ? 'text-muted text-decoration-line-through' : '' }}">
                                            <td>{{ $inv->inventory_date->format('M d') }}</td>
                                            <td>{{ number_format($inv->opening_stock, 0) }}</td>
                                            <td class="text-success">+{{ number_format($inv->received_quantity, 0) }}</td>
                                            <td class="text-danger">-{{ number_format($inv->issued_quantity, 0) }}</td>
                                            <td class="{{ $inv->closing_stock < 0 ? 'text-danger fw-bold' : '' }}">
                                                {{ number_format($inv->closing_stock, 0) }}
                                            </td>
                                            <td>{{ $inv->physical_count !== null ? number_format($inv->physical_count, 0) : '-' }}</td>
                                            <td>{{ $inv->variance !== null ? number_format($inv->variance, 0) : '-' }}</td>
                                            <td>
                                                @if($inv->is_superseded)
                                                    <span class="badge bg-secondary">Superseded</span>
                                                @else
                                                    <span class="badge bg-{{ $inv->variance_status_color ?? 'secondary' }}">
                                                        {{ $inv->variance_status_label ?? 'Normal' }}
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Recent Deliveries -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Recent Deliveries</h5>
                </div>
                <div class="card-body">
                    @if($recentDeliveries->isEmpty())
                        <p class="text-muted">No deliveries found.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Quantity</th>
                                        <th>Reference</th>
                                        <th>Source</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentDeliveries as $delivery)
                                        <tr class="{{ $delivery->is_voided ? 'text-muted text-decoration-line-through' : '' }}">
                                            <td>{{ $delivery->delivery_date->format('M d') }}</td>
                                            <td class="text-success">+{{ $delivery->quantity_received }}</td>
                                            <td>{{ $delivery->delivery_reference_no ?? '-' }}</td>
                                            <td>{{ $delivery->source_type ?? $delivery->delivery_source ?? '-' }}</td>
                                            <td>
                                                @if($delivery->is_voided)
                                                    <span class="badge bg-danger">Voided</span>
                                                @elseif($delivery->isFlagged())
                                                    <span class="badge bg-warning">Flagged</span>
                                                @else
                                                    <span class="badge bg-success">Normal</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Correction Actions -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <!-- Sync On-Hand -->
                    <form action="{{ route('manager.data-quality.sync-on-hand') }}" method="POST" class="mb-3">
                        @csrf
                        <input type="hidden" name="atc_code" value="{{ $item->atc_code }}">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            <i class="bi bi-arrow-repeat me-1"></i> Sync On-Hand with Latest Closing
                        </button>
                    </form>
                </div>
            </div>

            <!-- Create Adjustment -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Create Stock Adjustment</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('manager.data-quality.adjustments.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="atc_code" value="{{ $item->atc_code }}">
                        
                        <div class="mb-3">
                            <label class="form-label">Type</label>
                            <select name="adjustment_type" class="form-select" required>
                                <option value="increase">Increase (+)</option>
                                <option value="decrease">Decrease (-)</option>
                                <option value="correction">Correction (Set to)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" class="form-control" step="0.01" min="0" required>
                            <small class="text-muted">Current on_hand: {{ number_format($item->on_hand, 2) }}</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Reason <span class="text-danger">*</span></label>
                            <select name="reason" class="form-select" required>
                                <option value="">Select reason...</option>
                                <option value="Physical count correction">Physical count correction</option>
                                <option value="Data entry error fix">Data entry error fix</option>
                                <option value="Missing delivery recording">Missing delivery recording</option>
                                <option value="Unrecorded issuance">Unrecorded issuance</option>
                                <option value="Initial stock setup">Initial stock setup</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            Create Adjustment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Adjustment History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Adjustment History</h5>
                </div>
                <div class="card-body">
                    @if($adjustments->isEmpty())
                        <p class="text-muted text-center py-3">No adjustments</p>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($adjustments as $adj)
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between">
                                        <span class="badge bg-{{ $adj->adjustment_type === 'increase' ? 'success' : ($adj->adjustment_type === 'decrease' ? 'danger' : 'info') }}">
                                            {{ $adj->adjustment_type_label }}
                                        </span>
                                        <small>{{ $adj->created_at->format('M d, H:i') }}</small>
                                    </div>
                                    <div class="mt-1">
                                        <strong>{{ $adj->before_on_hand }} → {{ $adj->after_on_hand }}</strong>
                                    </div>
                                    <small class="text-muted">{{ $adj->reason }}</small>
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
