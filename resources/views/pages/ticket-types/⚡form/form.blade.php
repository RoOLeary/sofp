<div class="max-w-6xl space-y-6">

    {{-- Header --}}

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>

            <flux:heading size="xl">
                {{ $editingId ? __('Edit ticket type') : __('New ticket type') }}
            </flux:heading>

            <flux:text>
                {{ __('Configure admission, pricing and ticket availability.') }}
            </flux:text>

        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.ticket-types.index')"
            wire:navigate
        >
            {{ __('Ticket Types') }}
        </flux:button>

    </div>

    <form wire:submit="save" class="space-y-6">

        <div class="grid items-start gap-6
                    xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">

            {{-- Left column: form --}}

            <div class="min-w-0 space-y-6">

                {{-- Ticket information --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        {{ __('Ticket details') }}
                    </flux:heading>

                    <flux:input
                        :label="__('Ticket name')"
                        wire:model.live.debounce.300ms="name"
                        :placeholder="__('General Admission')"
                    />

                    <flux:textarea
                        :label="__('Description')"
                        wire:model.live.debounce.400ms="description"
                        rows="4"
                        :placeholder="__('Describe what this ticket includes...')"
                    />

                    <flux:select
                        :label="__('Event (optional)')"
                        wire:model.live="eventId"
                        :disabled="$editingId !== null"
                    >

                        <flux:select.option value="">
                            {{ __('Unassigned — assign later') }}
                        </flux:select.option>

                        @foreach ($this->events as $event)

                            <flux:select.option value="{{ $event->id }}">
                               {{ $event->selectionLabel() }}
                            </flux:select.option>

                        @endforeach

                    </flux:select>

                    @if ($eventId === '')

                        <div class="rounded-lg bg-amber-50 p-4
                                    dark:bg-amber-950">

                            <flux:text size="sm">
                                {{ __('This ticket type will be saved as unassigned. You can attach it to an event from the Event setup screen.') }}
                            </flux:text>

                        </div>

                    @endif

                    @if ($editingId)

                        <flux:text size="sm">
                            {{ __('Event assignments are managed from the Event overview or editing screen.') }}
                        </flux:text>

                    @endif

                </div>

                {{-- Pricing --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        {{ __('Pricing and inventory') }}
                    </flux:heading>

                    <div class="grid gap-4 sm:grid-cols-2">

                        <flux:input
                            :label="__('Price (:currency)', ['currency' => $currency])"
                            type="number"
                            min="0"
                            step="0.01"
                            wire:model.live.debounce.300ms="price"
                        />

                        <flux:input
                            :label="__('Currency')"
                            :value="$currency"
                            disabled
                        />

                        <flux:input
                            :label="__('Tax rate (%)')"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            wire:model.live.debounce.300ms="taxRate"
                        />

                        <flux:input
                            :label="__('Ticket capacity')"
                            type="number"
                            min="1"
                            wire:model.live.debounce.300ms="capacity"
                        />

                        <flux:input
                            :label="__('Maximum per order')"
                            type="number"
                            min="1"
                            wire:model.live.debounce.300ms="maxPerOrder"
                        />

                    </div>

                    <flux:text size="sm">
                        {{ __('Set the price to zero for free admission.') }}
                    </flux:text>

                </div>

                {{-- Discount codes --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        {{ __('Discount codes') }}
                    </flux:heading>

                    <flux:text size="sm">
                        {{ __('Optional promotional codes for this ticket type. Add up to 20 new codes, or leave this section empty.') }}
                    </flux:text>

                    @foreach ($this->discounts as $discount)
                        <div
                            wire:key="discount-{{ $discount->id }}"
                            class="flex flex-wrap items-center justify-between gap-3
                                   rounded-lg border border-zinc-200 p-4
                                   dark:border-zinc-700"
                        >
                            <div>
                                <div class="font-semibold">
                                    {{ $discount->code }}
                                </div>

                                <flux:text size="sm">
                                    {{ $discount->type === 'percentage'
                                        ? number_format($discount->value / 100, 2) . '%'
                                        : $currency . ' ' . number_format($discount->value / 100, 2) }}
                                    discount
                                </flux:text>

                                @if ($discount->expires_at)
                                    <flux:text size="sm">
                                        Expires {{ $discount->expires_at->format('d M Y, H:i') }} UTC
                                    </flux:text>
                                @endif
                            </div>

                            <flux:button
                                type="button"
                                size="sm"
                                variant="ghost"
                                wire:click="setDiscountActive({{ $discount->id }}, {{ $discount->is_active ? 'false' : 'true' }})"
                            >
                                {{ $discount->is_active ? __('Deactivate') : __('Activate') }}
                            </flux:button>
                        </div>
                    @endforeach

                    @foreach ($newDiscounts as $index => $row)
                        <div wire:key="draft-discount-{{ $row['key'] }}"
                             class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                            <div class="flex items-center justify-between gap-3">
                                <flux:heading size="sm">{{ __('New discount code') }}</flux:heading>
                                <flux:button type="button" size="sm" variant="ghost"
                                    icon="trash" aria-label="{{ __('Remove new discount') }}"
                                    wire:click="removeDiscount({{ $index }})" />
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <flux:input :label="__('Code')"
                                    wire:model="newDiscounts.{{ $index }}.code"
                                    placeholder="EARLYBIRD20" />
                                <flux:select :label="__('Discount type')"
                                    wire:model.live="newDiscounts.{{ $index }}.type">
                                    <flux:select.option value="percentage">{{ __('Percentage') }}</flux:select.option>
                                    <flux:select.option value="fixed">{{ __('Fixed amount') }}</flux:select.option>
                                </flux:select>
                                <flux:input
                                    :label="$row['type'] === 'percentage' ? __('Discount (%)') : __('Discount (:currency)', ['currency' => $currency])"
                                    type="number" min="0.01" step="0.01"
                                    :max="$row['type'] === 'percentage' ? 100 : 9999999.99"
                                    wire:model="newDiscounts.{{ $index }}.value" />
                                <flux:input :label="__('Expires (UTC, optional)')" type="datetime-local"
                                    wire:model="newDiscounts.{{ $index }}.expires_at" />
                            </div>
                        </div>
                    @endforeach

                    <flux:error name="newDiscounts" />

                    <flux:button type="button" icon="plus" wire:click="addDiscount"
                        :disabled="count($newDiscounts) >= 20">
                        {{ __('Add discount code') }}
                    </flux:button>

                </div>

                {{-- Sales period --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        {{ __('Sales period') }}
                    </flux:heading>

                    <div class="grid gap-4 sm:grid-cols-2">

                        <flux:input
                            :label="__('Sales open (UTC)')"
                            type="datetime-local"
                            wire:model="salesStart"
                        />

                        <flux:input
                            :label="__('Sales close (UTC)')"
                            type="datetime-local"
                            wire:model="salesEnd"
                        />

                    </div>

                    <flux:text size="sm">
                        {{ __('Leave these fields empty if no specific sales period is required.') }}
                    </flux:text>

                </div>

                {{-- Availability --}}

                <div class="ple-form-section space-y-5">

                    <flux:heading size="lg">
                        {{ __('Availability') }}
                    </flux:heading>

                    @if ($eventId !== '')

                        <flux:switch
                            wire:model.live="isActive"
                            :label="__('Ticket type active')"
                            :description="__('Enable this ticket type, subject to event status, inventory and sales dates.')"
                        />

                    @else

                        <flux:badge color="amber">
                            Awaiting event assignment
                        </flux:badge>

                        <flux:text size="sm">
                            {{ __('Unassigned ticket types cannot be purchased or activated.') }}
                        </flux:text>

                    @endif

                </div>

            </div>

            {{-- Right column: live ticket preview --}}

            <div class="min-w-0 space-y-4 xl:sticky xl:top-6">

                <div class="ple-form-section space-y-5">

                    <div class="flex items-center justify-between">

                        <flux:heading size="lg">
                            {{ __('Ticket preview') }}
                        </flux:heading>

                        <flux:badge color="zinc">
                            Live preview
                        </flux:badge>

                    </div>

                    {{-- Main ticket stub --}}

                    <div class="overflow-hidden rounded-2xl
                                bg-[#18181b] text-white shadow-xl">

                        {{-- Branded header --}}

                        <div class="flex items-center justify-between
                                    bg-[#e52420] px-6 py-2">

                            <img
                                src="{{ asset('images/app-logo.png') }}"
                                alt="Plé"
                                class="size-16 object-contain"
                            />

                            <flux:icon.ticket class="size-8" />

                        </div>

                        {{-- Ticket content --}}

                        <div class="space-y-5 p-6">

                            <div>

                                <div class="text-xs font-medium
                                            uppercase tracking-widest
                                            text-zinc-400">

                                    {{ $this->selectedEvent?->title
                                        ?? 'Event not assigned' }}

                                </div>

                                <div class="mt-3 break-words text-3xl
                                            font-bold tracking-tight">

                                    {{ filled($name)
                                        ? $name
                                        : 'General Admission' }}

                                </div>

                            </div>

                            @if (filled($description))

                                <div class="line-clamp-4 break-words
                                            text-sm leading-relaxed
                                            text-zinc-400">

                                    {{ $description }}

                                </div>

                            @endif

                            <div>

                                <div class="text-xs uppercase
                                            tracking-widest text-zinc-400">
                                    Admission price
                                </div>

                                <div class="mt-1 text-4xl
                                            font-bold tracking-tight">

                                    {{ $this->previewPrice }}

                                </div>

                            </div>

                        </div>

                        <div class="px-6 pb-4 text-sm text-zinc-400">
                            Tax rate: {{ $taxRate ?: '0' }}%
                        </div>

                        {{-- Perforated divider --}}

                        <div class="relative px-5">

                            <div class="border-t-2 border-dashed
                                        border-zinc-600">
                            </div>

                            <div class="absolute -left-3 -top-3 size-6
                                        rounded-full bg-white
                                        dark:bg-zinc-900">
                            </div>

                            <div class="absolute -right-3 -top-3 size-6
                                        rounded-full bg-white
                                        dark:bg-zinc-900">
                            </div>

                        </div>

                        {{-- Ticket stub footer --}}

                        <div class="grid grid-cols-2 gap-4 p-6">

                            <div>

                                <div class="text-xs uppercase
                                            tracking-wider text-zinc-400">
                                    Capacity
                                </div>

                                <div class="mt-1 text-2xl font-semibold">
                                    {{ $capacity ?: '—' }}
                                </div>

                            </div>

                            <div>

                                <div class="text-xs uppercase
                                            tracking-wider text-zinc-400">
                                    Max per order
                                </div>

                                <div class="mt-1 text-2xl font-semibold">
                                    {{ $maxPerOrder ?: '—' }}
                                </div>

                            </div>

                        </div>

                        {{-- Availability strip --}}

                        <div class="flex items-center gap-2
                                    bg-zinc-800 px-6 py-4 text-sm">

                            @if ($eventId === '')

                                <span class="size-2 rounded-full
                                             bg-amber-400">
                                </span>

                                Unassigned

                            @elseif ($isActive)

                                <span class="size-2 rounded-full
                                             bg-green-400">
                                </span>

                                Active

                            @else

                                <span class="size-2 rounded-full
                                             bg-zinc-500">
                                </span>

                                Inactive

                            @endif

                        </div>

                    </div>

                    <flux:text size="sm">
                        {{ __('This is a preview of the ticket type, not an issued admission ticket.') }}
                    </flux:text>

                </div>

            </div>

        </div>

        {{-- Actions --}}

        <div class="flex items-center justify-end gap-3">

            <flux:button
                variant="ghost"
                :href="route('admin.ticket-types.index')"
                wire:navigate
            >
                {{ __('Cancel') }}
            </flux:button>

            <flux:button
                variant="primary"
                type="submit"
                icon="check"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                {{ __('Save ticket type') }}
            </flux:button>

        </div>

    </form>

</div>