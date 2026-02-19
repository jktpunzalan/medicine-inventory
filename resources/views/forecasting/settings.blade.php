@extends('layouts.app')

@section('title', 'Forecast Formula Settings')

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Forecast Formula Settings</h1>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('manager.forecasting.settings.update') }}">
            @csrf
            @method('PUT')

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

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Save Settings</button>
                <a href="{{ route('manager.forecasting.index') }}" class="btn btn-outline-secondary ms-2">Back to Forecasting</a>
            </div>
        </form>
    </div>
</div>
@endsection
