<?php

namespace App\Http\Requests\Api\V1\Group;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreGroupRequest extends FormRequest
{
    /**
     * Faqat adminlar guruh yarata olishini tekshiramiz
     */
    public function authorize(): bool
    {
        return in_array(Auth::user()->role, ['admin', 'supervisor']);
    }

    /**
     * Guruh yaratish qoidalari
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'faculty_id' => 'required|exists:faculties,id',
            'department_id' => 'required|exists:departments,id',
            'supervisor_id' => [
                'sometimes',
                'nullable',
                'exists:users,id',
                // Qo'shimcha xavfsizlik: Supervisor ushbu tashkilotga tegishli bo'lishi shart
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
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:10|max:1000',
            'total_days' => 'required|integer|min:1|max:365',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
        ];
    }

    /**
     * Xatolik xabarlarini o'zbekchalashtirish (ixtiyoriy)
     */
    public function messages(): array
    {
        return [
            'supervisor_id.exists' => 'Bunday foydalanuvchi tizimda mavjud emas.',
            'lat.between' => 'Kenglik (Latitude) xato kiritilgan.',
            'lng.between' => 'Uzunlik (Longitude) xato kiritilgan.',
        ];
    }
}