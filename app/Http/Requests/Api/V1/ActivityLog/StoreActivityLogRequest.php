<?php

namespace App\Http\Requests\Api\V1\ActivityLog;

use Illuminate\Foundation\Http\FormRequest;

class StoreActivityLogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attendance_id' => 'required|exists:attendances,id',
            'description' => 'required|string|min:10',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,zip,rar,7z|max:5120',
        ];
    }
}
