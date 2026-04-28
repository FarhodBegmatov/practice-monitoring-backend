<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    /**
     * List user's notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return response()->json([
            'status' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'status' => true,
            'message' => 'Notifications marked as read',
        ]);
    }

    /**
     * Update the user's expo push token.
     */
    public function updateToken(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $request->user()->update([
            'expo_push_token' => $request->token,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Push token updated successfully',
        ]);
    }
}
