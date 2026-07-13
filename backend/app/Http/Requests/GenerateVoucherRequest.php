<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'id' => ['required', 'string', 'max:50'],
            'flightNumber' => ['required', 'string', 'max:20'],
            'date' => ['required', 'date_format:Y-m-d'],
            'aircraft' => ['required', Rule::in(['ATR', 'Airbus 320', 'Boeing 737 Max'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Crew name is required.',
            'id.required' => 'Crew ID is required.',
            'flightNumber.required' => 'Flight number is required.',
            'date.required' => 'Flight date is required.',
            'date.date_format' => 'The date format must be YYYY-MM-DD.',
            'aircraft.required' => 'Aircraft type is required.',
            'aircraft.in' => 'Invalid aircraft type. Available options: ATR, Airbus 320, Boeing 737 Max.',
        ];
    }
}
