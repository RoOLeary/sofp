<?php

use App\Models\Talk;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public Talk $talk;

    public function mount(Talk $talk): void
    {
        Gate::authorize('access-ticketing-admin');

        $this->talk = $talk->load([
            'event',
            'speakers',
        ]);
    }
};