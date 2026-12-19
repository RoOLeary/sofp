<?php

use App\Models\Order;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function simulatedOrders()
    {
        return Order::query()
            ->where('source', 'manual_demo')
            ->where('payment_status', 'simulated')
            ->where('status', 'confirmed');
    }

    #[Computed]
    public function payments()
    {
        return $this->simulatedOrders()
            ->with(['customer', 'event'])
            ->when($this->search, function ($query) {
                $query->where(function ($query) {
                    $query
                        ->where(
                            'reference',
                            'like',
                            '%' . $this->search . '%'
                        )
                        ->orWhere(
                            'buyer_name',
                            'like',
                            '%' . $this->search . '%'
                        )
                        ->orWhereHas('event', function ($query) {
                            $query->where(
                                'title',
                                'like',
                                '%' . $this->search . '%'
                            );
                        });
                });
            })
            ->latest()
            ->paginate(15);
    }

    #[Computed]
    public function summary(): array
    {
        $query = $this->simulatedOrders()
            ->where('currency', 'EUR');

        return [
            'transactions' => (clone $query)->count(),
            'volume' => (clone $query)->sum('total'),
        ];
    }
};