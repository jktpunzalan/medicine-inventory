@extends('admin.layouts.app')

@section('title', 'Terminology Mappings - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-link-45deg"></i> Terminology Mappings</h2>
        <p class="text-muted">Map terminologies across different standards</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.terminology.mappings.workspace') }}" class="btn btn-outline-secondary">
            <i class="bi bi-kanban"></i> Open Mapping Workspace
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.terminology.mappings') }}" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Source Standard</label>
                <select name="source_standard" class="form-select">
                    <option value="">All Standards</option>
                    @foreach($standards as $standard)
                        <option value="{{ $standard->id }}" {{ request('source_standard') == $standard->id ? 'selected' : '' }}>
                            {{ $standard->standard_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Target Standard</label>
                <select name="target_standard" class="form-select">
                    <option value="">All Standards</option>
                    @foreach($standards as $standard)
                        <option value="{{ $standard->id }}" {{ request('target_standard') == $standard->id ? 'selected' : '' }}>
                            {{ $standard->standard_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="pending_review" {{ request('status') == 'pending_review' ? 'selected' : '' }}>Pending Review</option>
                    <option value="deprecated" {{ request('status') == 'deprecated' ? 'selected' : '' }}>Deprecated</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Code or name..." value="{{ request('search') }}">
            </div>
            <div class="col-md-1">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        @if($mappings->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Source</th>
                            <th><i class="bi bi-arrow-right"></i></th>
                            <th>Target</th>
                            <th>System Item</th>
                            <th>Type</th>
                            <th>Confidence</th>
                            <th>Status</th>
                            <th>Mapped By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($mappings as $mapping)
                            <tr>
                                <td>
                                    <div><span class="badge bg-info">{{ $mapping->sourceStandard->standard_code }}</span></div>
                                    <strong>{{ $mapping->source_name }}</strong>
                                    <br><small class="text-muted">Code: {{ $mapping->source_code }}</small>
                                </td>
                                <td class="text-center text-muted">
                                    <i class="bi bi-arrow-right" style="font-size: 1.5rem;"></i>
                                </td>
                                <td>
                                    <div><span class="badge bg-success">{{ $mapping->targetStandard->standard_code }}</span></div>
                                    <strong>{{ $mapping->target_name }}</strong>
                                    <br><small class="text-muted">Code: {{ $mapping->target_code }}</small>
                                </td>
                                <td>
                                    @if($mapping->system_atc_code)
                                        <span class="badge bg-primary">{{ $mapping->system_atc_code }}</span>
                                        <br><small class="text-muted">{{ $mapping->systemItem->name ?? 'N/A' }}</small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($mapping->mapping_type == 'exact')
                                        <span class="badge bg-success">Exact</span>
                                    @elseif($mapping->mapping_type == 'partial')
                                        <span class="badge bg-warning">Partial</span>
                                    @elseif($mapping->mapping_type == 'related')
                                        <span class="badge bg-info">Related</span>
                                    @else
                                        <span class="badge bg-secondary">Custom</span>
                                    @endif
                                </td>
                                <td>
                                    @if($mapping->confidence_level == 'high')
                                        <span class="badge bg-success">High</span>
                                    @elseif($mapping->confidence_level == 'medium')
                                        <span class="badge bg-warning">Medium</span>
                                    @else
                                        <span class="badge bg-danger">Low</span>
                                    @endif
                                </td>
                                <td>
                                    @if($mapping->mapping_status == 'active')
                                        <span class="badge bg-success">Active</span>
                                    @elseif($mapping->mapping_status == 'pending_review')
                                        <span class="badge bg-warning">Pending</span>
                                    @else
                                        <span class="badge bg-secondary">Deprecated</span>
                                    @endif
                                </td>
                                <td>
                                    <small>{{ $mapping->mappedBy->name ?? 'System' }}</small>
                                    <br><small class="text-muted">{{ $mapping->mapped_at?->diffForHumans() ?? '-' }}</small>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.terminology.mappings.workspace', [
                                        'source_standard_id' => $mapping->source_standard_id,
                                        'target_standard_id' => $mapping->target_standard_id,
                                        'source_entry_id' => $mapping->source_entry_id,
                                        'target_entry_id' => $mapping->target_entry_id,
                                        'mapping_batch_id' => $mapping->mapping_batch_id,
                                    ]) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($mappings->hasPages())
                <div class="card-footer">
                    {{ $mappings->links() }}
                </div>
            @endif
        @else
            <div class="p-5 text-center text-muted">
                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                <p class="mt-3 mb-3">No terminology mappings found</p>
                <a href="{{ route('admin.terminology.mappings.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Mapping
                </a>
            </div>
        @endif
    </div>
</div>

<div class="card mt-4 bg-light">
    <div class="card-body">
        <h5><i class="bi bi-info-circle"></i> About Terminology Mappings</h5>
        <p>Terminology mappings help unify different medical standards and classifications used across the hospital system:</p>
        <div class="row">
            <div class="col-md-4">
                <h6>Mapping Types:</h6>
                <ul class="small">
                    <li><strong>Exact</strong> - Perfect 1:1 correspondence</li>
                    <li><strong>Partial</strong> - Similar but not identical</li>
                    <li><strong>Related</strong> - Related concepts</li>
                    <li><strong>Custom</strong> - User-defined relationship</li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6>Benefits:</h6>
                <ul class="small">
                    <li>Unified terminology across departments</li>
                    <li>Better data interoperability</li>
                    <li>Simplified reporting and analytics</li>
                    <li>Regulatory compliance</li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6>Use Cases:</h6>
                <ul class="small">
                    <li>Map FDA codes to PNF standards</li>
                    <li>Link hospital codes to ATC classification</li>
                    <li>Connect procurement items to formulary</li>
                    <li>Standardize for different user roles</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
