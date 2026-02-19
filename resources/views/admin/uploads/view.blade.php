@extends('admin.layouts.app')

@section('title', 'View File - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-file-earmark-text"></i> View File</h2>
        <p class="text-muted">{{ $filename }}</p>
    </div>
    <div>
        <a href="{{ route('admin.uploads.download', ['type' => $type, 'filename' => $filename]) }}" class="btn btn-primary">
            <i class="bi bi-download"></i> Download
        </a>
        <a href="{{ route('admin.uploads.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="bi bi-table"></i> File Preview (First 100 rows)</h5>
    </div>
    <div class="card-body p-0">
        @if(count($data['rows']) > 0)
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="bg-primary text-white" style="width: 50px;">#</th>
                            @foreach($data['headers'] as $header)
                                <th class="bg-primary text-white">{{ $header }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['rows'] as $index => $row)
                            <tr>
                                <td class="text-muted bg-light">{{ $index + 1 }}</td>
                                @foreach($row as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-light">
                <small class="text-muted">
                    Showing {{ count($data['rows']) }} rows. 
                    @if($data['total_rows'] >= 100)
                        Download the full file to see all data.
                    @endif
                </small>
            </div>
        @else
            <div class="p-5 text-center text-muted">
                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                <p class="mt-3 mb-0">No data found in file or invalid format</p>
            </div>
        @endif
    </div>
</div>
@endsection
