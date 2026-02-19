<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('performed_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('performed_at', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('user_email', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('performed_at')
            ->paginate(50)
            ->appends($request->except('page'));

        $users = User::orderBy('name')->get();
        
        $actions = AuditLog::distinct()->pluck('action')->filter();
        $modules = AuditLog::distinct()->pluck('module')->filter();

        $filters = [
            'start_date' => $request->input('start_date', Carbon::now()->subDays(30)->toDateString()),
            'end_date' => $request->input('end_date', Carbon::today()->toDateString()),
        ];

        return view('admin.audit-logs.index', compact('logs', 'users', 'actions', 'modules', 'filters'));
    }

    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');
        
        return view('admin.audit-logs.show', compact('auditLog'));
    }
}
