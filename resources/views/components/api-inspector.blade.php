@props(['record'])

@can('inspect-api')

    @php
        $inspection = app(
            \App\Services\Developer\ApiInspector::class
        )->inspect($record);

        $modalName = 'api-inspector-'
            . class_basename($record)
            . '-' . $record->getKey();

        $json = $inspection['payload'] !== null
            ? json_encode(
                $inspection['payload'],
                JSON_PRETTY_PRINT |
                JSON_UNESCAPED_SLASHES |
                JSON_UNESCAPED_UNICODE |
                JSON_INVALID_UTF8_SUBSTITUTE
            )
            : null;
    @endphp

    <flux:modal.trigger :name="$modalName">
        <flux:button
            icon="code-bracket"
            variant="ghost"
        >
            {{ __('Inspect API') }}
        </flux:button>
    </flux:modal.trigger>

    <flux:modal
        :name="$modalName"
        flyout
        position="right"
        class="w-full space-y-6 sm:max-w-2xl"
    >
        <div x-data="{ copied: '' }" class="space-y-6">

            <div class="space-y-1">
                <flux:heading size="xl">
                    {{ __('API Inspector') }}
                </flux:heading>

                <flux:text>
                    {{ $inspection['entity'] }}
                    · {{ $inspection['title'] }}
                </flux:text>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:badge color="green">
                    {{ $inspection['method'] }}
                </flux:badge>

                <flux:badge :color="$inspection['color']">
                    {{ $inspection['visibility'] }}
                </flux:badge>

                <flux:badge>API v1</flux:badge>
            </div>

            <flux:text>
                {{ $inspection['description'] }}
            </flux:text>

            <flux:separator />

            <section class="space-y-3">

                <div class="flex items-center justify-between">

                    <flux:heading>{{ __('Endpoint') }}</flux:heading>

                    <flux:button
                        size="sm"
                        icon="clipboard-document"
                        variant="ghost"
                        x-on:click="
                            navigator.clipboard.writeText(
                                $refs.endpoint.textContent.trim()
                            ).then(() => copied = 'url')
                             .catch(() => copied = 'error')
                        "
                    >
                        {{ __('Copy URL') }}
                    </flux:button>

                </div>

                <div
                    x-ref="endpoint"
                    class="break-all rounded-lg border
                           border-zinc-200 bg-zinc-50 p-4
                           font-mono text-sm
                           dark:border-zinc-700 dark:bg-zinc-900"
                >{{ $inspection['endpoint'] }}</div>

            </section>

            @if (isset($inspection['related']))

                <section class="space-y-2">

                    <flux:heading>
                        {{ __('Related endpoint') }}
                    </flux:heading>

                    <div class="flex items-center gap-2">
                        <flux:badge color="amber">
                            {{ $inspection['related']['method'] }}
                        </flux:badge>

                        <flux:text>
                            {{ $inspection['related']['label'] }}
                        </flux:text>
                    </div>

                    <div class="break-all rounded-lg
                                bg-zinc-100 p-4 font-mono text-sm
                                dark:bg-zinc-800">
                        {{ $inspection['related']['endpoint'] }}
                    </div>

                </section>

            @endif

            <section class="space-y-3">

                <div class="flex items-center justify-between">

                    <flux:heading>{{ __('JSON preview') }}</flux:heading>

                    @if ($json !== null)

                        <flux:button
                            size="sm"
                            variant="ghost"
                            icon="clipboard-document"
                            x-on:click="
                                navigator.clipboard.writeText(
                                    $refs.json.textContent
                                ).then(() => copied = 'json')
                                 .catch(() => copied = 'error')
                            "
                        >
                            {{ __('Copy JSON') }}
                        </flux:button>

                    @endif

                </div>

                @if ($json !== null)

                    <pre
                        x-ref="json"
                        class="max-h-[55vh] overflow-auto
                               whitespace-pre-wrap break-all
                               rounded-xl bg-zinc-900 p-4
                               font-mono text-xs leading-relaxed
                               text-emerald-300"
                    >{{ $json }}</pre>

                @else

                    <flux:text>
                        {{ __('No public response available.') }}
                    </flux:text>

                @endif

                <flux:text size="sm">
                    {{ $inspection['note'] }}
                </flux:text>

            </section>

            <div aria-live="polite">

                <p
                    x-cloak
                    x-show="copied === 'url' || copied === 'json'"
                    class="text-sm text-green-600"
                >
                    Copied to clipboard.
                </p>

                <p
                    x-cloak
                    x-show="copied === 'error'"
                    class="text-sm text-red-600"
                >
                    Clipboard unavailable.
                </p>

            </div>

        </div>

    </flux:modal>

@endcan
