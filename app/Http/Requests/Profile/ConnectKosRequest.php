<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ConnectKosRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'access_code' => $this->input('access_code', $this->input('accessCode')),
            'room_number' => $this->input('room_number', $this->input('roomNumber')),
            'confirm_stop_previous_rent' => $this->input(
                'confirm_stop_previous_rent',
                $this->input('confirmStopPreviousRent', false),
            ),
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
            'access_code' => ['required', 'string', 'max:20'],
            'room_number' => ['required', 'string', 'max:20'],
            'confirm_stop_previous_rent' => ['sometimes', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $validator->errors()->first(),
            'data' => [
                'errors' => $validator->errors(),
            ],
        ], 422));
    }
}
