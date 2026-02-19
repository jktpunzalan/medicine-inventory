<span class="{{ $getCssClass() }}">
    {{ $getDisplayValue() }}
    @if($shouldShowDataQualityLink())
        <a href="{{ route('manager.data-quality.item', $atcCode) }}" class="ms-1" title="View data quality issues">
            <i class="bi bi-exclamation-circle-fill text-danger"></i>
        </a>
    @endif
</span>
