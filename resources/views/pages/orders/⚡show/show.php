<?php
use App\Models\Order;
use Livewire\Component;

return new class extends Component {
    public Order $order;
    public function mount(Order $order): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $this->order = $order->load('event','customer','items.tickets');
    }

    public function deleteRecord(): void
    {
        \Illuminate\Support\Facades\Gate::authorize(
            'delete-ticketing-records'
        );

        app(\App\Services\Ticketing\RecordDeletionService::class)
            ->deleteOrder($this->order->id);

        $this->redirectRoute('admin.orders.index', navigate: true);
    }

};
