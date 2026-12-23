<div class="space-y-6">

    <div>
        <flux:heading size="xl">
            Audit log
        </flux:heading>

        <flux:text>
            System activity, administrative actions and ticketing history.
        </flux:text>
    </div>

    {{-- Summary cards --}}

    <div class="grid gap-4 sm:grid-cols-3">

        @foreach ([
            'Total activity' => $this->summary['total'],
            'Activity today (UTC)' => $this->summary['today'],
            'Identified actors' => $this->summary['actors'],
        ] as $label => $value)

            <div class="rounded-xl border border-zinc-200 p-5
                        dark:border-zinc-700 dark:bg-zinc-900">

                <flux:text>{{ $label }}</flux:text>

                <div class="mt-2 text-3xl font-semibold">
                    {{ number_format($value) }}
                </div>

            </div>

        @endforeach

    </div>

    {{-- Filters --}}

    <div class="rounded-xl border border-zinc-200 p-5 space-y-4
                dark:border-zinc-700 dark:bg-zinc-900">

        <div class="flex items-center justify-between">

            <flux:heading size="lg">Filters</flux:heading>

            <flux:button
                variant="ghost"
                size="sm"
                wire:click="clearFilters"
            >
                Clear filters
            </flux:button>

        </div>

        <flux:input
            icon="magnifying-glass"
            placeholder="Search action, actor or record ID..."
            wire:model.live.debounce.500ms="search"
        />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <flux:select label="Category" wire:model.live="category">
                <flux:select.option value="">All categories</flux:select.option>

                @foreach ($this->categories as $value)
                    <flux:select.option value="{{ $value }}">
                        {{ ucfirst($value) }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:select label="Action" wire:model.live="action">
                <flux:select.option value="">All actions</flux:select.option>

                @foreach ($this->actions as $value)
                    <flux:select.option value="{{ $value }}">
                        {{ $value }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:select label="Source" wire:model.live="source">
                <flux:select.option value="">All sources</flux:select.option>
                <flux:select.option value="back_office">Back office</flux:select.option>
                <flux:select.option value="mobile_api">Mobile app</flux:select.option>
                <flux:select.option value="system">System</flux:select.option>
            </flux:select>

            <flux:select label="Outcome" wire:model.live="outcome">
                <flux:select.option value="">All outcomes</flux:select.option>
                <flux:select.option value="success">Success</flux:select.option>
                <flux:select.option value="failure">Failure</flux:select.option>
                <flux:select.option value="denied">Denied</flux:select.option>
            </flux:select>

        </div>

        <div class="grid gap-4 sm:grid-cols-2">

            <flux:input
                type="date"
                label="From (UTC)"
                wire:model.live="dateFrom"
            />

            <flux:input
                type="date"
                label="To (UTC)"
                wire:model.live="dateTo"
            />

        </div>

    </div>

    {{-- Audit history --}}

    <div class="rounded-xl border border-zinc-200
                dark:border-zinc-700 dark:bg-zinc-900 overflow-hidden">

        <div class="flex items-center justify-between p-5">

            <flux:heading size="lg">
                Activity history
            </flux:heading>

            <div class="flex flex-wrap items-center gap-3">

                <flux:text>
                    {{ $this->entries->total() }} matching entries
                </flux:text>

                <form method="POST"
                      action="{{ route('admin.audit-logs.export') }}">

                    @csrf

                    @foreach ([
                        'search' => $search,
                        'category' => $category,
                        'action' => $action,
                        'source' => $source,
                        'outcome' => $outcome,
                        'dateFrom' => $dateFrom,
                        'dateTo' => $dateTo,
                    ] as $key => $value)

                        <input type="hidden"
                               name="{{ $key }}"
                               value="{{ $value }}">

                    @endforeach

                    <flux:button
                        type="submit"
                        icon="arrow-down-tray"
                        wire:loading.attr="disabled"
                    >
                        Download CSV
                    </flux:button>

                </form>

            </div>

        </div>

        <div class="overflow-x-auto">

            <table class="w-full text-sm text-left">

                <thead class="bg-zinc-50 dark:bg-zinc-800
                              text-zinc-600 dark:text-zinc-300">

                    <tr>
                        <th class="p-4">Time (UTC)</th>
                        <th class="p-4">Action</th>
                        <th class="p-4">Actor</th>
                        <th class="p-4">Record</th>
                        <th class="p-4">Source</th>
                        <th class="p-4">Outcome</th>
                        <th class="p-4">Details</th>
                    </tr>

                </thead>

                <tbody class="divide-y divide-zinc-200
                              dark:divide-zinc-700">

                    @forelse ($this->entries as $entry)

                        <tr wire:key="audit-{{ $entry->id }}"
                            class="align-top hover:bg-zinc-50
                                   dark:hover:bg-zinc-800/50">

                            <td class="p-4 whitespace-nowrap">

                                <div class="font-medium">
                                    {{ $entry->created_at->utc()->format('d M Y') }}
                                </div>

                                <flux:text>
                                    {{ $entry->created_at->utc()->format('H:i:s') }}
                                </flux:text>

                            </td>

                            <td class="p-4">

                                <flux:badge :color="match ($entry->action) {
                                    'ticket.redeemed' => 'green',
                                    'ticket.cancelled' => 'red',
                                    default => 'zinc',
                                }">
                                    {{ $entry->action }}
                                </flux:badge>

                                <div class="mt-1">
                                    <flux:text>{{ $entry->category }}</flux:text>
                                </div>

                            </td>

                            <td class="p-4">

                                <div class="font-medium">
                                    {{ $entry->actor_name ?? match ($entry->actor_type) {
                                        'supabase_user' => 'App user',
                                        'laravel_staff' => 'Staff member',
                                        'anonymous' => 'Unauthenticated',
                                        default => 'System',
                                    } }}
                                </div>

                                @if ($entry->actor_id)
                                    <div class="max-w-48 break-all text-xs
                                                text-zinc-500 dark:text-zinc-400">
                                        {{ $entry->actor_id }}
                                    </div>
                                @endif

                            </td>

                            <td class="p-4 whitespace-nowrap">

                                {{ ucfirst($entry->subject_type ?? '') }}

                                @if ($entry->subject_id)
                                    #{{ $entry->subject_id }}
                                @endif

                                @if ($entry->event_id)
                                    <flux:text>Event #{{ $entry->event_id }}</flux:text>
                                @endif

                            </td>

                            <td class="p-4">

                                <flux:badge>
                                    {{ match ($entry->source) {
                                        'back_office' => 'Back office',
                                        'mobile_api' => 'Mobile app',
                                        default => 'System',
                                    } }}
                                </flux:badge>

                            </td>

                            <td class="p-4">

                                <flux:badge :color="match ($entry->outcome) {
                                    'success' => 'green',
                                    'failure' => 'red',
                                    'denied' => 'amber',
                                    default => 'zinc',
                                }">
                                    {{ ucfirst($entry->outcome) }}
                                </flux:badge>

                            </td>

                            <td class="p-4">

                                <details class="min-w-32">

                                    <summary class="cursor-pointer font-medium">
                                        View details
                                    </summary>

                                    @foreach ([
                                        'Before' => $entry->old_values,
                                        'After' => $entry->new_values,
                                        'Metadata' => $entry->metadata,
                                    ] as $label => $values)

                                        @if ($values !== null)

                                            <div class="mt-3 space-y-1">

                                                <flux:text>{{ $label }}</flux:text>

                                                <pre class="rounded-lg bg-zinc-100 p-3
                                                            text-xs whitespace-pre-wrap
                                                            break-all dark:bg-zinc-800">{{ json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>

                                            </div>

                                        @endif

                                    @endforeach

                                    @if ($entry->request_id)
                                        <div class="mt-3 text-xs break-all">
                                            Request: {{ $entry->request_id }}
                                        </div>
                                    @endif

                                </details>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="p-12 text-center">

                                <flux:heading>No activity found</flux:heading>

                                <flux:text>
                                    Audit entries will appear here as instrumented
                                    operations are performed.
                                </flux:text>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="p-4">
            {{ $this->entries->links() }}
        </div>

    </div>

</div>
