@extends('admin.layouts.app')

@section('title', 'Create Terminology Mapping - Admin Panel')

@section('content')
<div class="page-header">
    <h2><i class="bi bi-link-45deg"></i> Create Terminology Mapping</h2>
    <p class="text-muted">Map terminology between two different standards</p>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.terminology.mappings.store') }}" method="POST" id="mappingForm">
                    @csrf

                    <h5 class="mb-3"><i class="bi bi-box-arrow-in-right"></i> Source Terminology</h5>

                    <div class="mb-3">
                        <label for="source_standard_id" class="form-label">Source Standard <span class="text-danger">*</span></label>
                        <select class="form-select @error('source_standard_id') is-invalid @enderror" 
                                id="source_standard_id" 
                                name="source_standard_id" 
                                required>
                            <option value="">Select Standard...</option>
                            @foreach($standards as $standard)
                                <option value="{{ $standard->id }}" {{ old('source_standard_id') == $standard->id ? 'selected' : '' }}>
                                    {{ $standard->standard_name }} ({{ $standard->standard_code }})
                                </option>
                            @endforeach
                        </select>
                        @error('source_standard_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="source_search" class="form-label">Find Entry</label>
                        <div class="input-group">
                            <input type="text" id="source_search" class="form-control" placeholder="Search code, name, or brand...">
                            <button type="button" class="btn btn-outline-secondary" id="source_search_btn">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                        <div class="form-text">Search within the selected source standard and pick the entry to map.</div>
                        <div id="source_selected_entry" class="alert alert-secondary py-2 px-3 d-flex justify-content-between align-items-center mt-3" hidden></div>
                    </div>

                    <input type="hidden" name="source_entry_id" id="source_entry_id" value="{{ old('source_entry_id') }}">

                    <div class="mb-3">
                        <label for="source_code" class="form-label">Source Code <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('source_code') is-invalid @enderror" 
                               id="source_code" 
                               name="source_code" 
                               value="{{ old('source_code') }}" 
                               required>
                        @error('source_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="source_name" class="form-label">Source Name <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('source_name') is-invalid @enderror" 
                                  id="source_name" 
                                  name="source_name" 
                                  rows="2" 
                                  required>{{ old('source_name') }}</textarea>
                        @error('source_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4" id="source_results" hidden>
                        <div class="card border-secondary">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong><i class="bi bi-list-ul"></i> Matching Entries</strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="source_results_close">Clear</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Code</th>
                                                <th>Name</th>
                                                <th>Brand</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody id="source_results_body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="mb-3"><i class="bi bi-box-arrow-right"></i> Target Terminology</h5>

                    <div class="mb-3">
                        <label for="target_standard_id" class="form-label">Target Standard <span class="text-danger">*</span></label>
                        <select class="form-select @error('target_standard_id') is-invalid @enderror" 
                                id="target_standard_id" 
                                name="target_standard_id" 
                                required>
                            <option value="">Select Standard...</option>
                            @foreach($standards as $standard)
                                <option value="{{ $standard->id }}" {{ old('target_standard_id') == $standard->id ? 'selected' : '' }}>
                                    {{ $standard->standard_name }} ({{ $standard->standard_code }})
                                </option>
                            @endforeach
                        </select>
                        @error('target_standard_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="target_search" class="form-label">Find Entry</label>
                        <div class="input-group">
                            <input type="text" id="target_search" class="form-control" placeholder="Search code, name, or brand...">
                            <button type="button" class="btn btn-outline-secondary" id="target_search_btn">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                        <div class="form-text">Search within the selected target standard and pick the entry to map.</div>
                        <div id="target_selected_entry" class="alert alert-secondary py-2 px-3 d-flex justify-content-between align-items-center mt-3" hidden></div>
                    </div>

                    <input type="hidden" name="target_entry_id" id="target_entry_id" value="{{ old('target_entry_id') }}">

                    <div class="mb-3">
                        <label for="target_code" class="form-label">Target Code <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('target_code') is-invalid @enderror" 
                               id="target_code" 
                               name="target_code" 
                               value="{{ old('target_code') }}" 
                               required>
                        @error('target_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="target_name" class="form-label">Target Name <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('target_name') is-invalid @enderror" 
                                  id="target_name" 
                                  name="target_name" 
                                  rows="2" 
                                  required>{{ old('target_name') }}</textarea>
                        @error('target_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4" id="target_results" hidden>
                        <div class="card border-secondary">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong><i class="bi bi-list-ul"></i> Matching Entries</strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="target_results_close">Clear</button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Code</th>
                                                <th>Name</th>
                                                <th>Brand</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody id="target_results_body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="mb-3"><i class="bi bi-gear"></i> Mapping Configuration</h5>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="mapping_type" class="form-label">Mapping Type <span class="text-danger">*</span></label>
                                <select class="form-select @error('mapping_type') is-invalid @enderror" 
                                        id="mapping_type" 
                                        name="mapping_type" 
                                        required>
                                    <option value="exact" {{ old('mapping_type', 'exact') == 'exact' ? 'selected' : '' }}>Exact Match</option>
                                    <option value="partial" {{ old('mapping_type') == 'partial' ? 'selected' : '' }}>Partial Match</option>
                                    <option value="related" {{ old('mapping_type') == 'related' ? 'selected' : '' }}>Related</option>
                                    <option value="custom" {{ old('mapping_type') == 'custom' ? 'selected' : '' }}>Custom</option>
                                </select>
                                @error('mapping_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confidence_level" class="form-label">Confidence Level <span class="text-danger">*</span></label>
                                <select class="form-select @error('confidence_level') is-invalid @enderror" 
                                        id="confidence_level" 
                                        name="confidence_level" 
                                        required>
                                    <option value="high" {{ old('confidence_level', 'high') == 'high' ? 'selected' : '' }}>High</option>
                                    <option value="medium" {{ old('confidence_level') == 'medium' ? 'selected' : '' }}>Medium</option>
                                    <option value="low" {{ old('confidence_level') == 'low' ? 'selected' : '' }}>Low</option>
                                </select>
                                @error('confidence_level')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="system_atc_code" class="form-label">Link to System Item (Optional)</label>
                        <select class="form-select @error('system_atc_code') is-invalid @enderror" 
                                id="system_atc_code" 
                                name="system_atc_code">
                            <option value="">None</option>
                            @foreach($items as $item)
                                <option value="{{ $item->atc_code }}" {{ old('system_atc_code') == $item->atc_code ? 'selected' : '' }}>
                                    {{ $item->atc_code }} - {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Optionally link this mapping to an item in the system masterlist</div>
                        @error('system_atc_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" 
                                  name="notes" 
                                  rows="3"
                                  placeholder="Any additional notes about this mapping...">{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.terminology.mappings') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Create Mapping
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-body">
                <h6><i class="bi bi-info-circle"></i> Mapping Guidelines</h6>
                <p class="small">Use this form to create relationships between terminology entries from different standards.</p>
                
                <h6 class="mt-3">Mapping Types:</h6>
                <ul class="small">
                    <li><strong>Exact</strong> - Perfect 1:1 match, identical meaning</li>
                    <li><strong>Partial</strong> - Similar but not perfectly equivalent</li>
                    <li><strong>Related</strong> - Connected but different concepts</li>
                    <li><strong>Custom</strong> - Special user-defined relationship</li>
                </ul>

                <h6 class="mt-3">Confidence Levels:</h6>
                <ul class="small">
                    <li><strong>High</strong> - Verified and validated mapping</li>
                    <li><strong>Medium</strong> - Probable but needs verification</li>
                    <li><strong>Low</strong> - Uncertain, requires review</li>
                </ul>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <h6><i class="bi bi-lightbulb"></i> Tips</h6>
                <ul class="small mb-0">
                    <li>Source is typically your internal/legacy code</li>
                    <li>Target is typically the standard you're mapping to</li>
                    <li>Linking to system item enables seamless integration</li>
                    <li>Add detailed notes for complex mappings</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const searchRoute = @json(route('admin.terminology.entries.search'));

        function makeFetcher(prefix) {
            const standardSelect = document.getElementById(`${prefix}_standard_id`);
            const searchInput = document.getElementById(`${prefix}_search`);
            const searchButton = document.getElementById(`${prefix}_search_btn`);
            const resultsContainer = document.getElementById(`${prefix}_results`);
            const resultsBody = document.getElementById(`${prefix}_results_body`);
            const codeField = document.getElementById(`${prefix}_code`);
            const nameField = document.getElementById(`${prefix}_name`);
            const entryField = document.getElementById(`${prefix}_entry_id`);
            const closeButton = document.getElementById(`${prefix}_results_close`);
            const selectedBadgeId = `${prefix}_selected_entry`;
            let selectedBadge = document.getElementById(selectedBadgeId);
            if (!selectedBadge) {
                selectedBadge = document.createElement('div');
                selectedBadge.id = selectedBadgeId;
                selectedBadge.className = 'alert alert-secondary py-2 px-3 d-flex justify-content-between align-items-center';
                selectedBadge.hidden = true;
                entryField.insertAdjacentElement('afterend', selectedBadge);
            }

            async function performSearch() {
                const standardId = standardSelect.value;
                const query = searchInput.value.trim();

                resultsBody.innerHTML = '';

                if (!standardId) {
                    alert('Please select a standard first.');
                    return;
                }

                if (!query) {
                    alert('Enter a term to search for.');
                    return;
                }

                resultsContainer.hidden = false;
                resultsBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm me-2"></div>Searching...</td></tr>';

                try {
                    const url = new URL(searchRoute);
                    url.searchParams.set('standard_id', standardId);
                    url.searchParams.set('search', query);

                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('Failed to fetch results.');
                    }

                    const entries = await response.json();

                    if (!entries.length) {
                        resultsBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No results found.</td></tr>';
                        return;
                    }

                    resultsBody.innerHTML = '';

                    entries.forEach(entry => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td><code>${entry.code ?? ''}</code></td>
                            <td>${entry.name ?? ''}</td>
                            <td>${entry.brand_name ?? ''}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary select-entry" data-id="${entry.id}" data-code="${entry.code ?? ''}" data-name="${entry.name ?? ''}">
                                    Select
                                </button>
                            </td>
                        `;
                        resultsBody.appendChild(row);
                    });

                    resultsBody.querySelectorAll('.select-entry').forEach(button => {
                        button.addEventListener('click', () => {
                            codeField.value = button.dataset.code;
                            nameField.value = button.dataset.name;
                            entryField.value = button.dataset.id;
                            selectedBadge.hidden = false;
                            selectedBadge.innerHTML = `
                                <div>
                                    <strong>Selected entry:</strong>
                                    <br><code>${button.dataset.code}</code>
                                    <br>${button.dataset.name}
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-3">Clear</button>
                            `;
                            selectedBadge.querySelector('button').addEventListener('click', clearSelection);
                            resultsContainer.hidden = true;
                        });
                    });
                } catch (error) {
                    resultsBody.innerHTML = '<tr><td colspan="4" class="text-center text-danger py-3">Error loading results.</td></tr>';
                    console.error(error);
                }
            }

            function clearSelection() {
                entryField.value = '';
                selectedBadge.hidden = true;
                selectedBadge.innerHTML = '';
            }

            searchButton.addEventListener('click', performSearch);
            searchInput.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    performSearch();
                }
            });

            closeButton.addEventListener('click', () => {
                resultsContainer.hidden = true;
                resultsBody.innerHTML = '';
            });

            standardSelect.addEventListener('change', () => {
                clearSelection();
                codeField.value = '';
                nameField.value = '';
                searchInput.value = '';
                resultsContainer.hidden = true;
                resultsBody.innerHTML = '';
            });

            if (entryField.value) {
                selectedBadge.hidden = false;
                selectedBadge.innerHTML = `
                    <div>
                        <strong>Selected entry:</strong>
                        <br><code>${codeField.value}</code>
                        <br>${nameField.value}
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger ms-3">Clear</button>
                `;
                selectedBadge.querySelector('button').addEventListener('click', clearSelection);
            }
        }

        makeFetcher('source');
        makeFetcher('target');
    })();
</script>
@endsection
