@extends('layouts.app')

@section('title', 'Clinical Inventory Risk - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Clinical Inventory Risk</h2>
        <div class="text-muted">Clinical Criticality Overlay on Inventory Risk</div>
    </div>
</div>

<form method="GET" action="{{ route('manager.analytics.clinical-risk.index') }}" class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search medicine</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Type a medicine name...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Criticality</label>
                <select name="criticality" class="form-select">
                    <option value="">All</option>
                    <option value="life_saving" @selected(($filters['criticality'] ?? '')==='life_saving')>Life Saving</option>
                    <option value="essential" @selected(($filters['criticality'] ?? '')==='essential')>Essential</option>
                    <option value="supportive" @selected(($filters['criticality'] ?? '')==='supportive')>Supportive</option>
                    <option value="elective" @selected(($filters['criticality'] ?? '')==='elective')>Elective</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Risk Level</label>
                <select name="risk" class="form-select">
                    <option value="">All</option>
                    <option value="HIGH" @selected(($filters['risk'] ?? '')==='HIGH')>High</option>
                    <option value="MEDIUM" @selected(($filters['risk'] ?? '')==='MEDIUM')>Medium</option>
                    <option value="LOW" @selected(($filters['risk'] ?? '')==='LOW')>Low</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Volatility</label>
                <select name="volatility" class="form-select">
                    <option value="">All</option>
                    <option value="HIGHLY_VOLATILE" @selected(($filters['volatility'] ?? '')==='HIGHLY_VOLATILE')>Highly Volatile</option>
                    <option value="VARIABLE" @selected(($filters['volatility'] ?? '')==='VARIABLE')>Variable</option>
                    <option value="STABLE" @selected(($filters['volatility'] ?? '')==='STABLE')>Stable</option>
                </select>
            </div>
            <div class="col-md-1">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" name="failure_flag" value="1" id="failureFlag" @checked(($filters['failure_flag'] ?? '')==='1')>
                    <label class="form-check-label" for="failureFlag">HF</label>
                </div>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" type="submit">Apply</button>
            </div>
            <div class="col-md-1">
                <a class="btn btn-outline-secondary w-100" href="{{ route('manager.analytics.clinical-risk.index') }}">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th>Clinical Criticality</th>
                        <th>Clinical Risk</th>
                        <th class="text-end">MOS</th>
                        <th>Stockout Date</th>
                        <th>Risk Drivers</th>
                        <th>Action</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        @php
                            $critClass = match($r['clinical_criticality']) {
                                'life_saving' => 'danger',
                                'essential' => 'warning',
                                'supportive' => 'success',
                                'elective' => 'secondary',
                                default => 'secondary',
                            };
                            $critLabel = match($r['clinical_criticality']) {
                                'life_saving' => 'Life Saving',
                                'essential' => 'Essential',
                                'supportive' => 'Supportive',
                                'elective' => 'Elective',
                                default => 'Not Set',
                            };
                            $riskClass = match($r['final_clinical_risk']) {
                                'HIGH' => 'danger',
                                'MEDIUM' => 'warning',
                                'LOW' => 'success',
                                default => 'secondary',
                            };
                            $mos = $r['supporting_metrics']['mos'] ?? null;
                            $stockout = $r['supporting_metrics']['stockout_date'] ?? null;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r['medicine_name'] }}</div>
                                <div class="text-muted small">{{ $r['item_code'] ?? $r['atc_code'] }}</div>
                            </td>
                            <td><span class="badge text-bg-{{ $critClass }}">{{ $critLabel }}</span></td>
                            <td><span class="badge text-bg-{{ $riskClass }}">{{ $r['final_clinical_risk'] }}</span></td>
                            <td class="text-end">{{ $mos !== null ? number_format($mos, 1) : '-' }}</td>
                            <td>{{ $stockout ?? '-' }}</td>
                            <td>
                                @forelse($r['escalation_factors'] as $factor)
                                    @php
                                        $friendlyFactor = match($factor) {
                                            'MOS below lead time' => 'Low coverage',
                                            'On hand at or below ROP' => 'Below ROP',
                                            'High petty cash dependency (>30%)' => 'Emergency buys',
                                            'High procurement failure rate (>20%)' => 'Order issues',
                                            default => Str::limit($factor, 15),
                                        };
                                    @endphp
                                    <span class="badge text-bg-warning text-dark" title="{{ $factor }}">{{ $friendlyFactor }}</span>
                                @empty
                                    <span class="text-success small"><i class="bi bi-check"></i> OK</span>
                                @endforelse
                            </td>
                            <td class="small">{{ $r['action_hint'] ?? '-' }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('manager.analytics.clinical-risk.show', $r['item_code'] ?? $r['atc_code']) }}">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-muted">No items found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
