@props(['sidebar' => false])

@php
    $tag = $attributes->has('href') ? 'a' : 'span';
@endphp

<{{ $tag }} {{ $attributes->class(['flex items-center shrink-0']) }}>
    <img
        src="{{ asset('images/app-logo.png') }}"
        alt="PLÉ."
        @class([
            'object-contain rounded-lg',
            'h-20 w-20' => $sidebar,
            'h-10 w-10' => !$sidebar,
        ])
    />
</{{ $tag }}>