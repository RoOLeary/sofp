<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TalkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $event = $this->resource->relationLoaded('event')
            ? $this->event
            : null;

        $explicitVenue = $this->resource->relationLoaded('venue')
            ? $this->venue
            : null;

        $eventVenue = $event?->relationLoaded('venueRecord')
            ? $event->venueRecord
            : null;

        // Explicit Talk Venue takes precedence over Event Venue.

        $effectiveVenue = $this->venue_id !== null
            ? $explicitVenue
            : $eventVenue;

        $effectiveVenueId = $this->venue_id
            ?? $event?->venue_id;

        $venueInherited = $this->venue_id === null
            && $event?->venue_id !== null;

        return [
            'id' => (string) $this->id,

            'eventId' => $this->event_id !== null
                ? (string) $this->event_id
                : null,

            'title' => $this->title,

            'slug' => $this->slug,

            'excerpt' => $this->excerpt,

            'description' => $this->description,

            'type' => $this->type,

            'stage' => $this->stage,

            'status' => $this->status,

            'imageUrl' => $this->image_url,

            'recordingUrl' => $this->recording_url,

            'startsAt' => $this->starts_at?->toIso8601String(),

            'endsAt' => $this->ends_at?->toIso8601String(),

            'durationMinutes' => $this->starts_at && $this->ends_at
                ? (int) $this->starts_at->diffInMinutes($this->ends_at)
                : null,

            // Effective Venue relationship.

            'venueId' => $effectiveVenueId !== null
                ? (string) $effectiveVenueId
                : null,

            'venue' => $effectiveVenue
                ? new VenueResource($effectiveVenue)
                : null,

            'venueInherited' => $venueInherited,

            // Parent Event.

            'event' => $this->whenLoaded('event', function () {

                if (!$this->event) {
                    return null;
                }

                return [
                    'id' => (string) $this->event->id,

                    'title' => $this->event->title,

                    'slug' => $this->event->slug,
                ];

            }),

            // Public Speaker profiles.

            'speakers' => $this->whenLoaded('speakers', function () {

                return $this->speakers

                    ->where('status', 'published')

                    ->map(fn ($speaker) => [

                        'id' => (string) $speaker->id,

                        'slug' => $speaker->slug,

                        'name' => $speaker->name,

                        'role' => $speaker->role,

                        'bio' => $speaker->bio,

                        'imageUrl' => $speaker->image_url,

                        'is_featured' => (bool) $speaker->is_featured,

                        'socialLinks' => (object) (
                            $speaker->social_links ?? []
                        ),

                    ])

                    ->values();

            }),
        ];
    }
}