@extends('layouts.app')

@section('title', 'Edit Item - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.items.index') }}">Items</a></li>
            <li class="breadcrumb-item active">Edit: {{ $item->name }}</li>
        </ol>
    </nav>
    <h1>Edit Item</h1>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('manager.items.update', $item) }}">
                    @csrf
                    @method('PUT')
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="item_code" class="form-label">Item Code <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control @error('item_code') is-invalid @enderror" 
                                   id="item_code" 
                                   name="item_code" 
                                   value="{{ old('item_code', $item->item_code) }}" 
                                   required>
                            @error('item_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select @error('category') is-invalid @enderror" 
                                    id="category" 
                                    name="category">
                                <option value="">-- Select Category --</option>
                                <optgroup label="Cardiovascular">
                                    <option value="Antihypertensives" {{ old('category', $item->category) == 'Antihypertensives' ? 'selected' : '' }}>Antihypertensives</option>
                                    <option value="Antiarrhythmics" {{ old('category', $item->category) == 'Antiarrhythmics' ? 'selected' : '' }}>Antiarrhythmics</option>
                                    <option value="Antianginals" {{ old('category', $item->category) == 'Antianginals' ? 'selected' : '' }}>Antianginals</option>
                                    <option value="Diuretics" {{ old('category', $item->category) == 'Diuretics' ? 'selected' : '' }}>Diuretics</option>
                                    <option value="Anticoagulants" {{ old('category', $item->category) == 'Anticoagulants' ? 'selected' : '' }}>Anticoagulants</option>
                                    <option value="Antiplatelets" {{ old('category', $item->category) == 'Antiplatelets' ? 'selected' : '' }}>Antiplatelets</option>
                                    <option value="Lipid-Lowering Agents" {{ old('category', $item->category) == 'Lipid-Lowering Agents' ? 'selected' : '' }}>Lipid-Lowering Agents</option>
                                </optgroup>
                                <optgroup label="Anti-Infectives">
                                    <option value="Antibiotics" {{ old('category', $item->category) == 'Antibiotics' ? 'selected' : '' }}>Antibiotics</option>
                                    <option value="Antifungals" {{ old('category', $item->category) == 'Antifungals' ? 'selected' : '' }}>Antifungals</option>
                                    <option value="Antivirals" {{ old('category', $item->category) == 'Antivirals' ? 'selected' : '' }}>Antivirals</option>
                                    <option value="Antiparasitics" {{ old('category', $item->category) == 'Antiparasitics' ? 'selected' : '' }}>Antiparasitics</option>
                                    <option value="Antimalarials" {{ old('category', $item->category) == 'Antimalarials' ? 'selected' : '' }}>Antimalarials</option>
                                    <option value="Antituberculosis" {{ old('category', $item->category) == 'Antituberculosis' ? 'selected' : '' }}>Antituberculosis</option>
                                </optgroup>
                                <optgroup label="Nervous System">
                                    <option value="Analgesics" {{ old('category', $item->category) == 'Analgesics' ? 'selected' : '' }}>Analgesics</option>
                                    <option value="Anesthetics" {{ old('category', $item->category) == 'Anesthetics' ? 'selected' : '' }}>Anesthetics</option>
                                    <option value="Anticonvulsants" {{ old('category', $item->category) == 'Anticonvulsants' ? 'selected' : '' }}>Anticonvulsants</option>
                                    <option value="Antidepressants" {{ old('category', $item->category) == 'Antidepressants' ? 'selected' : '' }}>Antidepressants</option>
                                    <option value="Antipsychotics" {{ old('category', $item->category) == 'Antipsychotics' ? 'selected' : '' }}>Antipsychotics</option>
                                    <option value="Anxiolytics/Sedatives" {{ old('category', $item->category) == 'Anxiolytics/Sedatives' ? 'selected' : '' }}>Anxiolytics/Sedatives</option>
                                    <option value="Muscle Relaxants" {{ old('category', $item->category) == 'Muscle Relaxants' ? 'selected' : '' }}>Muscle Relaxants</option>
                                </optgroup>
                                <optgroup label="Respiratory">
                                    <option value="Bronchodilators" {{ old('category', $item->category) == 'Bronchodilators' ? 'selected' : '' }}>Bronchodilators</option>
                                    <option value="Antiasthmatics" {{ old('category', $item->category) == 'Antiasthmatics' ? 'selected' : '' }}>Antiasthmatics</option>
                                    <option value="Antihistamines" {{ old('category', $item->category) == 'Antihistamines' ? 'selected' : '' }}>Antihistamines</option>
                                    <option value="Cough Preparations" {{ old('category', $item->category) == 'Cough Preparations' ? 'selected' : '' }}>Cough Preparations</option>
                                    <option value="Decongestants" {{ old('category', $item->category) == 'Decongestants' ? 'selected' : '' }}>Decongestants</option>
                                </optgroup>
                                <optgroup label="Gastrointestinal">
                                    <option value="Antacids" {{ old('category', $item->category) == 'Antacids' ? 'selected' : '' }}>Antacids</option>
                                    <option value="Antiemetics" {{ old('category', $item->category) == 'Antiemetics' ? 'selected' : '' }}>Antiemetics</option>
                                    <option value="Antidiarrheals" {{ old('category', $item->category) == 'Antidiarrheals' ? 'selected' : '' }}>Antidiarrheals</option>
                                    <option value="Laxatives" {{ old('category', $item->category) == 'Laxatives' ? 'selected' : '' }}>Laxatives</option>
                                    <option value="Proton Pump Inhibitors" {{ old('category', $item->category) == 'Proton Pump Inhibitors' ? 'selected' : '' }}>Proton Pump Inhibitors</option>
                                    <option value="H2 Blockers" {{ old('category', $item->category) == 'H2 Blockers' ? 'selected' : '' }}>H2 Blockers</option>
                                </optgroup>
                                <optgroup label="Endocrine/Metabolic">
                                    <option value="Antidiabetics" {{ old('category', $item->category) == 'Antidiabetics' ? 'selected' : '' }}>Antidiabetics</option>
                                    <option value="Insulins" {{ old('category', $item->category) == 'Insulins' ? 'selected' : '' }}>Insulins</option>
                                    <option value="Thyroid Agents" {{ old('category', $item->category) == 'Thyroid Agents' ? 'selected' : '' }}>Thyroid Agents</option>
                                    <option value="Corticosteroids" {{ old('category', $item->category) == 'Corticosteroids' ? 'selected' : '' }}>Corticosteroids</option>
                                    <option value="Hormones" {{ old('category', $item->category) == 'Hormones' ? 'selected' : '' }}>Hormones</option>
                                </optgroup>
                                <optgroup label="Hematological">
                                    <option value="Antianemics" {{ old('category', $item->category) == 'Antianemics' ? 'selected' : '' }}>Antianemics</option>
                                    <option value="Hemostatics" {{ old('category', $item->category) == 'Hemostatics' ? 'selected' : '' }}>Hemostatics</option>
                                    <option value="Blood Products" {{ old('category', $item->category) == 'Blood Products' ? 'selected' : '' }}>Blood Products</option>
                                </optgroup>
                                <optgroup label="Immunological">
                                    <option value="Vaccines" {{ old('category', $item->category) == 'Vaccines' ? 'selected' : '' }}>Vaccines</option>
                                    <option value="Immunosuppressants" {{ old('category', $item->category) == 'Immunosuppressants' ? 'selected' : '' }}>Immunosuppressants</option>
                                    <option value="Immunoglobulins" {{ old('category', $item->category) == 'Immunoglobulins' ? 'selected' : '' }}>Immunoglobulins</option>
                                </optgroup>
                                <optgroup label="Dermatological">
                                    <option value="Topical Antibiotics" {{ old('category', $item->category) == 'Topical Antibiotics' ? 'selected' : '' }}>Topical Antibiotics</option>
                                    <option value="Topical Antifungals" {{ old('category', $item->category) == 'Topical Antifungals' ? 'selected' : '' }}>Topical Antifungals</option>
                                    <option value="Topical Corticosteroids" {{ old('category', $item->category) == 'Topical Corticosteroids' ? 'selected' : '' }}>Topical Corticosteroids</option>
                                    <option value="Emollients/Moisturizers" {{ old('category', $item->category) == 'Emollients/Moisturizers' ? 'selected' : '' }}>Emollients/Moisturizers</option>
                                </optgroup>
                                <optgroup label="Ophthalmic/Otic">
                                    <option value="Eye Preparations" {{ old('category', $item->category) == 'Eye Preparations' ? 'selected' : '' }}>Eye Preparations</option>
                                    <option value="Ear Preparations" {{ old('category', $item->category) == 'Ear Preparations' ? 'selected' : '' }}>Ear Preparations</option>
                                </optgroup>
                                <optgroup label="Oncology">
                                    <option value="Antineoplastics" {{ old('category', $item->category) == 'Antineoplastics' ? 'selected' : '' }}>Antineoplastics</option>
                                    <option value="Chemotherapy Agents" {{ old('category', $item->category) == 'Chemotherapy Agents' ? 'selected' : '' }}>Chemotherapy Agents</option>
                                </optgroup>
                                <optgroup label="Nutrition/Supplements">
                                    <option value="Vitamins" {{ old('category', $item->category) == 'Vitamins' ? 'selected' : '' }}>Vitamins</option>
                                    <option value="Minerals" {{ old('category', $item->category) == 'Minerals' ? 'selected' : '' }}>Minerals</option>
                                    <option value="Electrolytes" {{ old('category', $item->category) == 'Electrolytes' ? 'selected' : '' }}>Electrolytes</option>
                                    <option value="Parenteral Nutrition" {{ old('category', $item->category) == 'Parenteral Nutrition' ? 'selected' : '' }}>Parenteral Nutrition</option>
                                </optgroup>
                                <optgroup label="Emergency/Resuscitation">
                                    <option value="Emergency Drugs" {{ old('category', $item->category) == 'Emergency Drugs' ? 'selected' : '' }}>Emergency Drugs</option>
                                    <option value="Antidotes" {{ old('category', $item->category) == 'Antidotes' ? 'selected' : '' }}>Antidotes</option>
                                </optgroup>
                                <optgroup label="IV Fluids/Solutions">
                                    <option value="IV Fluids" {{ old('category', $item->category) == 'IV Fluids' ? 'selected' : '' }}>IV Fluids</option>
                                    <option value="Irrigation Solutions" {{ old('category', $item->category) == 'Irrigation Solutions' ? 'selected' : '' }}>Irrigation Solutions</option>
                                </optgroup>
                                <optgroup label="Other">
                                    <option value="Contrast Media" {{ old('category', $item->category) == 'Contrast Media' ? 'selected' : '' }}>Contrast Media</option>
                                    <option value="Diagnostic Agents" {{ old('category', $item->category) == 'Diagnostic Agents' ? 'selected' : '' }}>Diagnostic Agents</option>
                                    <option value="Medical Supplies" {{ old('category', $item->category) == 'Medical Supplies' ? 'selected' : '' }}>Medical Supplies</option>
                                    <option value="Other" {{ old('category', $item->category) == 'Other' ? 'selected' : '' }}>Other</option>
                                </optgroup>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control @error('name') is-invalid @enderror" 
                               id="name" 
                               name="name" 
                               value="{{ old('name', $item->name) }}" 
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" 
                                  name="description" 
                                  rows="3">{{ old('description', $item->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="unit" class="form-label">Unit <span class="text-danger">*</span></label>
                            <select class="form-select @error('unit') is-invalid @enderror" 
                                    id="unit" 
                                    name="unit" 
                                    required>
                                <option value="">Select Unit</option>
                                <option value="Tablet" {{ old('unit', $item->unit) == 'Tablet' ? 'selected' : '' }}>Tablet</option>
                                <option value="Capsule" {{ old('unit', $item->unit) == 'Capsule' ? 'selected' : '' }}>Capsule</option>
                                <option value="Vial" {{ old('unit', $item->unit) == 'Vial' ? 'selected' : '' }}>Vial</option>
                                <option value="Ampule" {{ old('unit', $item->unit) == 'Ampule' ? 'selected' : '' }}>Ampule</option>
                                <option value="Bottle" {{ old('unit', $item->unit) == 'Bottle' ? 'selected' : '' }}>Bottle</option>
                                <option value="Tube" {{ old('unit', $item->unit) == 'Tube' ? 'selected' : '' }}>Tube</option>
                                <option value="Sachet" {{ old('unit', $item->unit) == 'Sachet' ? 'selected' : '' }}>Sachet</option>
                                <option value="Inhaler" {{ old('unit', $item->unit) == 'Inhaler' ? 'selected' : '' }}>Inhaler</option>
                                <option value="Syringe" {{ old('unit', $item->unit) == 'Syringe' ? 'selected' : '' }}>Syringe</option>
                                <option value="Patch" {{ old('unit', $item->unit) == 'Patch' ? 'selected' : '' }}>Patch</option>
                                <option value="Strip" {{ old('unit', $item->unit) == 'Strip' ? 'selected' : '' }}>Strip</option>
                                <option value="Box" {{ old('unit', $item->unit) == 'Box' ? 'selected' : '' }}>Box</option>
                                <option value="Piece" {{ old('unit', $item->unit) == 'Piece' ? 'selected' : '' }}>Piece</option>
                            </select>
                            @error('unit')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-4">
                            <label for="reorder_level" class="form-label">Reorder Level <span class="text-danger">*</span></label>
                            <input type="number" 
                                   class="form-control @error('reorder_level') is-invalid @enderror" 
                                   id="reorder_level" 
                                   name="reorder_level" 
                                   value="{{ old('reorder_level', $item->reorder_level) }}" 
                                   step="0.01" 
                                   min="0" 
                                   required>
                            @error('reorder_level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-4">
                            <label for="critical_level" class="form-label">Critical Level <span class="text-danger">*</span></label>
                            <input type="number" 
                                   class="form-control @error('critical_level') is-invalid @enderror" 
                                   id="critical_level" 
                                   name="critical_level" 
                                   value="{{ old('critical_level', $item->critical_level) }}" 
                                   step="0.01" 
                                   min="0" 
                                   required>
                            @error('critical_level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Must be ≤ Reorder Level</small>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="clinical_criticality" class="form-label">Clinical Risk Category</label>
                            <select class="form-select @error('clinical_criticality') is-invalid @enderror" 
                                    id="clinical_criticality" 
                                    name="clinical_criticality">
                                <option value="">-- Not Assigned --</option>
                                <option value="life_saving" {{ old('clinical_criticality', $item->clinical_criticality) == 'life_saving' ? 'selected' : '' }}>Life Saving</option>
                                <option value="essential" {{ old('clinical_criticality', $item->clinical_criticality) == 'essential' ? 'selected' : '' }}>Essential</option>
                                <option value="supportive" {{ old('clinical_criticality', $item->clinical_criticality) == 'supportive' ? 'selected' : '' }}>Supportive</option>
                                <option value="elective" {{ old('clinical_criticality', $item->clinical_criticality) == 'elective' ? 'selected' : '' }}>Elective</option>
                            </select>
                            @error('clinical_criticality')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Used for Clinical Risk Intelligence prioritization</small>
                        </div>
                        <div class="col-md-6">
                            <label for="clinical_notes" class="form-label">Clinical Notes</label>
                            <input type="text" 
                                   class="form-control @error('clinical_notes') is-invalid @enderror" 
                                   id="clinical_notes" 
                                   name="clinical_notes" 
                                   value="{{ old('clinical_notes', $item->clinical_notes) }}"
                                   placeholder="Optional notes about clinical usage">
                            @error('clinical_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   id="is_active" 
                                   name="is_active" 
                                   value="1" 
                                   {{ old('is_active', $item->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                Active
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Item
                        </button>
                        <a href="{{ route('manager.items.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Consumption Statistics Sidebar -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Consumption Statistics</h5>
            </div>
            <div class="card-body">
                @if($consumptionStats && $consumptionStats->months_with_consumption > 0)
                    <div class="mb-3">
                        <label class="text-muted small">Months with Consumption Data</label>
                        <h4 class="mb-0">{{ $consumptionStats->months_with_consumption }} months</h4>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Total Consumption</label>
                        <h4 class="mb-0">{{ number_format($consumptionStats->total_consumption ?? 0, 2) }}</h4>
                        <small class="text-muted">{{ $item->unit }}</small>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Average Daily Consumption</label>
                        <h4 class="mb-0">{{ number_format($consumptionStats->average_daily_consumption ?? 0, 2) }}</h4>
                        <small class="text-muted">{{ $item->unit }}/day</small>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Average Monthly Consumption</label>
                        <h4 class="mb-0">{{ number_format($averageMonthlyConsumption ?? 0, 2) }}</h4>
                        <small class="text-muted">{{ $item->unit }}/month</small>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <label class="text-muted small">Last Consumption Date</label>
                        <p class="mb-0">{{ $consumptionStats->last_consumption_date ? date('M d, Y', strtotime($consumptionStats->last_consumption_date)) : 'N/A' }}</p>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <small>
                            <i class="bi bi-info-circle"></i> Use these statistics to set appropriate reorder and critical levels.
                        </small>
                    </div>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <p class="mt-3">No consumption data available yet.</p>
                        <small>Data will appear once inventory records are submitted.</small>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Item Info Card -->
        <div class="card mt-3">
            <div class="card-header bg-secondary text-white">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Item Information</h6>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5 small">ATC Code:</dt>
                    <dd class="col-sm-7"><code>{{ $item->atc_code ?? 'N/A' }}</code></dd>
                    
                    <dt class="col-sm-5 small">Molecule:</dt>
                    <dd class="col-sm-7">{{ $item->molecule ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-5 small">Route:</dt>
                    <dd class="col-sm-7">{{ $item->route ?? 'N/A' }}</dd>
                    
                    <dt class="col-sm-5 small">Created:</dt>
                    <dd class="col-sm-7">{{ $item->created_at->format('M d, Y') }}</dd>
                    
                    <dt class="col-sm-5 small">Last Updated:</dt>
                    <dd class="col-sm-7">{{ $item->updated_at->format('M d, Y') }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
