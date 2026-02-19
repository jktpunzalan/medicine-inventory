@extends('admin.layouts.app')

@section('title', 'Audit Log Details - Admin Panel')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-file-text"></i> Audit Log Details</h2>
        <p class="text-muted">Log ID: {{ $auditLog->id }}</p>
    </div>
    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Logs
    </a>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Basic Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted" style="width: 150px;">Action:</td>
                        <td>
                            @if($auditLog->action === 'created')
                                <span class="badge bg-success"><i class="bi bi-plus-circle"></i> Created</span>
                            @elseif($auditLog->action === 'updated')
                                <span class="badge bg-info"><i class="bi bi-pencil"></i> Updated</span>
                            @elseif($auditLog->action === 'deleted')
                                <span class="badge bg-danger"><i class="bi bi-trash"></i> Deleted</span>
                            @elseif($auditLog->action === 'login')
                                <span class="badge bg-primary"><i class="bi bi-box-arrow-in-right"></i> Login</span>
                            @elseif($auditLog->action === 'logout')
                                <span class="badge bg-secondary"><i class="bi bi-box-arrow-right"></i> Logout</span>
                            @else
                                <span class="badge bg-dark">{{ ucfirst($auditLog->action) }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Module:</td>
                        <td><span class="badge bg-light text-dark">{{ str_replace('_', ' ', $auditLog->module) }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Description:</td>
                        <td><strong>{{ $auditLog->description }}</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Date & Time:</td>
                        <td>{{ $auditLog->performed_at->format('F d, Y H:i:s') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-person"></i> User Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted" style="width: 150px;">User:</td>
                        <td>
                            @if($auditLog->user)
                                <a href="{{ route('admin.users.edit', $auditLog->user) }}">{{ $auditLog->user_name }}</a>
                            @else
                                {{ $auditLog->user_name ?? 'System' }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email:</td>
                        <td>{{ $auditLog->user_email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Role:</td>
                        <td>
                            @if($auditLog->user_role)
                                <span class="badge bg-primary">{{ ucfirst($auditLog->user_role) }}</span>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">IP Address:</td>
                        <td><code>{{ $auditLog->ip_address ?? '-' }}</code></td>
                    </tr>
                    <tr>
                        <td class="text-muted">User Agent:</td>
                        <td><small>{{ $auditLog->user_agent ? Str::limit($auditLog->user_agent, 50) : '-' }}</small></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-server"></i> Request Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted" style="width: 150px;">Method:</td>
                        <td><span class="badge bg-secondary">{{ $auditLog->method ?? '-' }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">URL:</td>
                        <td><small class="font-monospace">{{ $auditLog->url ?? '-' }}</small></td>
                    </tr>
                    @if($auditLog->resource_type)
                        <tr>
                            <td class="text-muted">Resource Type:</td>
                            <td><code>{{ class_basename($auditLog->resource_type) }}</code></td>
                        </tr>
                    @endif
                    @if($auditLog->resource_id)
                        <tr>
                            <td class="text-muted">Resource ID:</td>
                            <td><code>{{ $auditLog->resource_id }}</code></td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>
    </div>

    @if($auditLog->metadata)
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-gear"></i> Metadata</h5>
                </div>
                <div class="card-body">
                    <pre class="mb-0 small"><code>{{ json_encode($auditLog->metadata, JSON_PRETTY_PRINT) }}</code></pre>
                </div>
            </div>
        </div>
    @endif
</div>

@if($auditLog->old_values || $auditLog->new_values)
    <div class="row">
        @if($auditLog->old_values)
            <div class="col-md-6 mb-4">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="bi bi-dash-circle"></i> Old Values (Before)</h5>
                    </div>
                    <div class="card-body">
                        <pre class="mb-0 small"><code>{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT) }}</code></pre>
                    </div>
                </div>
            </div>
        @endif

        @if($auditLog->new_values)
            <div class="col-md-6 mb-4">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> New Values (After)</h5>
                    </div>
                    <div class="card-body">
                        <pre class="mb-0 small"><code>{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT) }}</code></pre>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif
@endsection
