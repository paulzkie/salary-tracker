<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('user_tbl', 'email')->ignore(auth()->id()),
            ],
            'address' => 'nullable|string',
            'contact' => 'required|numeric|digits_between:7,15',
            'gender' => 'nullable|in:0,1',
            'password' => 'nullable|min:8|confirmed',
            'file' => 'nullable|image|mimes:jpeg,png,gif,webp|max:10240',
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Name is required',
            'email.required' => 'Email is required',
            'email.unique' => 'This email is already in use',
            'contact.digits_between' => 'Contact number must be between 7 and 15 digits',
            'password.min' => 'Password must be at least 8 characters',
            'file.image' => 'The file must be a valid image',
            'file.max' => 'The image size must not exceed 10MB',
        ];
    }
}
