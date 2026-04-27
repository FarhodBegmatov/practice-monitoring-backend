<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'group_id',
        'supervisor_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'lat',
        'lng',
        'distance'
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'string',
        'check_out' => 'string',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}