<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\DailyInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExpiredMedicinesController extends Controller
{
    public function index(Request $request)
    {
        $months = $request->get('months', 12);
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subMonths($months)->startOfMonth();
        $lastMonthStart = $endDate->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $endDate->copy()->subMonth()->endOfMonth();

        // Summary stats
        $totalExpired = DailyInventory::whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('expired_quantity');

        $expiredLastMonth = DailyInventory::whereBetween('inventory_date', [$lastMonthStart, $lastMonthEnd])
            ->sum('expired_quantity');

        $totalIssued = DailyInventory::whereBetween('inventory_date', [$startDate, $endDate])
            ->sum('issued_quantity');

        $totalOutflow = (float) $totalExpired + (float) $totalIssued;
        $expiryRate = $totalOutflow > 0 ? round(((float) $totalExpired / $totalOutflow) * 100, 2) : 0;

        // Items with expired quantities
        $expiredItems = DailyInventory::select(
                'items.atc_code',
                'items.item_code',
                'items.name',
                'items.molecule',
                'items.on_hand',
                DB::raw('SUM(daily_inventories.expired_quantity) as total_expired'),
                DB::raw('SUM(daily_inventories.issued_quantity) as total_issued'),
                DB::raw('MAX(daily_inventories.inventory_date) as last_expiry_date')
            )
            ->join('items', 'items.atc_code', '=', 'daily_inventories.atc_code')
            ->where('items.is_active', true)
            ->whereBetween('daily_inventories.inventory_date', [$startDate, $endDate])
            ->where('daily_inventories.expired_quantity', '>', 0)
            ->groupBy('items.atc_code', 'items.item_code', 'items.name', 'items.molecule', 'items.on_hand')
            ->orderByDesc(DB::raw('SUM(daily_inventories.expired_quantity)'))
            ->get()
            ->map(function ($item) {
                $totalOutflow = (float) $item->total_expired + (float) $item->total_issued;
                $item->expiry_rate = $totalOutflow > 0 ? round(((float) $item->total_expired / $totalOutflow) * 100, 2) : 0;
                return $item;
            });

        // Monthly trend
        $monthlyTrend = DailyInventory::select(
                DB::raw("DATE_FORMAT(inventory_date, '%Y-%m') as month"),
                DB::raw('SUM(expired_quantity) as expired'),
                DB::raw('SUM(issued_quantity) as issued')
            )
            ->whereBetween('inventory_date', [$startDate, $endDate])
            ->groupBy(DB::raw("DATE_FORMAT(inventory_date, '%Y-%m')"))
            ->orderBy('month')
            ->get();

        return view('manager.analytics.expired-medicines', compact(
            'totalExpired',
            'expiredLastMonth',
            'totalIssued',
            'expiryRate',
            'expiredItems',
            'monthlyTrend',
            'months'
        ));
    }
}
