<?php

namespace App\Http\Requests\Api\V1\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CheckInRequest extends FormRequest
{
    /**
     * Foydalanuvchining ushbu so'rovni bajarishga ruxsati borligini tekshirish.
     * Faqat 'student' rolidagi foydalanuvchilarga ruxsat beramiz.
     */
    public function authorize(): bool
    {
        return Auth::check() && Auth::user()->role === 'student';
    }

    /**
     * Validatsiya qoidalari
     */
    public function rules(): array
    {
        return [
            // Kenglik (Latitude): -90 dan 90 gacha bo'lishi shart
            'lat' => [
                'required',
                'numeric',
                'between:-90,90'
            ],
            // Uzunlik (Longitude): -180 dan 180 gacha bo'lishi shart
            'lng' => [
                'required',
                'numeric',
                'between:-180,180'
            ],
        ];
    }

    /**
     * Xatolik xabarlarini o'zbek tilida chiqarish (Optional)
     */
    public function messages(): array
    {
        return [
            'lat.required' => 'Kenglik (latitude) koordinatasi talab qilinadi.',
            'lat.between' => 'Kenglik koordinatasi noto‘g‘ri formatda.',
            'lng.required' => 'Uzunlik (longitude) koordinatasi talab qilinadi.',
            'lng.between' => 'Uzunlik koordinatasi noto‘g‘ri formatda.',
        ];


    }

    public function bodyParameters(): array
    {
        return [
            'lat' => [
                'description' => 'Talabaning joriy kenglik koordinatasi.',
                'example' => 41.3111,
            ],
            'lng' => [
                'description' => 'Talabaning joriy uzunlik koordinatasi.',
                'example' => 69.2797,
            ],
        ];
    }
}