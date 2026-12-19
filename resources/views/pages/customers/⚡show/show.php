<?php
use App\Models\Customer;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public Customer $customer;
    public function mount(Customer $customer): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403); $this->customer = $customer; }
    #[Computed]
    public function orders() { return $this->customer->orders()->with('event')->latest()->get(); }
};
