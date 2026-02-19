@extends('admin.layouts.app')

@section('title', $terminology->standard_name . ' - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-file-earmark-text"></i> {{ $terminology->standard_name }}</h2>
        <p class="text-muted">
            <span class="badge bg-info">{{ $terminology->standard_code }}</span>
            @if($terminology->version)
                <span class="badge bg-secondary">{{ $terminology->version }}</span>
            @endif
        </p>
    </div>
    <div>
        @if($terminology->entries_count == 0 && $terminology->source_file)
            <form action="{{ route('admin.terminology.import', $terminology) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success" onclick="return confirm('Import all entries from the uploaded file?');">
                    <i class="bi bi-upload"></i> Import Entries
                </button>
            </form>
        @endif
        <a href="{{ route('admin.terminology.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> Terminology Entries ({{ $entries->total() }})</h5>
            </div>
            <div class="card-body p-0">
                @if($entries->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Dosage Form</th>
                                    <th>Strength</th>
                                    <th>Route</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($entries as $entry)
                                    <tr>
                                        <td><code>{{ $entry->code }}</code></td>
                                        <td>
                                            <strong>{{ $entry->name }}</strong>
                                            @if($entry->brand_name)
                                                <br><small class="text-muted">Brand: {{ $entry->brand_name }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $entry->dosage_form ?? '-' }}</td>
                                        <td>{{ $entry->strength ?? '-' }}</td>
                                        <td>{{ $entry->route ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    @if($entries->hasPages())
                        <div class="card-footer">
                            {{ $entries->links() }}
                        </div>
                    @endif
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <p class="mt-3 mb-3">No entries imported yet</p>
                        @if($terminology->source_file)
                            <form action="{{ route('admin.terminology.import', $terminology) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Import entries from the uploaded file?');">
                                    <i class="bi bi-upload"></i> Import Entries Now
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Standard Details</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Standard Code:</td>
                        <td><strong>{{ $terminology->standard_code }}</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Version:</td>
                        <td>{{ $terminology->version ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Total Entries:</td>
                        <td><strong>{{ $terminology->total_records }}</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">File Type:</td>
                        <td>{{ strtoupper($terminology->file_type ?? '-') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Uploaded By:</td>
                        <td>{{ $terminology->uploadedBy->name ?? 'System' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Uploaded At:</td>
                        <td>{{ $terminology->uploaded_at?->format('M d, Y H:i') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status:</td>
                        <td>
                            @if($terminology->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </td>
                    </tr>
                </table>

                @if($terminology->description)
                    <hr>
                    <p class="small mb-0">{{ $terminology->description }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0"><i class="bi bi-link-45deg"></i> Mapping Statistics</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Total Mappings:</span>
                    <span class="badge bg-primary">{{ $mappingStats['total'] }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Active Mappings:</span>
                    <span class="badge bg-success">{{ $mappingStats['active'] }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span>Pending Review:</span>
                    <span class="badge bg-warning">{{ $mappingStats['pending'] }}</span>
                </div>
                
                <a href="{{ route('admin.terminology.mappings', ['source_standard' => $terminology->id]) }}" class="btn btn-outline-warning btn-sm w-100">
                    <i class="bi bi-eye"></i> View Mappings
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
