<?php

use App\Models\Event;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Event $event;

    public int $talkCount = 0;
    public int $ticketTypeCount = 0;

    public function mount(Event $event): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->event = $event->load('venueRecord');

        $this->refreshTalkCount();
        $this->refreshTicketTypeCount();
    }

    #[On('event-programme-updated')]
    public function refreshTalkCount(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->talkCount = $this->event->talks()->count();
    }

    #[On('event-ticket-types-updated')]
    public function refreshTicketTypeCount(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->ticketTypeCount = $this->event->ticketTypes()->count();
    }
};