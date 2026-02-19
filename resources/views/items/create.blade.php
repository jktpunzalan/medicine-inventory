@extends('layouts.app')

@section('title', 'Add New Item - Medicine Inventory System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('manager.items.index') }}">Items</a></li>
            <li class="breadcrumb-item active">Add New Item</li>
        </ol>
    </nav>
    <h1>Add New Item</h1>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('manager.items.store') }}">
                    @csrf
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="item_code" class="form-label">Item Code <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control @error('item_code') is-invalid @enderror" 
                                   id="item_code" 
                                   name="item_code" 
                                   value="{{ old('item_code') }}" 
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
                                    <option value="Antihypertensives" {{ old('category') == 'Antihypertensives' ? 'selected' : '' }}>Antihypertensives</option>
                                    <option value="Antiarrhythmics" {{ old('category') == 'Antiarrhythmics' ? 'selected' : '' }}>Antiarrhythmics</option>
                                    <option value="Antianginals" {{ old('category') == 'Antianginals' ? 'selected' : '' }}>Antianginals</option>
                                    <option value="Diuretics" {{ old('category') == 'Diuretics' ? 'selected' : '' }}>Diuretics</option>
                                    <option value="Anticoagulants" {{ old('category') == 'Anticoagulants' ? 'selected' : '' }}>Anticoagulants</option>
                                    <option value="Antiplatelets" {{ old('category') == 'Antiplatelets' ? 'selected' : '' }}>Antiplatelets</option>
                                    <option value="Lipid-Lowering Agents" {{ old('category') == 'Lipid-Lowering Agents' ? 'selected' : '' }}>Lipid-Lowering Agents</option>
                                </optgroup>
                                <optgroup label="Anti-Infectives">
                                    <option value="Antibiotics" {{ old('category') == 'Antibiotics' ? 'selected' : '' }}>Antibiotics</option>
                                    <option value="Antifungals" {{ old('category') == 'Antifungals' ? 'selected' : '' }}>Antifungals</option>
                                    <option value="Antivirals" {{ old('category') == 'Antivirals' ? 'selected' : '' }}>Antivirals</option>
                                    <option value="Antiparasitics" {{ old('category') == 'Antiparasitics' ? 'selected' : '' }}>Antiparasitics</option>
                                    <option value="Antimalarials" {{ old('category') == 'Antimalarials' ? 'selected' : '' }}>Antimalarials</option>
                                    <option value="Antituberculosis" {{ old('category') == 'Antituberculosis' ? 'selected' : '' }}>Antituberculosis</option>
                                </optgroup>
                                <optgroup label="Nervous System">
                                    <option value="Analgesics" {{ old('category') == 'Analgesics' ? 'selected' : '' }}>Analgesics</option>
                                    <option value="Anesthetics" {{ old('category') == 'Anesthetics' ? 'selected' : '' }}>Anesthetics</option>
                                    <option value="Anticonvulsants" {{ old('category') == 'Anticonvulsants' ? 'selected' : '' }}>Anticonvulsants</option>
                                    <option value="Antidepressants" {{ old('category') == 'Antidepressants' ? 'selected' : '' }}>Antidepressants</option>
                                    <option value="Antipsychotics" {{ old('category') == 'Antipsychotics' ? 'selected' : '' }}>Antipsychotics</option>
                                    <option value="Anxiolytics/Sedatives" {{ old('category') == 'Anxiolytics/Sedatives' ? 'selected' : '' }}>Anxiolytics/Sedatives</option>
                                    <option value="Muscle Relaxants" {{ old('category') == 'Muscle Relaxants' ? 'selected' : '' }}>Muscle Relaxants</option>
                                </optgroup>
                                <optgroup label="Respiratory">
                                    <option value="Bronchodilators" {{ old('category') == 'Bronchodilators' ? 'selected' : '' }}>Bronchodilators</option>
                                    <option value="Antiasthmatics" {{ old('category') == 'Antiasthmatics' ? 'selected' : '' }}>Antiasthmatics</option>
                                    <option value="Antihistamines" {{ old('category') == 'Antihistamines' ? 'selected' : '' }}>Antihistamines</option>
                                    <option value="Cough Preparations" {{ old('category') == 'Cough Preparations' ? 'selected' : '' }}>Cough Preparations</option>
                                    <option value="Decongestants" {{ old('category') == 'Decongestants' ? 'selected' : '' }}>Decongestants</option>
                                </optgroup>
                                <optgroup label="Gastrointestinal">
                                    <option value="Antacids" {{ old('category') == 'Antacids' ? 'selected' : '' }}>Antacids</option>
                                    <option value="Antiemetics" {{ old('category') == 'Antiemetics' ? 'selected' : '' }}>Antiemetics</option>
                                    <option value="Antidiarrheals" {{ old('category') == 'Antidiarrheals' ? 'selected' : '' }}>Antidiarrheals</option>
                                    <option value="Laxatives" {{ old('category') == 'Laxatives' ? 'selected' : '' }}>Laxatives</option>
                                    <option value="Proton Pump Inhibitors" {{ old('category') == 'Proton Pump Inhibitors' ? 'selected' : '' }}>Proton Pump Inhibitors</option>
                                    <option value="H2 Blockers" {{ old('category') == 'H2 Blockers' ? 'selected' : '' }}>H2 Blockers</option>
                                </optgroup>
                                <optgroup label="Endocrine/Metabolic">
                                    <option value="Antidiabetics" {{ old('category') == 'Antidiabetics' ? 'selected' : '' }}>Antidiabetics</option>
                                    <option value="Insulins" {{ old('category') == 'Insulins' ? 'selected' : '' }}>Insulins</option>
                                    <option value="Thyroid Agents" {{ old('category') == 'Thyroid Agents' ? 'selected' : '' }}>Thyroid Agents</option>
                                    <option value="Corticosteroids" {{ old('category') == 'Corticosteroids' ? 'selected' : '' }}>Corticosteroids</option>
                                    <option value="Hormones" {{ old('category') == 'Hormones' ? 'selected' : '' }}>Hormones</option>
                                </optgroup>
                                <optgroup label="Hematological">
                                    <option value="Antianemics" {{ old('category') == 'Antianemics' ? 'selected' : '' }}>Antianemics</option>
                                    <option value="Hemostatics" {{ old('category') == 'Hemostatics' ? 'selected' : '' }}>Hemostatics</option>
                                    <option value="Blood Products" {{ old('category') == 'Blood Products' ? 'selected' : '' }}>Blood Products</option>
                                </optgroup>
                                <optgroup label="Immunological">
                                    <option value="Vaccines" {{ old('category') == 'Vaccines' ? 'selected' : '' }}>Vaccines</option>
                                    <option value="Immunosuppressants" {{ old('category') == 'Immunosuppressants' ? 'selected' : '' }}>Immunosuppressants</option>
                                    <option value="Immunoglobulins" {{ old('category') == 'Immunoglobulins' ? 'selected' : '' }}>Immunoglobulins</option>
                                </optgroup>
                                <optgroup label="Dermatological">
                                    <option value="Topical Antibiotics" {{ old('category') == 'Topical Antibiotics' ? 'selected' : '' }}>Topical Antibiotics</option>
                                    <option value="Topical Antifungals" {{ old('category') == 'Topical Antifungals' ? 'selected' : '' }}>Topical Antifungals</option>
                                    <option value="Topical Corticosteroids" {{ old('category') == 'Topical Corticosteroids' ? 'selected' : '' }}>Topical Corticosteroids</option>
                                    <option value="Emollients/Moisturizers" {{ old('category') == 'Emollients/Moisturizers' ? 'selected' : '' }}>Emollients/Moisturizers</option>
                                </optgroup>
                                <optgroup label="Ophthalmic/Otic">
                                    <option value="Eye Preparations" {{ old('category') == 'Eye Preparations' ? 'selected' : '' }}>Eye Preparations</option>
                                    <option value="Ear Preparations" {{ old('category') == 'Ear Preparations' ? 'selected' : '' }}>Ear Preparations</option>
                                </optgroup>
                                <optgroup label="Oncology">
                                    <option value="Antineoplastics" {{ old('category') == 'Antineoplastics' ? 'selected' : '' }}>Antineoplastics</option>
                                    <option value="Chemotherapy Agents" {{ old('category') == 'Chemotherapy Agents' ? 'selected' : '' }}>Chemotherapy Agents</option>
                                </optgroup>
                                <optgroup label="Nutrition/Supplements">
                                    <option value="Vitamins" {{ old('category') == 'Vitamins' ? 'selected' : '' }}>Vitamins</option>
                                    <option value="Minerals" {{ old('category') == 'Minerals' ? 'selected' : '' }}>Minerals</option>
                                    <option value="Electrolytes" {{ old('category') == 'Electrolytes' ? 'selected' : '' }}>Electrolytes</option>
                                    <option value="Parenteral Nutrition" {{ old('category') == 'Parenteral Nutrition' ? 'selected' : '' }}>Parenteral Nutrition</option>
                                </optgroup>
                                <optgroup label="Emergency/Resuscitation">
                                    <option value="Emergency Drugs" {{ old('category') == 'Emergency Drugs' ? 'selected' : '' }}>Emergency Drugs</option>
                                    <option value="Antidotes" {{ old('category') == 'Antidotes' ? 'selected' : '' }}>Antidotes</option>
                                </optgroup>
                                <optgroup label="IV Fluids/Solutions">
                                    <option value="IV Fluids" {{ old('category') == 'IV Fluids' ? 'selected' : '' }}>IV Fluids</option>
                                    <option value="Irrigation Solutions" {{ old('category') == 'Irrigation Solutions' ? 'selected' : '' }}>Irrigation Solutions</option>
                                </optgroup>
                                <optgroup label="Other">
                                    <option value="Contrast Media" {{ old('category') == 'Contrast Media' ? 'selected' : '' }}>Contrast Media</option>
                                    <option value="Diagnostic Agents" {{ old('category') == 'Diagnostic Agents' ? 'selected' : '' }}>Diagnostic Agents</option>
                                    <option value="Medical Supplies" {{ old('category') == 'Medical Supplies' ? 'selected' : '' }}>Medical Supplies</option>
                                    <option value="Other" {{ old('category') == 'Other' ? 'selected' : '' }}>Other</option>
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
                               value="{{ old('name') }}" 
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
                                  rows="3">{{ old('description') }}</textarea>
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
                                <option value="Tablet" {{ old('unit') == 'Tablet' ? 'selected' : '' }}>Tablet</option>
                                <option value="Capsule" {{ old('unit') == 'Capsule' ? 'selected' : '' }}>Capsule</option>
                                <option value="Vial" {{ old('unit') == 'Vial' ? 'selected' : '' }}>Vial</option>
                                <option value="Ampule" {{ old('unit') == 'Ampule' ? 'selected' : '' }}>Ampule</option>
                                <option value="Bottle" {{ old('unit') == 'Bottle' ? 'selected' : '' }}>Bottle</option>
                                <option value="Tube" {{ old('unit') == 'Tube' ? 'selected' : '' }}>Tube</option>
                                <option value="Sachet" {{ old('unit') == 'Sachet' ? 'selected' : '' }}>Sachet</option>
                                <option value="Inhaler" {{ old('unit') == 'Inhaler' ? 'selected' : '' }}>Inhaler</option>
                                <option value="Syringe" {{ old('unit') == 'Syringe' ? 'selected' : '' }}>Syringe</option>
                                <option value="Patch" {{ old('unit') == 'Patch' ? 'selected' : '' }}>Patch</option>
                                <option value="Strip" {{ old('unit') == 'Strip' ? 'selected' : '' }}>Strip</option>
                                <option value="Box" {{ old('unit') == 'Box' ? 'selected' : '' }}>Box</option>
                                <option value="Piece" {{ old('unit') == 'Piece' ? 'selected' : '' }}>Piece</option>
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
                                   value="{{ old('reorder_level', 0) }}" 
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
                                   value="{{ old('critical_level', 0) }}" 
                                   step="0.01" 
                                   min="0" 
                                   required>
                            @error('critical_level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Must be ≤ Reorder Level</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   id="is_active" 
                                   name="is_active" 
                                   value="1" 
                                   {{ old('is_active', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                Active
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Save Item
                        </button>
                        <a href="{{ route('manager.items.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
