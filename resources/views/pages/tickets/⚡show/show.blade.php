<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:button variant="ghost" :href="route('admin.tickets.index')" wire:navigate>{{ __('Back to tickets') }}</flux:button>
        <flux:heading size="xl">{{ $ticket->reference }}</flux:heading>
        <flux:text>{{ $ticket->orderItem->order->event->title }}</flux:text>
        </div>
        <x-api-inspector :record="$ticket" />
    </div>
    <div class="max-w-2xl rounded-xl border border-zinc-200 p-6 dark:border-zinc-700 space-y-4">
        <flux:badge :color="$ticket->status === 'valid' ? 'green' : 'zinc'">{{ __(ucfirst($ticket->status)) }}</flux:badge>
        <flux:heading size="lg">{{ $ticket->attendee_name }}</flux:heading>
        <flux:text>{{ $ticket->orderItem->ticket_name }}</flux:text>
        <flux:text>Issued {{ $ticket->issued_at->format('d M Y, H:i') }} UTC</flux:text>
        <flux:separator />
        <flux:heading>{{ __('Redemption token') }}</flux:heading>
        <div
            wire:ignore
            x-data="{ error: false }"
            data-token="{{ $ticket->qr_token }}"
            x-init="$nextTick(() => window.sofpRenderQr($refs.qr, $el.dataset.token).catch(() => error = true))"
            class="inline-block rounded-xl bg-white p-2"
        >
            <canvas x-ref="qr" aria-label="{{ __('Ticket QR code') }}"></canvas>
            <p x-show="error" class="text-sm text-red-600">QR unavailable; use the reference or token below.</p>
        </div>
        <div class="break-all rounded-lg bg-zinc-100 p-4 font-mono text-sm dark:bg-zinc-800">{{ $ticket->qr_token }}</div>
        <flux:text>{{ __('Scan this QR with the SOFP scanner, or enter the token manually. Treat the token like a ticket credential.') }}</flux:text>
        <flux:button :href="route('admin.orders.show', $ticket->orderItem->order)" wire:navigate>{{ __('View order') }}</flux:button>
    </div>
</div>
