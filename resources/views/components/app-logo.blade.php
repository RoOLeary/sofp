@props(['sidebar' => false])

@if ($attributes->has('href'))

    <a {{ $attributes->class(['flex items-baseline gap-2']) }}>

        <span class="text-3xl font-black tracking-[-0.09em]
                     leading-none text-zinc-900 dark:text-white">
            PLÉ<span class="text-[#e85b3f]">.</span>
        </span>

        <span class="text-sm font-semibold tracking-tight
                     text-zinc-500 dark:text-zinc-400">
            Tickets
        </span>

    </a>

@else

    <span {{ $attributes->class(['flex items-baseline gap-2']) }}>

        <span class="text-3xl font-black tracking-[-0.09em]
                     leading-none text-zinc-900 dark:text-white">
            PLÉ<span class="text-[#e85b3f]">.</span>
        </span>

        <span class="text-sm font-semibold tracking-tight
                     text-zinc-500 dark:text-zinc-400">
            Tickets
        </span>

    </span>

@endif