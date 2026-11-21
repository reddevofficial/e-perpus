<?php

namespace App\Http\Requests\Scanner;

use Illuminate\Foundation\Http\FormRequest;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Device authorization is enforced by middleware.
    }

    public function rules(): array
    {
        return [
            'uuid' => [
                'required',
                'string',
                'max:36',
                'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'uuid.regex' => 'The QR code does not contain a valid student UUID.',
        ];
    }
}
