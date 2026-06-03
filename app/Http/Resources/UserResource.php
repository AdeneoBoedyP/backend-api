<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'display_name' => $this->display_name,
            'phone' => $this->phone,
            'phone_verified' => $this->phone_verified,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'default_address_id' => $this->default_address_id,
            'photo_url' => $this->photo_url,
            'ktp_photo' => $this->ktp_photo,
            'role' => $this->role,
            'merchant_type' => $this->merchant_type,
            'displayName' => $this->display_name,
            'photoUrl' => $this->photo_url,
            'merchantType' => $this->merchant_type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
