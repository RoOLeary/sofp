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

            // Legacy fields retained for backwards compatibility.

            'venue' => $this->venue,

            'location' => $this->location,

            // Structured Venue relationship.

            'venue_id' => $this->venue_id !== null
                ? (string) $this->venue_id
                : null,

            'venue_record' => $this->whenLoaded(
                'venueRecord',
                fn () => new VenueResource($this->venueRecord)
            ),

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

            'talks' => TalkResource::collection(
                $this->whenLoaded('talks')
            ),
        ];
    }
}