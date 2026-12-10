<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * @return array{id: string, message: string, url: string|null, status: string|null, read: bool, at: string|null}
     */
    public static function present(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'message' => is_string($data['message'] ?? null) ? $data['message'] : '',
            'url' => is_string($data['url'] ?? null) ? $data['url'] : null,
            'status' => is_string($data['status'] ?? null) ? $data['status'] : null,
            'read' => $notification->read_at !== null,
            'at' => $notification->created_at?->format('Y-m-d H:i'),
        ];
    }

    public function index(Request $request): Response
    {
        $notifications = $request->user()->notifications()
            ->paginate(15)
            ->through(fn (DatabaseNotification $notification) => self::present($notification));

        return Inertia::render('notifications/index', ['notifications' => $notifications]);
    }

    /** Mark one notice as read and open the page it points to. Only my own notices. */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $url = $item->data['url'] ?? null;

        return is_string($url) && str_starts_with($url, '/') ? redirect($url) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
