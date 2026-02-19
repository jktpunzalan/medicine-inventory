@extends('layouts.app')

@section('title', 'Clinical Risk: ' . ($item->molecule ?? $item->name) . ' - Medicine Inventory System')

@section('content')
@php
    $m = $risk['supporting_metrics'] ?? [];
    $critClass = match($risk['clinical_criticality']) {
        'life_saving' => 'danger',
        'essential' => 'warning',
        'supportive' => 'success',
        'elective' => 'secondary',
        default => 'secondary',
    };
    $critLabel = match($risk['clinical_criticality']) {
        'life_saving' => 'Life Saving',
        'essential' => 'Essential',
        'supportive' => 'Supportive',
        'elective' => 'Elective',
        default => 'Not Set',
    };
    $riskClass = match($risk['final_clinical_risk']) {
        'HIGH' => 'danger',
        'MEDIUM' => 'warning',
        'LOW' => 'success',
        default => 'secondary',
    };
@endphp

<div class="mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.analytics.clinical-risk.index') }}">Clinical Inventory Risk</a></li>
            <li class="breadcrumb-item active">{{ $item->molecule ?? $item->name }}</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h2 class="mb-1">{{ $item->molecule ?? $item->name }}</h2>
            <div class="text-muted">{{ $item->unit }} @if($item->category) • {{ $item->category }} @endif</div>
        </div>
        <div>
            <a href="{{ route('manager.monitor.items.show', $item->item_code ?? $item->atc_code) }}"
               class="btn btn-outline-dark"
               target="_blank"
               rel="noopener">
                <i class="bi bi-display"></i> Monitor
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Clinical Context</div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="text-muted">Clinical Criticality</div>
                    <span class="badge text-bg-{{ $critClass }} fs-6">{{ $critLabel }}</span>
                </div>
                @if($risk['clinical_notes'])
                <div>
                    <div class="text-muted">Clinical Notes</div>
                    <div>{{ $risk['clinical_notes'] }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Overall Risk Level</div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="badge text-bg-{{ $riskClass }} fs-4 me-3">{{ $risk['final_clinical_risk'] }}</span>
                    <div>
                        @if($risk['final_clinical_risk'] === 'HIGH')
                            <strong class="text-danger">High Priority</strong>
                            <div class="small text-muted">This medicine requires immediate attention</div>
                        @elseif($risk['final_clinical_risk'] === 'MEDIUM')
                            <strong class="text-warning">Moderate Priority</strong>
                            <div class="small text-muted">Monitor closely and plan ahead</div>
                        @else
                            <strong class="text-success">Low Priority</strong>
                            <div class="small text-muted">No immediate concerns</div>
                        @endif
                    </div>
                </div>
                <div class="alert alert-{{ $riskClass }} mb-0">
                    <i class="bi bi-lightbulb me-1"></i>
                    <strong>Recommended Action:</strong> {{ $risk['action_hint'] }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Inventory & Supply Risk Summary</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted">On Hand</td>
                            <td class="fw-bold">{{ number_format((float) ($m['on_hand'] ?? 0), 0) }} {{ $item->unit }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Months of Stock (MOS)</td>
                            <td class="fw-bold">{{ $m['mos'] !== null ? number_format($m['mos'], 1) : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Reorder Point (ROP)</td>
                            <td class="fw-bold">{{ number_format((float) ($m['rop'] ?? 0), 0) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Stockout Date</td>
                            <td class="fw-bold">{{ $m['stockout_date'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Observed Lead Time</td>
                            <td class="fw-bold">
                                @if($m['observed_lead_time_days'] !== null)
                                    {{ round($m['observed_lead_time_days']) }} days ({{ $m['observed_lead_time_months'] }} mo)
                                @else
                                    Using default
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Petty Cash Dependency</td>
                            <td class="fw-bold">{{ $m['petty_cash_ratio'] !== null ? round($m['petty_cash_ratio'] * 100, 1) . '%' : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Volatility Class</td>
                            <td class="fw-bold">{{ $m['volatility_class'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Procurement Failure Rate</td>
                            <td class="fw-bold">{{ $m['procurement_failure_rate'] !== null ? round($m['procurement_failure_rate'] * 100, 1) . '%' : '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Why This Risk Level?</div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="small text-muted mb-1">Starting Point (based on medicine category)</div>
                    <span class="badge text-bg-{{ $critClass }}">{{ $critLabel }}</span>
                    <span class="text-muted">→</span>
                    <span class="badge text-bg-secondary">{{ $risk['base_risk'] }} base risk</span>
                </div>
                
                @if(count($risk['escalation_factors']) > 0)
                    <div class="small text-muted mb-2">The following issues increased the risk level:</div>
                    @foreach($risk['escalation_factors'] as $factor)
                        <div class="d-flex align-items-start mb-2">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-2 mt-1"></i>
                            <div>
                                @if($factor === 'MOS below lead time')
                                    <strong>Low stock coverage</strong>
                                    <div class="small text-muted">Current stock won't last until next delivery arrives</div>
                                @elseif($factor === 'On hand at or below ROP')
                                    <strong>Below reorder point</strong>
                                    <div class="small text-muted">Stock has dropped to a level that triggers reordering</div>
                                @elseif($factor === 'High petty cash dependency (>30%)')
                                    <strong>Relies heavily on emergency purchases</strong>
                                    <div class="small text-muted">Over 30% of supply comes from petty cash, indicating supply chain issues</div>
                                @elseif($factor === 'High procurement failure rate (>20%)')
                                    <strong>Procurement problems</strong>
                                    <div class="small text-muted">More than 20% of orders for this medicine fail or are delayed</div>
                                @else
                                    <strong>{{ $factor }}</strong>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="d-flex align-items-center text-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <div>
                            <strong>No additional concerns</strong>
                            <div class="small text-muted">Risk level is based solely on the medicine's clinical category</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-info-circle me-1"></i> How Risk Levels Are Calculated</div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3 mb-md-0">
                <h6 class="text-muted">Step 1: Starting Risk</h6>
                <p class="small">Each medicine starts with a base risk level based on its clinical category:</p>
                <ul class="small mb-0">
                    <li><span class="badge text-bg-danger">Life Saving</span> → HIGH risk</li>
                    <li><span class="badge text-bg-warning">Essential</span> → MEDIUM risk</li>
                    <li><span class="badge text-bg-success">Supportive</span> → LOW risk</li>
                    <li><span class="badge text-bg-secondary">Elective</span> → LOW risk</li>
                </ul>
            </div>
            <div class="col-md-8">
                <h6 class="text-muted">Step 2: Risk Increases</h6>
                <p class="small">The risk level increases (e.g., LOW → MEDIUM → HIGH) when any of these warning signs are detected:</p>
                <div class="table-responsive">
                    <table class="table table-sm small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Warning Sign</th>
                                <th>What It Means</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><i class="bi bi-exclamation-triangle text-warning me-1"></i> Stock won't last until delivery</td>
                                <td>Current stock (in months) is less than the time it takes to receive new orders</td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-exclamation-triangle text-warning me-1"></i> Below reorder point</td>
                                <td>Stock has fallen to or below the level that should trigger a new order</td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-exclamation-triangle text-warning me-1"></i> High emergency purchase rate</td>
                                <td>Over 30% of this medicine comes from petty cash/emergency purchases</td>
                            </tr>
                            <tr>
                                <td><i class="bi bi-exclamation-triangle text-warning me-1"></i> Frequent procurement failures</td>
                                <td>More than 20% of orders for this medicine are delayed or fail</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
