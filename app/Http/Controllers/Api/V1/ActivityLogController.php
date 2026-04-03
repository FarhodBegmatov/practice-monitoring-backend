<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends Controller
{
    /**
     * Talabaning kunlik hisobotini (rasm bilan) saqlash
     */
    public function store(Request $request): JsonResponse
    {
        // Validatsiya xatoliklari avtomatik ravishda lang/validation.php orqali tarjima qilinadi
        $request->validate([
            'attendance_id' => 'required|exists:attendances,id',
            'description' => 'required|string|min:10',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Max 2MB
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            // Rasmni 'activity_logs' papkasiga saqlaymiz
            $imagePath = $request->file('image')->store('activity_logs', 'public');
        }

        $log = ActivityLog::create([
            'user_id' => auth()->id(),
            'attendance_id' => $request->attendance_id,
            'description' => $request->description,
            'image_path' => $imagePath,
        ]);

        return response()->json([
            'status' => true,
            'message' => __('messages.activity_success'), // "Kunlik hisobotingiz muvaffaqiyatli qabul qilindi!"
            'data' => $log
        ], 201);
    }
}