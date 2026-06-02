<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'title' => $this->resource['title'],
            'message' => $this->resource['message'],
            'type' => $this->resource['type'],
            'status' => $this->resource['status'],
            'created_at' => $this->resource['created_at'],
            'action_url' => $this->resource['action_url'],
            'has_action' => $this->resource['has_action'],
            'action_button_text' => $this->resource['action_button_text'],
        ];
    }
}
