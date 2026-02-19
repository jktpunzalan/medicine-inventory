@extends('admin.layouts.app')

@section('title', 'Upload Terminology Standard - Admin Panel')

@section('content')
<div class="page-header">
    <h2><i class="bi bi-file-earmark-plus"></i> Upload Terminology Standard</h2>
    <p class="text-muted">Upload a new medical terminology or classification standard</p>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.terminology.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="standard_name" class="form-label">Standard Name <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('standard_name') is-invalid @enderror" 
                               id="standard_name" 
                               name="standard_name" 
                               value="{{ old('standard_name') }}" 
                               placeholder="e.g., Philippine National Formulary"
                               required>
                        @error('standard_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="standard_code" class="form-label">Standard Code <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('standard_code') is-invalid @enderror" 
                               id="standard_code" 
                               name="standard_code" 
                               value="{{ old('standard_code') }}" 
                               placeholder="e.g., PNF, ATC, FDA_CPR"
                               required>
                        <div class="form-text">Short unique code for this standard (letters, numbers, underscore only)</div>
                        @error('standard_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="version" class="form-label">Version/Year</label>
                        <input type="text" 
                               class="form-control @error('version') is-invalid @enderror" 
                               id="version" 
                               name="version" 
                               value="{{ old('version') }}" 
                               placeholder="e.g., 2024, v1.0">
                        @error('version')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" 
                                  name="description" 
                                  rows="3"
                                  placeholder="Brief description of this terminology standard">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="terminology_file" class="form-label">Terminology File <span class="text-danger">*</span></label>
                        <input type="file" 
                               class="form-control @error('terminology_file') is-invalid @enderror" 
                               id="terminology_file" 
                               name="terminology_file" 
                               accept=".csv,.xlsx,.xls"
                               required>
                        <div class="form-text">Upload CSV or Excel file. Max size: 20MB</div>
                        @error('terminology_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.terminology.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-cloud-upload"></i> Upload Standard
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-body">
                <h6><i class="bi bi-info-circle"></i> File Format Guidelines</h6>
                <p class="small mb-2">Your CSV/Excel file should contain these columns:</p>
                <ul class="small">
                    <li><strong>Code</strong> - Unique identifier (e.g., ATC code, registration number)</li>
                    <li><strong>Name</strong> - Generic/molecule name</li>
                    <li><strong>Dosage Form</strong> - Tablet, Capsule, etc.</li>
                    <li><strong>Strength</strong> - e.g., 500mg, 10ml</li>
                    <li><strong>Route</strong> - Oral, IV, etc.</li>
                    <li>Other columns will be stored as additional fields</li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <h6><i class="bi bi-file-earmark-text"></i> Example Standards</h6>
                <div class="mb-3">
                    <strong>Philippine National Formulary</strong>
                    <br><small class="text-muted">DOH-approved medicine list with ATC codes</small>
                </div>
                <div class="mb-3">
                    <strong>FDA CPR</strong>
                    <br><small class="text-muted">Certificate of Product Registration database</small>
                </div>
                <div class="mb-3">
                    <strong>Hospital Formulary</strong>
                    <br><small class="text-muted">Internal hospital medicine codes</small>
                </div>
            </div>
        </div>

        <div class="card mt-3 border-warning">
            <div class="card-body">
                <h6 class="text-warning"><i class="bi bi-exclamation-triangle"></i> Important</h6>
                <ul class="small mb-0">
                    <li>Standard code must be unique</li>
                    <li>File will be stored for future reference</li>
                    <li>After upload, you'll need to import entries</li>
                    <li>Entries can be mapped to other standards later</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
