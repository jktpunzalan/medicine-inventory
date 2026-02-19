<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display list of notifications.
     */
    public function index(Request $request)
    {
        $query = auth()->user()->notifications();

        // Filter by read status
        if ($request->filled('status')) {
            if ($request->status === 'unread') {
                $query->whereNull('read_at');
            } elseif ($request->status === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        // Filter by severity
        if ($request->filled('severity')) {
            $query->where('data->severity', $request->severity);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('data->issue_code', $request->type);
        }

        $notifications = $query->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        // Get counts for filters
        $counts = [
            'all' => auth()->user()->notifications()->count(),
            'unread' => auth()->user()->unreadNotifications()->count(),
            'critical' => auth()->user()->notifications()->where('data->severity', 'critical')->count(),
            'warning' => auth()->user()->notifications()->where('data->severity', 'warning')->count(),
        ];

        return view('manager.notifications.index', compact('notifications', 'counts'));
    }

    /**
     * Get latest notifications for dropdown.
     */
    public function latest()
    {
        $notifications = auth()->user()->notifications()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadCount = auth()->user()->unreadNotifications()->count();

        return response()->json([
            'notifications' => $notifications->map(function ($n) {
                return [
                    'id' => $n->id,
                    'title' => $n->data['title'] ?? 'Notification',
                    'message' => $n->data['message'] ?? '',
                    'severity' => $n->data['severity'] ?? 'info',
                    'link_url' => $n->data['link_url'] ?? null,
                    'read_at' => $n->read_at,
                    'created_at' => $n->created_at->diffForHumans(),
                ];
            }),
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Request $request, string $id)
    {
        $notification = auth()->user()->notifications()->find($id);
        
        if ($notification) {
            $notification->markAsRead();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request)
    {
        auth()->user()->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Get unread count (for AJAX polling).
     */
    public function unreadCount()
    {
        return response()->json([
            'count' => auth()->user()->unreadNotifications()->count(),
        ]);
    }
}
