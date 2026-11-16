<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(10)->get(['id', 'type', 'data', 'read_at', 'created_at']),
        ]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        abort_unless($request->attributes->get('impersonation.target') === null, 403, 'Notifikasi hanya dapat dilihat saat impersonasi.');
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        abort_unless($request->attributes->get('impersonation.target') === null, 403, 'Notifikasi hanya dapat dilihat saat impersonasi.');
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread' => 0]);
    }
}
