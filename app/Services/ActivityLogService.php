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
        $filePath = null;
        if (isset($data['file'])) {
            $file = $data['file'];
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('activity_logs', $fileName, 'public');
        }

        return ActivityLog::create([
            'user_id' => $userId,
            'attendance_id' => $data['attendance_id'],
            'description' => $data['description'],
            'image_path' => $filePath,
        ]);
    }

    /**
     * Mavjud hisobotni yangilash
     */
    public function updateLog(ActivityLog $log, array $data): ActivityLog
    {
        if (isset($data['file'])) {
            // Eski faylni o'chiramiz
            if ($log->image_path) {
                Storage::disk('public')->delete($log->image_path);
            }
            
            $file = $data['file'];
            $fileName = time() . '_' . $file->getClientOriginalName();
            $log->image_path = $file->storeAs('activity_logs', $fileName, 'public');
        }

        $log->description = $data['description'];
        $log->save();

        return $log;
    }
}
