<?php

namespace App\Http\Requests\Order;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateOrderRequest extends FormRequest
{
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
            'merchant_id' => ['required', 'string', 'max:64'],
            'service' => ['sometimes', 'nullable', 'string', 'max:30'],
            'delivery_address' => ['required', 'string'],
            'delivery_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'estimated_time' => ['sometimes', 'nullable', 'string', 'max:100'],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:40'],
            'customer_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'customer_phone' => ['sometimes', 'nullable', 'string', 'max:25'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'subscription_days' => ['sometimes', 'nullable', 'integer', 'in:20,30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'string', 'max:64'],
            'items.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0.01'],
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
