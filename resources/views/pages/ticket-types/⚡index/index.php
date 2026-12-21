<?php

use App\Models\Event;
use App\Models\TicketType;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $eventId = '';
    public string $name = '';
    public string $description = '';
    public string $price = '0.00';
    public string $capacity = '100';
    public string $maxPerOrder = '6';
    public string $salesStart = '';
    public string $salesEnd = '';
    public bool $isActive = true;
    public string $notice = '';

    public function mount(): void
    {
        $eventId = request()->query('event');

        if (is_scalar($eventId) && Event::find($eventId)) {
            $this->eventId = (string) $eventId;
        }
    }

    #[Computed]
    public function events()
    {
        return Event::orderBy('title')->get();
    }

    #[Computed]
    public function ticketTypes()
    {
        return TicketType::query()
            ->with('event')
            ->latest()
            ->get();
    }

    public function edit(int $id): void
    {
        $ticket = TicketType::findOrFail($id);

        $this->editingId = $ticket->id;
        $this->eventId = (string) ($ticket->event_id ?? '');
        $this->name = $ticket->name;
        $this->description = $ticket->description ?? '';

        $this->price = sprintf(
            '%d.%02d',
            intdiv($ticket->price, 100),
            $ticket->price % 100
        );

        $this->capacity = (string) $ticket->capacity;
        $this->maxPerOrder = (string) $ticket->max_per_order;

        $this->salesStart = $ticket->sales_start_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->salesEnd = $ticket->sales_end_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->isActive = $ticket->is_active;
        $this->notice = '';

        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'eventId' => 'nullable|integer|exists:events,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => [
                'required',
                'regex:/^\d{1,7}(\.\d{1,2})?$/',
            ],
            'capacity' => 'required|integer|min:1',
            'maxPerOrder' => 'required|integer|min:1|lte:capacity',
            'salesStart' => 'nullable|date',
            'salesEnd' => 'nullable|date',
            'isActive' => 'boolean',
        ]);

        if (
            $this->salesStart &&
            $this->salesEnd &&
            strtotime($this->salesEnd) < strtotime($this->salesStart)
        ) {
            $this->addError(
                'salesEnd',
                'The sales closing date must follow the opening date.'
            );

            return;
        }

        $ticket = $this->editingId !== null
            ? TicketType::findOrFail($this->editingId)
            : null;

        // Preserve the existing assignment when editing.
        $eventId = $ticket
            ? $ticket->event_id
            : ($this->eventId === '' ? null : (int) $this->eventId);

        [$euros, $cents] = array_pad(
            explode('.', $this->price, 2),
            2,
            '0'
        );

        $priceInCents = ((int) $euros * 100)
            + (int) str_pad($cents, 2, '0', STR_PAD_RIGHT);

        $data = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'price' => $priceInCents,
            'currency' => $ticket?->currency ?? 'EUR',
            'capacity' => (int) $this->capacity,
            'max_per_order' => (int) $this->maxPerOrder,
            'sales_start_at' => $this->salesStart ?: null,
            'sales_end_at' => $this->salesEnd ?: null,

            // Unassigned ticket types cannot be active.
            'is_active' => $eventId !== null && $this->isActive,
        ];

        if ($ticket) {
            $ticket->update($data);
        } else {
            TicketType::create([
                ...$data,
                'event_id' => $eventId,
            ]);
        }

        $this->resetForm();

        unset($this->ticketTypes);

        $this->notice = 'Ticket type saved successfully.';
    }

    public function toggleActive(int $id): void
    {
        $this->resetValidation('availability');

        $ticket = TicketType::findOrFail($id);

        if ($ticket->event_id === null) {
            $this->addError(
                'availability',
                'Assign this ticket type to an event before activating it.'
            );

            return;
        }

        $ticket->update([
            'is_active' => !$ticket->is_active,
        ]);

        unset($this->ticketTypes);

        $this->notice = 'Ticket availability updated.';
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingId',
            'eventId',
            'name',
            'description',
            'price',
            'capacity',
            'maxPerOrder',
            'salesStart',
            'salesEnd',
            'isActive',
            'notice',
        ]);

        $this->resetValidation();
    }
};