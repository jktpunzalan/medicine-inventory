<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ForecastSetting;
use Illuminate\Http\Request;

class ForecastSettingsController extends Controller
{
    public function edit()
    {
        $settings = ForecastSetting::query()->first();

        if (!$settings) {
            $settings = ForecastSetting::create([
                'lead_time_months' => 3,
                'safety_stock_months' => 1,
                'target_months' => 3,
            ]);
        }

        return view('forecasting.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'lead_time_months' => ['required', 'integer', 'min:0', 'max:24'],
            'safety_stock_months' => ['required', 'integer', 'min:0', 'max:24'],
            'target_months' => ['required', 'integer', 'min:0', 'max:24'],
        ]);

        $settings = ForecastSetting::query()->first();
        if (!$settings) {
            $settings = new ForecastSetting();
        }

        $settings->fill($data);
        $settings->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Forecast formula settings updated.',
                'data' => [
                    'lead_time_months' => (int) $settings->lead_time_months,
                    'safety_stock_months' => (int) $settings->safety_stock_months,
                    'target_months' => (int) $settings->target_months,
                ],
            ]);
        }

        return redirect()
            ->route('manager.forecasting.settings.edit')
            ->with('success', 'Forecast formula settings updated.');
    }
}
