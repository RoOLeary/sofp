<?php
use App\Models\Ticket;
use Livewire\Component;

return new class extends Component {
    public Ticket $ticket;
    public function mount(Ticket $ticket): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $this->ticket = $ticket->load('orderItem.order.event');
    }
};
