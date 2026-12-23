<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

return new class extends Component {

    use WithPagination;

    public string $search = '';
    public string $category = '';
    public string $action = '';
    public string $source = '';
    public string $outcome = '';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function boot(): void
    {
        $this->authorizeAccess();
    }

    protected function authorizeAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
            && $user->hasVerifiedEmail()
            && $user->hasRole('super-admin')
            && Gate::forUser($user)->allows('access-audit-log'),
            403
        );
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search', 'category', 'action', 'source',
            'outcome', 'dateFrom', 'dateTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->authorizeAccess();

        $this->reset([
            'search',
            'category',
            'action',
            'source',
            'outcome',
            'dateFrom',
            'dateTo',
        ]);

        $this->resetPage();
    }

    #[Computed]
    public function summary(): array
    {
        $this->authorizeAccess();

        $actors = AuditLog::query()
            ->whereNotNull('actor_id')
            ->select('actor_type', 'actor_id')
            ->distinct();

        return [
            'total' => AuditLog::count(),

            'today' => AuditLog::where(
                'created_at',
                '>=',
                now('UTC')->startOfDay()
            )->count(),

            'actors' => DB::query()
                ->fromSub($actors, 'actors')
                ->count(),
        ];
    }

    #[Computed]
    public function categories()
    {
        $this->authorizeAccess();

        return AuditLog::query()
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    #[Computed]
    public function actions()
    {
        $this->authorizeAccess();

        return AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }

    #[Computed]
    public function entries()
    {
        $this->authorizeAccess();

        $this->validate([
            'dateFrom' => 'nullable|date_format:Y-m-d',
            'dateTo' => 'nullable|date_format:Y-m-d',
        ]);

        $search = mb_substr(trim($this->search), 0, 100);

        return AuditLog::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('actor_id', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('subject_id', '=', $search);

                    if (\Illuminate\Support\Str::isUuid($search)) {
                        $q->orWhere('request_id', '=', $search);
                    }
                });
            })
            ->when($this->category !== '', fn ($q) =>
                $q->where('category', $this->category)
            )
            ->when($this->action !== '', fn ($q) =>
                $q->where('action', $this->action)
            )
            ->when($this->source !== '', fn ($q) =>
                $q->where('source', $this->source)
            )
            ->when($this->outcome !== '', fn ($q) =>
                $q->where('outcome', $this->outcome)
            )
            ->when($this->dateFrom !== '', fn ($q) =>
                $q->whereDate('created_at', '>=', $this->dateFrom)
            )
            ->when($this->dateTo !== '', fn ($q) =>
                $q->whereDate('created_at', '<=', $this->dateTo)
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);
    }
};
