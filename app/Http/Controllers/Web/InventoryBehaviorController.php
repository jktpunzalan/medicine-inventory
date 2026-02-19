<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Analytics\InventoryBehaviorService;
use Illuminate\Http\Request;

class InventoryBehaviorController extends Controller
{
    public function __construct(
        protected InventoryBehaviorService $service,
    ) {}

    public function index(Request $request)
    {
        $rows = $this->service->getAllItemsBehaviorSummary();

        $pettyLowLt = (float) config('inventory.petty_cash_dependency.low_lt', 0.10);
        $pettyModerateLt = (float) config('inventory.petty_cash_dependency.moderate_lt', 0.30);
        $donationLowLt = (float) config('inventory.donation_utilization.low_utilization_ratio_lt', 0.50);

        $volatility = $request->query('volatility');
        $petty = $request->query('petty');
        $donation = $request->query('donation');
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'volatility');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $filtered = array_filter($rows, function ($r) use ($volatility, $petty, $donation, $search, $pettyLowLt, $pettyModerateLt, $donationLowLt) {
            if ($volatility && ($r['volatility_class'] ?? null) !== $volatility) {
                return false;
            }

            if ($petty) {
                $ratio = $r['petty_cash_ratio'];
                if ($petty === 'LOW' && !($ratio !== null && $ratio < $pettyLowLt)) return false;
                if ($petty === 'MODERATE' && !($ratio !== null && $ratio >= $pettyLowLt && $ratio < $pettyModerateLt)) return false;
                if ($petty === 'HIGH' && !($ratio !== null && $ratio >= $pettyModerateLt)) return false;
            }

            if ($donation) {
                $util = $r['donation_utilization_ratio'];
                if ($donation === 'LOW' && !($util !== null && $util < $donationLowLt)) return false;
                if ($donation === 'OK' && !($util === null || $util >= $donationLowLt)) return false;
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

        usort($filtered, function ($a, $b) use ($sort, $dir) {
            $mult = $dir === 'desc' ? -1 : 1;

            if ($sort === 'petty') {
                return $mult * (($b['petty_cash_ratio'] ?? -1) <=> ($a['petty_cash_ratio'] ?? -1));
            }
            if ($sort === 'cv') {
                return $mult * (($b['cv'] ?? -1) <=> ($a['cv'] ?? -1));
            }

            $rank = [
                'HIGHLY_VOLATILE' => 0,
                'VARIABLE' => 1,
                'STABLE' => 2,
                'INSUFFICIENT_DATA' => 3,
            ];
            $ra = $rank[$a['volatility_class']] ?? 99;
            $rb = $rank[$b['volatility_class']] ?? 99;

            if ($ra !== $rb) {
                return $mult * ($ra <=> $rb);
            }
            return $mult * (($b['cv'] ?? -1) <=> ($a['cv'] ?? -1));
        });

        return view('analytics.inventory-behavior.index', [
            'rows' => $filtered,
            'filters' => [
                'volatility' => $volatility,
                'petty' => $petty,
                'donation' => $donation,
                'search' => $search,
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function show(string $item)
    {
        $itemModel = Item::query()
            ->where('item_code', $item)
            ->orWhere('atc_code', $item)
            ->firstOrFail();

        $summary = $this->service->getBehaviorSummary($itemModel);

        return view('analytics.inventory-behavior.show', [
            'item' => $itemModel,
            'summary' => $summary,
        ]);
    }

    public function apiSummary()
    {
        return response()->json([
            'data' => $this->service->getAllItemsBehaviorSummary(),
        ]);
    }
}
