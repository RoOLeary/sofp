<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,

            'venue' => $this->venue,
            'location' => $this->location,

            'image_url' => $this->image_url,
            'link' => $this->link,

            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),

            'status' => $this->status,

            'category' => $this->whenLoaded(
                'category',
                fn () => new EventCategoryResource($this->category)
            ),

            'ticket_types' => TicketTypeResource::collection(
                $this->whenLoaded('ticketTypes')
            ),
        ];
    }
}