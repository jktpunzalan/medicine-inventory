@extends('layouts.app')

@section('title', 'Import Item Masterlist - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.items.index') }}">Items</a></li>
            <li class="breadcrumb-item active">Import CSV</li>
        </ol>
    </nav>
    <h1>Import Item Masterlist (CSV)</h1>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('manager.items.import') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="csv_file" class="form-label">CSV File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control @error('csv_file') is-invalid @enderror" id="csv_file" name="csv_file" accept=".csv,text/csv">
                        @error('csv_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Max size: 10MB</small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Upload and Import
                        </button>
                        <a href="{{ route('manager.items.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-light">
                <strong>Required CSV Columns</strong>
            </div>
            <div class="card-body">
                <p class="mb-2">Header names must match (case-insensitive):</p>
                <ul class="mb-0">
                    <li>Generic Name</li>
                    <li>Unit</li>
                    <li>Unit Cost (or Unit Cost in Peso)</li>
                    <li>APP Quantity</li>
                    <li>On hand</li>
                    <li>Month 1</li>
                    <li>Month 2</li>
                    <li>Month 3</li>
                    <li>Month 4</li>
                    <li>Month 5</li>
                    <li>Month 6</li>
                    <li>Month 7</li>
                    <li>Month 8</li>
                    <li>Month 9</li>
                    <li>Month 10</li>
                    <li>Month 11</li>
                    <li>Month 12</li>
                    <li>Average Consumption</li>
                </ul>
                <hr>
                <p class="mb-0 text-muted">
                    The importer updates existing items matched by <strong>ATC Code</strong>, then <strong>Item Code</strong>, otherwise <strong>Generic Name</strong>.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
