@props([
    'title' => '',
    'value' => '0',
    'subtitle' => '',
    'icon' => 'bi-box',
    'variant' => 'primary',
    'href' => null,
    'tooltip' => null,
])

@php
    $colorMap = [
        'primary' => ['card' => 'stat-card primary', 'icon' => 'text-primary'],
        'success' => ['card' => 'stat-card success', 'icon' => 'text-success'],
        'warning' => ['card' => 'stat-card warning', 'icon' => 'text-warning'],
        'danger' => ['card' => 'stat-card danger', 'icon' => 'text-danger'],
        'secondary' => ['card' => 'stat-card secondary', 'icon' => 'text-secondary'],
        'info' => ['card' => 'stat-card info', 'icon' => 'text-info'],
    ];
    $colors = $colorMap[$variant] ?? $colorMap['primary'];
@endphp

@if($href)
<a href="{{ $href }}" class="text-decoration-none">
@endif
    <div class="card {{ $colors['card'] }} h-100" 
         style="cursor: {{ $href ? 'pointer' : 'default' }}; transition: transform 0.2s;"
         @if($href) onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'" @endif
         @if($tooltip) data-bs-toggle="tooltip" title="{{ $tooltip }}" @endif>
        <div class="card-body py-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="text-muted mb-1 small">{{ $title }}</h6>
                    <h3 class="mb-0 fw-bold">{{ $value }}</h3>
                    @if($subtitle)
                        <small class="text-{{ $variant === 'danger' ? 'danger' : ($variant === 'warning' ? 'warning' : 'muted') }}">{{ $subtitle }}</small>
                    @endif
                </div>
                <div class="{{ $colors['icon'] }}">
                    <i class="bi {{ $icon }}" style="font-size: 1.75rem;"></i>
                </div>
            </div>
        </div>
    </div>
@if($href)
</a>
@endif
