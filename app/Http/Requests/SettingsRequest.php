<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'business_name' => 'required|string|max:120',
            'whatsapp_number' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'business_address' => 'required|string|max:255',
            'business_hours' => 'nullable|string|max:255',
            'delivery_note' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp_number.regex' => 'Escribe el número con indicativo de país, solo dígitos (ej: 573001234567).',
        ];
    }
}
