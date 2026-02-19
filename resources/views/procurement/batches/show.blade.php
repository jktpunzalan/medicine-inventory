@extends('layouts.app')

@section('title', 'Procurement Workspace - Medicine Inventory System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1"><i class="bi bi-bag-check"></i> {{ $batch->title }}</h1>
        <div>
            @if($batch->status === 'finalized')
                <span class="badge bg-success">Finalized</span>
            @else
                <span class="badge bg-secondary">Draft</span>
            @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('manager.procurement.batches') }}" class="btn btn-outline-secondary">Batches</a>
        <a href="{{ route('manager.procurement.export', $batch) }}" class="btn btn-success">
            <i class="bi bi-download"></i> Export PPMP (XLSX)
        </a>
        @if($batch->status !== 'finalized')
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#finalizeModal">
                <i class="bi bi-flag"></i> Finalize / Start Procurement
            </button>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card primary h-100">
            <div class="card-body">
                <h6 class="text-muted mb-1">Total Estimated Budget</h6>
                <h3 class="mb-0">₱ {{ number_format($totalBudget, 2) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card success h-100">
            <div class="card-body">
                <h6 class="text-muted mb-1">Number of Items</h6>
                <h3 class="mb-0">{{ number_format($itemCount) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="text-muted mb-1">Status</h6>
                <h3 class="mb-0">{{ ucfirst($batch->status) }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="text-muted mb-1">Started At</h6>
                <h3 class="mb-0">
                    @if($batch->started_at)
                        {{ $batch->started_at->format('M d, Y h:i A') }}
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </h3>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Add Medicine</label>
                <input type="text" id="itemSearch" class="form-control" placeholder="Search medicine name..." @if($batch->status==='finalized') disabled @endif>
                <div id="itemSearchResults" class="list-group mt-2" style="display:none;"></div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Restock Rule</label>
                <select class="form-select" id="autoMode" @if($batch->status==='finalized') disabled @endif>
                    <option value="forecast">Forecast-based (Suggested Order &gt; 0)</option>
                    <option value="reorder_level">Below Reorder Level (On Hand ≤ Reorder Level)</option>
                </select>
            </div>
            <div class="col-md-3">
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-secondary" id="autoPopulateBtn" @if($batch->status==='finalized') disabled @endif>
                        <i class="bi bi-magic"></i> Auto-populate Restock List
                    </button>
                    <button class="btn btn-outline-primary" id="refreshSnapshotsBtn" @if($batch->status==='finalized') disabled @endif>
                        <i class="bi bi-arrow-clockwise"></i> Refresh Snapshots
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <strong><i class="bi bi-table"></i> Current Procurement List</strong>
        <div class="d-flex align-items-center gap-2">
            <small class="text-muted">Edits are saved instantly</small>
            @if($batch->status !== 'finalized')
                <button type="button" class="btn btn-sm btn-outline-danger" id="removeAllBtn">
                    <i class="bi bi-trash"></i> Remove all
                </button>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle" id="procurementTable">
                <thead class="table-light">
                    <tr>
                        <th>Medicine Name</th>
                        <th class="text-end">On Hand</th>
                        <th class="text-end">Avg Monthly</th>
                        <th class="text-end">Prev Month</th>
                        <th class="text-end">Qty Needed</th>
                        @if($batch->status === 'finalized')
                            <th>Outcome</th>
                            <th>End Date</th>
                        @endif
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Cost</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batch->lines as $line)
                        <tr data-line-id="{{ $line->id }}">
                            <td>
                                <div class="d-flex align-items-start gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary js-forecast-details"
                                        title="Forecast Details"
                                        aria-label="Forecast Details"
                                        data-bs-toggle="modal"
                                        data-bs-target="#forecastDetailsModal"
                                        data-url="{{ route('manager.forecasting.show.atc', $line->item_id) }}?embed=1"
                                        data-name="{{ $line->medicine_name_snapshot }}"
                                    >
                                        <i class="bi bi-graph-up"></i>
                                    </button>

                                    <div>
                                        <strong>{{ $line->medicine_name_snapshot }}</strong>
                                        <br><small class="text-muted">{{ $line->item_id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">{{ number_format($line->on_hand_snapshot ?? 0, 0) }}</td>
                            <td class="text-end">{{ number_format($line->avg_monthly_consumption_snapshot ?? 0, 0) }}</td>
                            <td class="text-end">{{ number_format($line->prev_month_consumption_snapshot ?? 0, 0) }}</td>
                            <td class="text-end">
                                <input type="number" class="form-control form-control-sm text-end qty-input" value="{{ $line->quantity_needed }}" min="0" @if($batch->status==='finalized') disabled @endif>
                            </td>
                            @if($batch->status === 'finalized')
                                <td>
                                    <select class="form-select form-select-sm outcome-status">
                                        <option value="pending" @selected(($line->outcome_status ?? 'pending') === 'pending')>Pending</option>
                                        <option value="awarded" @selected(($line->outcome_status ?? 'pending') === 'awarded')>Awarded</option>
                                        <option value="failed" @selected(($line->outcome_status ?? 'pending') === 'failed')>Failed</option>
                                        <option value="cancelled" @selected(($line->outcome_status ?? 'pending') === 'cancelled')>Cancelled</option>
                                    </select>
                                </td>
                                <td>
                                    @if($line->end_date)
                                        <span class="end-date-text">{{ $line->end_date->format('Y-m-d') }}</span>
                                    @else
                                        <span class="text-muted end-date-text">-</span>
                                    @endif
                                </td>
                            @endif
                            <td class="text-end">
                                <input type="number" step="0.01" class="form-control form-control-sm text-end cost-input" value="{{ $line->unit_cost }}" min="0" @if($batch->status==='finalized') disabled @endif>
                            </td>
                            <td class="text-end total-cell">₱ {{ number_format($line->total_cost ?? 0, 2) }}</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-danger remove-btn" @if($batch->status==='finalized') disabled @endif>
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4" id="emptyRow">No items yet. Add a medicine above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            <h5 class="mb-2">Activity Log</h5>
            <div class="list-group">
                <div class="list-group-item d-flex justify-content-between">
                    <span>Created</span>
                    <span class="text-muted">{{ $batch->created_at->format('M d, Y h:i A') }} by {{ $batch->creator?->name }}</span>
                </div>
                <div class="list-group-item d-flex justify-content-between">
                    <span>Finalized</span>
                    <span class="text-muted">
                        @if($batch->finalized_at)
                            {{ $batch->finalized_at->format('M d, Y h:i A') }} by {{ $batch->finalizer?->name }}
                        @else
                            -
                        @endif
                    </span>
                </div>
                <div class="list-group-item d-flex justify-content-between">
                    <span>Started</span>
                    <span class="text-muted">
                        @if($batch->started_at)
                            {{ $batch->started_at->format('M d, Y h:i A') }}
                        @else
                            -
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="finalizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Finalize / Start Procurement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Finalizing will log the start timestamp and lock the procurement list from edits.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="{{ route('manager.procurement.finalize', $batch) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Finalize</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="forecastDetailsModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" data-bs-scroll="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="forecastDetailsTitle">Forecast Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe
                    id="forecastDetailsFrame"
                    title="Forecast Details"
                    src="about:blank"
                    style="width: 100%; height: 100%; border: 0;"
                ></iframe>
            </div>
            <div class="modal-footer">
                <a href="#" class="btn btn-outline-secondary" id="forecastDetailsOpenNew" target="_blank" rel="noopener">Open in new tab</a>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    #forecastDetailsModal {
        pointer-events: none;
    }
    #forecastDetailsModal .modal-dialog {
        pointer-events: auto;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const batchId = {{ (int) $batch->id }};
    const isFinalized = {{ $batch->status === 'finalized' ? 'true' : 'false' }};
    const csrf = '{{ csrf_token() }}';

    const forecastModalEl = document.getElementById('forecastDetailsModal');
    const forecastFrameEl = document.getElementById('forecastDetailsFrame');
    const forecastTitleEl = document.getElementById('forecastDetailsTitle');
    const forecastOpenNewEl = document.getElementById('forecastDetailsOpenNew');

    const searchInput = document.getElementById('itemSearch');
    const resultsEl = document.getElementById('itemSearchResults');
    const table = document.getElementById('procurementTable');
    const refreshBtn = document.getElementById('refreshSnapshotsBtn');
    const autoModeEl = document.getElementById('autoMode');
    const autoBtn = document.getElementById('autoPopulateBtn');
    const removeAllBtn = document.getElementById('removeAllBtn');

    function peso(n) {
        const v = Number(n || 0);
        return '₱ ' + v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function api(url, options) {
        const res = await fetch(url, {
            ...options,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
                ...(options && options.headers ? options.headers : {})
            }
        });

        const payload = await res.json().catch(() => null);
        if (!res.ok) {
            const msg = payload && (payload.message || payload.error) ? (payload.message || payload.error) : 'Request failed.';
            throw new Error(msg);
        }
        return payload;
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-forecast-details');
        if (!btn) return;

        const url = btn.getAttribute('data-url');
        const name = btn.getAttribute('data-name');

        if (forecastTitleEl) {
            forecastTitleEl.textContent = name ? `Forecast Details: ${name}` : 'Forecast Details';
        }
        if (forecastOpenNewEl) {
            forecastOpenNewEl.setAttribute('href', url || '#');
        }
        if (forecastFrameEl) {
            forecastFrameEl.setAttribute('src', url || 'about:blank');
        }
    });

    if (forecastModalEl) {
        forecastModalEl.addEventListener('hidden.bs.modal', () => {
            if (forecastFrameEl) {
                forecastFrameEl.setAttribute('src', 'about:blank');
            }
            if (forecastOpenNewEl) {
                forecastOpenNewEl.setAttribute('href', '#');
            }
            if (forecastTitleEl) {
                forecastTitleEl.textContent = 'Forecast Details';
            }
        });
    }

    function hideResults() {
        resultsEl.style.display = 'none';
        resultsEl.innerHTML = '';
    }

    function showResults(items) {
        resultsEl.innerHTML = '';
        if (!items || items.length === 0) {
            hideResults();
            return;
        }

        items.forEach((it) => {
            const a = document.createElement('button');
            a.type = 'button';
            a.className = 'list-group-item list-group-item-action';
            a.textContent = (it.molecule || it.name) + ' (' + it.atc_code + ')';
            a.addEventListener('click', async () => {
                try {
                    await api(`{{ url('manager/procurement/api/batches') }}/${batchId}/lines`, {
                        method: 'POST',
                        body: JSON.stringify({ item_id: it.atc_code })
                    });
                    window.location.reload();
                } catch (e) {
                    alert(e.message);
                }
            });
            resultsEl.appendChild(a);
        });

        resultsEl.style.display = 'block';
    }

    if (searchInput && !isFinalized) {
        let timer = null;
        searchInput.addEventListener('input', () => {
            const q = (searchInput.value || '').trim();
            clearTimeout(timer);
            if (!q) {
                hideResults();
                return;
            }
            timer = setTimeout(async () => {
                try {
                    const payload = await api(`{{ route('manager.procurement.api.items.search') }}?q=${encodeURIComponent(q)}`, { method: 'GET' });
                    showResults(payload.data || []);
                } catch (e) {
                    hideResults();
                }
            }, 200);
        });

        document.addEventListener('click', (e) => {
            if (!resultsEl.contains(e.target) && e.target !== searchInput) {
                hideResults();
            }
        });
    }

    table.addEventListener('change', async (e) => {
        const row = e.target.closest('tr[data-line-id]');
        if (!row) return;
        const lineId = row.getAttribute('data-line-id');

        if (e.target.classList.contains('qty-input') || e.target.classList.contains('cost-input')) {
            if (isFinalized) return;
            const qty = row.querySelector('.qty-input').value;
            const cost = row.querySelector('.cost-input').value;

            try {
                const payload = await api(`{{ url('manager/procurement/api/lines') }}/${lineId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        quantity_needed: qty === '' ? null : Number(qty),
                        unit_cost: cost === '' ? null : Number(cost)
                    })
                });

                row.querySelector('.total-cell').textContent = peso(payload.data.total_cost);
            } catch (err) {
                alert(err.message);
            }
        }

        if (e.target.classList.contains('outcome-status')) {
            if (!isFinalized) return;
            const outcome = row.querySelector('.outcome-status')?.value;

            try {
                await api(`{{ url('manager/procurement/api/lines') }}/${lineId}`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        outcome_status: outcome === '' ? null : outcome
                    })
                });
            } catch (err) {
                alert(err.message);
            }
        }
    });

    table.addEventListener('click', async (e) => {
        if (isFinalized) return;
        if (!e.target.classList.contains('remove-btn')) return;
        const row = e.target.closest('tr[data-line-id]');
        if (!row) return;
        const lineId = row.getAttribute('data-line-id');

        if (!confirm('Remove this item from procurement list?')) return;

        try {
            await api(`{{ url('manager/procurement/api/lines') }}/${lineId}`, { method: 'DELETE' });
            window.location.reload();
        } catch (err) {
            alert(err.message);
        }
    });

    if (refreshBtn && !isFinalized) {
        refreshBtn.addEventListener('click', async () => {
            try {
                await api(`{{ url('manager/procurement/api/batches') }}/${batchId}/refresh-snapshots`, { method: 'POST' });
                window.location.reload();
            } catch (e) {
                alert(e.message);
            }
        });
    }

    if (autoBtn && !isFinalized) {
        autoBtn.addEventListener('click', async () => {
            const mode = autoModeEl ? autoModeEl.value : 'forecast';
            if (!confirm('Auto-populate will add all medicines that need restocking into this batch. Continue?')) {
                return;
            }
            autoBtn.disabled = true;
            try {
                const payload = await api(`{{ url('manager/procurement/api/batches') }}/${batchId}/auto-populate`, {
                    method: 'POST',
                    body: JSON.stringify({ mode })
                });
                alert(`Added: ${payload.added}. Skipped: ${payload.skipped}.`);
                window.location.reload();
            } catch (e) {
                alert(e.message);
            } finally {
                autoBtn.disabled = false;
            }
        });
    }

    if (removeAllBtn && !isFinalized) {
        removeAllBtn.addEventListener('click', async () => {
            if (!confirm('Remove all items from the current procurement list?')) {
                return;
            }

            removeAllBtn.disabled = true;
            try {
                await api(`{{ url('manager/procurement/api/batches') }}/${batchId}/lines`, { method: 'DELETE' });
                window.location.reload();
            } catch (e) {
                alert(e.message);
            } finally {
                removeAllBtn.disabled = false;
            }
        });
    }
})();
</script>
@endpush
