<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    /**
     * Mass assignment orqali ruxsat berilgan maydonlar.
     * Bu yerga qo'shilmagan maydonlarni baza qabul qilmaydi (MassAssignmentException).
     */
    protected $fillable = [
        'name',
        'slug',
        'address',
        'logo',
    ];

    /**
     * Tashkilotga tegishli foydalanuvchilar (Admin, Supervisor, Student).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Tashkilotga tegishli fakultetlar.
     */
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    /**
     * Tashkilot ichidagi barcha guruhlar.
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /**
     * Slug bo'yicha qidirishni osonlashtirish (Optional).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}