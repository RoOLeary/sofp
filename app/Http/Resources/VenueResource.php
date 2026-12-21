<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,

            'name' => $this->name,

            'slug' => $this->slug,

            'address' => $this->address,

            'information' => $this->information,

            'accessibility' => $this->accessibility,

            'directions' => $this->directions,

            'latitude' => $this->latitude !== null
                ? (float) $this->latitude
                : null,

            'longitude' => $this->longitude !== null
                ? (float) $this->longitude
                : null,

            'related_events' => EventResource::collection(
                $this->whenLoaded('relatedEvents')
            ),
        ];
    }
}