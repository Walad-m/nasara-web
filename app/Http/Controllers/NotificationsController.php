<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class NotificationsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $hasNotificationsTable = Schema::hasTable('notifications');

        $notifications = $hasNotificationsTable && $request->user()
            ?->notifications()
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'type' => class_basename($notification->type),
                'data' => $notification->data,
                'readAt' => $notification->read_at?->toIso8601String(),
                'createdAt' => $notification->created_at?->toIso8601String(),
            ])
            ->values() ?? collect();

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'unreadCount' => $hasNotificationsTable && $request->user()
                ? $request->user()->unreadNotifications()->count()
                : 0,
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        if (Schema::hasTable('notifications')) {
            $request->user()?->unreadNotifications()->update(['read_at' => now()]);
        }

        return to_route('notifications.index');
    }
}
