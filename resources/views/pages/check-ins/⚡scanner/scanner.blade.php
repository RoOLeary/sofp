@php
    $scannerMessages = collect([
        'Select Start to enable your camera.',
        'Camera unavailable. Use localhost/HTTPS or manual check-in.',
        'Requesting camera access…',
        'Validating ticket…',
        'Scan submitted. Check the result below; start again for the next attendee.',
        'Validation failed to complete. Check the result or retry manually.',
        'Point the camera at the ticket QR code.',
        'Could not open the camera. Check permissions or use manual check-in.',
        'Camera stopped.'
    ])->mapWithKeys(fn ($key) => [$key => __($key)])->all();
@endphp

<div class="mx-auto max-w-3xl space-y-6">

    {{-- Header --}}

    <div class="flex items-center justify-between gap-3">

        <div>

            <flux:heading size="xl">
                {{ __('Ticket Scanner') }}
            </flux:heading>

            <flux:text>
                {{ __('Single-use admission · local demo') }}
            </flux:text>

        </div>

        <flux:button
            :href="route('admin.check-ins.index')"
            wire:navigate
        >
            {{ __('Check-ins') }}
        </flux:button>

    </div>

    {{-- Event selector --}}

    <flux:select
        :label="__('Select event')"
        wire:model.live="eventId"
    >

        <flux:select.option value="">
            {{ __('Choose an event') }}
        </flux:select.option>

        @foreach ($this->events as $event)

            <flux:select.option value="{{ $event->id }}">
                {{ $event->selectionLabel() }}
            </flux:select.option>

        @endforeach

    </flux:select>

    @if ($eventId !== '')

        {{-- Camera scanner --}}

        <div wire:key="scanner-{{ $eventId }}">

            <div
                wire:ignore
                x-data="sofpScanner(@js($scannerMessages))"
                class="space-y-3 rounded-xl border
                       border-zinc-200 p-4 dark:border-zinc-700"
            >

                <div class="overflow-hidden rounded-lg bg-zinc-900">

                    <video
                        x-ref="video"
                        muted
                        playsinline
                        class="aspect-video w-full object-contain"
                    ></video>

                </div>

                <div class="flex flex-wrap gap-2">

                    <button
                        type="button"
                        class="rounded-lg bg-zinc-900 px-4 py-2
                               text-sm font-medium text-white
                               dark:bg-white dark:text-zinc-900"
                        x-on:click="start()"
                        x-bind:disabled="running || starting || busy"
                    >
                        {{ __('Start / scan next') }}
                    </button>

                    <button
                        type="button"
                        class="rounded-lg border border-zinc-300
                               px-4 py-2 text-sm dark:border-zinc-600"
                        x-on:click="stop()"
                    >
                        {{ __('Stop camera') }}
                    </button>

                </div>

                <p
                    class="text-sm text-zinc-500"
                    x-text="message"
                    aria-live="polite"
                ></p>

            </div>

        </div>

        {{-- Manual check-in --}}

        <form
            wire:submit="manual"
            class="space-y-3 rounded-xl border
                   border-zinc-200 p-5 dark:border-zinc-700"
        >

            <flux:heading size="lg">
                {{ __('Manual check-in') }}
            </flux:heading>

            <flux:input
                :label="__('QR token or ticket reference')"
                wire:model="credential"
                autocomplete="off"
            />

            <flux:button
                type="submit"
                variant="primary"
                wire:loading.attr="disabled"
                wire:target="manual"
            >
                {{ __('Redeem ticket') }}
            </flux:button>

        </form>

    @endif

    {{-- Scanner result --}}

    @if (!empty($result))

        <div
            role="status"
            @class([
                'space-y-2 rounded-xl border p-6',

                'border-green-500 bg-green-50 text-green-900
                 dark:bg-green-950 dark:text-green-200'
                    => $result['ok'],

                'border-red-500 bg-red-50 text-red-900
                 dark:bg-red-950 dark:text-red-200'
                    => !$result['ok'],
            ])
        >

            <div class="text-xl font-semibold">
                {{ __($result['message']) }}
            </div>

            @if ($result['ok'])

                <div>
                    {{ $result['attendee'] }}
                    · {{ $result['ticket_type'] }}
                </div>

                <div class="font-mono text-sm">
                    {{ $result['reference'] }}
                </div>

            @endif

        </div>

    @endif

</div>