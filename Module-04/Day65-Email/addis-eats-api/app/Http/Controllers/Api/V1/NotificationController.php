<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function unread(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->whereNull('read_at')
            ->latest()
            ->paginate(min($request->integer('per_page', 15) ?: 15, 100));

        return ApiResponse::ok($notifications);
    }

    public function markRead(Request $request, string $notification)
    {
        $record = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $record->markAsRead();

        return ApiResponse::ok([
            'id' => $record->id,
            'read_at' => $record->fresh()->read_at,
        ]);
    }

    public function markAllRead(Request $request)
    {
        $updated = $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return ApiResponse::ok(['updated' => $updated]);
    }
}
