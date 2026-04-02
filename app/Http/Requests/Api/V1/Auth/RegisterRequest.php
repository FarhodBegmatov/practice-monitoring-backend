<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Universitet ma'lumotlari
            'org_name' => 'required|string|max:255',
            'org_address' => 'required|string|max:500',
            'org_logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // Max 2MB

            // Admin ma'lumotlari
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|min:8|confirmed',
        ];
    }
}