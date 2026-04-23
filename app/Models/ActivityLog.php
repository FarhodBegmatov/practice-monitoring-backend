<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    // Mass assignment ruxsat etilgan maydonlar
    protected $fillable = [
        'user_id',
        'attendance_id',
        'description',
        'image_path',
        'file_path',
    ];

    // Kelgusida User bilan bog'lanish uchun (Opsional)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
