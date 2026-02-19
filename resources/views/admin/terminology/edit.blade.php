@extends('admin.layouts.app')

@section('title', 'Edit Terminology Standard - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-pencil-square"></i> Edit Terminology Standard</h2>
        <p class="text-muted mb-0">Update metadata or upload a refreshed source file.</p>
    </div>
    <a href="{{ route('admin.terminology.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Standards
    </a>
</div>

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.terminology.update', $terminology) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="standard_name" class="form-label">Standard Name <span class="text-danger">*</span></label>
                        <input type="text" id="standard_name" name="standard_name"
                               class="form-control @error('standard_name') is-invalid @enderror"
                               value="{{ old('standard_name', $terminology->standard_name) }}" required>
                        @error('standard_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="standard_code" class="form-label">Standard Code <span class="text-danger">*</span></label>
                        <input type="text" id="standard_code" name="standard_code"
                               class="form-control @error('standard_code') is-invalid @enderror"
                               value="{{ old('standard_code', $terminology->standard_code) }}" required>
                        <div class="form-text">This code must remain unique across standards.</div>
                        @error('standard_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="version" class="form-label">Version/Year</label>
                            <input type="text" id="version" name="version"
                                   class="form-control @error('version') is-invalid @enderror"
                                   value="{{ old('version', $terminology->version) }}">
                            @error('version')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active"
                                       {{ old('is_active', $terminology->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    Mark as Active
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" rows="3"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Optional description or notes about this standard">{{ old('description', $terminology->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="terminology_file" class="form-label">Replace Source File</label>
                        <input type="file" id="terminology_file" name="terminology_file"
                               class="form-control @error('terminology_file') is-invalid @enderror"
                               accept=".csv,.xlsx,.xls">
                        <div class="form-text">Upload a new CSV/XLSX file to refresh source entries (max 20MB). Existing entries are unaffected until you re-import.</div>
                        @error('terminology_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="mt-2">
                            <button type="submit" name="action" value="preview" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-columns-gap"></i> Preview Changes
                            </button>
                        </div>
                    </div>

                    @if($terminology->source_file)
                        <div class="mb-3 p-3 bg-light border rounded">
                            <h6 class="mb-1"><i class="bi bi-file-earmark-arrow-down"></i> Current Source File</h6>
                            <p class="mb-1 small text-muted">{{ basename($terminology->source_file) }} · {{ strtoupper($terminology->file_type ?? 'N/A') }}</p>
                            <p class="mb-0 small">Uploaded {{ $terminology->uploaded_at?->diffForHumans() ?? 'N/A' }} by {{ $terminology->uploadedBy->name ?? 'System' }}</p>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.terminology.show', $terminology) }}" class="btn btn-outline-secondary">
                            <i class="bi bi-eye"></i> View Details
                        </a>
                        <button type="submit" name="action" value="save" class="btn btn-primary">
                            <i class="bi bi-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-lightbulb"></i> Updating Standards</h6>
            </div>
            <div class="card-body">
                <ul class="small mb-0">
                    <li>Changing the source file does not immediately overwrite entries. Re-run the import step to apply changes.</li>
                    <li>Use a consistent column structure when uploading new versions to ensure smooth diffs and imports.</li>
                    <li>Set the standard to inactive when it should no longer be used for new mappings.</li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <span><i class="bi bi-columns-gap"></i> Version Diff</span>
                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#diffPreviewHelp" aria-expanded="false" aria-controls="diffPreviewHelp">
                    How it works
                </button>
            </div>
            <div class="collapse" id="diffPreviewHelp">
                <div class="card-body small text-muted">
                    <ol class="mb-2">
                        <li>Choose the new CSV/XLSX file in the form.</li>
                        <li>Click <strong>Preview Changes</strong> to see added/removed/modified entries.</li>
                        <li>Once satisfied, click <strong>Save Changes</strong> and re-run the import when ready.</li>
                    </ol>
                    <p class="mb-0">Diff previews are for review only and do not modify database records until you run the import.</p>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <h6 class="mb-2"><i class="bi bi-collection"></i> Mapping Snapshot</h6>
                <p class="small mb-1">Total entries: <strong>{{ $terminology->entries()->count() }}</strong></p>
                <p class="small mb-0">Mappings created from this standard appear in the mapping workspace.</p>
            </div>
        </div>
    </div>
</div>
@endsection
