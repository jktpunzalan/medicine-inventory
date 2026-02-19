@props([
    'id' => 'tabbedTables',
    'tabs' => [],
])

<div class="card">
    <div class="card-header bg-light py-2">
        <ul class="nav nav-tabs card-header-tabs" id="{{ $id }}Tabs" role="tablist">
            @foreach($tabs as $index => $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-1 px-3 {{ $index === 0 ? 'active' : '' }}" 
                            id="{{ $id }}-tab-{{ $index }}" 
                            data-bs-toggle="tab" 
                            data-bs-target="#{{ $id }}-pane-{{ $index }}" 
                            type="button" 
                            role="tab">
                        <i class="bi {{ $tab['icon'] ?? 'bi-table' }}"></i> 
                        {{ $tab['label'] }}
                        @if(isset($tab['count']) && $tab['count'] > 0)
                            <span class="badge bg-{{ $tab['badgeVariant'] ?? 'secondary' }} ms-1">{{ $tab['count'] }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content" id="{{ $id }}Content">
            @foreach($tabs as $index => $tab)
                <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" 
                     id="{{ $id }}-pane-{{ $index }}" 
                     role="tabpanel">
                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        {{ $tab['content'] ?? '' }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
