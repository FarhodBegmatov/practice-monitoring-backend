<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    /**
     * Foydalanuvchi ma'lumotlarini yangilash
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
        ]);

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil ma\'lumotlari yangilandi',
            'data' => $user->load(['organization', 'group'])
        ]);
    }

    /**
     * Parolni yangilash
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Parol muvaffaqiyatli o\'zgartirildi'
        ]);
    }

    /**
     * Profil rasmini yangilash
     */
    public function updateImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();

        if ($request->hasFile('image')) {
            // Eskisini o'chirish (ixtiyoriy)
            if ($user->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('image')->store('avatars', 'public');
            $user->update(['avatar' => $path]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profil rasmi yangilandi',
            'avatar_url' => $user->avatar_url
        ]);
    }

    /**
     * Talaba statistikalarini olish
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'student') {
            return response()->json(['status' => 'error', 'message' => 'Faqat talabalar uchun'], 403);
        }

        // Haqiqiy statistika
        // 1. Guruhda belgilangan jami qatnashish lozim bo'lgan kunlar (Amaliyot davomiyligi)
        $totalDays = $user->group ? $user->group->total_days : 0;

        // 2. Talaba necha marta kelgan (student_id ishlatiladi)
        $presentDays = \App\Models\Attendance::where('student_id', $user->id)
            ->where('status', 'present')
            ->count();

        // 3. Jami topshiriqlar (user_id ishlatiladi)
        $totalTasks = \App\Models\ActivityLog::where('user_id', $user->id)->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_days' => $totalDays,
                'present_days' => $presentDays,
                'attendance_percentage' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0,
                'total_tasks' => $totalTasks
            ]
        ]);
    }
}
