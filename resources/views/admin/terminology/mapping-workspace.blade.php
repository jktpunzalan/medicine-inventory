@extends('admin.layouts.app')

@section('title', 'Terminology Mapping Workspace - Admin Panel')

@section('styles')
<style>
    .workspace-intro {
        border-radius: 12px;
    }

    .entry-list {
        min-height: 420px;
        border: 1px dashed #bfc3d4;
        border-radius: 12px;
        padding: 12px;
        background: #f8fafc;
        overflow-y: auto;
    }

    .entry-card {
        border-radius: 10px;
        border: 1px solid #d7dce9;
        padding: 10px 12px;
        background: #fff;
        box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
        margin-bottom: 10px;
        cursor: grab;
    }

    .entry-card:active {
        cursor: grabbing;
    }

    .entry-card .badge {
        font-size: 0.7rem;
    }

    .mapping-board {
        min-height: 420px;
        border: 2px dashed #cbd5f5;
        border-radius: 16px;
        padding: 16px;
        background: linear-gradient(130deg, rgba(99, 102, 241, 0.08), rgba(129, 140, 248, 0.12));
        overflow-y: auto;
    }

    .mapping-card {
        border-radius: 14px;
        border: 1px solid rgba(79, 70, 229, 0.2);
        background: #fff;
        box-shadow: 0 12px 30px rgba(79, 70, 229, 0.08);
    }

    .drop-highlight {
        border-color: #6366f1 !important;
        background: rgba(99, 102, 241, 0.08) !important;
    }

    .target-dropzone {
        min-height: 80px;
        border: 1px dashed #cbd5f5;
        border-radius: 12px;
        padding: 12px;
        background: #f8fafc;
    }

    .target-chip {
        border-radius: 30px;
        padding: 6px 12px;
        background: rgba(16, 185, 129, 0.15);
        color: #047857;
        display: inline-flex;
        align-items: center;
        margin: 4px;
        gap: 6px;
    }

    .target-chip button {
        border: none;
        background: transparent;
        color: #047857;
        font-weight: bold;
    }

    .empty-state {
        text-align: center;
        color: #64748b;
        padding: 30px 12px;
    }

    .workspace-toolbar .form-select {
        min-width: 220px;
    }

    .mapping-card select,
    .mapping-card textarea {
        border-radius: 10px;
    }

    .mapping-card .card-body {
        padding: 16px;
    }

    .mapping-card hr {
        margin: 14px 0;
    }

    .mapping-card .control-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: #475569;
    }

    .mapping-card .card-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: #312e81;
    }

    .mapping-card .source-details,
    .mapping-card .target-details {
        font-size: 0.85rem;
    }

    .workspace-actions {
        position: sticky;
        bottom: 0;
        background: rgba(248, 250, 252, 0.9);
        border-top: 1px solid rgba(148, 163, 184, 0.2);
        padding: 16px;
        border-radius: 0 0 16px 16px;
        backdrop-filter: blur(8px);
    }

    .badge-standard {
        background: rgba(79, 70, 229, 0.12);
        color: #4338ca;
        border-radius: 20px;
        padding: 4px 10px;
        font-size: 0.75rem;
    }

    .selected-reminder {
        font-size: 0.8rem;
        color: #4c1d95;
        margin-top: 6px;
    }

    .mapping-card.flash {
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.3);
        animation: flash-highlight 1.3s ease;
    }

    @keyframes flash-highlight {
        0% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.45); }
        50% { box-shadow: 0 0 0 8px rgba(99, 102, 241, 0.15); }
        100% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.0); }
    }
</style>
@endsection

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h2><i class="bi bi-kanban"></i> Terminology Mapping Workspace</h2>
        <p class="text-muted">Drag and drop entries between standards to rapidly create consistent mappings.</p>
    </div>
    <a href="{{ route('admin.terminology.mappings') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Mapping List
    </a>
</div>

<div class="workspace-intro alert alert-info">
    <div class="d-flex">
        <div class="me-3">
            <i class="bi bi-lightbulb" style="font-size: 2rem;"></i>
        </div>
        <div>
            <h5 class="mb-1">How it works</h5>
            <ul class="mb-0">
                <li>Select the source and target standards you want to align.</li>
                <li>Search for entries on the left and right, then drag them into the middle workspace.</li>
                <li>Each workspace card groups one source entry with one or more target entries.</li>
                <li>Customize mapping type, confidence, status, and linked system item before saving.</li>
            </ul>
        </div>
        <div class="mt-3">
            <p class="mb-1"><strong>Approval workflow:</strong> Admins can mark mappings as <span class="badge bg-success">Active</span> once reviewed. Choose <em>Pending Review</em> to flag items that still need validation.</p>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body workspace-toolbar">
        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <label class="form-label">Source Standard</label>
                <select id="source_standard_select" class="form-select">
                    <option value="">Select source standard...</option>
                    @foreach($standards as $standard)
                        <option value="{{ $standard->id }}">
                            {{ $standard->standard_name }} ({{ $standard->standard_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Target Standard</label>
                <select id="target_standard_select" class="form-select">
                    <option value="">Select target standard...</option>
                    @foreach($standards as $standard)
                        <option value="{{ $standard->id }}">
                            {{ $standard->standard_name }} ({{ $standard->standard_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Default Mapping Settings</label>
                <div class="d-flex gap-2">
                    <select id="default_mapping_type" class="form-select">
                        <option value="exact" selected>Exact</option>
                        <option value="partial">Partial</option>
                        <option value="related">Related</option>
                        <option value="custom">Custom</option>
                    </select>
                    <select id="default_confidence" class="form-select">
                        <option value="high" selected>High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="selected-reminder" id="selected_standards_summary"></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Source Entries</h5>
                        <small class="text-white-50">Browse and drag entries from this list</small>
                    </div>
                    <button type="button" id="source_search_btn" class="btn btn-sm btn-light">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="source_query" class="form-control" placeholder="Search code, name, or brand..." autocomplete="off">
                </div>
                <div id="source_entry_list" class="entry-list">
                    <div class="empty-state">
                        <i class="bi bi-list-ul" style="font-size: 2rem;"></i>
                        <p class="mt-2 mb-0">Choose a source standard to load its entries.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-gradient bg-white text-primary border-0">
                <h5 class="mb-0"><i class="bi bi-kanban"></i> Mapping Board</h5>
                <small class="text-muted">Drop a source entry here, then add one or more targets.</small>
            </div>
            <div class="card-body">
                <div id="mapping_board" class="mapping-board">
                    <div class="empty-state">
                        <i class="bi bi-arrows-move" style="font-size: 2.5rem;"></i>
                        <p class="mt-2 mb-0">Drag a source entry into the workspace to create your first mapping card.</p>
                    </div>
                </div>
            </div>
            <div class="workspace-actions d-flex justify-content-between align-items-center">
                <div>
                    <strong>Ready to save?</strong>
                    <span class="text-muted" id="workspace_summary">No mappings queued.</span>
                </div>
                <button type="button" id="save_mappings_btn" class="btn btn-primary">
                    <i class="bi bi-cloud-upload"></i> Save Mappings
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-box-arrow-right"></i> Target Entries</h5>
                        <small class="text-white-50">Browse and drag entries into mapping cards</small>
                    </div>
                    <button type="button" id="target_search_btn" class="btn btn-sm btn-light">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" id="target_query" class="form-control" placeholder="Search code, name, or brand..." autocomplete="off">
                </div>
                <div id="target_entry_list" class="entry-list">
                    <div class="empty-state">
                        <i class="bi bi-list-ul" style="font-size: 2rem;"></i>
                        <p class="mt-2 mb-0">Choose a target standard to load its entries.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<template id="mapping_card_template">
    <div class="mapping-card card mb-3" data-source-entry-id="">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div class="source-section flex-grow-1 me-3">
                    <h6 class="card-title mb-1"><i class="bi bi-database"></i> Source Entry</h6>
                    <div class="source-details text-muted small">Drop a source entry here.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger remove-card" title="Remove card">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <hr>

            <div>
                <h6 class="card-title mb-1 text-success"><i class="bi bi-diagram-3"></i> Target Entries</h6>
                <div class="target-dropzone">
                    <div class="target-list text-muted small">Drop target entries here.</div>
                </div>
            </div>

            <hr>

            <div class="row g-2">
                <div class="col-md-4">
                    <label class="control-label">Mapping Type</label>
                    <select class="form-select form-select-sm mapping-type">
                        <option value="exact">Exact</option>
                        <option value="partial">Partial</option>
                        <option value="related">Related</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="control-label">Confidence</label>
                    <select class="form-select form-select-sm mapping-confidence">
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="control-label">Status</label>
                    <select class="form-select form-select-sm mapping-status">
                        <option value="pending_review">Pending Review</option>
                        <option value="active">Active</option>
                        <option value="deprecated">Deprecated</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="control-label">Linked System Item (optional)</label>
                    <select class="form-select form-select-sm mapping-system-item">
                        <option value="">-- None --</option>
                        @foreach($items as $item)
                            <option value="{{ $item->atc_code }}">{{ $item->atc_code }} &mdash; {{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="control-label">Notes</label>
                    <textarea class="form-control mapping-notes" rows="2" placeholder="Optional notes or justification"></textarea>
                </div>
            </div>
        </div>
    </div>
</template>

<div id="workspace_feedback" class="mt-3"></div>

@endsection

@section('scripts')
<script>
    (function () {
        const searchRoute = @json(route('admin.terminology.entries.search'));
        const bulkStoreRoute = @json(route('admin.terminology.mappings.bulk-store'));
        const existingMappings = @json($existingMappings ?? []);
        const initialState = @json($initialState ?? []);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const sourceStandardSelect = document.getElementById('source_standard_select');
        const targetStandardSelect = document.getElementById('target_standard_select');
        const selectedSummary = document.getElementById('selected_standards_summary');

        const sourceList = document.getElementById('source_entry_list');
        const targetList = document.getElementById('target_entry_list');
        const mappingBoard = document.getElementById('mapping_board');
        const workspaceFeedback = document.getElementById('workspace_feedback');
        const workspaceSummary = document.getElementById('workspace_summary');

        const sourceQuery = document.getElementById('source_query');
        const targetQuery = document.getElementById('target_query');

        const cardTemplate = document.getElementById('mapping_card_template');

        const defaultMappingType = document.getElementById('default_mapping_type');
        const defaultConfidence = document.getElementById('default_confidence');

        let mappingCards = [];
        let sourceEntries = [];
        let targetEntries = [];
        const assignedTargetIds = new Set();
        let currentBatchId = initialState.mapping_batch_id || null;

        sourceStandardSelect.addEventListener('change', async () => {
            assignedTargetIds.clear();
            resetBoard();
            await loadEntries('source');
            updateSelectedSummary();
        });

        targetStandardSelect.addEventListener('change', async () => {
            assignedTargetIds.clear();
            resetBoard();
            await loadEntries('target');
            renderEntries('target');
            updateSelectedSummary();
        });

        sourceQuery.addEventListener('input', () => renderEntries('source'));
        targetQuery.addEventListener('input', () => renderEntries('target'));

        document.getElementById('source_search_btn').addEventListener('click', () => loadEntries('source'));
        document.getElementById('target_search_btn').addEventListener('click', () => loadEntries('target'));

        targetList.addEventListener('dragover', event => {
            if (event.dataTransfer?.types?.includes('application/json')) {
                event.preventDefault();
            }
        });

        targetList.addEventListener('drop', event => {
            event.preventDefault();
            try {
                const data = JSON.parse(event.dataTransfer.getData('application/json'));
                if (data.type === 'target-chip') {
                    removeChipFromCard(data.sourceCardUid, data.entry.id, { removeFromSet: true });
                    renderEntries('target');
                    updateWorkspaceSummary();
                }
            } catch (error) {
                console.error('Failed to handle drop on target list', error);
            }
        });

        mappingBoard.addEventListener('dragover', event => {
            if (!sourceStandardSelect.value || !targetStandardSelect.value) {
                return;
            }
            event.preventDefault();
            mappingBoard.classList.add('drop-highlight');
        });

        mappingBoard.addEventListener('dragleave', () => {
            mappingBoard.classList.remove('drop-highlight');
        });

        mappingBoard.addEventListener('drop', event => {
            event.preventDefault();
            mappingBoard.classList.remove('drop-highlight');

            if (!sourceStandardSelect.value || !targetStandardSelect.value) {
                alert('Select both source and target standards first.');
                return;
            }

            try {
                const data = JSON.parse(event.dataTransfer.getData('application/json'));
                if (data.type === 'source') {
                    addMappingCard(data.entry);
                }
            } catch (error) {
                console.error('Failed to parse drop data', error);
            }
        });

        document.getElementById('save_mappings_btn').addEventListener('click', handleSaveMappings);

        async function handleSaveMappings() {
            if (!sourceStandardSelect.value || !targetStandardSelect.value) {
                alert('Please choose both source and target standards before saving.');
                return;
            }

            const payload = buildPayload();

            if (!payload.mappings.length) {
                alert('Add at least one mapping before saving.');
                return;
            }

            workspaceFeedback.innerHTML = `
                <div class="alert alert-info">
                    <div class="spinner-border spinner-border-sm me-2"></div>
                    Saving ${payload.mappings.length} mapping(s)...
                </div>
            `;

            try {
                const response = await fetch(bulkStoreRoute, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload)
                });

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({ message: 'Failed to save mappings.' }));
                    throw new Error(errorData.message || 'Failed to save mappings.');
                }

                const result = await response.json();

                currentBatchId = result.mapping_batch_id || currentBatchId;
                initialState.mapping_batch_id = currentBatchId;

                workspaceFeedback.innerHTML = `
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>
                        ${result.message} Created: ${result.created}, Updated: ${result.updated}, Skipped: ${result.skipped}.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;

                assignedTargetIds.clear();
                resetBoard();
                renderEntries('target');
            } catch (error) {
                console.error(error);
                workspaceFeedback.innerHTML = `
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        ${error.message || 'Failed to save mappings. Please try again.'}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;
            }
        }

        updateSelectedSummary();

        async function loadEntries(side) {
            const standardSelect = side === 'source' ? sourceStandardSelect : targetStandardSelect;
            const listContainer = side === 'source' ? sourceList : targetList;

            if (!standardSelect.value) {
                setEmptyState(listContainer, `Choose a ${side} standard to load its entries.`);
                if (side === 'source') {
                    sourceEntries = [];
                } else {
                    targetEntries = [];
                }
                return;
            }

            setLoadingState(listContainer, 'Loading entries...');

            try {
                const url = new URL(searchRoute, window.location.origin);
                url.searchParams.set('standard_id', standardSelect.value);
                url.searchParams.set('search', '');
                url.searchParams.set('limit', '5000');

                const response = await fetch(url.toString(), {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load entries');
                }

                const entries = await response.json();

                if (side === 'source') {
                    sourceEntries = entries.map(entry => ({
                        ...entry,
                        mappings: existingMappings[entry.id] || []
                    }));
                } else {
                    targetEntries = entries;
                }

                renderEntries(side);
            } catch (error) {
                console.error(error);
                setEmptyState(listContainer, 'Error loading entries. Please try again.');
            }
        }

        function renderEntries(side) {
            const entries = side === 'source' ? sourceEntries : targetEntries;
            const queryInput = side === 'source' ? sourceQuery : targetQuery;
            const container = side === 'source' ? sourceList : targetList;
            const query = (queryInput.value || '').trim().toLowerCase();

            if (!entries.length) {
                setEmptyState(container, `Choose a ${side} standard to load its entries.`);
                return;
            }

            const filtered = entries.filter(entry => {
                if (side === 'target' && assignedTargetIds.has(Number(entry.id))) {
                    return false;
                }

                if (!query) {
                    return true;
                }

                return [entry.code, entry.name, entry.brand_name]
                    .filter(Boolean)
                    .some(value => value.toLowerCase().includes(query));
            });

            if (!filtered.length) {
                setEmptyState(container, 'No entries matched your filter.');
                return;
            }

            container.innerHTML = '';
            filtered.forEach(entry => container.appendChild(createEntryCard(entry, side)));
        }

        function createEntryCard(entry, side) {
            const card = document.createElement('div');
            card.className = 'entry-card';
            card.draggable = true;
            card.dataset.entry = JSON.stringify(entry);
            card.dataset.entryId = entry.id;

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge-standard">${entry.code || 'No Code'}</span>
                            ${entry.brand_name ? `<span class="badge bg-light text-dark">${entry.brand_name}</span>` : ''}
                        </div>
                        <div class="fw-semibold mt-1">${entry.name || 'Unnamed entry'}</div>
                        ${entry.dosage_form ? `<div class="text-muted small">${entry.dosage_form}${entry.strength ? ' • ' + entry.strength : ''}</div>` : ''}
                        ${entry.classification ? `<div class="text-muted small">Classification: ${entry.classification}</div>` : ''}
                        ${entry.manufacturer ? `<div class="text-muted small">Manufacturer: ${entry.manufacturer}</div>` : ''}
                        ${entry.registration_number ? `<div class="text-muted small">Reg. No.: ${entry.registration_number}</div>` : ''}
                        ${entry.registration_date ? `<div class="text-muted small">Registered: ${entry.registration_date}</div>` : ''}
                        ${entry.expiry_date ? `<div class="text-muted small">Expiry: ${entry.expiry_date}</div>` : ''}
                    </div>
                    <i class="bi bi-grip-vertical text-muted"></i>
                </div>
            `;

            card.addEventListener('dragstart', event => {
                event.dataTransfer.effectAllowed = 'copy';
                event.dataTransfer.setData('application/json', JSON.stringify({ type: side, entry }));
            });

            return card;
        }

        function addMappingCard(sourceEntry) {
            const fragment = cardTemplate.content.cloneNode(true);
            const card = fragment.querySelector('.mapping-card');
            card.dataset.mappingUid = `mapping-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
            card.dataset.sourceEntryId = sourceEntry.id;

            card.querySelector('.source-details').innerHTML = `
                <div class="fw-semibold">${sourceEntry.name || 'Unnamed entry'}</div>
                <div class="text-muted">${sourceEntry.code || 'No code'}${sourceEntry.brand_name ? ' • ' + sourceEntry.brand_name : ''}</div>
            `;

            card.querySelector('.mapping-type').value = defaultMappingType.value;
            card.querySelector('.mapping-confidence').value = defaultConfidence.value;

            const targetDropzone = card.querySelector('.target-dropzone');

            targetDropzone.addEventListener('dragover', event => {
                event.preventDefault();
                targetDropzone.classList.add('drop-highlight');
            });

            targetDropzone.addEventListener('dragleave', () => {
                targetDropzone.classList.remove('drop-highlight');
            });

            targetDropzone.addEventListener('drop', event => {
                event.preventDefault();
                targetDropzone.classList.remove('drop-highlight');

                try {
                    const data = JSON.parse(event.dataTransfer.getData('application/json'));

                    if (data.type === 'target') {
                        addTargetToCard(card, data.entry);
                    } else if (data.type === 'target-chip') {
                        removeChipFromCard(data.sourceCardUid, data.entry.id, { removeFromSet: false });
                        addTargetToCard(card, data.entry, { isMove: true });
                    }
                } catch (error) {
                    console.error('Failed to parse target drop data', error);
                }
            });

            card.querySelector('.remove-card').addEventListener('click', () => {
                card.querySelectorAll('.target-chip').forEach(chip => {
                    assignedTargetIds.delete(Number(chip.dataset.entryId));
                });
                card.remove();
                mappingCards = mappingCards.filter(existing => existing !== card);
                renderEntries('target');
                if (!mappingCards.length) {
                    resetBoard();
                }
                updateWorkspaceSummary();
            });

            if (!mappingCards.length && mappingBoard.querySelector('.empty-state')) {
                mappingBoard.innerHTML = '';
            }

            mappingBoard.appendChild(card);
            mappingCards.push(card);
            updateWorkspaceSummary();

            if (sourceEntry.mappings && sourceEntry.mappings.length) {
                const relevantMappings = sourceEntry.mappings.filter(mapping => {
                    if (!targetStandardSelect.value) {
                        return true;
                    }
                    return Number(mapping.target_standard_id) === Number(targetStandardSelect.value);
                });

                relevantMappings.forEach(mapping => {
                    const targetEntry = targetEntries.find(entry => Number(entry.id) === Number(mapping.target_entry_id));
                    if (!targetEntry) {
                        return;
                    }

                    addTargetToCard(card, targetEntry, {
                        isMove: true,
                        mappingDefaults: {
                            type: mapping.mapping_type,
                            confidence: mapping.confidence_level,
                            status: mapping.mapping_status,
                            systemItem: mapping.system_atc_code,
                            notes: mapping.notes
                });
                card.classList.add('flash');
                setTimeout(() => card.classList.remove('flash'), 1400);
            }
        }

        function addTargetToCard(card, targetEntry, options = {}) {
            const { isMove = false, mappingDefaults = null } = options;
            const targetListContainer = card.querySelector('.target-list');
            const entryId = Number(targetEntry.id);

            if (!isMove && assignedTargetIds.has(entryId)) {
                return;
            }

            if (targetListContainer.classList.contains('text-muted')) {
                targetListContainer.textContent = '';
                targetListContainer.classList.remove('text-muted');
            }

            const existingChip = card.querySelector(`.target-chip[data-entry-id="${entryId}"]`);
            if (existingChip) {
                return;
            }

            const chip = document.createElement('div');
            chip.className = 'target-chip';
            chip.dataset.entryId = entryId;
            chip.dataset.entry = JSON.stringify(targetEntry);
            chip.dataset.mappingUid = card.dataset.mappingUid;
            chip.draggable = true;

            chip.innerHTML = `
                <span>
                    <strong>${targetEntry.name || 'Unnamed entry'}</strong>
                    <br><small>${targetEntry.code || 'No code'}${targetEntry.brand_name ? ' • ' + targetEntry.brand_name : ''}</small>
                </span>
                <button type="button" title="Remove target">&times;</button>
            `;

            chip.addEventListener('dragstart', event => {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('application/json', JSON.stringify({
                    type: 'target-chip',
                    entry: targetEntry,
                    sourceCardUid: card.dataset.mappingUid
                }));
            });

            chip.querySelector('button').addEventListener('click', () => {
                chip.remove();
                assignedTargetIds.delete(entryId);
                ensureTargetPlaceholder(card);
                renderEntries('target');
                updateWorkspaceSummary();
            });

            targetListContainer.appendChild(chip);

            if (!isMove) {
                assignedTargetIds.add(entryId);
                renderEntries('target');
            }

            if (mappingDefaults) {
                const typeSelect = card.querySelector('.mapping-type');
                const confidenceSelect = card.querySelector('.mapping-confidence');
                const statusSelect = card.querySelector('.mapping-status');
                const systemItemSelect = card.querySelector('.mapping-system-item');
                const notesTextarea = card.querySelector('.mapping-notes');

                if (mappingDefaults.type) typeSelect.value = mappingDefaults.type;
                if (mappingDefaults.confidence) confidenceSelect.value = mappingDefaults.confidence;
                if (mappingDefaults.status) statusSelect.value = mappingDefaults.status;
                if (mappingDefaults.systemItem) systemItemSelect.value = mappingDefaults.systemItem;
                if (mappingDefaults.notes) notesTextarea.value = mappingDefaults.notes;
                assignedTargetIds.add(entryId);
                renderEntries('target');
            }

            updateWorkspaceSummary();
        }

        function removeChipFromCard(cardUid, entryId, options = {}) {
            const card = mappingCards.find(item => item.dataset.mappingUid === cardUid);
            if (!card) {
                return;
            }

            const chip = card.querySelector(`.target-chip[data-entry-id="${entryId}"]`);
            if (!chip) {
                return;
            }

            chip.remove();

            if (options.removeFromSet) {
                assignedTargetIds.delete(Number(entryId));
            }

            ensureTargetPlaceholder(card);
        }

        function ensureTargetPlaceholder(card) {
            const targetListContainer = card.querySelector('.target-list');
            if (!card.querySelectorAll('.target-chip').length) {
                targetListContainer.classList.add('text-muted');
                targetListContainer.textContent = 'Drop target entries here.';
            }
        }

        function clearList(container, message) {
            container.innerHTML = '';
            setEmptyState(container, message);
        }

        function setEmptyState(container, message) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-cloud-search" style="font-size: 2rem;"></i>
                    <p class="mt-2 mb-0">${message}</p>
                </div>
            `;
        }

        function setLoadingState(container, message) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 mb-0">${message}</p>
                </div>
            `;
        }

        function resetBoard() {
            mappingCards = [];
            mappingBoard.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-arrows-move" style="font-size: 2.5rem;"></i>
                    <p class="mt-2 mb-0">Drag a source entry into the workspace to create your first mapping card.</p>
                </div>
            `;
            updateWorkspaceSummary();
        }

        function buildPayload() {
            const mappings = [];

            mappingCards.forEach(card => {
                const sourceEntryId = Number(card.dataset.sourceEntryId);
                if (!sourceEntryId) {
                    return;
                }

                const mappingType = card.querySelector('.mapping-type').value;
                const confidence = card.querySelector('.mapping-confidence').value;
                const status = card.querySelector('.mapping-status').value;
                const systemItem = card.querySelector('.mapping-system-item').value;
                const notes = card.querySelector('.mapping-notes').value;

                card.querySelectorAll('.target-chip').forEach(chip => {
                    mappings.push({
                        source_entry_id: Number(sourceEntryId),
                        target_entry_id: Number(chip.dataset.entryId),
                        mapping_type: mappingType,
                        confidence_level: confidence,
                        mapping_status: status,
                        system_atc_code: systemItem || null,
                        notes: notes || null,
                    });
                });
            });

            return {
                mapping_batch_id: currentBatchId,
                source_standard_id: Number(sourceStandardSelect.value),
                target_standard_id: Number(targetStandardSelect.value),
                mappings,
            };
        }

        function updateWorkspaceSummary() {
            const pairs = mappingCards.reduce((count, card) => count + card.querySelectorAll('.target-chip').length, 0);
            workspaceSummary.textContent = pairs
                ? `${pairs} mapping${pairs === 1 ? '' : 's'} ready to save.`
                : 'No mappings queued.';
        }

        async function initializeFromState() {
            if (!initialState.source_standard_id && !initialState.target_standard_id) {
                if (sourceStandardSelect.value) {
                    await loadEntries('source');
                }
                if (targetStandardSelect.value) {
                    await loadEntries('target');
                }
                updateSelectedSummary();
                return;
            }

            assignedTargetIds.clear();
            resetBoard();

            if (initialState.source_standard_id) {
                sourceStandardSelect.value = initialState.source_standard_id;
            }

            if (initialState.target_standard_id) {
                targetStandardSelect.value = initialState.target_standard_id;
            }

            const loadPromises = [];

            if (sourceStandardSelect.value) {
                loadPromises.push(loadEntries('source'));
            }

            if (targetStandardSelect.value) {
                loadPromises.push(loadEntries('target'));
            }

            if (loadPromises.length) {
                await Promise.all(loadPromises);
            }

            if (initialState.source_entry_id) {
                const sourceEntry = sourceEntries.find(entry => Number(entry.id) === Number(initialState.source_entry_id));
                if (sourceEntry) {
                    addMappingCard(sourceEntry);
                }
            }

            updateSelectedSummary();
        }

        initializeFromState().catch(error => console.error('Failed to initialize workspace state', error));
    })();
</script>
@endsection
