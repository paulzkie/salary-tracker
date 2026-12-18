<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalaryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'date_wage' => 'required|date|date_format:Y-m-d',
            'amount' => 'required|numeric|min:0|max:999999.99',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_wage.required' => 'Wage date is required.',
            'date_wage.date' => 'Wage date must be a valid date.',
            'date_wage.date_format' => 'Wage date format must be YYYY-MM-DD.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be at least 0.',
            'amount.max' => 'Amount cannot exceed 999,999.99.',
        ];
    }
}
