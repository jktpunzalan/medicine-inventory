@extends('layouts.app')

@section('title', 'View Uploaded File - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>View Uploaded File</h2>
        <p class="text-muted">{{ $filename }}</p>
    </div>
    <div>
        <a href="{{ route('manager.uploads.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Uploads
        </a>
        <a href="{{ route('manager.uploads.download', ['type' => $type, 'filename' => $filename]) }}" class="btn btn-primary">
            <i class="bi bi-download"></i> Download File
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <span><i class="bi bi-table"></i> Data Preview (First 100 rows)</span>
            <span class="badge bg-primary">{{ $data['total_rows'] }} rows loaded</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
            <table class="table table-sm table-hover table-bordered mb-0">
                <thead class="table-light sticky-top">
                    <tr>
                        <th style="width: 50px;">#</th>
                        @foreach($data['headers'] as $header)
                            <th style="min-width: 150px;">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['rows'] as $index => $row)
                        <tr>
                            <td class="text-muted">{{ $index + 1 }}</td>
                            @foreach($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($data['headers']) + 1 }}" class="text-center text-muted">
                                No data found in file
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">
                <i class="bi bi-info-circle"></i> 
                Showing {{ count($data['rows']) }} of {{ $data['total_rows'] }} total rows
                @if($data['total_rows'] >= 100)
                    (limited to first 100 for preview)
                @endif
            </small>
            @if($type === 'reference')
                <div>
                    <form action="{{ route('manager.uploads.import.items') }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="filename" value="{{ $filename }}">
                        <button type="submit" class="btn btn-sm btn-warning" 
                                onclick="return confirm('This will import all medicines from this reference table to the Item Masterlist. Continue?');">
                            <i class="bi bi-upload"></i> Import to Item Masterlist
                        </button>
                    </form>
                    <a href="{{ route('manager.items.index') }}" class="btn btn-sm btn-success ms-2">
                        <i class="bi bi-box-seam"></i> Go to Item Masterlist
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Summary Stats -->
<div class="row mt-4">
    <div class="col-md-4">
        <div class="card stat-card primary">
            <div class="card-body">
                <h6 class="text-muted">Total Columns</h6>
                <h3>{{ count($data['headers']) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card success">
            <div class="card-body">
                <h6 class="text-muted">Rows Loaded</h6>
                <h3>{{ $data['total_rows'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card info">
            <div class="card-body">
                <h6 class="text-muted">File Type</h6>
                <h3>{{ $type === 'reference' ? 'Reference Table' : 'Procurement Plan' }}</h3>
            </div>
        </div>
    </div>
</div>

@if($type === 'reference')
<div class="alert alert-info mt-4">
    <h5><i class="bi bi-lightbulb"></i> Using Reference Tables</h5>
    <p class="mb-0">
        This reference table contains medicine classifications and can be used as the basis for your item masterlist. 
        You can manually add items from this reference or implement an import feature to bulk-add medicines to your system.
    </p>
</div>
@endif

@endsection

@push('styles')
<style>
    .table thead.sticky-top {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #f8f9fa;
    }
    .stat-card.info {
        border-left-color: #17a2b8;
    }
</style>
@endpush
