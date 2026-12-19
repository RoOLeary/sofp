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
};
