@extends('layouts.app')

@section('title', 'Forecasting - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><i class="bi bi-graph-up-arrow"></i> Medicine Forecasting</h1>
    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#forecastFormulaSettingsModal">
        <i class="bi bi-sliders"></i> Forecast Formula Settings
    </button>
</div>

<div class="modal fade" id="forecastFormulaSettingsModal" tabindex="-1" aria-labelledby="forecastFormulaSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="forecastFormulaSettingsForm" method="POST" action="{{ route('manager.forecasting.settings.update') }}">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title" id="forecastFormulaSettingsModalLabel">Forecast Formula Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div id="forecastFormulaSettingsAlert" class="alert d-none" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Lead Time (months)</label>
                            <input type="number" min="0" max="24" class="form-control @error('lead_time_months') is-invalid @enderror" name="lead_time_months" value="{{ old('lead_time_months', $settings->lead_time_months) }}">
                            @error('lead_time_months')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Safety Stock (months)</label>
                            <input type="number" min="0" max="24" class="form-control @error('safety_stock_months') is-invalid @enderror" name="safety_stock_months" value="{{ old('safety_stock_months', $settings->safety_stock_months) }}">
                            @error('safety_stock_months')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Target Coverage (months)</label>
                            <input type="number" min="0" max="24" class="form-control @error('target_months') is-invalid @enderror" name="target_months" value="{{ old('target_months', $settings->target_months) }}">
                            @error('target_months')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="forecastFormulaSettingsSaveBtn">Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('forecastFormulaSettingsForm');
    const modalEl = document.getElementById('forecastFormulaSettingsModal');
    const saveBtn = document.getElementById('forecastFormulaSettingsSaveBtn');
    const alertEl = document.getElementById('forecastFormulaSettingsAlert');

    if (!form) return;

    function showAlert(type, message) {
        alertEl.classList.remove('d-none', 'alert-success', 'alert-danger');
        alertEl.classList.add(type === 'success' ? 'alert-success' : 'alert-danger');
        alertEl.textContent = message;
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        alertEl.classList.add('d-none');

        const originalText = saveBtn.textContent;
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: new FormData(form),
            });

            const payload = await response.json().catch(() => null);

            if (!response.ok) {
                if (payload && payload.message) {
                    if (payload.errors) {
                        const firstField = Object.keys(payload.errors)[0];
                        const firstMsg = payload.errors[firstField]?.[0] ?? payload.message;
                        showAlert('error', firstMsg);
                    } else {
                        showAlert('error', payload.message);
                    }
                } else {
                    showAlert('error', 'Failed to save settings.');
                }
                return;
            }

            showAlert('success', payload?.message ?? 'Settings saved.');

            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
            }, 400);

            setTimeout(() => {
                window.location.reload();
            }, 700);
        } catch (err) {
            showAlert('error', 'Failed to save settings.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = originalText;
        }
    });
});
</script>
@endpush

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('manager.forecasting.index') }}" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search by generic name or ATC code..." 
                       value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="reorder_status">
                    <option value="">All Items</option>
                    <option value="reorder" {{ request('reorder_status') == 'reorder' ? 'selected' : '' }}>Needs Reorder</option>
                    <option value="ok" {{ request('reorder_status') == 'ok' ? 'selected' : '' }}>Stock OK</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Forecasting Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Generic Name</th>
                        <th>Unit</th>
                        <th class="text-end">Unit Cost (₱)</th>
                        <th class="text-end">On Hand</th>
                        <th class="text-end">Forecast/Mo</th>
                        <th class="text-center">Basis</th>
                        <th class="text-end">MOS</th>
                        <th class="text-end">ROP</th>
                        <th class="text-center">Reorder</th>
                        <th class="text-end">Suggested Qty</th>
                        <th class="text-center">Confidence</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($forecasts as $forecast)
                        <tr>
                            <td>
                                <strong>{{ $forecast->genericName }}</strong>
                                <br><small class="text-muted">{{ $forecast->itemCode }}</small>
                            </td>
                            <td>{{ $forecast->unit }}</td>
                            <td class="text-end">
                                @if($forecast->unitCostPeso !== null)
                                    {{ number_format($forecast->unitCostPeso, 2) }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($forecast->onHand, 0) }}</td>
                            <td class="text-end">{{ number_format($forecast->forecastMonthly, 0) }}</td>
                            <td class="text-center">
                                @php $basis = $forecast->demandBasis ?? 'DERIVED'; @endphp
                                <span class="badge bg-{{ $basis === 'MONTHLY_UPLOAD' ? 'primary' : 'secondary' }}">
                                    {{ $basis === 'MONTHLY_UPLOAD' ? 'Monthly' : 'Derived' }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($forecast->monthsOfStock !== null)
                                    <span class="@if($forecast->monthsOfStock <= 1) text-danger fw-bold @elseif($forecast->monthsOfStock <= 3) text-warning @endif">
                                        {{ number_format($forecast->monthsOfStock, 1) }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($forecast->reorderPoint, 0) }}</td>
                            <td class="text-center">
                                @if($forecast->reorderNow)
                                    <span class="badge bg-danger">Order Now</span>
                                @else
                                    <span class="badge bg-success">OK</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($forecast->suggestedOrderQty > 0)
                                    <strong class="text-primary">{{ number_format($forecast->suggestedOrderQty, 0) }}</strong>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge 
                                    @if($forecast->confidence == 'HIGH') bg-success
                                    @elseif($forecast->confidence == 'MEDIUM') bg-warning text-dark
                                    @else bg-secondary
                                    @endif">
                                    {{ $forecast->confidence }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('manager.forecasting.show', $forecast->itemCode) }}" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-graph-up"></i> Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No items found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-4">
            {{ $forecasts->links() }}
        </div>
    </div>
</div>

<!-- Legend -->
<div class="card mt-4">
    <div class="card-header bg-light">
        <strong>Legend</strong>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <ul class="list-unstyled mb-0">
                    <li><strong>Forecast/Mo:</strong> Average monthly consumption (non-zero months only)</li>
                    <li><strong>MOS:</strong> Months of Stock remaining (On Hand / Forecast/Mo)</li>
                    <li><strong>ROP:</strong> Reorder Point = (Lead Time × Forecast) + Safety Stock</li>
                </ul>
            </div>
            <div class="col-md-6">
                <ul class="list-unstyled mb-0">
                    <li><strong>Lead Time:</strong> 3 months</li>
                    <li><strong>Safety Stock:</strong> 1 month buffer</li>
                    <li><strong>Target Coverage:</strong> 5 months</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
