<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Carbon;
use App\Models\Organization;
use App\Models\Group;

/**
 * @property int $id
 * @property int|null $organization_id
 * @property int|null $group_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $password
 * @property string $role
 * @property string|null $device_id
 * @property string|null $face_descriptor
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_AUDITOR = 'auditor';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_OFFICER = 'officer';
    public const ROLE_STUDENT = 'student';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'organization_id',
        'group_id',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'device_id',
        'face_descriptor',
        'avatar',
        'expo_push_token',
    ];


    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = ['avatar_url'];

    /**
     * Get the user's avatar URL.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar ? \Illuminate\Support\Facades\Storage::url($this->avatar) : null;
    }

    /**
     * Universitet bilan bog'liqlik
     */
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }
}