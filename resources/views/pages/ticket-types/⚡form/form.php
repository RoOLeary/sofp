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
    public string $taxRate = '0.00';

    public array $newDiscounts = [];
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

        $this->taxRate = (string) ($ticketType->tax_rate ?? '0.00');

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

    #[Computed]
    public function discounts()
    {
        Gate::authorize('access-ticketing-admin');

        if ($this->editingId === null) {
            return collect();
        }

        return TicketType::findOrFail($this->editingId)
            ->discountCodes()
            ->orderBy('code')
            ->get();
    }

    public function setDiscountActive(int $discountId, bool $active): void
    {
        Gate::authorize('access-ticketing-admin');

        abort_if($this->editingId === null, 404);

        DB::transaction(function () use ($discountId, $active) {
            $ticket = TicketType::query()
                ->lockForUpdate()
                ->findOrFail($this->editingId);

            $discount = $ticket->discountCodes()
                ->lockForUpdate()
                ->findOrFail($discountId);

            $discount->update(['is_active' => $active]);
        }, 3);

        unset($this->discounts);
    }

    public function addDiscount(): void
    {
        Gate::authorize('access-ticketing-admin');

        if (count($this->newDiscounts) >= 20) {
            $this->addError('newDiscounts', __('A maximum of 20 new codes may be added at once.'));
            return;
        }

        $this->newDiscounts[] = [
            'key' => (string) \Illuminate\Support\Str::uuid(),
            'code' => '',
            'type' => 'percentage',
            'value' => '',
            'expires_at' => '',
        ];
    }

    public function removeDiscount(int $index): void
    {
        Gate::authorize('access-ticketing-admin');

        if (!array_key_exists($index, $this->newDiscounts)) {
            return;
        }

        unset($this->newDiscounts[$index]);
        $this->newDiscounts = array_values($this->newDiscounts);

        // The indices have shifted, so stale row-level errors must be cleared.
        foreach (array_keys($this->getErrorBag()->messages()) as $field) {
            if ($field === 'newDiscounts' || str_starts_with($field, 'newDiscounts.')) {
                $this->resetValidation($field);
            }
        }
    }

    public function save()
    {
        Gate::authorize('access-ticketing-admin');

        foreach ($this->newDiscounts as $index => $row) {
            if (is_array($row) && is_string($row['code'] ?? null)) {
                $this->newDiscounts[$index]['code'] = strtoupper(trim($row['code']));
            }
        }

        $this->validate([
            'eventId' => 'nullable|integer|exists:events,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => [
                'required',
                'regex:/^\d{1,7}(\.\d{1,2})?$/',
            ],
            'taxRate' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'newDiscounts' => 'array|list|max:20',
            'newDiscounts.*' => 'required|array:key,code,type,value,expires_at',
            'newDiscounts.*.key' => 'required|uuid|distinct',
            'newDiscounts.*.code' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9_-]+$/', 'distinct:strict'],
            'newDiscounts.*.type' => 'required|in:percentage,fixed',
            'newDiscounts.*.value' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'],
            'newDiscounts.*.expires_at' => 'nullable|date',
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
                __('The sales closing date must follow the opening date.')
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

        $newCodes = [];

        foreach ($this->newDiscounts as $index => $row) {
            [$whole, $fraction] = array_pad(
                explode('.', (string) $row['value'], 2), 2, '0'
            );

            // Percentage values use basis points; fixed values use minor units.
            $amount = ((int) $whole * 100)
                + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);

            if ($amount < 1 || ($row['type'] === 'percentage' && $amount > 10000)) {
                $this->addError("newDiscounts.{$index}.value", __('Enter a valid discount amount.'));
                return;
            }

            $newCodes[$index] = [
                'code' => $row['code'],
                'type' => $row['type'],
                'value' => $amount,
                'is_active' => true,
                'expires_at' => ($row['expires_at'] ?? null) ?: null,
            ];
        }

        DB::transaction(function () use ($priceInCents, $newCodes) {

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
                'tax_rate' => $this->taxRate,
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

            foreach ($newCodes as $index => $data) {
                if ($ticket->discountCodes()->where('code', $data['code'])->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "newDiscounts.{$index}.code" => __('This discount code already exists for this ticket type.'),
                    ]);
                }

                $ticket->discountCodes()->create($data);
            }

        }, 3);

        session()->flash(
            'success',
            __('Ticket type saved successfully.')
        );

        return $this->redirectRoute(
            'admin.ticket-types.index',
            navigate: true
        );
    }
};