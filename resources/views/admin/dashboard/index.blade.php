@extends('admin.layouts.app')

@section('title', 'Admin Dashboard - Medicine Inventory System')

@section('content')
<div class="page-header">
    <h2><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
    <p class="text-muted">System overview and administration</p>
</div>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card stat-card border-start border-primary border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Users</h6>
                        <h3 class="mb-0">{{ $stats['total_users'] }}</h3>
                        <small class="text-success">
                            <i class="bi bi-check-circle"></i>
                            {{ $stats['active_users'] }} active
                        </small>
                    </div>
                    <div class="text-primary" style="font-size: 2.5rem;">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card stat-card border-start border-success border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Items</h6>
                        <h3 class="mb-0">{{ $stats['total_items'] }}</h3>
                        <small class="text-muted">In masterlist</small>
                    </div>
                    <div class="text-success" style="font-size: 2.5rem;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card stat-card border-start border-info border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Terminology Standards</h6>
                        <h3 class="mb-0">{{ $stats['total_standards'] }}</h3>
                        <small class="text-info">
                            <i class="bi bi-diagram-3"></i>
                            Standards loaded
                        </small>
                    </div>
                    <div class="text-info" style="font-size: 2.5rem;">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-4">
        <div class="card stat-card border-start border-warning border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Terminology Mappings</h6>
                        <h3 class="mb-0">{{ $stats['total_mappings'] }}</h3>
                        <small class="text-warning">
                            @if($stats['pending_mappings'] > 0)
                                <i class="bi bi-exclamation-circle"></i>
                                {{ $stats['pending_mappings'] }} pending review
                            @else
                                <i class="bi bi-check-circle"></i>
                                All reviewed
                            @endif
                        </small>
                    </div>
                    <div class="text-warning" style="font-size: 2.5rem;">
                        <i class="bi bi-link-45deg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activities</h5>
            </div>
            <div class="card-body p-0">
                @if($recentAudits->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @foreach($recentAudits as $audit)
                                    <tr>
                                        <td style="width: 50px;">
                                            @if($audit->action === 'created')
                                                <span class="badge bg-success"><i class="bi bi-plus-circle"></i></span>
                                            @elseif($audit->action === 'updated')
                                                <span class="badge bg-info"><i class="bi bi-pencil"></i></span>
                                            @elseif($audit->action === 'deleted')
                                                <span class="badge bg-danger"><i class="bi bi-trash"></i></span>
                                            @else
                                                <span class="badge bg-secondary"><i class="bi bi-info-circle"></i></span>
                                            @endif
                                        </td>
                                        <td>
                                            <strong>{{ $audit->user_name ?? 'System' }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $audit->description }}</small>
                                        </td>
                                        <td class="text-end text-muted">
                                            <small>{{ $audit->performed_at->diffForHumans() }}</small>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-primary">
                            View All Logs <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                        <p class="mb-0 mt-2">No recent activities</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-people"></i> Recent Users</h5>
            </div>
            <div class="card-body p-0">
                @if($recentUsers->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @foreach($recentUsers as $user)
                                    <tr>
                                        <td>
                                            <strong>{{ $user->name }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $user->email }}</small>
                                        </td>
                                        <td>
                                            @foreach($user->roles as $role)
                                                <span class="badge bg-primary">{{ ucfirst($role->name) }}</span>
                                            @endforeach
                                        </td>
                                        <td class="text-end">
                                            @if($user->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-success">
                            View All Users <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                @else
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                        <p class="mb-0 mt-2">No users found</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-diagram-3"></i> Terminology Standards Overview</h5>
            </div>
            <div class="card-body">
                @if($standardsOverview->count() > 0)
                    <div class="row">
                        @foreach($standardsOverview as $standard)
                            <div class="col-md-4 mb-3">
                                <div class="card border-info">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <i class="bi bi-file-earmark-text text-info"></i>
                                            {{ $standard->standard_name }}
                                        </h6>
                                        <p class="text-muted mb-2">
                                            <small>Code: <strong>{{ $standard->standard_code }}</strong></small>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-info">{{ $standard->entries_count }} entries</span>
                                            <a href="{{ route('admin.terminology.show', $standard) }}" class="btn btn-sm btn-outline-info">
                                                View <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="text-center mt-3">
                        <a href="{{ route('admin.terminology.index') }}" class="btn btn-info">
                            <i class="bi bi-plus-circle"></i> Manage Terminology Standards
                        </a>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3">No terminology standards uploaded yet</p>
                        <a href="{{ route('admin.terminology.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Upload First Standard
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card bg-light">
            <div class="card-body">
                <h5><i class="bi bi-info-circle"></i> Quick Actions</h5>
                <div class="row mt-3">
                    <div class="col-md-3">
                        <a href="{{ route('admin.users.create') }}" class="btn btn-outline-primary w-100 mb-2">
                            <i class="bi bi-person-plus"></i> Add User
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('admin.terminology.create') }}" class="btn btn-outline-info w-100 mb-2">
                            <i class="bi bi-file-earmark-plus"></i> Upload Standard
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('admin.terminology.mappings.create') }}" class="btn btn-outline-warning w-100 mb-2">
                            <i class="bi bi-link-45deg"></i> Create Mapping
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('admin.uploads.index') }}" class="btn btn-outline-success w-100 mb-2">
                            <i class="bi bi-cloud-upload"></i> Upload Data
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
