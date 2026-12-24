<?php

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Event $event;

    public string $ticketTypeId = '';
    public string $search = '';
    public string $notice = '';

    public function mount(Event $event): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->event = $event;
    }

    #[Computed]
    public function assignedTicketTypes()
    {
        return $this->event->ticketTypes()
            ->withCount('orderItems')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function availableTicketTypes()
    {
        return TicketType::query()
            ->unassigned()
            ->whereDoesntHave('orderItems')
            ->when(
                $this->search !== '',
                fn ($query) => $query->where(
                    'name',
                    'like',
                    "%{$this->search}%"
                )
            )
            ->orderBy('name')
            ->get();
    }

    public function updatedSearch(): void
    {
        $this->ticketTypeId = '';
    }

    public function attach(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->validate([
            'ticketTypeId' => 'required|integer|exists:ticket_types,id',
        ]);

        DB::transaction(function () {
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($this->event->id);

            $ticket = TicketType::query()
                ->lockForUpdate()
                ->findOrFail($this->ticketTypeId);

            if (
                $ticket->event_id !== null ||
                $ticket->orderItems()->exists()
            ) {
                throw ValidationException::withMessages([
                    'ticketTypeId' =>
                        __('This ticket type is no longer available for assignment.'),
                ]);
            }

            $ticket->update([
                'event_id' => $event->id,
                'is_active' => false,
            ]);
        }, 3);

        $this->reset(['ticketTypeId', 'search']);

        $this->refreshTicketTypes();

        $this->notice = 'Ticket type attached successfully.';
    }

    public function detach(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        DB::transaction(function () use ($id) {
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($this->event->id);

            $ticket = $event->ticketTypes()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($ticket->orderItems()->exists()) {
                throw ValidationException::withMessages([
                    'assignment' =>
                        __('Ticket types with existing orders cannot be detached.'),
                ]);
            }

            $ticket->update([
                'event_id' => null,
                'is_active' => false,
            ]);
        }, 3);

        $this->refreshTicketTypes();

        $this->notice = 'Ticket type detached successfully.';
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        DB::transaction(function () use ($id) {
            $event = Event::query()
                ->lockForUpdate()
                ->findOrFail($this->event->id);

            $ticket = $event->ticketTypes()
                ->lockForUpdate()
                ->findOrFail($id);

            $ticket->update([
                'is_active' => !$ticket->is_active,
            ]);
        }, 3);

        $this->refreshTicketTypes();

        $this->notice = 'Ticket availability updated.';
    }

    private function refreshTicketTypes(): void
    {
        unset(
            $this->assignedTicketTypes,
            $this->availableTicketTypes
        );

        $this->resetValidation();

        $this->dispatch('event-ticket-types-updated');
    }
};