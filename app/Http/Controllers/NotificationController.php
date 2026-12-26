<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\AppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F2-M3 (A4): Pusat notifikasi in-app untuk seluruh pengguna aktif.
 */
class NotificationController extends Controller
{
    public function index(Request $request, AppNotificationService $service): Response
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = AppNotification::query()
            ->where('user_id', $user->id)
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AppNotification $item): array => $service->formatNotification($item));

        $unreadCount = AppNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return Inertia::render('notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    public function markRead(
        Request $request,
        AppNotification $notification,
        AppNotificationService $service,
    ): RedirectResponse {
        $service->markAsRead($notification, $request->user());

        $redirectTo = $request->input('redirect_to');
        if (
            is_string($redirectTo)
            && str_starts_with($redirectTo, '/')
            && ! str_starts_with($redirectTo, '//')
            && ! str_contains($redirectTo, '\\')
            && preg_match('/[\x00-\x1F\x7F]/', $redirectTo) !== 1
        ) {
            return redirect($redirectTo);
        }

        return back();
    }

    public function markAllRead(Request $request, AppNotificationService $service): RedirectResponse
    {
        $service->markAllAsRead($request->user());

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
