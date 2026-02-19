@extends('layouts.app')

@section('title', 'Data Upload - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Data Upload</h2>
        <p class="text-muted">Upload reference tables and yearly procurement plans</p>
    </div>
</div>

<div class="row">
    <!-- Reference Tables Upload -->
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-table"></i> Reference Tables</h5>
                <a href="{{ route('manager.uploads.template', 'reference') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-download"></i> Download Template
                </a>
            </div>
            <div class="card-body">
                <p class="text-muted">Upload medicine reference tables (e.g., PNF + ATC classifications)</p>
                
                <form action="{{ route('manager.uploads.reference') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="reference_file" class="form-label">Select File</label>
                        <input type="file" 
                               class="form-control @error('reference_file') is-invalid @enderror" 
                               id="reference_file" 
                               name="reference_file" 
                               accept=".csv,.xlsx,.xls"
                               required>
                        <div class="form-text">Accepted formats: CSV, Excel (.xlsx, .xls). Max size: 10MB</div>
                        @error('reference_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Upload Reference Table
                    </button>
                </form>

                <hr class="my-4">

                <h6 class="mb-3">Uploaded Files</h6>
                @if($referenceFiles->count() > 0)
                    <div class="list-group">
                        @foreach($referenceFiles as $file)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-file-earmark-spreadsheet text-success"></i>
                                    <strong>{{ $file['name'] }}</strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ number_format($file['size'] / 1024, 2) }} KB | 
                                        {{ date('M d, Y H:i', $file['uploaded_at']) }}
                                    </small>
                                </div>
                                <div class="btn-group">
                                    <a href="{{ route('manager.uploads.view', ['type' => 'reference', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form action="{{ route('manager.uploads.import.items') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="filename" value="{{ $file['name'] }}">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Import to Item Masterlist"
                                                onclick="return confirm('Import all medicines from this reference table to Item Masterlist?');">
                                            <i class="bi bi-upload"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('manager.uploads.download', ['type' => 'reference', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-primary" title="Download">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form action="{{ route('manager.uploads.delete') }}" method="POST" class="d-inline" 
                                          onsubmit="return confirm('Are you sure you want to delete this file?');">
                                        @csrf
                                        <input type="hidden" name="path" value="{{ $file['path'] }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No reference tables uploaded yet.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Procurement Plans Upload -->
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Procurement Plans</h5>
                <a href="{{ route('manager.uploads.template', 'procurement') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-download"></i> Download Template
                </a>
            </div>
            <div class="card-body">
                <p class="text-muted">Upload yearly procurement plans and purchase orders</p>
                
                <form action="{{ route('manager.uploads.procurement') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="procurement_file" class="form-label">Select File</label>
                        <input type="file" 
                               class="form-control @error('procurement_file') is-invalid @enderror" 
                               id="procurement_file" 
                               name="procurement_file" 
                               accept=".csv,.xlsx,.xls"
                               required>
                        <div class="form-text">Accepted formats: CSV, Excel (.xlsx, .xls). Max size: 10MB</div>
                        @error('procurement_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-cloud-upload"></i> Upload Procurement Plan
                    </button>
                </form>

                <hr class="my-4">

                <h6 class="mb-3">Uploaded Files</h6>
                @if($procurementFiles->count() > 0)
                    <div class="list-group">
                        @foreach($procurementFiles as $file)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-file-earmark-spreadsheet text-success"></i>
                                    <strong>{{ $file['name'] }}</strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ number_format($file['size'] / 1024, 2) }} KB | 
                                        {{ date('M d, Y H:i', $file['uploaded_at']) }}
                                    </small>
                                </div>
                                <div class="btn-group">
                                    <a href="{{ route('manager.uploads.view', ['type' => 'procurement', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-info">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    <a href="{{ route('manager.uploads.download', ['type' => 'procurement', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form action="{{ route('manager.uploads.delete') }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this file?');">
                                        @csrf
                                        <input type="hidden" name="path" value="{{ $file['path'] }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No procurement plans uploaded yet.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Daily Monitoring Upload -->
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Daily Monitoring</h5>
                <a href="{{ route('manager.uploads.template', 'daily-monitoring') }}" class="btn btn-sm btn-light">
                    <i class="bi bi-download"></i> Download Template
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-success mb-3">
                    <h6 class="alert-heading"><i class="bi bi-lightbulb"></i> Simplified Data Entry!</h6>
                    <p class="mb-2"><strong>You only need to enter the physical count for each day!</strong></p>
                    <ul class="mb-0 small">
                        <li>System automatically calculates opening stock from previous day</li>
                        <li>System automatically calculates issued quantity (consumption)</li>
                        <li>System automatically calculates received quantity (deliveries)</li>
                    </ul>
                    <hr>
                    <p class="mb-0 small"><strong>Format:</strong> Medicine names in rows, dates in columns, physical counts as values</p>
                </div>
                
                <form action="{{ route('manager.uploads.daily-monitoring') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="daily_monitoring_file" class="form-label">Select File</label>
                        <input type="file" 
                               class="form-control @error('daily_monitoring_file') is-invalid @enderror" 
                               id="daily_monitoring_file" 
                               name="daily_monitoring_file" 
                               accept=".csv,.xlsx,.xls"
                               required>
                        <div class="form-text">Accepted formats: CSV, Excel (.xlsx, .xls). Max size: 20MB</div>
                        @error('daily_monitoring_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-info">
                        <i class="bi bi-cloud-upload"></i> Upload Daily Monitoring
                    </button>
                </form>

                <hr class="my-4">

                <h6 class="mb-3">Uploaded Files</h6>
                @if($dailyMonitoringFiles->count() > 0)
                    <div class="list-group">
                        @foreach($dailyMonitoringFiles as $file)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="bi bi-file-earmark-spreadsheet text-info"></i>
                                    <strong>{{ $file['name'] }}</strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ number_format($file['size'] / 1024, 2) }} KB | 
                                        {{ date('M d, Y H:i', $file['uploaded_at']) }}
                                    </small>
                                </div>
                                <div class="btn-group">
                                    <a href="{{ route('manager.uploads.view', ['type' => 'daily-monitoring', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form action="{{ route('manager.uploads.import.daily-monitoring') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="filename" value="{{ $file['name'] }}">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Import to Daily Inventory"
                                                onclick="return confirm('Import daily inventory data? This will map medicines to Item Masterlist and calculate consumption.');">
                                            <i class="bi bi-upload"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('manager.uploads.download', ['type' => 'daily-monitoring', 'filename' => $file['name']]) }}" 
                                       class="btn btn-sm btn-outline-primary" title="Download">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form action="{{ route('manager.uploads.delete') }}" method="POST" class="d-inline" 
                                          onsubmit="return confirm('Are you sure you want to delete this file?');">
                                        @csrf
                                        <input type="hidden" name="path" value="{{ $file['path'] }}">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted">No daily monitoring files uploaded yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Info Section -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card bg-light">
            <div class="card-body">
                <h5><i class="bi bi-info-circle"></i> Upload Guidelines</h5>
                <div class="row">
                    <div class="col-md-4">
                        <h6>Reference Tables:</h6>
                        <ul>
                            <li>Medicine classifications (PNF + ATC)</li>
                            <li>Should contain: Molecule, Route, Technical Specification, ATC Codes</li>
                            <li>Use for item masterlist standardization</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Procurement Plans:</h6>
                        <ul>
                            <li>Annual procurement plans</li>
                            <li>Purchase order lists</li>
                            <li>Should contain: Item codes, quantities, suppliers, dates</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Daily Monitoring:</h6>
                        <ul>
                            <li><strong>Simple Format:</strong> Medicine names in rows, dates in columns</li>
                            <li><strong>Only enter:</strong> Physical count for each day</li>
                            <li><strong>System auto-calculates:</strong>
                                <ul>
                                    <li>Opening stock (from previous day)</li>
                                    <li>Issued quantity (if stock decreased)</li>
                                    <li>Received quantity (if stock increased)</li>
                                </ul>
                            </li>
                            <li>Maps to Item Masterlist by medicine name</li>
                        </ul>
                        <div class="alert alert-info small mt-2 p-2">
                            <strong>Example:</strong><br>
                            <code style="font-size: 10px;">
Medicine,Dec-01,Dec-02,Dec-03<br>
Paracetamol,500,480,520<br>
Amoxicillin,300,285,280
                            </code><br>
                            <small class="text-muted">→ System calculates: Day 2 issued 20, Day 3 received 40</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
