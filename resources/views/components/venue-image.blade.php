@props([
    'src' => null,
    'alt' => '',
    'title' => null,
])

<div x-data="{ failed: {{ $src ? 'false' : 'true' }} }" class="w-full h-full">
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="lazy"
            x-show="!failed"
            x-on:error="failed = true"
            {{ $attributes->merge(['class' => 'w-full h-full object-cover']) }}
        />
    @endif

    <div
        x-show="failed"
        @if ($src)
            x-cloak
        @endif
        role="img"
        aria-label="{{ $alt }}"
        {{ $attributes->merge(['class' => 'w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-slate-800 to-slate-900 text-slate-200 p-4']) }}
    >
        <svg class="w-8 h-8 text-emerald-400 mb-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
            <path d="M4 22h16" />
            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
        </svg>
        <span class="text-xs font-medium text-center text-slate-300 line-clamp-2">
            {{ $title ?: $alt }}
        </span>
    </div>
</div>
