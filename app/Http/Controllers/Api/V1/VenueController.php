<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Http\Resources\VenueResource;
use App\Models\Event;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Builder;

class VenueController extends Controller
{
    /**
     * Public Venue catalogue.
     */
    public function index()
    {
        $venues = $this->publicVenues()
            ->orderBy('name')
            ->get();

        return VenueResource::collection($venues);
    }

    /**
     * Individual Venue and related Events.
     */
    public function show(Venue $venue)
    {
        $this->assertPubliclyVisible($venue);

        $venue->setRelation(
            'relatedEvents',
            $this->relatedEventsQuery($venue)->get()
        );

        return new VenueResource($venue);
    }

    /**
     * Public Events associated with this Venue.
     */
    public function events(Venue $venue)
    {
        $this->assertPubliclyVisible($venue);

        return EventResource::collection(
            $this->relatedEventsQuery($venue)->get()
        );
    }

    /**
     * Venues associated with publicly visible content.
     */
    private function publicVenues(): Builder
    {
        return Venue::query()
            ->where(function ($query) {

                $query
                    ->whereHas('events', function ($query) {

                        $query->where(
                            'events.status',
                            'published'
                        );

                    })
                    ->orWhereHas('talks', function ($query) {

                        $query->publiclyVisible();

                    });

            });
    }

    /**
     * Prevent exposure of Venues without public content.
     */
    private function assertPubliclyVisible(Venue $venue): void
    {
        abort_unless(
            $this->publicVenues()
                ->whereKey($venue->id)
                ->exists(),
            404
        );
    }

    /**
     * Include both directly assigned Events and Events
     * containing published Talks at this Venue.
     */
    private function relatedEventsQuery(Venue $venue): Builder
    {
        return Event::query()

            ->where('events.status', 'published')

            ->where(function ($query) use ($venue) {

                $query->where(
                    'events.venue_id',
                    $venue->id
                )

                ->orWhereHas('talks', function ($query) use ($venue) {

                    $query
                        ->where('talks.venue_id', $venue->id)
                        ->where('talks.status', 'published');

                });

            })

            ->with([
                'category',
                'venueRecord',

                'ticketTypes' => fn ($query) =>
                    $query->active()->withInventory(),
            ])

            ->orderBy('starts_at')
            ->orderBy('title');
    }
}