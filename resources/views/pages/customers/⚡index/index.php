<?php
use App\Models\Customer;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component {
    use WithPagination;
    #[Locked]
    public ?int $editingId = null;
    public string $name = '';
    public string $email = '';
    public string $search = '';
    public string $notice = '';

    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403); }
    public function updatedSearch(): void { $this->resetPage(); }

    #[Computed]
    public function customers()
    {
        return Customer::query()->withCount('orders')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) =>
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->latest()->paginate(15);
    }
    public function edit(int $id): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $customer = Customer::findOrFail($id);
        $this->editingId = $customer->id;
        $this->name = $customer->name;
        $this->email = $customer->email;
        $this->notice = '';
        $this->resetValidation();
    }
    public function save(): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
        $data = $this->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255']);
        if ($this->editingId !== null) {
            Customer::findOrFail($this->editingId)->update($data);
        } else {
            Customer::create($data);
        }
        $this->resetForm();
        unset($this->customers);
        $this->notice = __('Customer saved.');
    }
    public function resetForm(): void
    {
        $this->reset(['editingId','name','email','notice']);
        $this->resetValidation();
    }
};
