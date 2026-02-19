@extends('admin.layouts.app')

@section('title', 'Audit Logs - Admin Panel')

@section('content')
<div class="page-header">
    <h2><i class="bi bi-file-text"></i> Audit Logs</h2>
    <p class="text-muted">System activity tracking and security logs</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">User</label>
                <select name="user_id" class="form-select">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Action</label>
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    @foreach($actions as $action)
                        <option value="{{ $action }}" {{ request('action') == $action ? 'selected' : '' }}>
                            {{ ucfirst($action) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Module</label>
                <select name="module" class="form-select">
                    <option value="">All Modules</option>
                    @foreach($modules as $module)
                        <option value="{{ $module }}" {{ request('module') == $module ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $module)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="{{ $filters['start_date'] }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="{{ $filters['end_date'] }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        @if($logs->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">Action</th>
                            <th>User</th>
                            <th>Description</th>
                            <th>Module</th>
                            <th>IP Address</th>
                            <th>Date/Time</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td>
                                    @if($log->action === 'created')
                                        <span class="badge bg-success" title="Created"><i class="bi bi-plus-circle"></i></span>
                                    @elseif($log->action === 'updated')
                                        <span class="badge bg-info" title="Updated"><i class="bi bi-pencil"></i></span>
                                    @elseif($log->action === 'deleted')
                                        <span class="badge bg-danger" title="Deleted"><i class="bi bi-trash"></i></span>
                                    @elseif($log->action === 'login')
                                        <span class="badge bg-primary" title="Login"><i class="bi bi-box-arrow-in-right"></i></span>
                                    @elseif($log->action === 'logout')
                                        <span class="badge bg-secondary" title="Logout"><i class="bi bi-box-arrow-right"></i></span>
                                    @else
                                        <span class="badge bg-dark" title="{{ ucfirst($log->action) }}"><i class="bi bi-info-circle"></i></span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $log->user_name ?? 'System' }}</strong>
                                    @if($log->user_email)
                                        <br><small class="text-muted">{{ $log->user_email }}</small>
                                    @endif
                                    @if($log->user_role)
                                        <br><span class="badge bg-secondary">{{ ucfirst($log->user_role) }}</span>
                                    @endif
                                </td>
                                <td>{{ $log->description }}</td>
                                <td><span class="badge bg-light text-dark">{{ str_replace('_', ' ', $log->module) }}</span></td>
                                <td><small class="font-monospace">{{ $log->ip_address ?? '-' }}</small></td>
                                <td>
                                    {{ $log->performed_at->format('M d, Y') }}
                                    <br><small class="text-muted">{{ $log->performed_at->format('H:i:s') }}</small>
                                </td>
                                <td>
                                    <a href="{{ route('admin.audit-logs.show', $log) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="card-footer">
                    {{ $logs->links() }}
                </div>
            @endif
        @else
            <div class="p-5 text-center text-muted">
                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                <p class="mt-3 mb-0">No audit logs found for the selected filters</p>
            </div>
        @endif
    </div>
</div>

<div class="card mt-4 bg-light">
    <div class="card-body">
        <h5><i class="bi bi-info-circle"></i> About Audit Logs</h5>
        <div class="row">
            <div class="col-md-6">
                <h6>Tracked Activities:</h6>
                <ul class="small">
                    <li>User authentication (login/logout)</li>
                    <li>User management operations</li>
                    <li>Data modifications (create/update/delete)</li>
                    <li>Terminology standard uploads and imports</li>
                    <li>Terminology mapping operations</li>
                    <li>File uploads and data imports</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6>Log Information:</h6>
                <ul class="small">
                    <li>User identity and role</li>
                    <li>Action performed and timestamp</li>
                    <li>Before/after values for changes</li>
                    <li>IP address and user agent</li>
                    <li>Request method and URL</li>
                    <li>Additional metadata</li>
                </ul>
            </div>
        </div>
        <p class="small mb-0 mt-2"><strong>Note:</strong> Audit logs are automatically generated for all significant system activities and cannot be modified or deleted.</p>
    </div>
</div>
@endsection
