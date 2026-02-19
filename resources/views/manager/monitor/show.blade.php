@extends('layouts.monitor')

@section('title', 'Monitor: ' . ($item->molecule ?? $item->name))

@section('header_switcher')
<select id="itemSwitcher" class="form-select" style="width: 500px; max-width: 50vw; font-size: 1.1rem; padding: 0.4rem 0.75rem; background: #0f1b33; color: #e7eefc; border: 1px solid rgba(255,255,255,0.15); border-radius: 6px;">
    @foreach($allItems ?? [] as $opt)
        <option value="{{ $opt->item_code ?? $opt->atc_code }}" style="background: #0f1b33; color: #e7eefc;" @if(($opt->item_code ?? $opt->atc_code) === ($item->item_code ?? $item->atc_code)) selected @endif>
            {{ $opt->molecule ?? $opt->name }}
        </option>
    @endforeach
</select>
@endsection

@section('header_title')
@endsection

@section('header_subtitle')
@endsection

@section('header_right')
    <span class="badge text-bg-secondary">Manager</span>
    <span class="badge text-bg-dark" id="headerRefresh">Auto-refresh: 30s</span>
@endsection

@section('content')
{{-- ============================================================
     Z-SHAPE LAYOUT FOR MEDICINE MONITOR (Kiosk-Friendly)
     ============================================================ --}}

<div class="row g-3">
    {{-- ============================================================
         TOP ROW: Medicine Identity (Left) + Key KPIs (Right)
         ============================================================ --}}
    <div class="col-12">
        <div class="row g-3">
            {{-- TOP-LEFT: Medicine Identity --}}
            <div class="col-lg-4">
                <div class="stat rounded-3 p-3 h-100">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="h4 mb-1" style="line-height: 1.2;">{{ $item->molecule ?? $item->name }}</div>
                            <div class="muted mb-2">{{ $item->unit }} • {{ $item->item_code ?? $item->atc_code }}</div>
                        </div>
                        <div>
                            <span class="badge badge-action" id="cardStatusBadge" style="font-size: 1rem;">-</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap mt-2">
                        @if($item->category)
                            <span class="badge bg-secondary">{{ $item->category }}</span>
                        @endif
                        <span class="badge bg-dark" id="cardConfidenceBadge">Confidence: -</span>
                    </div>
                </div>
            </div>
            
            {{-- TOP-RIGHT: 4 Key KPI Cards (large numbers) --}}
            <div class="col-lg-8">
                <div class="row g-2">
                    <div class="col-6 col-md-3">
                        <div class="stat stat-kpi rounded-3 p-3 text-center h-100">
                            <div class="label">On Hand</div>
                            <div class="value-xl" id="cardOnHand">-</div>
                            <div class="muted" id="cardUnit">{{ $item->unit }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat stat-kpi rounded-3 p-3 text-center h-100">
                            <div class="label">MOS</div>
                            <div class="value-xl" id="cardMos">-</div>
                            <div class="muted">months of stock</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat stat-kpi rounded-3 p-3 text-center h-100">
                            <div class="label">Stockout ETA</div>
                            <div class="value-lg" id="cardStockoutEta">-</div>
                            <div class="muted" id="cardStockoutSub">projected date</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat stat-kpi rounded-3 p-3 text-center h-100" id="cardRopContainer">
                            <div class="label">ROP</div>
                            <div class="value-lg" id="cardRop">-</div>
                            <div class="muted" id="cardRopStatus">reorder point</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- ============================================================
         MID ROW: Primary Chart (Left) + Action & Notes Panel (Right)
         ============================================================ --}}
    
    {{-- MID-LEFT: Primary Chart (large) --}}
    <div class="col-12 col-xl-8">
        <div class="chart-wrap h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="h5 mb-0"><i class="bi bi-bar-chart-line"></i> 12-Month Consumption & Deliveries</div>
                <div class="muted" id="chartMeta">Last updated: -</div>
            </div>
            <div style="height: 380px;">
                <canvas id="monitorChart"></canvas>
            </div>
        </div>
    </div>
    
    {{-- MID-RIGHT: Action & Notes Panel --}}
    <div class="col-12 col-xl-4">
        <div class="d-flex flex-column gap-3 h-100">
            {{-- Action Card --}}
            <div class="stat rounded-3 p-3">
                <div class="h6 mb-2"><i class="bi bi-lightning-charge"></i> Recommended Action</div>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="badge badge-action" id="cardAction" style="font-size: 1.1rem; padding: 0.5rem 1rem;">-</span>
                    <span class="muted" id="cardSuggestedOrder">Suggested: -</span>
                </div>
                <div class="small">
                    <div class="muted mb-1" id="cardProcurementStart">Start procurement by: -</div>
                    <div class="muted" id="cardLeadTime">Observed lead time: -</div>
                </div>
            </div>
            
            {{-- Data Quality Flags --}}
            <div class="stat rounded-3 p-3" id="dataQualityPanel">
                <div class="h6 mb-2"><i class="bi bi-shield-check"></i> Data Quality</div>
                <div id="dataQualityFlags" class="small">
                    <div class="muted">No issues detected</div>
                </div>
            </div>
            
            {{-- Recent Events --}}
            <div class="stat rounded-3 p-3 flex-grow-1" style="min-height: 180px;">
                <div class="h6 mb-2"><i class="bi bi-clock-history"></i> Last 3 Events</div>
                <div id="recentEventsPanel" class="small">
                    <div class="d-flex justify-content-between py-1 border-bottom border-secondary" id="eventDelivery">
                        <span class="muted">Last Delivery</span>
                        <span id="cardLastDelivery">-</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom border-secondary" id="eventInventory">
                        <span class="muted">Last Inventory</span>
                        <span id="cardLastInventory">-</span>
                    </div>
                    <div class="d-flex justify-content-between py-1" id="eventIssued">
                        <span class="muted">Issued Today</span>
                        <span id="cardIssuedToday">-</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- ============================================================
         BOTTOM ROW: Compact Table (Recent Inventory Logs)
         ============================================================ --}}
    <div class="col-12">
        <div class="table-darkish rounded-3 p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="h6 mb-0"><i class="bi bi-table"></i> Recent Inventory Logs</div>
                <div class="muted">Last 10 entries</div>
            </div>
            <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th class="text-end">Closing</th>
                            <th class="text-end">Physical</th>
                            <th class="text-end">Variance</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody id="activityBody">
                        <tr><td colspan="6" class="muted text-center">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const itemCode = @json($item->item_code ?? $item->atc_code);
    const snapshotUrl = @json(url('manager/monitor/items')) + '/' + encodeURIComponent(itemCode) + '/snapshot';

    let chart = null;

    const palette = {
        consumption: 'rgba(220, 53, 69, 0.75)',
        procurement: 'rgba(13, 110, 253, 0.75)',
        petty: 'rgba(13, 202, 240, 0.75)',
        donation: 'rgba(25, 135, 84, 0.75)'
    };

    function fmt(n) {
        const v = Number(n || 0);
        return v.toLocaleString(undefined, { maximumFractionDigits: 0 });
    }

    function fmt1(n) {
        if (n === null || n === undefined) return '-';
        const v = Number(n);
        return v.toLocaleString(undefined, { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    }

    function actionBadge(action) {
        const el = document.getElementById('cardAction');
        el.className = 'badge badge-action';
        if (action === 'ORDER_NOW') {
            el.classList.add('text-bg-danger');
            el.textContent = 'ORDER NOW';
        } else if (action === 'WATCH') {
            el.classList.add('text-bg-warning');
            el.textContent = 'WATCH';
        } else {
            el.classList.add('text-bg-success');
            el.textContent = 'OK';
        }
    }

    function renderActivity(rows) {
        const body = document.getElementById('activityBody');
        body.innerHTML = '';
        if (!rows || rows.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="muted text-center">No recent events.</td></tr>';
            return;
        }
        rows.forEach((r) => {
            const tr = document.createElement('tr');
            const closing = Number(r.closing_stock || r.quantity || 0);
            const physical = r.physical_count !== undefined ? Number(r.physical_count) : '-';
            const variance = r.variance !== undefined ? Number(r.variance) : '-';
            const varianceClass = variance > 0 ? 'text-danger' : (variance < 0 ? 'text-warning' : 'text-success');
            const varianceText = variance === '-' ? '-' : (variance > 0 ? '+' + variance : variance);
            const status = r.status || (variance === 0 ? 'OK' : (Math.abs(variance) > 10 ? 'Review' : 'Minor'));
            const statusClass = status === 'OK' ? 'bg-success' : (status === 'Review' ? 'bg-danger' : 'bg-warning text-dark');
            
            tr.innerHTML = `
                <td class="muted">${r.date || ''}</td>
                <td>${r.type}${r.source_type ? ' (' + r.source_type + ')' : ''}</td>
                <td class="text-end">${fmt(closing)}</td>
                <td class="text-end">${physical === '-' ? '-' : fmt(physical)}</td>
                <td class="text-end ${varianceClass}">${varianceText}</td>
                <td class="text-center"><span class="badge ${statusClass}" style="font-size: 0.7rem;">${status}</span></td>
            `;
            body.appendChild(tr);
        });
    }

    function ensureChart(labels) {
        if (chart) return;
        const ctx = document.getElementById('monitorChart').getContext('2d');

        chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Consumption', data: [], backgroundColor: palette.consumption },
                    { label: 'Deliveries (Procurement)', data: [], backgroundColor: palette.procurement },
                    { label: 'Deliveries (Petty Cash)', data: [], backgroundColor: palette.petty },
                    { label: 'Deliveries (Donation)', data: [], backgroundColor: palette.donation },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { ticks: { color: 'rgba(231,238,252,0.75)' } },
                    y: { beginAtZero: true, ticks: { color: 'rgba(231,238,252,0.75)' } }
                },
                plugins: {
                    legend: { labels: { color: 'rgba(231,238,252,0.85)' } }
                }
            },
            plugins: [markerPlugin]
        });
    }

    let latestAnnotations = { starts: [], ends: [], monthKeys: [] };

    const markerPlugin = {
        id: 'markerPlugin',
        afterDatasetsDraw(chartInstance) {
            const {ctx, chartArea, scales} = chartInstance;
            const xScale = scales.x;
            const monthKeys = latestAnnotations.monthKeys || [];
            const starts = latestAnnotations.starts || [];
            const ends = latestAnnotations.ends || [];
            if (!monthKeys.length || (!starts.length && !ends.length)) return;

            const toMonthKey = (dateStr) => {
                if (!dateStr) return null;
                return String(dateStr).slice(0, 7);
            };

            const draw = (dateStr, color, prefix, yOff) => {
                const mk = toMonthKey(dateStr);
                const idx = monthKeys.indexOf(mk);
                if (idx < 0) return;
                const x = xScale.getPixelForTick(idx);
                ctx.save();
                ctx.strokeStyle = color;
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(x, chartArea.top);
                ctx.lineTo(x, chartArea.bottom);
                ctx.stroke();
                ctx.fillStyle = color;
                ctx.font = '12px sans-serif';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'top';
                ctx.fillText(prefix + dateStr, x + 4, chartArea.top + 4 + yOff);
                ctx.restore();
            };

            starts.forEach((a) => draw(a.date, 'rgba(255, 193, 7, 0.95)', 'START: ', 0));
            ends.forEach((a) => draw(a.date, 'rgba(255, 255, 255, 0.85)', 'END: ', 16));
        }
    };

    function applySnapshot(s) {
        // Top KPI cards
        document.getElementById('cardOnHand').textContent = fmt(s.cards.on_hand);
        document.getElementById('cardMos').textContent = s.cards.mos === null ? '-' : fmt1(s.cards.mos);
        document.getElementById('cardRop').textContent = fmt(s.cards.reorder_point);
        
        // Stockout ETA
        const stockout = s.cards.projected_stockout_date || '-';
        document.getElementById('cardStockoutEta').textContent = stockout;
        if (stockout !== '-') {
            const stockoutDate = new Date(stockout);
            const today = new Date();
            const daysLeft = Math.ceil((stockoutDate - today) / (1000 * 60 * 60 * 24));
            document.getElementById('cardStockoutSub').textContent = daysLeft <= 30 ? `${daysLeft} days left` : 'projected date';
        }
        
        // ROP status indicator
        const onHand = Number(s.cards.on_hand || 0);
        const rop = Number(s.cards.reorder_point || 0);
        const ropContainer = document.getElementById('cardRopContainer');
        const ropStatus = document.getElementById('cardRopStatus');
        if (onHand <= rop && rop > 0) {
            ropContainer.classList.add('stat-danger');
            ropStatus.textContent = 'BELOW ROP';
        } else {
            ropContainer.classList.remove('stat-danger');
            ropStatus.textContent = 'reorder point';
        }
        
        // Status badge (top-left card)
        const statusBadge = document.getElementById('cardStatusBadge');
        statusBadge.className = 'badge badge-action';
        if (s.cards.action === 'ORDER_NOW') {
            statusBadge.classList.add('text-bg-danger');
            statusBadge.textContent = 'CRITICAL';
        } else if (s.cards.action === 'WATCH') {
            statusBadge.classList.add('text-bg-warning');
            statusBadge.textContent = 'WATCH';
        } else {
            statusBadge.classList.add('text-bg-success');
            statusBadge.textContent = 'OK';
        }
        
        // Confidence badge
        document.getElementById('cardConfidenceBadge').textContent = `Confidence: ${s.cards.confidence || '-'}`;
        
        // Action panel
        actionBadge(s.cards.action);
        document.getElementById('cardSuggestedOrder').textContent = `Suggested Qty: ${fmt(s.cards.suggested_order_qty)}`;
        
        const rec = s.cards.recommended_procurement_start_date || '-';
        document.getElementById('cardProcurementStart').textContent = `Start procurement by: ${rec}`;
        document.getElementById('cardLeadTime').textContent = `Observed lead time: ${s.cards.observed_lead_time_months || '-'} months`;
        
        // Recent events panel
        document.getElementById('cardIssuedToday').textContent = fmt(s.cards.issued_today);
        if (s.cards.last_delivery) {
            document.getElementById('cardLastDelivery').textContent = `${s.cards.last_delivery.date} (${fmt(s.cards.last_delivery.qty)})`;
        } else {
            document.getElementById('cardLastDelivery').textContent = '-';
        }
        document.getElementById('cardLastInventory').textContent = s.cards.data_freshness?.last_update || '-';
        
        // Chart metadata
        document.getElementById('chartMeta').textContent = s.cards.data_freshness?.last_update ? 
            ('Last updated: ' + s.cards.data_freshness.last_update) : 'Last updated: -';

        ensureChart(s.chart.labels);
        chart.data.labels = s.chart.labels;
        chart.data.datasets[0].data = s.chart.series.consumption;
        chart.data.datasets[1].data = s.chart.series.delivery_procurement;
        chart.data.datasets[2].data = s.chart.series.delivery_petty_cash;
        chart.data.datasets[3].data = s.chart.series.delivery_donation;

        latestAnnotations = {
            monthKeys: s.chart.month_keys || [],
            starts: s.chart.annotations.procurement_starts || [],
            ends: s.chart.annotations.procurement_ends || [],
        };

        chart.update();
        renderActivity(s.activity);
    }

    async function refresh() {
        const res = await fetch(snapshotUrl, { headers: { 'Accept': 'application/json' }});
        if (!res.ok) return;
        const s = await res.json();
        applySnapshot(s);
    }

    refresh();
    setInterval(refresh, 30000);

    // Item switcher: navigate to selected item's monitor page
    const switcher = document.getElementById('itemSwitcher');
    if (switcher) {
        switcher.addEventListener('change', function () {
            const newCode = this.value;
            if (newCode) {
                window.location.href = @json(url('manager/monitor/items')) + '/' + encodeURIComponent(newCode);
            }
        });
    }
})();
</script>
@endpush
