<?php

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';
    public string $eventId = '';
    public string $status = '';
    public string $notice = '';

    public function mount(): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->notice = session('success', '');

        $eventId = request()->query('event');

        if (
            is_string($eventId) &&
            ctype_digit($eventId) &&
            Event::whereKey($eventId)->exists()
        ) {
            $this->eventId = $eventId;
        }
    }

    #[Computed]
    public function events()
    {
        Gate::authorize('access-ticketing-admin');

        return Event::query()
            ->with('venueRecord')
            ->orderBy('title')
            ->orderBy('starts_at')
            ->get([
                'id',
                'title',
                'starts_at',
                'venue',
                'venue_id',
            ]);
    }

    #[Computed]
    public function ticketTypes()
    {
        Gate::authorize('access-ticketing-admin');

        return TicketType::query()
            ->with('event')
            ->when(
                $this->search !== '',
                function ($query) {
                    $query->where(function ($query) {
                        $query
                            ->where(
                                'name',
                                'like',
                                "%{$this->search}%"
                            )
                            ->orWhereHas('event', function ($query) {
                                $query->where(
                                    'title',
                                    'like',
                                    "%{$this->search}%"
                                );
                            });
                    });
                }
            )
            ->when(
                $this->eventId !== '',
                fn ($query) => $query->where(
                    'event_id',
                    $this->eventId
                )
            )
            ->when(
                $this->status === 'unassigned',
                fn ($query) => $query->unassigned()
            )
            ->when(
                $this->status === 'active',
                fn ($query) => $query->assigned()->active()
            )
            ->when(
                $this->status === 'inactive',
                fn ($query) => $query
                    ->assigned()
                    ->where('is_active', false)
            )
            ->latest('id')
            ->get();
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->resetValidation('availability');

        $updated = DB::transaction(function () use ($id) {
            $ticket = TicketType::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($ticket->event_id === null) {
                return false;
            }

            $ticket->update([
                'is_active' => !$ticket->is_active,
            ]);

            return true;
        }, 3);

        if (!$updated) {
            $this->addError(
                'availability',
                __('Assign this ticket type to an event before activating it.')
            );

            return;
        }

        unset($this->ticketTypes);

        $this->notice = 'Ticket availability updated.';
    }

    public function duplicate(int $id)
    {
        Gate::authorize('access-ticketing-admin');

        $original = TicketType::findOrFail($id);

        $copy = TicketType::create([
            'event_id' => null,
            'name' => Str::limit($original->name, 248, '') . ' (copy)',
            'description' => $original->description,
            'price' => $original->price,
            'currency' => $original->currency,
            'capacity' => $original->capacity,
            'max_per_order' => $original->max_per_order,
            'sales_start_at' => null,
            'sales_end_at' => null,
            'is_active' => false,
        ]);

        return $this->redirectRoute(
            'admin.ticket-types.edit',
            ['ticketType' => $copy->id],
            navigate: true
        );
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'eventId',
            'status',
        ]);

        unset($this->ticketTypes);
    }
};