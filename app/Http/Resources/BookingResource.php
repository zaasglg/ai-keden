<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'location_id' => $this->location_id,
            'service_id' => $this->service_id,
            'vehicle_id' => $this->vehicle_id,
            'slot_time' => $this->slot_time?->toIso8601String(),
            'status' => $this->status,
            'qr_token' => $this->qr_token,
            'arrived_at' => $this->arrived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => $this->when($this->relationLoaded('user'), [
                'id' => $this->user->id ?? null,
                'name' => $this->user->name ?? null,
                'phone' => $this->user->phone ?? null,
            ]),
            'service' => [
                'id' => $this->service->id ?? null,
                'name_kz' => $this->service->name_kz ?? null,
                'name_ru' => $this->service->name_ru ?? null,
                'price' => $this->service->price ?? null,
            ],
            'location' => [
                'id' => $this->location->id ?? null,
                'name' => $this->location->name ?? null,
                'address' => $this->location->address ?? null,
                'city' => $this->location->city ?? null,
            ],
            'vehicle' => $this->when($this->vehicle_id, [
                'id' => $this->vehicle->id ?? null,
                'plate_number' => $this->vehicle->plate_number ?? null,
                'country' => $this->vehicle->country ?? null,
                'type' => $this->vehicle->type ?? null,
            ]),
        ];
    }
}
