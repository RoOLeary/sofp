<?php
use App\Models\Event;
use App\Models\Order;
use App\Services\Reporting\ReportingService;
use Livewire\Attributes\Computed;
use Livewire\Component;

return new class extends Component {
    public function mount(): void { abort_unless(\Illuminate\Support\Facades\Gate::allows('access-ticketing-demo'),403); }
    #[Computed]
    public function summary() { return app(ReportingService::class)->overview(); }
    #[Computed]
    public function upcoming()
    {
        return Event::whereIn('status',['draft','published'])->where('starts_at','>=',now())
            ->withCount('ticketTypes')->orderBy('starts_at')->take(5)->get();
    }
    #[Computed]
    public function recentOrders() { return Order::with('event')->where('source','manual_demo')->latest()->take(5)->get(); }
};
