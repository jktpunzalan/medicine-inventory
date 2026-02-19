@extends('layouts.app')

@section('title', 'Inventory Behavior - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Inventory Behavior</h2>
        <div class="text-muted">Inventory Stability & Demand Behavior (last 12 completed months)</div>
    </div>
</div>

<form method="GET" action="{{ route('manager.analytics.inventory-behavior.index') }}" class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search medicine</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Type a medicine name...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Volatility</label>
                <select name="volatility" class="form-select">
                    <option value="">All</option>
                    <option value="HIGHLY_VOLATILE" @selected(($filters['volatility'] ?? '')==='HIGHLY_VOLATILE')>Highly Volatile</option>
                    <option value="VARIABLE" @selected(($filters['volatility'] ?? '')==='VARIABLE')>Variable</option>
                    <option value="STABLE" @selected(($filters['volatility'] ?? '')==='STABLE')>Stable</option>
                    <option value="INSUFFICIENT_DATA" @selected(($filters['volatility'] ?? '')==='INSUFFICIENT_DATA')>Insufficient Data</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Petty cash</label>
                <select name="petty" class="form-select">
                    <option value="">All</option>
                    <option value="HIGH" @selected(($filters['petty'] ?? '')==='HIGH')>High</option>
                    <option value="MODERATE" @selected(($filters['petty'] ?? '')==='MODERATE')>Moderate</option>
                    <option value="LOW" @selected(($filters['petty'] ?? '')==='LOW')>Low</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Donation</label>
                <select name="donation" class="form-select">
                    <option value="">All</option>
                    <option value="LOW" @selected(($filters['donation'] ?? '')==='LOW')>Low utilization</option>
                    <option value="OK" @selected(($filters['donation'] ?? '')==='OK')>OK / N/A</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Sort</label>
                <select name="sort" class="form-select">
                    <option value="volatility" @selected(($filters['sort'] ?? '')==='volatility')>Volatility</option>
                    <option value="cv" @selected(($filters['sort'] ?? '')==='cv')>CV</option>
                    <option value="petty" @selected(($filters['sort'] ?? '')==='petty')>Petty cash ratio</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Direction</label>
                <select name="dir" class="form-select">
                    <option value="asc" @selected(($filters['dir'] ?? '')==='asc')>Ascending</option>
                    <option value="desc" @selected(($filters['dir'] ?? '')==='desc')>Descending</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Apply</button>
            </div>
            <div class="col-md-2">
                <a class="btn btn-outline-secondary w-100" href="{{ route('manager.analytics.inventory-behavior.index') }}">Reset</a>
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
                        <th class="text-end">Avg Monthly Consumption</th>
                        <th>Volatility Class</th>
                        <th class="text-end">CV</th>
                        <th class="text-end">Petty Cash Dependency</th>
                        <th class="text-end">Donation Utilization</th>
                        <th class="text-end">Expired (12m)</th>
                        <th class="text-end">Expiry Rate</th>
                        <th>Flags</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        @php
                            $vc = $r['volatility_class'] ?? 'INSUFFICIENT_DATA';
                            $vcLabel = match($vc) {
                                'STABLE' => 'Stable',
                                'VARIABLE' => 'Variable',
                                'HIGHLY_VOLATILE' => 'Highly Volatile',
                                default => 'Insufficient Data',
                            };
                            $vcClass = match($vc) {
                                'STABLE' => 'success',
                                'VARIABLE' => 'warning',
                                'HIGHLY_VOLATILE' => 'danger',
                                default => 'secondary',
                            };
                            $pettyPct = $r['petty_cash_ratio'] === null ? null : round($r['petty_cash_ratio'] * 100, 1);
                            $donPct = $r['donation_utilization_ratio'] === null ? null : round($r['donation_utilization_ratio'] * 100, 1);
                            $totalExpired = $r['total_expired_12m'] ?? 0;
                            $expiryRate = $r['expiry_rate'] ?? 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r['medicine_name'] }}</div>
                                <div class="text-muted small">{{ $r['item_code'] ?? $r['atc_code'] }}</div>
                            </td>
                            <td class="text-end">{{ number_format((float) ($r['avg_monthly_consumption'] ?? 0), 0) }}</td>
                            <td><span class="badge text-bg-{{ $vcClass }}">{{ $vcLabel }}</span></td>
                            <td class="text-end">{{ $r['cv'] === null ? '-' : number_format((float) $r['cv'], 2) }}</td>
                            <td class="text-end">{{ $pettyPct === null ? '-' : ($pettyPct . '%') }}</td>
                            <td class="text-end">{{ $donPct === null ? '-' : ($donPct . '%') }}</td>
                            <td class="text-end">{{ $totalExpired > 0 ? number_format($totalExpired, 0) : '-' }}</td>
                            <td class="text-end {{ $expiryRate >= 5 ? 'text-danger fw-bold' : '' }}">{{ $expiryRate > 0 ? ($expiryRate . '%') : '-' }}</td>
                            <td>
                                @if(in_array('HIGH_VOLATILITY', $r['flags'] ?? []))
                                    <span class="badge text-bg-danger">HV</span>
                                @endif
                                @if(in_array('HIGH_PETTY_CASH', $r['flags'] ?? []))
                                    <span class="badge text-bg-warning">PC</span>
                                @endif
                                @if(in_array('LOW_DONATION_UTILIZATION', $r['flags'] ?? []))
                                    <span class="badge text-bg-primary">DU</span>
                                @endif
                                @if(in_array('HIGH_EXPIRY_RATE', $r['flags'] ?? []))
                                    <span class="badge text-bg-dark" title="High Expiry Rate">EX</span>
                                @endif
                                @if(empty($r['flags']))
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('manager.analytics.inventory-behavior.show', $r['item_code'] ?? $r['atc_code']) }}">
                                    Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-muted">No items found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
