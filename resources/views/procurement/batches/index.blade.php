@extends('layouts.app')

@section('title', 'Procurement Batches - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-bag-check"></i> Procurement Batches</h1>
    <a href="{{ route('manager.procurement.index') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Open Draft Workspace
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th class="text-end">Items</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        <tr>
                            <td>{{ $batch->title }}</td>
                            <td>
                                @if($batch->status === 'finalized')
                                    <span class="badge bg-success">Finalized</span>
                                @else
                                    <span class="badge bg-secondary">Draft</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($batch->lines_count) }}</td>
                            <td>{{ $batch->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('manager.procurement.show', $batch) }}" class="btn btn-sm btn-outline-primary">
                                    Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No batches yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $batches->links() }}
        </div>
    </div>
</div>
@endsection
