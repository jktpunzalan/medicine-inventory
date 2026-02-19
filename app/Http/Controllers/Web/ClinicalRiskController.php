<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Analytics\ClinicalRiskService;
use Illuminate\Http\Request;

class ClinicalRiskController extends Controller
{
    public function __construct(
        protected ClinicalRiskService $service,
    ) {}

    public function index(Request $request)
    {
        $rows = $this->service->getAllItemsClinicalRiskSummary();

        $criticality = $request->query('criticality');
        $riskLevel = $request->query('risk');
        $volatility = $request->query('volatility');
        $failureFlag = $request->query('failure_flag');
        $search = trim((string) $request->query('search', ''));

        $filtered = array_filter($rows, function ($r) use ($criticality, $riskLevel, $volatility, $failureFlag, $search) {
            if ($criticality && ($r['clinical_criticality'] ?? '') !== $criticality) {
                return false;
            }
            if ($riskLevel && ($r['final_clinical_risk'] ?? '') !== $riskLevel) {
                return false;
            }
            if ($volatility && ($r['supporting_metrics']['volatility_class'] ?? '') !== $volatility) {
                return false;
            }
            if ($failureFlag === '1') {
                $fr = $r['supporting_metrics']['procurement_failure_rate'] ?? null;
                if ($fr === null || $fr <= 0.20) {
                    return false;
                }
            }
            if ($search !== '') {
                $hay = strtolower((string) ($r['medicine_name'] ?? ''));
                if (!str_contains($hay, strtolower($search))) {
                    return false;
                }
            }
            return true;
        });

        $filtered = array_values($filtered);

        return view('analytics.clinical-risk.index', [
            'rows' => $filtered,
            'filters' => [
                'criticality' => $criticality,
                'risk' => $riskLevel,
                'volatility' => $volatility,
                'failure_flag' => $failureFlag,
                'search' => $search,
            ],
        ]);
    }

    public function show(string $item)
    {
        $itemModel = Item::query()
            ->where('item_code', $item)
            ->orWhere('atc_code', $item)
            ->firstOrFail();

        $risk = $this->service->computeItemClinicalRisk($itemModel);

        return view('analytics.clinical-risk.show', [
            'item' => $itemModel,
            'risk' => $risk,
        ]);
    }

    public function apiSummary()
    {
        return response()->json([
            'data' => $this->service->getAllItemsClinicalRiskSummary(),
        ]);
    }
}
