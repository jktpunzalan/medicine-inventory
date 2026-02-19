@extends('admin.layouts.app')

@section('title', 'Edit Terminology Mapping - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-pencil-square"></i> Edit Terminology Mapping</h2>
        <p class="text-muted">Review and update the mapping between standards</p>
    </div>
    <a href="{{ route('admin.terminology.mappings') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Mappings
    </a>
</div>

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.terminology.mappings.update', $mapping) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="source_standard_id" class="form-label">Source Standard <span class="text-danger">*</span></label>
                            <select class="form-select @error('source_standard_id') is-invalid @enderror" name="source_standard_id" id="source_standard_id" required>
                                @foreach($standards as $standard)
                                    <option value="{{ $standard->id }}" {{ old('source_standard_id', $mapping->source_standard_id) == $standard->id ? 'selected' : '' }}>
                                        {{ $standard->standard_name }} ({{ $standard->standard_code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('source_standard_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="target_standard_id" class="form-label">Target Standard <span class="text-danger">*</span></label>
                            <select class="form-select @error('target_standard_id') is-invalid @enderror" name="target_standard_id" id="target_standard_id" required>
                                @foreach($standards as $standard)
                                    <option value="{{ $standard->id }}" {{ old('target_standard_id', $mapping->target_standard_id) == $standard->id ? 'selected' : '' }}>
                                        {{ $standard->standard_name }} ({{ $standard->standard_code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('target_standard_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="source_code" class="form-label">Source Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('source_code') is-invalid @enderror" id="source_code" name="source_code" value="{{ old('source_code', $mapping->source_code) }}" required>
                            @error('source_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="target_code" class="form-label">Target Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('target_code') is-invalid @enderror" id="target_code" name="target_code" value="{{ old('target_code', $mapping->target_code) }}" required>
                            @error('target_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="source_name" class="form-label">Source Name <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('source_name') is-invalid @enderror" id="source_name" name="source_name" rows="2" required>{{ old('source_name', $mapping->source_name) }}</textarea>
                            @error('source_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="target_name" class="form-label">Target Name <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('target_name') is-invalid @enderror" id="target_name" name="target_name" rows="2" required>{{ old('target_name', $mapping->target_name) }}</textarea>
                            @error('target_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="mapping_type" class="form-label">Mapping Type <span class="text-danger">*</span></label>
                            <select class="form-select @error('mapping_type') is-invalid @enderror" id="mapping_type" name="mapping_type" required>
                                <option value="exact" {{ old('mapping_type', $mapping->mapping_type) === 'exact' ? 'selected' : '' }}>Exact</option>
                                <option value="partial" {{ old('mapping_type', $mapping->mapping_type) === 'partial' ? 'selected' : '' }}>Partial</option>
                                <option value="related" {{ old('mapping_type', $mapping->mapping_type) === 'related' ? 'selected' : '' }}>Related</option>
                                <option value="custom" {{ old('mapping_type', $mapping->mapping_type) === 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @error('mapping_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="confidence_level" class="form-label">Confidence Level <span class="text-danger">*</span></label>
                            <select class="form-select @error('confidence_level') is-invalid @enderror" id="confidence_level" name="confidence_level" required>
                                <option value="high" {{ old('confidence_level', $mapping->confidence_level) === 'high' ? 'selected' : '' }}>High</option>
                                <option value="medium" {{ old('confidence_level', $mapping->confidence_level) === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="low" {{ old('confidence_level', $mapping->confidence_level) === 'low' ? 'selected' : '' }}>Low</option>
                            </select>
                            @error('confidence_level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="mapping_status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select @error('mapping_status') is-invalid @enderror" id="mapping_status" name="mapping_status" required>
                                <option value="active" {{ old('mapping_status', $mapping->mapping_status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="pending_review" {{ old('mapping_status', $mapping->mapping_status) === 'pending_review' ? 'selected' : '' }}>Pending Review</option>
                                <option value="deprecated" {{ old('mapping_status', $mapping->mapping_status) === 'deprecated' ? 'selected' : '' }}>Deprecated</option>
                            </select>
                            @error('mapping_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label for="system_atc_code" class="form-label">Linked System Item</label>
                            <select class="form-select @error('system_atc_code') is-invalid @enderror" id="system_atc_code" name="system_atc_code">
                                <option value="">None</option>
                                @foreach($items as $item)
                                    <option value="{{ $item->atc_code }}" {{ old('system_atc_code', $mapping->system_atc_code) == $item->atc_code ? 'selected' : '' }}>
                                        {{ $item->atc_code }} - {{ $item->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('system_atc_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" placeholder="Additional context or rationale for this mapping">{{ old('notes', $mapping->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">Last updated {{ $mapping->updated_at?->diffForHumans() ?? 'N/A' }}</small>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Mapping History</h6>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Created:</strong><br>
                    <small class="text-muted">{{ $mapping->created_at?->format('M d, Y H:i') ?? 'N/A' }}</small>
                </p>
                <p class="mb-2"><strong>Mapped By:</strong><br>
                    <small class="text-muted">{{ $mapping->mappedBy->name ?? 'System' }}</small>
                </p>
                <p class="mb-2"><strong>Reviewed By:</strong><br>
                    <small class="text-muted">{{ $mapping->reviewedBy->name ?? '—' }}</small>
                </p>
                <p class="mb-0"><strong>Reviewed At:</strong><br>
                    <small class="text-muted">{{ $mapping->reviewed_at?->format('M d, Y H:i') ?? '—' }}</small>
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h6><i class="bi bi-info-circle"></i> Editing Tips</h6>
                <ul class="small mb-0">
                    <li>Ensure source and target refer to the correct standards.</li>
                    <li>Use <strong>Pending Review</strong> to flag items needing validation.</li>
                    <li>Link to a system item to synchronize with the item masterlist.</li>
                    <li>Document changes using notes for future reviewers.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
