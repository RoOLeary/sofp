<?php
use App\Models\Customer;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public Customer $customer;
    public function mount(Customer $customer): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403); $this->customer = $customer; }
    #[Computed]
    public function orders() { return $this->customer->orders()->with('event')->latest()->get(); }

    public function deleteRecord(): void
    {
        \Illuminate\Support\Facades\Gate::authorize(
            'delete-ticketing-records'
        );

        app(\App\Services\Ticketing\RecordDeletionService::class)
            ->deleteCustomer($this->customer->id);

        $this->redirectRoute('admin.customers.index', navigate: true);
    }

};
