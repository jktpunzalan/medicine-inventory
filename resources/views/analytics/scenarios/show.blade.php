@extends('layouts.app')

@section('title', 'Scenario Planning: ' . ($item->molecule ?? $item->name) . ' - Medicine Inventory System')

@section('content')
<div class="mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.analytics.scenarios.index') }}">Scenario Planning</a></li>
            <li class="breadcrumb-item active">{{ $item->molecule ?? $item->name }}</li>
        </ol>
    </nav>
    <h2 class="mb-1">{{ $item->molecule ?? $item->name }}</h2>
    <div class="text-muted">{{ $item->unit }} @if($item->category) • {{ $item->category }} @endif</div>
</div>

<div class="alert alert-info d-flex align-items-center mb-3">
    <i class="bi bi-info-circle me-2"></i>
    <strong>SIMULATION – NO DATA CHANGED.</strong>&nbsp;Scenarios are computed views only.
</div>

<div class="card mb-3">
    <div class="card-body">
        <form id="scenarioForm">
            <input type="hidden" name="item" value="{{ $item->item_code ?? $item->atc_code }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Scenario Type</label>
                    <select name="type" id="typeSelect" class="form-select" required>
                        <option value="">-- Select scenario --</option>
                        @foreach($scenarios as $s)
                            <option value="{{ $s['type'] }}">{{ $s['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Parameter</label>
                    <select name="value" id="valueSelect" class="form-select" required disabled>
                        <option value="">-- Select parameter --</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100" id="runBtn" disabled>
                        <i class="bi bi-play-fill"></i> Run Simulation
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="resultsContainer" style="display: none;">
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="badge text-bg-secondary" id="resultScenarioLabel"></span>
            <span class="badge" id="resultRiskBadge"></span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="text-muted small">Stockout Date</div>
                            <div class="fw-bold" id="baselineStockout">-</div>
                            <div class="text-muted small">→</div>
                            <div class="fs-5 fw-bold" id="simStockout">-</div>
                            <div class="small" id="stockoutDelta"></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="text-muted small">MOS</div>
                            <div class="fw-bold" id="baselineMos">-</div>
                            <div class="text-muted small">→</div>
                            <div class="fs-5 fw-bold" id="simMos">-</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="text-muted small">ROP</div>
                            <div class="fw-bold" id="baselineRop">-</div>
                            <div class="text-muted small">→</div>
                            <div class="fs-5 fw-bold" id="simRop">-</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="text-muted small">Procurement By</div>
                            <div class="fs-5 fw-bold text-danger" id="procurementDeadline">-</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="h5">Stock Depletion</div>
                    <canvas id="depletionChart" height="180"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-body">
                    <div class="h5">Interpretation</div>
                    <ul id="interpretationList" class="mb-0"></ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@push('scripts')
<script>
(function(){
    const scenarios = @json($scenarios);
    const itemCode = '{{ $item->item_code ?? $item->atc_code }}';
    const typeSelect = document.getElementById('typeSelect');
    const valueSelect = document.getElementById('valueSelect');
    const runBtn = document.getElementById('runBtn');
    const form = document.getElementById('scenarioForm');
    const resultsContainer = document.getElementById('resultsContainer');
    let depletionChart = null;

    typeSelect.addEventListener('change', function() {
        valueSelect.innerHTML = '<option value="">-- Select parameter --</option>';
        const selected = scenarios.find(s => s.type === this.value);
        if (selected) {
            selected.options.forEach(opt => {
                const o = document.createElement('option');
                o.value = opt.value;
                o.textContent = opt.label;
                valueSelect.appendChild(o);
            });
            valueSelect.disabled = false;
        } else {
            valueSelect.disabled = true;
        }
        checkFormReady();
    });

    valueSelect.addEventListener('change', checkFormReady);

    function checkFormReady() {
        runBtn.disabled = !(typeSelect.value && valueSelect.value);
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        runBtn.disabled = true;
        runBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Running...';

        try {
            const params = new URLSearchParams({
                item: itemCode,
                type: typeSelect.value,
                value: valueSelect.value,
            });
            const res = await fetch(`{{ route('manager.analytics.scenarios.api.run') }}?${params}`, {
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) {
                const errorText = await res.text();
                console.error('API Error:', res.status, errorText);
                throw new Error(`Server returned ${res.status}`);
            }
            const data = await res.json();
            console.log('Simulation result:', data);
            displayResults(data);
        } catch (err) {
            alert('Error: ' + err.message);
        } finally {
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="bi bi-play-fill"></i> Run Simulation';
        }
    });

    function displayResults(data) {
        resultsContainer.style.display = 'block';

        document.getElementById('resultScenarioLabel').textContent = data.scenario.label;

        const riskBadge = document.getElementById('resultRiskBadge');
        riskBadge.textContent = data.risk_outcome + ' RISK';
        riskBadge.className = 'badge text-bg-' + (data.risk_outcome === 'HIGH' ? 'danger' : data.risk_outcome === 'MEDIUM' ? 'warning' : 'success');

        document.getElementById('baselineStockout').textContent = data.baseline.stockout_date || '-';
        document.getElementById('simStockout').textContent = data.simulated.stockout_date || '-';
        const stockoutDelta = data.delta.stockout_days;
        const stockoutDeltaEl = document.getElementById('stockoutDelta');
        if (stockoutDelta !== null) {
            stockoutDeltaEl.textContent = stockoutDelta < 0 ? `${Math.abs(stockoutDelta)} days earlier` : stockoutDelta > 0 ? `${stockoutDelta} days later` : 'No change';
            stockoutDeltaEl.className = 'small ' + (stockoutDelta < 0 ? 'text-danger' : 'text-success');
        }

        document.getElementById('baselineMos').textContent = data.baseline.mos !== null ? data.baseline.mos : '-';
        document.getElementById('simMos').textContent = data.simulated.mos !== null ? data.simulated.mos : '-';

        document.getElementById('baselineRop').textContent = Math.round(data.baseline.rop);
        document.getElementById('simRop').textContent = Math.round(data.simulated.rop);

        document.getElementById('procurementDeadline').textContent = data.procurement_deadline || '-';

        const interpList = document.getElementById('interpretationList');
        interpList.innerHTML = '';
        (data.interpretation || []).forEach(line => {
            const li = document.createElement('li');
            li.textContent = line;
            interpList.appendChild(li);
        });

        if (depletionChart) depletionChart.destroy();
        const ctx = document.getElementById('depletionChart').getContext('2d');
        depletionChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.depletion_series.labels,
                datasets: [
                    { label: 'Baseline', data: data.depletion_series.baseline, borderColor: 'rgba(25,135,84,1)', fill: false, tension: 0.3 },
                    { label: 'Simulated', data: data.depletion_series.simulated, borderColor: 'rgba(220,53,69,1)', borderDash: [5,5], fill: false, tension: 0.3 },
                ],
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } },
        });
    }
})();
</script>
@endpush
