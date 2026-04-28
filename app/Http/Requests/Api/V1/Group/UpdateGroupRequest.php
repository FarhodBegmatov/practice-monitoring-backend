<?php

namespace App\Http\Requests\Api\V1\Group;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(Auth::user()->role, ['admin', 'supervisor']);
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'faculty_id' => 'sometimes|required|exists:faculties,id',
            'department_id' => 'sometimes|required|exists:departments,id',
            'supervisor_id' => [
                'sometimes',
                'nullable',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    $exists = \DB::table('users')
                        ->where('id', $value)
                        ->where('organization_id', Auth::user()->organization_id)
                        ->exists();
                    if (!$exists) {
                        $fail('Tanlangan mas’ul xodim ushbu tashkilotga tegishli emas.');
                    }
                },
            ],
            'lat' => 'sometimes|required|numeric|between:-90,90',
            'lng' => 'sometimes|required|numeric|between:-180,180',
            'radius' => 'sometimes|required|integer|min:10|max:1000',
            'total_days' => 'sometimes|required|integer|min:1|max:365',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after_or_equal:start_date',
            'start_time' => 'sometimes|nullable|date_format:H:i',
            'end_time' => 'sometimes|nullable|date_format:H:i',
        ];
    }
}