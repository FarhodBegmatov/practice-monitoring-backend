<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'faculty_id',
        'department_id',
        'name',
        'supervisor_id',
        'lat',
        'lng',
        'radius',
        'total_days',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
    ];

    /**
     * Guruh qaysi universitetga tegishli
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Guruh qaysi fakultetga tegishli
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Guruh qaysi kafedraga tegishli
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Guruhga mas'ul o'qituvchi (Supervisor)
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function students()
    {
        // Faqat 'student' rolidagilarni olish uchun filter qo'shish ham mumkin
        return $this->hasMany(User::class)->where('role', 'student');
    }

    public function users()
{
    // Agar guruhga bir nechta foydalanuvchi biriksa
    return $this->hasMany(User::class); 
}
}