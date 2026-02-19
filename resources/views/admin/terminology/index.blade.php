@extends('admin.layouts.app')

@section('title', 'Terminology Standards - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-diagram-3"></i> Terminology Standards</h2>
        <p class="text-muted">Manage medical terminology standards and classifications</p>
    </div>
    <a href="{{ route('admin.terminology.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Upload New Standard
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Standard Name</th>
                        <th>Code</th>
                        <th>Version</th>
                        <th>Entries</th>
                        <th>Uploaded By</th>
                        <th>Uploaded At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($standards as $standard)
                        <tr>
                            <td>
                                <strong>{{ $standard->standard_name }}</strong>
                                @if($standard->description)
                                    <br><small class="text-muted">{{ Str::limit($standard->description, 50) }}</small>
                                @endif
                            </td>
                            <td><span class="badge bg-info">{{ $standard->standard_code }}</span></td>
                            <td>{{ $standard->version ?? '-' }}</td>
                            <td>
                                <span class="badge bg-secondary">{{ $standard->entries_count }} entries</span>
                            </td>
                            <td>{{ $standard->uploadedBy->name ?? 'System' }}</td>
                            <td>{{ $standard->uploaded_at?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                @if($standard->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.terminology.show', $standard) }}" class="btn btn-outline-info" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.terminology.edit', $standard) }}" class="btn btn-outline-primary" title="Edit Standard">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @if($standard->entries_count == 0)
                                        <form action="{{ route('admin.terminology.import', $standard) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success" title="Import Entries"
                                                    onclick="return confirm('Import entries from uploaded file?');">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">No terminology standards uploaded yet</p>
                                <a href="{{ route('admin.terminology.create') }}" class="btn btn-primary mt-3">
                                    <i class="bi bi-plus-circle"></i> Upload First Standard
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($standards->hasPages())
            <div class="mt-4">
                {{ $standards->links() }}
            </div>
        @endif
    </div>
</div>

<div class="card bg-light">
    <div class="card-body">
        <h5><i class="bi bi-info-circle"></i> About Terminology Standards</h5>
        <div class="row">
            <div class="col-md-6">
                <h6>Supported Standards:</h6>
                <ul>
                    <li><strong>Philippine National Formulary (PNF)</strong> - DOH standard medicine list</li>
                    <li><strong>ATC Classification</strong> - Anatomical Therapeutic Chemical codes</li>
                    <li><strong>FDA CPR</strong> - Certificate of Product Registration from FDA</li>
                    <li><strong>Hospital Internal Codes</strong> - Custom hospital formulary</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6>Actions Available:</h6>
                <ul>
                    <li>Upload terminology files (CSV, Excel)</li>
                    <li>View and browse terminology entries</li>
                    <li>Create mappings between different standards</li>
                    <li>Link terminologies to system item masterlist</li>
                </ul>
            </div>
        </div>
        <div class="mt-3">
            <a href="{{ route('admin.terminology.mappings') }}" class="btn btn-primary">
                <i class="bi bi-link-45deg"></i> View Terminology Mappings
            </a>
        </div>
    </div>
</div>
@endsection
