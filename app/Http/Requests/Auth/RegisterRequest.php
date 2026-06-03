<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'display_name' => $this->input('display_name', $this->input('displayName')),
            'merchant_type' => $this->input('merchant_type', $this->input('merchantType')),
            'photo_url' => $this->input('photo_url', $this->input('photoUrl')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'photo_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'role' => ['sometimes', Rule::in(['admin', 'merchant', 'user', 'owner'])],
            'merchant_type' => ['sometimes', 'nullable', Rule::in(['catering', 'laundry'])],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
