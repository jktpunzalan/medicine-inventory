@extends('admin.layouts.app')

@section('title', 'Terminology Diff Preview - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-shuffle"></i> Compare Terminology Version</h2>
        <p class="text-muted mb-0">Review what will change before applying the new file.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.terminology.edit', $terminology) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Edit
        </a>
    </div>
</div>

<div class="alert alert-info d-flex align-items-center" role="alert">
    <i class="bi bi-lightning-charge me-3" style="font-size:1.5rem;"></i>
    <div>
        <strong>Summary:</strong>
        <span class="badge bg-success ms-2">{{ $summary['added'] }} added</span>
        <span class="badge bg-danger ms-2">{{ $summary['removed'] }} removed</span>
        <span class="badge bg-warning text-dark ms-2">{{ $summary['changed'] }} modified</span>
        <span class="badge bg-secondary ms-2">{{ $summary['unchanged'] }} unchanged</span>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card h-100 border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Added Entries</h5>
            </div>
            <div class="card-body p-0">
                @if(count($addedEntries))
                    <div class="diff-table-wrapper">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($addedEntries as $entry)
                                    <tr>
                                        <td><code>{{ $entry['code'] }}</code></td>
                                        <td>{{ $entry['name'] ?? '-' }}</td>
                                        <td class="small text-muted">
                                            {{ collect($fields)->map(fn($field) => $entry[$field] ?? null)->filter()->implode(' • ') ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-card-list" style="font-size:2rem;"></i>
                        <p class="mt-2 mb-0">No new entries detected.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="bi bi-dash-circle"></i> Removed Entries</h5>
            </div>
            <div class="card-body p-0">
                @if(count($removedEntries))
                    <div class="diff-table-wrapper">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($removedEntries as $entry)
                                    <tr>
                                        <td><code>{{ $entry['code'] }}</code></td>
                                        <td>{{ $entry['name'] ?? '-' }}</td>
                                        <td class="small text-muted">
                                            {{ collect($fields)->map(fn($field) => $entry[$field] ?? null)->filter()->implode(' • ') ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-archive" style="font-size:2rem;"></i>
                        <p class="mt-2 mb-0">No entries removed.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 border-warning">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="bi bi-pencil"></i> Modified Entries</h5>
            </div>
            <div class="card-body p-0">
                @if(count($changedEntries))
                    <div class="diff-table-wrapper">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Changes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($changedEntries as $entry)
                                    <tr>
                                        <td><code>{{ $entry['code'] }}</code></td>
                                        <td>
                                            <div class="accordion" id="diff-{{ Str::slug($entry['code']) }}">
                                                <div class="accordion-item">
                                                    <h2 class="accordion-header" id="heading-{{ Str::slug($entry['code']) }}">
                                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ Str::slug($entry['code']) }}" aria-expanded="false" aria-controls="collapse-{{ Str::slug($entry['code']) }}">
                                                            {{ count($entry['differences']) }} field change{{ count($entry['differences']) === 1 ? '' : 's' }}
                                                        </button>
                                                    </h2>
                                                    <div id="collapse-{{ Str::slug($entry['code']) }}" class="accordion-collapse collapse" aria-labelledby="heading-{{ Str::slug($entry['code']) }}">
                                                        <div class="accordion-body p-2">
                                                            <table class="table table-sm table-borderless mb-0">
                                                                <thead>
                                                                    <tr>
                                                                        <th style="width:25%">Field</th>
                                                                        <th>Old Value</th>
                                                                        <th>New Value</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($entry['differences'] as $field => $diff)
                                                                        <tr>
                                                                            <td class="text-muted text-uppercase small">{{ Str::of($field)->replace('_', ' ') }}</td>
                                                                            <td class="text-danger">{{ $diff['old'] ?? '—' }}</td>
                                                                            <td class="text-success">{{ $diff['new'] ?? '—' }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-check-circle" style="font-size:2rem;"></i>
                        <p class="mt-2 mb-0">No inline changes detected.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <span><i class="bi bi-file-earmark-diff"></i> What happens next?</span>
        <form action="{{ route('admin.terminology.import', $terminology) }}" method="POST" class="mb-0" onsubmit="return confirm('Proceed with importing this new file? Existing entries will be updated.');">
            @csrf
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-cloud-upload"></i> Apply New Version
            </button>
        </form>
    </div>
    <div class="card-body">
        <p class="mb-1">To apply the new file:</p>
        <ol class="small mb-0">
            <li>Return to the edit screen and upload the updated CSV/XLSX.</li>
            <li>Review this diff for accuracy.</li>
            <li>Click <strong>Apply New Version</strong> to run the import.</li>
        </ol>
    </div>
</div>
@endsection
