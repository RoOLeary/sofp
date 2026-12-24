<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <flux:heading size="xl">
                {{ $venue ? __('Edit venue') : __('Create venue') }}
            </flux:heading>

            <flux:text>
                {{ __('Configure the venue and its visitor information.') }}
            </flux:text>
        </div>

        <flux:button
            icon="arrow-left"
            :href="route('admin.venues.index')"
            wire:navigate
        >
            {{ __('Back to venues') }}
        </flux:button>

    </div>

    <form wire:submit="save" class="space-y-6">

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Main form --}}
            <div class="space-y-6 lg:col-span-2">

                {{-- Identity --}}
                <section class="rounded-xl border border-zinc-200
                                dark:border-zinc-700">

                    <div class="border-b border-zinc-200
                                dark:border-zinc-700 p-5">

                        <div class="flex items-center gap-3">

                            <flux:icon.map-pin class="size-5" />

                            <div>
                                <flux:heading size="lg">
                                    {{ __('Venue details') }}
                                </flux:heading>

                                <flux:text size="sm">
                                    {{ __('Name and primary location.') }}
                                </flux:text>
                            </div>

                        </div>

                    </div>

                    <div class="space-y-5 p-5">

                        <flux:input
                            wire:model="name"
                            :label="__('Venue name')"
                            placeholder="e.g. Vicar Street"
                            required
                        />

                        <div class="flex items-end gap-2">

                            <div class="min-w-0 flex-1">
                                <flux:input
                                    wire:model="slug"
                                    :label="__('Slug')"
                                    placeholder="vicar-street"
                                />
                            </div>

                            <flux:button
                                type="button"
                                wire:click="generateSlug"
                                icon="arrow-path"
                            >
                                {{ __('Generate') }}
                            </flux:button>

                        </div>

                        <flux:text size="sm">
                            {{ __('Generated automatically if left blank. Changing an existing slug may affect links.') }}
                        </flux:text>

                        <flux:textarea
                            wire:model="address"
                            :label="__('Address')"
                            :placeholder="__('Full venue address...')"
                            rows="3"
                        />

                    </div>

                </section>

                {{-- Visitor information --}}
                <section class="rounded-xl border border-zinc-200
                                dark:border-zinc-700">

                    <div class="border-b border-zinc-200
                                dark:border-zinc-700 p-5">

                        <flux:heading size="lg">
                            {{ __('Visitor information') }}
                        </flux:heading>

                        <flux:text size="sm">
                            {{ __('Information displayed to attendees in the app.') }}
                        </flux:text>

                    </div>

                    <div class="space-y-6 p-5">

                        <flux:textarea
                            wire:model="information"
                            :label="__('General information')"
                            :placeholder="__('Tell attendees about this venue...')"
                            rows="5"
                        />

                        <flux:textarea
                            wire:model="accessibility"
                            :label="__('Accessibility')"
                            :placeholder="__('Wheelchair access, accessible facilities...')"
                            rows="4"
                        />

                        <flux:textarea
                            wire:model="directions"
                            :label="__('Directions')"
                            :placeholder="__('Public transport, parking and arrival information...')"
                            rows="4"
                        />

                    </div>

                </section>

            </div>

            {{-- Right-hand column --}}
            <div class="space-y-6">

                {{-- Identity preview --}}
                <section class="overflow-hidden rounded-xl
                                border border-zinc-200
                                dark:border-zinc-700">

                    <div class="flex min-h-32 items-center
                                justify-center bg-zinc-900 text-white">

                        <flux:icon.map-pin class="size-12" />

                    </div>

                    <div class="space-y-2 p-5">

                        <flux:heading size="lg">
                            {{ $name ?: 'New venue' }}
                        </flux:heading>

                        <flux:text class="whitespace-pre-line">
                            {{ $address ?: 'No address provided.' }}
                        </flux:text>

                        @if ($venue)
                            <div class="mt-4 flex flex-wrap gap-2">

                                <flux:badge>
                                    {{ $venue->events()->count() }}
                                    direct events
                                </flux:badge>

                                <flux:badge>
                                    {{ $venue->talks()->count() }}
                                    direct talks
                                </flux:badge>

                            </div>
                        @endif

                    </div>

                </section>

                {{-- Coordinates --}}
                <section class="rounded-xl border border-zinc-200
                                dark:border-zinc-700 p-5 space-y-4">

                    <flux:heading size="lg">
                        {{ __('Coordinates') }}
                    </flux:heading>

                    <flux:text size="sm">
                        {{ __('Optional location data for future map support.') }}
                    </flux:text>

                    <flux:input
                        wire:model="latitude"
                        :label="__('Latitude')"
                        type="number"
                        step="0.0000001"
                        min="-90"
                        max="90"
                        placeholder="52.3676"
                    />

                    <flux:input
                        wire:model="longitude"
                        :label="__('Longitude')"
                        type="number"
                        step="0.0000001"
                        min="-180"
                        max="180"
                        placeholder="4.9041"
                    />

                </section>

            </div>

        </div>

        {{-- Form actions --}}
        <div class="flex justify-end gap-3">

            <flux:button
                :href="route('admin.venues.index')"
                wire:navigate
            >
                {{ __('Cancel') }}
            </flux:button>

            <flux:button
                type="submit"
                variant="primary"
                icon="check"
            >
                {{ $venue ? __('Save changes') : __('Create venue') }}
            </flux:button>

        </div>

    </form>

</div>