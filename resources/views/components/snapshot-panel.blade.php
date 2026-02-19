@props([
    'title' => 'Snapshot',
    'icon' => 'bi-bar-chart',
    'items' => [],
    'detailsHref' => null,
    'detailsLabel' => 'View Details',
])

<div class="card h-100">
    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi {{ $icon }}"></i> {{ $title }}</h6>
        @if($detailsHref)
            <a href="{{ $detailsHref }}" class="btn btn-sm btn-outline-secondary py-0">{{ $detailsLabel }}</a>
        @endif
    </div>
    <div class="card-body py-2">
        <dl class="row mb-0 small">
            @foreach($items as $item)
                <dt class="col-7 text-muted fw-normal">{{ $item['label'] }}</dt>
                <dd class="col-5 text-end mb-1 fw-semibold {{ $item['class'] ?? '' }}">{{ $item['value'] }}</dd>
            @endforeach
        </dl>
    </div>
</div>
