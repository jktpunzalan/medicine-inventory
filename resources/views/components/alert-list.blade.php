@props([
    'title' => 'Top Alerts',
    'alerts' => [],
    'maxItems' => 8,
    'emptyMessage' => 'No alerts at this time.',
])

<div class="card h-100">
    <div class="card-header bg-light py-2">
        <h6 class="mb-0"><i class="bi bi-bell"></i> {{ $title }}</h6>
    </div>
    <div class="card-body p-0">
        <div class="list-group list-group-flush" style="max-height: 380px; overflow-y: auto;">
            @forelse(array_slice($alerts, 0, $maxItems) as $alert)
                <a href="{{ $alert['href'] ?? '#' }}" class="list-group-item list-group-item-action py-2 px-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="me-2" style="min-width: 0; flex: 1;">
                            <div class="fw-semibold text-truncate" style="font-size: 0.9rem;">
                                {{ $alert['name'] ?? 'Unknown Item' }}
                            </div>
                            <small class="text-muted d-block text-truncate">{{ $alert['reason'] ?? '' }}</small>
                        </div>
                        <div class="text-end flex-shrink-0">
                            @php
                                $severity = $alert['severity'] ?? 'warning';
                                $badgeClass = match($severity) {
                                    'critical' => 'bg-danger',
                                    'warning' => 'bg-warning text-dark',
                                    default => 'bg-secondary',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }} mb-1">{{ ucfirst($severity) }}</span>
                            @if(isset($alert['mos']))
                                <div class="small text-muted">MOS: {{ $alert['mos'] }}</div>
                            @endif
                            @if(isset($alert['stockout_eta']))
                                <div class="small text-danger">{{ $alert['stockout_eta'] }}</div>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="text-center text-muted py-4">
                    <i class="bi bi-check-circle" style="font-size: 1.5rem;"></i>
                    <div class="mt-2">{{ $emptyMessage }}</div>
                </div>
            @endforelse
        </div>
    </div>
</div>
