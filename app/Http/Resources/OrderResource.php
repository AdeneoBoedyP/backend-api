<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'database_id' => $this->resource['database_id'],
            'merchant_name' => $this->resource['merchant_name'],
            'merchant_type' => $this->resource['merchant_type'],
            'service' => $this->resource['service'],
            'order_date' => $this->resource['order_date'],
            'delivery_date' => $this->resource['delivery_date'],
            'total_amount' => $this->resource['total_amount'],
            'payment_status' => $this->resource['payment_status'],
            'order_status' => $this->resource['order_status'],
            'status' => $this->resource['status'],
            'items' => $this->resource['items'],
            'notes' => $this->resource['notes'],
            'payment_method' => $this->resource['payment_method'],
            'payment_status_label' => $this->resource['payment_status_label'],
            'delivery_address' => $this->resource['delivery_address'],
            'delivery_latitude' => $this->resource['delivery_latitude'],
            'delivery_longitude' => $this->resource['delivery_longitude'],
            'estimated_time' => $this->resource['estimated_time'],
            'midtrans_order_id' => $this->resource['midtrans_order_id'],
            'subscription_days' => $this->resource['subscription_days'],
            'subscription_start_date' => $this->resource['subscription_start_date'],
            'subscription_end_date' => $this->resource['subscription_end_date'],
            'subscription_status' => $this->resource['subscription_status'],
            'cancellation_requested_at' => $this->resource['cancellation_requested_at'],
            'can_cancel' => $this->resource['can_cancel'],
            'merchant_status' => $this->resource['merchant_status'],
            'awaiting_weighing' => $this->resource['awaiting_weighing'],
            'ready_to_pay' => $this->resource['ready_to_pay'],
            'display_status_label' => $this->resource['display_status_label'],
            'payment_method_label' => $this->resource['payment_method_label'],
            'service_estimate_label' => $this->resource['service_estimate_label'],
        ];
    }
}
