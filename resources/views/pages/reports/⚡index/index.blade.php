<div class="space-y-6" wire:poll.10s>
    <div><flux:heading size="xl">Reporting</flux:heading><flux:text>Demo sales, inventory and admissions · refreshes every 10 seconds.</flux:text></div>
    <div class="max-w-sm"><flux:select label="Event" wire:model.live="eventId">
        <flux:select.option value="">All events</flux:select.option>
        @foreach($this->events as $event)<flux:select.option value="{{ $event->id }}">{{ $event->title }}</flux:select.option>@endforeach
    </flux:select></div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach(['Orders'=>$this->summary['orders'],'Tickets issued'=>$this->summary['issued'],'Check-ins'=>$this->summary['check_ins'],'Attendance'=>$this->summary['attendance_percent'].'%','Still valid'=>$this->summary['valid'],'Simulated order value'=>'€'.number_format($this->summary['simulated_total']/100,2)] as $label=>$value)
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700"><flux:text>{{ $label }}</flux:text><div class="mt-2 text-3xl font-semibold">{{ $value }}</div></div>
        @endforeach
    </div>
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><flux:text>Demo totals only. No revenue has been collected. Attendance is redeemed / (valid + redeemed). Remaining type capacity excludes event-wide capacity and future reservation holds.</flux:text></div>
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800"><tr><th class="p-4">Event</th><th class="p-4">Ticket type</th><th class="p-4">Type capacity</th><th class="p-4">Issued</th><th class="p-4">Checked in</th><th class="p-4">Remaining type capacity</th></tr></thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse($this->ticketTypes as $type)
                    <tr wire:key="report-type-{{ $type['id'] }}"><td class="p-4">{{ $type['event'] }}</td><td class="p-4 font-medium">{{ $type['name'] }}</td><td class="p-4">{{ $type['capacity'] }}</td><td class="p-4">{{ $type['issued'] }}</td><td class="p-4">{{ $type['redeemed'] }}</td><td class="p-4">{{ $type['remaining'] }}</td></tr>
                @empty<tr><td colspan="6" class="p-8 text-center text-zinc-500">No ticket types found.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
