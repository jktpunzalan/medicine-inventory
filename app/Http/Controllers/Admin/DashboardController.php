<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Item;
use App\Models\DailyInventory;
use App\Models\TerminologyStandard;
use App\Models\TerminologyMapping;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_items' => Item::count(),
            'total_standards' => TerminologyStandard::count(),
            'total_mappings' => TerminologyMapping::where('mapping_status', 'active')->count(),
            'pending_mappings' => TerminologyMapping::where('mapping_status', 'pending_review')->count(),
        ];

        $recentAudits = AuditLog::with('user')
            ->latest('performed_at')
            ->limit(10)
            ->get();

        $recentUsers = User::with('roles')
            ->latest()
            ->limit(5)
            ->get();

        $standardsOverview = TerminologyStandard::withCount('entries')
            ->where('is_active', true)
            ->get();

        return view('admin.dashboard.index', compact('stats', 'recentAudits', 'recentUsers', 'standardsOverview'));
    }
}
