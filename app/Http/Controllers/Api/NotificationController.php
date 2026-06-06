<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user?->role_code ?? $user?->role?->code;

        $query = WorkflowNotification::with([
            'courtCase',
            'user',
        ]);

        if (!in_array($role, ['admin', 'president'])) {
            $query->whereHas('courtCase', function ($q) use ($user, $role) {
                if ($role === 'chamber_president') {
                    $q->where('court_cases.chamber_id', $user->chamber_id);
                }

                if ($role === 'judge') {
                    $q->where('court_cases.reporting_judge_user_id', $user->id);
                }

                if ($role === 'prosecution') {
                    $q->whereNotNull('court_cases.sent_to_prosecution_at');
                }

                if (in_array($role, ['registry', 'clerk'])) {
                    // Le greffe voit les notifications opérationnelles
                    $q->whereNotNull('court_cases.id');
                }
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        $notifications = $query
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('notifications.index', [
            'pageTitle' => 'Notifications',
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(WorkflowNotification $notification)
    {
        $notification->update([
            'is_read' => true,
        ]);

        return back()->with('success', 'Notification marquée comme lue.');
    }
}