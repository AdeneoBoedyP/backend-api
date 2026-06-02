<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'email' => $this->resource['email'],
            'display_name' => $this->resource['display_name'],
            'phone' => $this->resource['phone'],
            'address' => $this->resource['address'],
            'latitude' => $this->resource['latitude'],
            'longitude' => $this->resource['longitude'],
            'role' => $this->resource['role'],
            'photo_url' => $this->resource['photo_url'],
            'kos_name' => $this->resource['kos_name'],
            'kos_access_code' => $this->resource['kos_access_code'],
            'room_number' => $this->resource['room_number'],
            'room_type' => $this->resource['room_type'],
            'active_until' => $this->resource['active_until'],
            'active_rent_history' => $this->resource['active_rent_history'],
        ];
    }
}
