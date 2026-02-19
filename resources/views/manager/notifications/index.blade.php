@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Notifications</h1>
            <p class="text-muted mb-0">{{ $counts['unread'] }} unread of {{ $counts['all'] }} total</p>
        </div>
        @if($counts['unread'] > 0)
            <form action="{{ route('manager.notifications.mark-all-read') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-check-all me-1"></i> Mark All as Read
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('manager.notifications.index') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="unread" {{ request('status') === 'unread' ? 'selected' : '' }}>Unread</option>
                        <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Read</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Severity</label>
                    <select name="severity" class="form-select">
                        <option value="">All</option>
                        <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical ({{ $counts['critical'] }})</option>
                        <option value="warning" {{ request('severity') === 'warning' ? 'selected' : '' }}>Warning ({{ $counts['warning'] }})</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="negative_on_hand" {{ request('type') === 'negative_on_hand' ? 'selected' : '' }}>Negative Stock</option>
                        <option value="inventory_pending_review" {{ request('type') === 'inventory_pending_review' ? 'selected' : '' }}>Pending Review</option>
                        <option value="inventory_flagged" {{ request('type') === 'inventory_flagged' ? 'selected' : '' }}>Flagged Inventory</option>
                        <option value="on_hand_mismatch" {{ request('type') === 'on_hand_mismatch' ? 'selected' : '' }}>Stock Mismatch</option>
                        <option value="duplicate_daily_inventory" {{ request('type') === 'duplicate_daily_inventory' ? 'selected' : '' }}>Duplicates</option>
                        <option value="stale_issue_reminder" {{ request('type') === 'stale_issue_reminder' ? 'selected' : '' }}>Reminders</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="{{ route('manager.notifications.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="card">
        <div class="card-body p-0">
            @if($notifications->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-bell-slash text-muted fs-1"></i>
                    <p class="mt-3 text-muted">No notifications found</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $severity = $data['severity'] ?? 'info';
                            $severityClass = match($severity) {
                                'critical' => 'danger',
                                'warning' => 'warning',
                                default => 'info',
                            };
                        @endphp
                        <div class="list-group-item {{ $notification->read_at ? '' : 'bg-light' }}">
                            <div class="d-flex align-items-start">
                                <div class="me-3">
                                    <span class="badge bg-{{ $severityClass }} rounded-circle p-2">
                                        <i class="bi bi-{{ $severity === 'critical' ? 'exclamation-triangle' : 'info-circle' }}"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1 {{ $notification->read_at ? '' : 'fw-bold' }}">
                                                {{ $data['title'] ?? 'Notification' }}
                                            </h6>
                                            <p class="mb-1 text-muted">{{ $data['message'] ?? '' }}</p>
                                            <small class="text-muted">
                                                <i class="bi bi-clock me-1"></i>{{ $notification->created_at->diffForHumans() }}
                                                @if($notification->read_at)
                                                    · <span class="text-success">Read</span>
                                                @endif
                                            </small>
                                        </div>
                                        <div class="ms-3">
                                            @if(!empty($data['link_url']))
                                                <a href="{{ $data['link_url'] }}" class="btn btn-sm btn-primary" 
                                                   onclick="document.getElementById('mark-read-{{ $notification->id }}').submit();">
                                                    Review
                                                </a>
                                                <form id="mark-read-{{ $notification->id }}" 
                                                      action="{{ route('manager.notifications.mark-read', $notification->id) }}" 
                                                      method="POST" class="d-none">
                                                    @csrf
                                                </form>
                                            @endif
                                            @if(!$notification->read_at)
                                                <form action="{{ route('manager.notifications.mark-read', $notification->id) }}" 
                                                      method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark as read">
                                                        <i class="bi bi-check"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if($notifications->hasPages())
        <div class="mt-4">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
