<?php

use App\Models\Event;
use App\Models\Talk;
use App\Models\Venue;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component
{
    public Venue $venue;

    public function mount(Venue $venue): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->venue = $venue;
    }

    #[Computed]
    public function events()
    {
        Gate::authorize('access-ticketing-admin');

        return Event::query()
            ->where(function ($query) {
                $query
                    ->where('venue_id', $this->venue->id)
                    ->orWhereHas('talks', function ($query) {
                        $query->where(
                            'venue_id',
                            $this->venue->id
                        );
                    });
            })
            ->orderBy('starts_at')
            ->get();
    }

    #[Computed]
    public function talks()
    {
        Gate::authorize('access-ticketing-admin');

        return Talk::query()
            ->with(['event', 'speakers'])
            ->where(function ($query) {
                $query
                    ->where('venue_id', $this->venue->id)
                    ->orWhere(function ($query) {
                        $query
                            ->whereNull('venue_id')
                            ->whereHas('event', function ($query) {
                                $query->where(
                                    'venue_id',
                                    $this->venue->id
                                );
                            });
                    });
            })
            ->orderBy('starts_at')
            ->get();
    }
};