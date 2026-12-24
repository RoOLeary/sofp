<?php
use App\Models\Customer;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Services\Ticketing\OrderService;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component {
    use WithPagination;

    public string $customerId = '';
    public string $eventId = '';
    public string $ticketTypeId = '';
    public string $quantity = '1';
    public bool $simulatePayment = false;
    #[Locked]
    public string $requestKey = '';

    public function mount(): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $this->requestKey = (string) Str::ulid();
    }
    public function updatedEventId(): void { $this->ticketTypeId = ''; }
    #[Computed]
    public function customers() { return Customer::orderBy('name')->get(); }
    #[Computed]
    public function events()
    {
        return Event::query()
            ->with('venueRecord')
            ->whereIn('status', ['draft', 'published'])
            ->orderBy('title')
            ->orderBy('starts_at')
            ->get();
    }
    #[Computed]
    public function types()
    {
        return TicketType::where('event_id', (int) $this->eventId)
            ->where('is_active', true)->orderBy('name')->get();
    }
    #[Computed]
    public function selectedType()
    {
        return $this->types->firstWhere('id', (int) $this->ticketTypeId);
    }
    #[Computed]
    public function orders()
    {
        return Order::with('event','customer')->withCount('tickets')->latest()->paginate(15);
    }
    public function save(OrderService $service)
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $data = $this->validate([
            'customerId' => 'required|integer|exists:customers,id',
            'eventId' => 'required|integer|exists:events,id',
            'ticketTypeId' => 'required|integer|exists:ticket_types,id',
            'quantity' => 'required|integer|min:1|max:100',
            'simulatePayment' => 'boolean',
        ]);
        if (!TicketType::whereKey($data['ticketTypeId'])->where('event_id', $data['eventId'])->exists()) {
            $this->addError('ticketTypeId', __('Select a ticket type for this event.'));
            return;
        }

        try {
            $order = $service->createManualOrder(
                (int) $data['customerId'], (int) $data['ticketTypeId'],
                (int) $data['quantity'], $data['simulatePayment'], $this->requestKey
            );
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $messages = [];

            foreach ($exception->errors() as $field => $errors) {
                $messages[$field] = array_map(
                    fn ($message) => __($message),
                    $errors
                );
            }

            throw \Illuminate\Validation\ValidationException::withMessages($messages);
        }

        $this->requestKey = (string) Str::ulid();

        return $this->redirectRoute('admin.orders.show', ['order' => $order->id], navigate: true);
    }
};
