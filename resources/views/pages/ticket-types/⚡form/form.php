<?php

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public string $currency = 'EUR';

    public string $eventId = '';
    public string $name = '';
    public string $description = '';
    public string $price = '0.00';
    public string $capacity = '100';
    public string $maxPerOrder = '6';
    public string $salesStart = '';
    public string $salesEnd = '';
    public bool $isActive = true;

    public function mount(?TicketType $ticketType = null): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!$ticketType?->exists) {
            $eventId = request()->query('event');

            if (
                is_string($eventId) &&
                ctype_digit($eventId) &&
                Event::whereKey($eventId)->exists()
            ) {
                $this->eventId = $eventId;
            }

            return;
        }

        $this->editingId = $ticketType->id;
        $this->eventId = (string) ($ticketType->event_id ?? '');
        $this->name = $ticketType->name;
        $this->description = $ticketType->description ?? '';
        $this->currency = $ticketType->currency;

        $this->price = sprintf(
            '%d.%02d',
            intdiv($ticketType->price, 100),
            $ticketType->price % 100
        );

        $this->capacity = (string) $ticketType->capacity;
        $this->maxPerOrder = (string) $ticketType->max_per_order;

        $this->salesStart = $ticketType->sales_start_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->salesEnd = $ticketType->sales_end_at
            ?->format('Y-m-d\TH:i') ?? '';

        $this->isActive = $ticketType->is_active;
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
    public function selectedEvent()
    {
        return $this->events->firstWhere(
            'id',
            (int) $this->eventId
        );
    }

    #[Computed]
    public function previewPrice(): string
    {
        if (!is_numeric($this->price)) {
            return '—';
        }

        $price = (float) $this->price;

        if ($price === 0.0) {
            return 'Free';
        }

        return ($this->currency === 'EUR'
            ? '€'
            : $this->currency . ' ')
            . number_format($price, 2);
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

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

        [$euros, $cents] = array_pad(
            explode('.', $this->price, 2),
            2,
            '0'
        );

        $priceInCents = ((int) $euros * 100)
            + (int) str_pad($cents, 2, '0', STR_PAD_RIGHT);

        DB::transaction(function () use ($priceInCents) {

            $ticket = $this->editingId !== null
                ? TicketType::query()
                    ->lockForUpdate()
                    ->findOrFail($this->editingId)
                : new TicketType();

            // Existing event assignments are not modified here.

            $eventId = $ticket->exists
                ? $ticket->event_id
                : ($this->eventId === ''
                    ? null
                    : (int) $this->eventId);

            $ticket->fill([
                'event_id' => $eventId,
                'name' => $this->name,
                'description' => $this->description ?: null,
                'price' => $priceInCents,
                'currency' => $ticket->exists
                    ? $ticket->currency
                    : 'EUR',
                'capacity' => (int) $this->capacity,
                'max_per_order' => (int) $this->maxPerOrder,
                'sales_start_at' => $this->salesStart ?: null,
                'sales_end_at' => $this->salesEnd ?: null,
                'is_active' => $eventId !== null && $this->isActive,
            ]);

            $ticket->save();

        }, 3);

        session()->flash(
            'success',
            'Ticket type saved successfully.'
        );

        return $this->redirectRoute(
            'admin.ticket-types.index',
            navigate: true
        );
    }
};