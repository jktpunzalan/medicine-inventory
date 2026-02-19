@extends('layouts.app')

@section('title', 'Review Inventory Entry')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('manager.inventory.variance-review.index') }}">Variance Review</a></li>
                    <li class="breadcrumb-item active">{{ $dailyInventory->atc_code }}</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0">Review Entry: {{ $dailyInventory->item->name ?? $dailyInventory->atc_code }}</h1>
        </div>
        <span class="badge bg-{{ $dailyInventory->variance_status_color }} fs-6">
            {{ $dailyInventory->variance_status_label }}
        </span>
    </div>

    <div class="row">
        <!-- Main Details -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Inventory Details</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th class="text-muted" width="40%">Date</th>
                                    <td>{{ $dailyInventory->inventory_date->format('F d, Y') }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Item</th>
                                    <td>{{ $dailyInventory->item->name ?? $dailyInventory->atc_code }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">ATC Code</th>
                                    <td><code>{{ $dailyInventory->atc_code }}</code></td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Unit</th>
                                    <td>{{ $dailyInventory->item->unit ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Submitted By</th>
                                    <td>{{ $dailyInventory->user->name ?? 'Unknown' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Submitted At</th>
                                    <td>{{ $dailyInventory->submitted_at?->format('M d, Y H:i') ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm">
                                <tr>
                                    <th class="text-muted" width="40%">Opening Stock</th>
                                    <td>{{ number_format($dailyInventory->opening_stock, 2) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Received</th>
                                    <td class="text-success">+{{ number_format($dailyInventory->received_quantity, 2) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Issued</th>
                                    <td class="text-danger">-{{ number_format($dailyInventory->issued_quantity, 2) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Expired</th>
                                    <td class="text-warning">-{{ number_format($dailyInventory->expired_quantity, 0) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">For Replacement</th>
                                    <td class="text-info">-{{ number_format($dailyInventory->for_replacement_quantity, 0) }}</td>
                                </tr>
                                <tr class="table-secondary">
                                    <th>Closing Stock</th>
                                    <td><strong>{{ number_format($dailyInventory->closing_stock, 2) }}</strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Variance Section -->
                    @if($dailyInventory->physical_count !== null)
                        <div class="alert {{ $dailyInventory->variance != 0 ? 'alert-warning' : 'alert-success' }}">
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Physical Count:</strong>
                                    <span class="fs-5">{{ number_format($dailyInventory->physical_count, 2) }}</span>
                                </div>
                                <div class="col-md-4">
                                    <strong>Variance:</strong>
                                    <span class="fs-5 {{ $dailyInventory->variance > 0 ? 'text-success' : ($dailyInventory->variance < 0 ? 'text-danger' : '') }}">
                                        {{ $dailyInventory->variance > 0 ? '+' : '' }}{{ number_format($dailyInventory->variance, 2) }}
                                    </span>
                                </div>
                                <div class="col-md-4">
                                    <strong>Variance %:</strong>
                                    <span class="fs-5">{{ $dailyInventory->variance_percent !== null ? number_format($dailyInventory->variance_percent, 2) . '%' : 'N/A' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Flags -->
                    @if($dailyInventory->flags && count($dailyInventory->flags) > 0)
                        <div class="mb-4">
                            <h6>Detected Issues:</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($dailyInventory->flags as $flag)
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        {{ ucwords(str_replace('_', ' ', $flag)) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Previous Day Comparison -->
                    @if($previousRecord)
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">Previous Day Comparison</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">Previous Closing ({{ $previousRecord->inventory_date->format('M d') }})</small>
                                        <p class="mb-0 fs-5">{{ number_format($previousRecord->closing_stock, 2) }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">Current Opening</small>
                                        <p class="mb-0 fs-5">{{ number_format($dailyInventory->opening_stock, 2) }}</p>
                                        @if($previousRecord->closing_stock != $dailyInventory->opening_stock)
                                            <span class="badge bg-warning text-dark">
                                                Mismatch: {{ number_format($dailyInventory->opening_stock - $previousRecord->closing_stock, 2) }}
                                            </span>
                                        @else
                                            <span class="badge bg-success">Match</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Remarks -->
                    @if($dailyInventory->remarks)
                        <div class="mt-4">
                            <h6>Remarks:</h6>
                            <p class="text-muted">{{ $dailyInventory->remarks }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Audit Log -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Audit Trail</h5>
                </div>
                <div class="card-body">
                    @if($auditLogs->isEmpty())
                        <p class="text-muted mb-0">No audit entries yet.</p>
                    @else
                        <div class="timeline">
                            @foreach($auditLogs as $log)
                                <div class="d-flex mb-3">
                                    <div class="me-3">
                                        <span class="badge bg-{{ $log->action_color }} rounded-circle p-2">
                                            <i class="bi bi-clock"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between">
                                            <strong>{{ $log->action_label }}</strong>
                                            <small class="text-muted">{{ $log->created_at->format('M d, Y H:i') }}</small>
                                        </div>
                                        <p class="mb-1 text-muted small">
                                            By: {{ $log->actor->name ?? 'System' }}
                                        </p>
                                        @if($log->reason)
                                            <p class="mb-0 small">{{ $log->reason }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Actions Sidebar -->
        <div class="col-lg-4">
            @if(in_array($dailyInventory->variance_status, ['pending_review', 'flagged']))
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Take Action</h5>
                    </div>
                    <div class="card-body">
                        <!-- Approve Form -->
                        <form action="{{ route('manager.inventory.variance-review.approve', $dailyInventory) }}" method="POST" class="mb-3">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Approval Notes (optional)</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Add notes..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle me-1"></i> Approve
                            </button>
                        </form>

                        <hr>

                        <!-- Reject Form -->
                        <form action="{{ route('manager.inventory.variance-review.reject', $dailyInventory) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea name="notes" class="form-control" rows="2" required placeholder="Explain why this entry is being rejected..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-x-circle me-1"></i> Reject
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($dailyInventory->variance_status === 'rejected')
                <div class="card mb-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0">Resolve Issue</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('manager.inventory.variance-review.resolve', $dailyInventory) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Resolution Notes (optional)</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Add resolution notes..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle me-1"></i> Mark as Resolved
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <!-- Review Info -->
            @if($dailyInventory->reviewed_by)
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Review Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm mb-0">
                            <tr>
                                <th class="text-muted">Reviewed By</th>
                                <td>{{ $dailyInventory->reviewer->name ?? 'Unknown' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Reviewed At</th>
                                <td>{{ $dailyInventory->reviewed_at?->format('M d, Y H:i') }}</td>
                            </tr>
                            @if($dailyInventory->review_notes)
                                <tr>
                                    <th class="text-muted">Notes</th>
                                    <td>{{ $dailyInventory->review_notes }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
