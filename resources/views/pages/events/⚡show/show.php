<?php

use App\Models\Event;
use Livewire\Component;

new class extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        $this->event = $event->load('ticketTypes');
    }
};