<?php

namespace App\Http\Requests\Order;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->map(function ($item): array {
                $item = is_array($item) ? $item : [];
                $item['product_id'] = $item['product_id'] ?? $item['productId'] ?? null;

                return $item;
            })
            ->all();

        $this->merge([
            'merchant_id' => $this->input('merchant_id', $this->input('merchantId')),
            'delivery_address' => $this->input('delivery_address', $this->input('deliveryAddress')),
            'delivery_latitude' => $this->input('delivery_latitude', $this->input('deliveryLatitude')),
            'delivery_longitude' => $this->input('delivery_longitude', $this->input('deliveryLongitude')),
            'estimated_time' => $this->input('estimated_time', $this->input('estimatedTime')),
            'payment_method' => $this->input('payment_method', $this->input('paymentMethod')),
            'customer_name' => $this->input('customer_name', $this->input('customerName')),
            'customer_phone' => $this->input('customer_phone', $this->input('customerPhone')),
            'subscription_days' => $this->input('subscription_days', $this->input('subscriptionDays')),
            'items' => $items,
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
