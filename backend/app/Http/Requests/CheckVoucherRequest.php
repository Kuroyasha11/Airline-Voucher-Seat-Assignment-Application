<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'flightNumber' => ['required', 'string', 'max:20'],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'flightNumber.required' => 'Flight number is required.',
            'flightNumber.max' => 'Flight number may not be longer than 20 characters.',
            'date.required' => 'Flight date is required.',
            'date.date_format' => 'The date format must be YYYY-MM-DD.',
        ];
    }
}
