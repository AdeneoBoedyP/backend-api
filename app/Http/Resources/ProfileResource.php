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
        $data = [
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

        return $data + [
            'displayName' => $data['display_name'],
            'photoUrl' => $data['photo_url'],
            'kosName' => $data['kos_name'],
            'kosAccessCode' => $data['kos_access_code'],
            'roomNumber' => $data['room_number'],
            'roomType' => $data['room_type'],
            'activeUntil' => $data['active_until'],
            'activeRentHistory' => array_map(
                fn (array $item): array => $item + [
                    'registrationId' => $item['registration_id'] ?? '',
                    'kosName' => $item['kos_name'] ?? '',
                    'kosAccessCode' => $item['kos_access_code'] ?? '',
                    'roomNumber' => $item['room_number'] ?? '',
                    'roomType' => $item['room_type'] ?? '',
                    'rentalType' => $item['rental_type'] ?? null,
                    'startDate' => $item['start_date'] ?? null,
                    'endDate' => $item['end_date'] ?? null,
                    'activeUntil' => $item['active_until'] ?? null,
                    'paidPeriods' => $item['paid_periods'] ?? 0,
                ],
                $data['active_rent_history'],
            ),
        ];
    }
}
