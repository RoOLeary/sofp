<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;

new class extends Component {

    public string $locale = '';

    public function mount(): void
    {
        $this->locale = Auth::user()->locale ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'locale' => [
                'nullable',
                Rule::in(array_keys(config('localisation.supported'))),
            ],
        ]);

        $locale = $this->locale ?: null;

        Auth::user()->update([
            'locale' => $locale,
        ]);

        if ($locale) {
            session()->put('locale', $locale);
        } else {
            session()->forget('locale');
        }

        $this->redirectRoute('language.edit', navigate: false);
    }

}; ?>

<section class="w-full">

    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">
        {{ __('Language settings') }}
    </flux:heading>

    <x-pages::settings.layout
        :heading="__('Language')"
        :subheading="__('Select your preferred language')"
    >

        <form wire:submit="save" class="space-y-6">

            <flux:radio.group wire:model="locale">

                <flux:radio
                    value=""
                    :label="__('System default')"
                />

                @foreach(config('localisation.supported') as $code => $name)
                    <flux:radio
                        :value="$code"
                        :label="$name"
                    />
                @endforeach

            </flux:radio.group>

            <flux:error name="locale" />

            <flux:button type="submit" variant="primary">
                {{ __('Save') }}
            </flux:button>

        </form>

    </x-pages::settings.layout>

</section>
