<?php

namespace App\Http\Controllers;

use App\Models\SenggolNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = SenggolNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(25)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dimuat.',
            'data' => [
                'unread_count' => $notifications->whereNull('read_at')->count(),
                'items' => $notifications,
            ],
        ]);
    }

    public function markRead(Request $request, SenggolNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'data' => $notification,
        ]);
    }
}
