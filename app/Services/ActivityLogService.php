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
            $image = $data['image'];
            $imageName = time() . '_img_' . $image->getClientOriginalName();
            $imagePath = $image->storeAs('activity_logs/images', $imageName, 'public');
        }

        $filePath = null;
        if (isset($data['document'])) {
            $file = $data['document'];
            $fileName = time() . '_doc_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('activity_logs/documents', $fileName, 'public');
        }

        return ActivityLog::create([
            'user_id' => $userId,
            'attendance_id' => $data['attendance_id'],
            'description' => $data['description'],
            'image_path' => $imagePath,
            'file_path' => $filePath,
        ]);
    }

    /**
     * Mavjud hisobotni yangilash
     */
    public function updateLog(ActivityLog $log, array $data): ActivityLog
    {
        if (isset($data['image'])) {
            if ($log->image_path) {
                Storage::disk('public')->delete($log->image_path);
            }
            
            $image = $data['image'];
            $imageName = time() . '_img_' . $image->getClientOriginalName();
            $log->image_path = $image->storeAs('activity_logs/images', $imageName, 'public');
        }

        if (isset($data['document'])) {
            if ($log->file_path) {
                Storage::disk('public')->delete($log->file_path);
            }
            
            $file = $data['document'];
            $fileName = time() . '_doc_' . $file->getClientOriginalName();
            $log->file_path = $file->storeAs('activity_logs/documents', $fileName, 'public');
        }

        if (isset($data['description'])) {
            $log->description = $data['description'];
        }
        
        $log->save();

        return $log;
    }
}
