<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Storage;

class ActivityLogService
{
    /**
     * Kunlik hisobotni saqlash
     */
    public function storeLog(array $data, int $userId): ActivityLog
    {
        $imagePath = null;
        if (isset($data['image'])) {
            $imagePath = $data['image']->store('activity_logs', 'public');
        }

        return ActivityLog::create([
            'user_id' => $userId,
            'attendance_id' => $data['attendance_id'],
            'description' => $data['description'],
            'image_path' => $imagePath,
        ]);
    }
}
